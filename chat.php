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
$job_id     = $_GET['job_id'] ?? null;
$student_id = $_GET['student_id'] ?? null;
$alumni_id  = $_GET['alumni_id'] ?? null;

// Validate GET parameters
if (!$job_id || !$student_id || !$alumni_id) {
    die("Invalid chat parameters.");
}

// Determine sender and receiver
if ($user_role === 'student') {
    $sender_id   = $user_id;
    $receiver_id = $alumni_id;
    $chat_partner_name = "Alumni";
} elseif ($user_role === 'alumni') {
    $sender_id   = $user_id;
    $receiver_id = $student_id;
    $chat_partner_name = "Student";
} else {
    die("Invalid user role.");
}

// ---------------------------
// Check if chat is approved
// ---------------------------
$stmt = $conn->prepare("SELECT approved_chat FROM job_applications WHERE job_id = ? AND student_id = ? AND job_id IN (SELECT id FROM job_posts WHERE posted_by = ?)");
if ($user_role === 'student') {
    $stmt->bind_param("iii", $job_id, $user_id, $alumni_id);
} else {
    $stmt->bind_param("iii", $job_id, $student_id, $user_id);
}
$stmt->execute();
$stmt->bind_result($approved_chat);
$stmt->fetch();
$stmt->close();

if (!$approved_chat) {
    die("Chat not approved yet.");
}

// ---------------------------
// Get job and participant details
// ---------------------------
$stmt = $conn->prepare("
    SELECT j.title, j.description, 
           a.name as alumni_name, s.name as student_name
    FROM job_posts j
    LEFT JOIN users a ON j.posted_by = a.id
    LEFT JOIN users s ON s.id = ?
    WHERE j.id = ?
");
$stmt->bind_param("ii", $student_id, $job_id);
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
        $stmt = $conn->prepare("INSERT INTO messages (job_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiis", $job_id, $sender_id, $receiver_id, $message_text);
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
    SELECT m.*, u.name AS sender_name
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    WHERE m.job_id = ?
      AND ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
    ORDER BY m.created_at ASC
");
$stmt->bind_param("iiiii", $job_id, $sender_id, $receiver_id, $receiver_id, $sender_id);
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
    <title>Career Conversation</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --lavender: #E6E6FA;
            --steel-blue: #B0C4DE;
            --alice-blue: #F0F8FF;
            --deep-blue: #5A73A0;
            --navy-blue: #3B4D6B;
            --sage-green:rgb(176, 201, 191);
            --warm-cream: #FDF8F0;
            --soft-gray: #F5F7FA;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body { 
            font-family: 'Noto Sans', sans-serif;
            background: linear-gradient(to bottom, #E6E6FA 0%, #B0C4DE 50%, #F0F8FF 100%);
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
            background: rgba(176, 196, 222, 0.2);
            border-radius: 12px;
            border: 1px solid var(--steel-blue);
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

        .job-description {
            font-style: italic;
            color: var(--deep-blue);
            background: rgba(230, 230, 250, 0.3);
            padding: 1rem;
            border-radius: 10px;
            border-left: 3px solid var(--sage-green);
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
            background: var(--sage-green);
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
            border-color: var(--sage-green);
            box-shadow: 0 0 0 2px rgba(122, 155, 142, 0.2);
        }

        .send-btn { 
            background: var(--sage-green);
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
            background: #6B8B7D;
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
            background: rgba(176, 196, 222, 0.3);
            border: 1px solid var(--steel-blue);
            border-radius: 25px;
        }

        .back-link:hover {
            background: rgba(176, 196, 222, 0.5);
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
            <h1><?php echo htmlspecialchars($chat_info['title']); ?></h1>
            
            <div class="chat-participants">
                <div class="participant">
                    <strong>Alumni:</strong> <a href="profile.php?id=<?php echo $alumni_id; ?>"><?php echo htmlspecialchars($chat_info['alumni_name']); ?></a>
                </div>
                <div class="participant">
                    <strong>Student:</strong> <a href="profile.php?id=<?php echo $student_id; ?>"><?php echo htmlspecialchars($chat_info['student_name']); ?></a>
                </div>
            </div>
            
            <?php if (!empty($chat_info['description'])): ?>
                <div class="job-description">
                    <?php echo htmlspecialchars($chat_info['description']); ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="chat-window">
            <?php if (empty($messages)): ?>
                <div class="no-messages-state">
                    No messages yet. Start the conversation!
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
                    placeholder="Type your message here..."
                    required
                ><?php echo htmlspecialchars($message_text); ?></textarea>
                <button type="submit" name="send_message" class="send-btn">Send Message</button>
            </form>
        </div>

        <div class="back-navigation">
            <?php if ($user_role === 'student'): ?>
                <a href="student_jobs.php" class="back-link">← Return to Job Portal</a>
            <?php elseif ($user_role === 'alumni'): ?>
                <a href="alumni_jobs.php" class="back-link">← Return to My Posts</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>