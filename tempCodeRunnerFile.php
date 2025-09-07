<?php
session_start();
require 'db_connect.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Logged-in user info
$user_id   = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$user_name = $_SESSION['user_name'];

// Get chat participants from GET
$course_id  = $_GET['course_id'] ?? null;
$student_id = $_GET['student_id'] ?? null;
$tutor_id   = $_GET['tutor_id'] ?? null;

// Validate GET parameters
if (!$course_id || !$student_id || !$tutor_id) {
    die("Invalid chat parameters.");
}

// Prevent self-chat
if ($student_id == $tutor_id) {
    die("Invalid chat: tutor and student cannot be the same.");
}

// FIXED: Check if current user is one of the participants (either student or tutor)
if ($user_id != $student_id && $user_id != $tutor_id) {
    die("Unauthorized access. You are not a participant in this chat.");
}

// Determine sender and receiver based on actual user ID, not role
if ($user_id == $student_id) {
    // Current user is the student
    $sender_id   = $student_id;
    $receiver_id = $tutor_id;
    $chat_partner_name = "Tutor";
} else {
    // Current user is the tutor
    $sender_id   = $tutor_id;
    $receiver_id = $student_id;
    $chat_partner_name = "Student";
}

// ---------------------------
// Check if chat is approved
// ---------------------------
$stmt = $conn->prepare("SELECT status FROM course_requests WHERE course_id=? AND student_id=? LIMIT 1");
$stmt->bind_param("ii", $course_id, $student_id);
$stmt->execute();
$stmt->bind_result($status);
$stmt->fetch();
$stmt->close();

if ($status !== 'approved') {
    die("You can only chat after the student's request is approved by the tutor.");
}

// ---------------------------
// Get course and participant details
// ---------------------------
$stmt = $conn->prepare("
    SELECT c.course_code, c.description, 
           t.name as tutor_name, s.name as student_name
    FROM courses c
    LEFT JOIN users t ON c.tutor_id = t.id
    LEFT JOIN users s ON s.id = ?
    WHERE c.id = ?
");
$stmt->bind_param("ii", $student_id, $course_id);
$stmt->execute();
$result = $stmt->get_result();
$chat_info = $result->fetch_assoc();
$stmt->close();

// ---------------------------
// Handle sending a message
// ---------------------------
$message_text = '';
if (isset($_POST['send_message'])) {
    $message_text = trim($_POST['message']);
    if (!empty($message_text)) {
        $stmt = $conn->prepare("INSERT INTO course_messages (course_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiis", $course_id, $sender_id, $receiver_id, $message_text);
        if ($stmt->execute()) {
            // Clear the message text after successful send
            $message_text = '';
        }
        $stmt->close();
    }
}

// ---------------------------
// Fetch all messages between these two users for this course
// ---------------------------
$stmt = $conn->prepare("
    SELECT m.*, u.name AS sender_name
    FROM course_messages m
    JOIN users u ON m.sender_id = u.id
    WHERE m.course_id = ?
      AND ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
    ORDER BY m.created_at ASC
");
$stmt->bind_param("iiiii", $course_id, $student_id, $tutor_id, $tutor_id, $student_id);
$stmt->execute();
$result = $stmt->get_result();
$messages = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Course Chat</title>
    <style>
        body { 
            font-family: 'Georgia', serif;
            background: linear-gradient(to bottom, #E6E6FA 0%, #B0C4DE 50%, #F0F8FF 100%);
            min-height: 100vh;
            color: #2F4F4F;
            margin: 0;
            padding: 20px;
            position: relative;
        }
        
        /* Floral decorations */
        body::before {
            content: '';
            position: fixed;
            top: -50px;
            left: -50px;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(115, 147, 214, 0.15) 0%, transparent 70%);
            border-radius: 50%;
            z-index: -1;
        }
        
        body::after {
            content: '';
            position: fixed;
            bottom: -50px;
            right: -50px;
            width: 150px;
            height: 150px;
            background: radial-gradient(circle, rgba(163, 196, 243, 0.2) 0%, transparent 70%);
            border-radius: 50%;
            z-index: -1;
        }

        .chat-container {
            max-width: 900px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .chat-header {
            background: linear-gradient(135deg, #4682B4 0%, #5F9EA0 50%, #708090 100%);
            color: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            position: relative;
            overflow: hidden;
        }
        

        
        .chat-header h2 {
            margin: 0;
            font-size: 1.6em;
            font-weight: 600;
        }
        
        .chat-header p {
            margin: 8px 0 0 0;
            opacity: 0.95;
            font-weight: 300;
        }
        
        .profile-link {
            color: #E0F6FF;
            text-decoration: none;
            border-bottom: 1px dotted rgba(224, 246, 255, 0.6);
            transition: all 0.3s ease;
        }
        
        .profile-link:hover {
            color: #FFFFFF;
            border-bottom: 1px solid #FFFFFF;
            text-shadow: 0 0 5px rgba(255, 255, 255, 0.5);
        }
        
        .chat-box { 
            border: 2px solid rgba(139, 173, 234, 0.3);
            padding: 20px; 
            height: 420px; 
            overflow-y: auto; 
            margin-bottom: 20px; 
            background: linear-gradient(180deg, rgba(248, 250, 255, 0.8) 0%, rgba(245, 248, 255, 0.9) 100%);
            border-radius: 15px;
            backdrop-filter: blur(5px);
        }
        
        /* Custom scrollbar */
        .chat-box::-webkit-scrollbar {
            width: 8px;
        }
        
        .chat-box::-webkit-scrollbar-track {
            background: rgba(139, 173, 234, 0.1);
            border-radius: 10px;
        }
        
        .chat-box::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #9370DB, #7B68EE);
            border-radius: 10px;
        }
        
        .msg { 
            margin-bottom: 18px; 
            padding: 15px;
            border-radius: 18px;
            max-width: 75%;
            position: relative;
            backdrop-filter: blur(5px);
        }
        
        .msg.you {
            background: linear-gradient(135deg, rgba(139, 173, 234, 0.8) 0%, rgba(163, 196, 243, 0.7) 100%);
            margin-left: auto;
            text-align: right;
            border: 1px solid rgba(139, 173, 234, 0.3);
        }
        
        .msg.other {
            background: linear-gradient(135deg, rgba(216, 191, 246, 0.7) 0%, rgba(221, 214, 254, 0.8) 100%);
            margin-right: auto;
            border: 1px solid rgba(147, 112, 219, 0.3);
        }
        
        .sender { 
            font-weight: 600; 
            font-size: 0.9em;
            margin-bottom: 8px;
            display: block;
        }
        
        .msg.you .sender { color: #4169E1; }
        .msg.other .sender { color: #8A2BE2; }
        
        .message-content {
            font-size: 1em;
            line-height: 1.5;
            color: #2F4F4F;
        }
        
        .timestamp {
            font-size: 0.75em;
            color: #2F4F4F;
            margin-top: 8px;
            opacity: 0.7;
        }
        
        .message-form {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            background: rgba(255, 255, 255, 0.7);
            padding: 20px;
            border-radius: 15px;
            border: 2px solid rgba(139, 173, 234, 0.2);
        }
        
        textarea { 
            flex: 1;
            padding: 15px;
            border: 2px solid rgba(139, 173, 234, 0.3);
            border-radius: 12px;
            resize: vertical;
            min-height: 70px;
            font-family: 'Georgia', serif;
            background: rgba(255, 255, 255, 0.9);
            transition: border-color 0.3s ease;
        }
        
        textarea:focus {
            outline: none;
            border-color: #9370DB;
            box-shadow: 0 0 0 3px rgba(147, 112, 219, 0.1);
        }
        
        button { 
            background: linear-gradient(135deg, #7B68EE 0%, #9370DB 50%, #8A2BE2 100%);
            color: white;
            border: none;
            padding: 15px 25px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 1em;
            height: fit-content;
            font-weight: 600;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(139, 173, 234, 0.4);
        }
        
        .back-link {
            display: inline-block;
            margin-top: 25px;
            color: #9370DB;
            text-decoration: none;
            font-weight: 600;
            padding: 10px 15px;
            background: rgba(147, 112, 219, 0.1);
            border-radius: 10px;
            transition: background-color 0.3s ease;
        }
        
        .back-link:hover {
            background: rgba(147, 112, 219, 0.2);
            text-decoration: none;
        }
        
        .no-messages {
            text-align: center;
            color: #8A2BE2;
            font-style: italic;
            padding: 60px;
            font-size: 1.1em;
        }

        /* Inspirational quote styling */
        .inspiration-quote {
            text-align: center;
            margin-bottom: 20px;
            padding: 15px;
            background: rgba(255, 255, 255, 0.6);
            border-radius: 12px;
            font-style: italic;
            color: #6B46C1;
            border-left: 4px solid #9370DB;
        }
    </style>
</head>
<body>
<div class="chat-container">
    <div class="inspiration-quote">
        Dreams don't work unless you do
    </div>
    
    <div class="chat-header">
        <h2><?php echo htmlspecialchars($chat_info['course_code']); ?> - Chat</h2>
        <p>
            <strong>Tutor:</strong> <a href="#" class="profile-link"><?php echo htmlspecialchars($chat_info['tutor_name']); ?></a> | 
            <strong>Student:</strong> <a href="#" class="profile-link"><?php echo htmlspecialchars($chat_info['student_name']); ?></a>
        </p>
    </div>

    <div class="chat-box">
        <?php if (empty($messages)): ?>
            <div class="no-messages">No messages yet. Start the conversation and let your dreams bloom!</div>
        <?php else: ?>
            <?php foreach ($messages as $m): ?>
                <div class="msg <?php echo $m['sender_id'] == $user_id ? 'you' : 'other'; ?>">
                    <span class="sender">
                        <?php echo htmlspecialchars($m['sender_name']); ?>
                        <?php echo $m['sender_id'] == $user_id ? ' (You)' : ''; ?>
                    </span>
                    <div class="message-content">
                        <?php echo nl2br(htmlspecialchars($m['message'])); ?>
                    </div>
                    <div class="timestamp"><?php echo date('M j, Y g:i A', strtotime($m['created_at'])); ?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <form method="POST" class="message-form">
        <textarea name="message" placeholder="Share your thoughts and let them flourish..." required><?php echo htmlspecialchars($message_text); ?></textarea>
        <button type="submit" name="send_message">Send</button>
    </form>

    <!-- Back button -->
    <a href="tutor_posts.php" class="back-link">⬅ Back to Course Platform</a>
</div>

</body>
</html>