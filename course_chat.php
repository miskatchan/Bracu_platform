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

// Prevent users from chatting with themselves
if ($student_id == $tutor_id) {
    die("Cannot chat with yourself.");
}

// Determine sender and receiver
if ($user_role === 'student' && $user_id == $student_id) {
    $sender_id   = $user_id;
    $receiver_id = $tutor_id;
    $chat_partner_name = "Tutor";
} elseif (($user_role === 'tutor' || $user_role === 'student') && $user_id == $tutor_id) {
    $sender_id   = $user_id;
    $receiver_id = $student_id;
    $chat_partner_name = "Student";
} else {
    die("You are not authorized to access this chat.");
}

// ---------------------------
// Check if chat is approved
// ---------------------------
$stmt = $conn->prepare("
    SELECT cr.status, c.tutor_id 
    FROM course_requests cr 
    JOIN courses c ON cr.course_id = c.id
    WHERE cr.course_id = ? AND cr.student_id = ? AND c.tutor_id = ?
");
$stmt->bind_param("iii", $course_id, $student_id, $tutor_id);
$stmt->execute();
$stmt->bind_result($request_status, $course_tutor_id);
$stmt->fetch();
$stmt->close();

if ($request_status !== 'approved') {
    die("Chat not approved yet. The tutor must approve your course request first.");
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
// Fetch messages
// ---------------------------
$stmt = $conn->prepare("
    SELECT cm.*, u.name AS sender_name
    FROM course_messages cm
    JOIN users u ON cm.sender_id = u.id
    WHERE cm.course_id = ?
      AND ((cm.sender_id = ? AND cm.receiver_id = ?) OR (cm.sender_id = ? AND cm.receiver_id = ?))
    ORDER BY cm.created_at ASC
");
$stmt->bind_param("iiiii", $course_id, $sender_id, $receiver_id, $receiver_id, $sender_id);
$stmt->execute();
$result = $stmt->get_result();
$messages = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Chat - <?php echo htmlspecialchars($chat_info['course_code']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --lavender: #E6E6FA;
            --steel-blue: #B0C4DE;
            --alice-blue: #F0F8FF;
            --deep-blue: #5A73A0;
            --navy-blue: #3B4D6B;
            --sage-green: rgb(176, 201, 191);
            --warm-cream: #FDF8F0;
            --soft-gray: #F5F7FA;
            --course-purple: #9BB0E6;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body { 
            font-family: 'Noto Sans', sans-serif;
            background: linear-gradient(135deg, #e6e6fa 0%, #6394b6 50%, #f0f8ff 100%);
            min-height: 100vh;
            color: var(--navy-blue);
            line-height: 1.6;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 2rem;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .chat-header {
            background: var(--warm-cream);
            border: 2px solid var(--steel-blue);
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(90, 115, 160, 0.1);
        }

        .chat-header h1 {
            color: var(--navy-blue);
            font-size: 1.8rem;
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .chat-participants {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            padding: 1rem;
            background: rgba(155, 176, 230, 0.2);
            border-radius: 12px;
            border: 1px solid var(--course-purple);
        }

        .participant {
            font-weight: 500;
            color: var(--deep-blue);
        }

        .participant a {
            color: var(--navy-blue);
            text-decoration: none;
            font-weight: 600;
        }

        .participant a:hover {
            color: var(--deep-blue);
            text-decoration: underline;
        }

        .course-description {
            font-style: italic;
            color: var(--deep-blue);
            background: rgba(155, 176, 230, 0.15);
            padding: 1rem;
            border-radius: 10px;
            border-left: 3px solid var(--course-purple);
        }

        .chat-window {
            background: var(--alice-blue);
            border: 2px solid var(--steel-blue);
            border-radius: 16px;
            padding: 1.5rem;
            height: 500px;
            overflow-y: auto;
            margin-bottom: 1.5rem;
            box-shadow: inset 0 2px 10px rgba(90, 115, 160, 0.05);
        }

        .message { 
            margin-bottom: 1.5rem; 
            max-width: 75%;
            clear: both;
        }

        .message.sent {
            float: right;
            text-align: right;
        }

        .message.received {
            float: left;
        }

        .message-bubble {
            padding: 1rem 1.5rem;
            border-radius: 18px;
            position: relative;
            word-wrap: break-word;
        }

        .message.sent .message-bubble {
            background: var(--course-purple);
            color: white;
            border-bottom-right-radius: 6px;
        }

        .message.received .message-bubble {
            background: var(--warm-cream);
            color: var(--navy-blue);
            border: 1px solid var(--steel-blue);
            border-bottom-left-radius: 6px;
        }

        .message-sender { 
            font-weight: 500; 
            font-size: 0.85rem;
            margin-bottom: 0.3rem;
            opacity: 0.8;
        }

        .message-sender a {
            color: inherit;
            text-decoration: none;
            font-weight: 600;
        }

        .message-sender a:hover {
            text-decoration: underline;
        }

        .message.sent .message-sender {
            color: rgba(0, 0, 0, 0.9);
        }

        .message.received .message-sender {
            color: var(--deep-blue);
        }

        .message-content {
            font-size: 0.95rem;
            line-height: 1.5;
        }

        .message-time {
            font-size: 0.75rem;
            margin-top: 0.5rem;
            opacity: 0.7;
        }

        .message.sent .message-time {
            color: rgba(255, 255, 255, 0.8);
        }

        .message.received .message-time {
            color: var(--deep-blue);
        }

        .chat-input-area {
            background: var(--warm-cream);
            border: 2px solid var(--steel-blue);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .input-form {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
        }

        .message-input { 
            flex: 1;
            padding: 1rem;
            border: 1px solid var(--steel-blue);
            border-radius: 12px;
            resize: vertical;
            min-height: 80px;
            font-family: 'Noto Sans', sans-serif;
            font-size: 0.95rem;
            background: white;
            color: var(--navy-blue);
        }

        .message-input:focus {
            outline: none;
            border-color: var(--course-purple);
            box-shadow: 0 0 0 2px rgba(155, 176, 230, 0.2);
        }

        .send-btn { 
            background: var(--course-purple);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 12px;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 500;
            height: fit-content;
        }

        .send-btn:hover {
            background: #8BA3E0;
        }

        .back-navigation {
            text-align: center;
        }

        .back-link {
            display: inline-block;
            color: var(--deep-blue);
            text-decoration: none;
            font-weight: 500;
            padding: 0.8rem 2rem;
            background: rgba(155, 176, 230, 0.3);
            border: 1px solid var(--course-purple);
            border-radius: 25px;
        }

        .back-link:hover {
            background: rgba(155, 176, 230, 0.5);
        }

        .no-messages-state {
            text-align: center;
            color: var(--deep-blue);
            padding: 3rem 2rem;
            font-style: italic;
            opacity: 0.8;
        }

        /* Clear floating elements */
        .chat-window::after {
            content: "";
            display: table;
            clear: both;
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .chat-header {
                padding: 1.5rem;
            }
            
            .chat-participants {
                flex-direction: column;
                gap: 0.5rem;
                text-align: center;
            }
            
            .message {
                max-width: 85%;
            }
            
            .input-form {
                flex-direction: column;
                gap: 1rem;
            }
            
            .send-btn {
                align-self: stretch;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="chat-header">
            <h1>Course Chat: <?php echo htmlspecialchars($chat_info['course_code']); ?></h1>
            
            <div class="chat-participants">
                <div class="participant">
                    <strong>Tutor:</strong> <a href="profile.php?id=<?php echo $tutor_id; ?>"><?php echo htmlspecialchars($chat_info['tutor_name']); ?></a>
                </div>
                <div class="participant">
                    <strong>Student:</strong> <a href="profile.php?id=<?php echo $student_id; ?>"><?php echo htmlspecialchars($chat_info['student_name']); ?></a>
                </div>
            </div>
            
            <?php if (!empty($chat_info['description'])): ?>
                <div class="course-description">
                    <strong>Course Description:</strong> <?php echo htmlspecialchars($chat_info['description']); ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="chat-window">
            <?php if (empty($messages)): ?>
                <div class="no-messages-state">
                    No messages yet. Start the conversation about the course!
                </div>
            <?php else: ?>
                <?php foreach ($messages as $m): ?>
                    <div class="message <?php echo $m['sender_id'] == $user_id ? 'sent' : 'received'; ?>">
                        <div class="message-bubble">
                            <div class="message-sender">
                                <a href="profile.php?id=<?php echo $m['sender_id']; ?>">
                                    <?php echo htmlspecialchars($m['sender_name']); ?>
                                </a>
                                <?php echo $m['sender_id'] == $user_id ? ' (You)' : ''; ?>
                            </div>
                            <div class="message-content">
                                <?php echo nl2br(htmlspecialchars($m['message'])); ?>
                            </div>
                            <div class="message-time">
                                <?php echo date('M j, Y g:i A', strtotime($m['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="chat-input-area">
            <form method="POST" class="input-form">
                <textarea 
                    name="message" 
                    class="message-input"
                    placeholder="Type your message about the course here..."
                    required
                ><?php echo htmlspecialchars($message_text); ?></textarea>
                <button type="submit" name="send_message" class="send-btn">Send Message</button>
            </form>
        </div>

        <div class="back-navigation">
            <a href="tutor_posts.php" class="back-link">← Return to Course Platform</a>
        </div>
    </div>
</body>
</html>