<?php
// -------------------------
// Error Reporting (debugging)
// -------------------------
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db_connect.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_role = $_SESSION['user_role'];

$msg = "";
$success = "";

// -------------------------
// CREATE TEAM
// -------------------------
if (isset($_POST['create_group'])) {
    $course_code = trim($_POST['course_code']);
    $group_name  = trim($_POST['group_name']);
    $description = trim($_POST['description']);

    if (!empty($course_code) && !empty($group_name)) {
        $stmt = $conn->prepare("INSERT INTO collab_groups (creator_id, course_code, group_name, description) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $user_id, $course_code, $group_name, $description);

        if ($stmt->execute()) {
            $success = "Team created successfully! Ready to find talented developers.";
        } else {
            $msg = "Error: " . $stmt->error;
        }
    } else {
        $msg = "Competition name and team name are required.";
    }
}

// -------------------------
// CHAT MESSAGE
// -------------------------
if (isset($_POST['send_message'])) {
    $group_id = intval($_POST['group_id']);
    $message  = trim($_POST['message']);

    if (!empty($message)) {
        $stmt = $conn->prepare("INSERT INTO group_chat (group_id, user_id, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $group_id, $user_id, $message);

        if ($stmt->execute()) {
            $success = "Message sent to team!";
        } else {
            $msg = "Error: " . $stmt->error;
        }
    }
}

// -------------------------
// FETCH TEAMS
// -------------------------
$groups = $conn->query("SELECT g.id, g.group_name, g.course_code, g.description, u.name AS creator 
                        FROM collab_groups g 
                        JOIN users u ON g.creator_id = u.id 
                        ORDER BY g.created_at DESC");

// -------------------------
// FETCH CHAT (if viewing)
// -------------------------
$chat_messages = [];
if (isset($_GET['group_id'])) {
    $group_id = intval($_GET['group_id']);
    $stmt = $conn->prepare("SELECT gc.message, gc.created_at, u.name, u.id as user_id 
                            FROM group_chat gc 
                            JOIN users u ON gc.user_id = u.id 
                            WHERE gc.group_id = ? ORDER BY gc.created_at ASC");
    $stmt->bind_param("i", $group_id);
    $stmt->execute();
    $chat_messages = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>HackTeam - Hackathon Team Finder</title>
    <style>
        body { 
            font-family: 'Georgia', serif;
            background: linear-gradient(135deg, #e6e6fa 0%, #6394b6 50%, #f0f8ff 100%);
            min-height: 100vh;
            color: #2F4F4F;
            margin: 0;
            padding: 20px;
            position: relative;
        }

        /* Subtle decorative elements */
        body::before {
            content: '';
            position: fixed;
            top: -50px;
            left: -50px;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(176, 196, 222, 0.15) 0%, transparent 70%);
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
            background: radial-gradient(circle, rgba(230, 230, 250, 0.2) 0%, transparent 70%);
            border-radius: 50%;
            z-index: -1;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        h1 {
            color: #2F4F4F;
            text-align: center;
            font-size: 2.5em;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        h2 {
            color: #4682B4;
            text-align: center;
            font-weight: 400;
            font-size: 1.3em;
            margin-top: 0;
            margin-bottom: 25px;
        }
        
        h3 {
            color: #4682B4;
            font-weight: 600;
            margin-bottom: 20px;
            font-size: 1.4em;
        }

        .inspiration-quote {
            text-align: center;
            margin-bottom: 25px;
            padding: 15px;
            background: linear-gradient(135deg, #B0C4DE 0%, #E6E6FA 50%, #F0F8FF 100%);
            border-radius: 12px;
            font-style: italic;
            color: #2F4F4F;
            border-left: 4px solid #4682B4;
            box-shadow: 0 4px 15px rgba(70, 130, 180, 0.2);
        }
        
        .msg { 
            color: #2F4F4F; 
            background: linear-gradient(135deg, rgba(205, 92, 92, 0.1) 0%, rgba(205, 92, 92, 0.05) 100%);
            padding: 15px; 
            border-radius: 12px; 
            margin: 15px 0; 
            border-left: 4px solid #CD5C5C;
            box-shadow: 0 4px 15px rgba(205, 92, 92, 0.2);
        }
        
        .success { 
            color: #2F4F4F; 
            background: linear-gradient(135deg, rgba(70, 130, 180, 0.1) 0%, rgba(70, 130, 180, 0.05) 100%);
            padding: 15px; 
            border-radius: 12px; 
            margin: 15px 0; 
            border-left: 4px solid #4682B4;
            box-shadow: 0 4px 15px rgba(70, 130, 180, 0.2);
        }
        
        .group-card { 
            background: linear-gradient(135deg, rgba(248, 250, 255, 0.8) 0%, rgba(245, 248, 255, 0.9) 100%);
            border: 2px solid rgba(70, 130, 180, 0.3);
            padding: 25px;
            margin: 20px 0;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(70, 130, 180, 0.15);
            backdrop-filter: blur(5px);
        }
        
        .group-card h4 {
            color: #2F4F4F;
            font-size: 1.4em;
            margin-top: 0;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .group-card p {
            color: #2F4F4F;
            line-height: 1.6;
            margin: 12px 0;
        }
        
        .group-card small {
            color: #708090;
            font-weight: 500;
        }
        
        .chat-box { 
            background: linear-gradient(135deg, rgba(248, 250, 255, 0.8) 0%, rgba(245, 248, 255, 0.9) 100%);
            border: 2px solid rgba(70, 130, 180, 0.3);
            padding: 20px;
            height: 400px;
            overflow-y: auto;
            margin: 20px 0;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(70, 130, 180, 0.1);
            backdrop-filter: blur(5px);
        }
        
        .chat-message {
            margin-bottom: 18px;
            padding: 15px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(70, 130, 180, 0.1);
            background: rgba(255, 255, 255, 0.7);
            border-left: 4px solid #4682B4;
        }
        
        .chat-message .username {
            color: #4682B4;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        
        .chat-message .username:hover {
            color: #2F4F4F;
            text-decoration: underline;
        }
        
        .chat-message small {
            color: #708090;
            font-size: 0.85em;
        }
        
        .form-container {
            background: linear-gradient(135deg, rgba(248, 250, 255, 0.8) 0%, rgba(245, 248, 255, 0.9) 100%);
            padding: 25px;
            border-radius: 15px;
            margin: 25px 0;
            box-shadow: 0 8px 25px rgba(70, 130, 180, 0.15);
            border: 2px solid rgba(70, 130, 180, 0.2);
            backdrop-filter: blur(5px);
        }
        
        input, textarea {
            padding: 12px 16px;
            margin: 8px 5px;
            border: 2px solid rgba(70, 130, 180, 0.3);
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.9);
            color: #2F4F4F;
            font-family: 'Georgia', serif;
            font-size: 14px;
        }
        
        input:focus, textarea:focus {
            outline: none;
            border-color: #4682B4;
            box-shadow: 0 0 0 3px rgba(70, 130, 180, 0.1);
        }
        
        button {
            background: linear-gradient(135deg, #4682B4 0%, #5F9EA0 50%, #708090 100%);
            color: white;
            padding: 12px 20px;
            margin: 8px 5px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-family: 'Georgia', serif;
            font-weight: 600;
            font-size: 14px;
            box-shadow: 0 4px 15px rgba(70, 130, 180, 0.3);
        }
        
        button:hover {
            box-shadow: 0 6px 20px rgba(70, 130, 180, 0.4);
        }
        
        a {
            color: #4682B4;
            text-decoration: none;
            font-weight: 500;
        }
        
        a:hover {
            color: #2F4F4F;
            text-decoration: underline;
        }
        
        hr {
            border: none;
            height: 2px;
            background: linear-gradient(to right, transparent, #4682B4, transparent);
            margin: 30px 0;
            border-radius: 1px;
        }
        
        .no-groups-message {
            color: #4682B4;
            font-style: italic;
            text-align: center;
            padding: 30px;
            background: linear-gradient(135deg, rgba(248, 250, 255, 0.6) 0%, rgba(245, 248, 255, 0.7) 100%);
            border-radius: 15px;
            border: 2px dashed rgba(70, 130, 180, 0.3);
        }
        
        .no-chat-message {
            color: #4682B4;
            font-style: italic;
            text-align: center;
            padding: 20px;
        }

        /* Custom scrollbar */
        .chat-box::-webkit-scrollbar {
            width: 8px;
        }
        
        .chat-box::-webkit-scrollbar-track {
            background: rgba(70, 130, 180, 0.1);
            border-radius: 10px;
        }
        
        .chat-box::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #4682B4, #5F9EA0);
            border-radius: 10px;
        }
        
        .chat-box::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #5F9EA0, #708090);
        }

        .nav-links {
            text-align: center;
            margin-bottom: 25px;
        }

        .nav-links a {
            color: #4682B4;
            text-decoration: none;
            margin: 0 15px;
            padding: 8px 16px;
            background: rgba(70, 130, 180, 0.1);
            border-radius: 8px;
            font-weight: 500;
        }

        .nav-links a:hover {
            background: rgba(70, 130, 180, 0.2);
        }

        @media (max-width: 768px) {
            .container {
                padding: 20px;
                margin: 10px;
            }
            
            input, textarea {
                width: 90%;
                margin: 5px 0;
            }
            
            .group-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="inspiration-quote">
            Great things in business are never done by one person; they're done by a team of people
        </div>
        
        <h1>Team Finder</h1>
        <h2>Find Your Perfect Squad</h2>
        
        <div class="nav-links">
            <a href="index.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        </div>
        
        <?php if ($msg): ?>
            <div class="msg"><?php echo $msg; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>

        <!-- Create Team -->
        <div class="form-container">
            <h3>Create Your Development Team</h3>
            <form method="post">
                <input type="text" name="course_code" placeholder="Competition/Event Name (e.g., HackMIT2024, CodeJam2024)" required style="width: 300px;"><br>
                <input type="text" name="group_name" placeholder="Team Name" required style="width: 300px;"><br>
                <textarea name="description" placeholder="Describe your project idea, required skills (Frontend, Backend, AI/ML, Mobile, etc.), team goals, and what kind of developers you're looking for..." rows="4" style="width: 400px;"></textarea><br>
                <button type="submit" name="create_group">Create Team</button>
            </form>
        </div>

        <hr>

        <!-- Show Teams -->
        <h3>Available Development Teams</h3>
        <?php if ($groups && $groups->num_rows > 0): ?>
            <?php while($row = $groups->fetch_assoc()): ?>
                <div class="group-card">
                    <h4><?php echo htmlspecialchars($row['group_name'] ?? 'Unnamed Team'); ?></h4>
                    <p><strong>Competition:</strong> <?php echo htmlspecialchars($row['course_code']); ?></p>
                    <p><strong>Project & Skills Needed:</strong> <?php echo htmlspecialchars($row['description']); ?></p>
                    <small>Team Lead: <?php echo htmlspecialchars($row['creator']); ?></small><br><br>
                    <a href="?group_id=<?php echo $row['id']; ?>">
                        <button>Join Team</button>
                    </a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="no-groups-message">
                <p>No teams are currently recruiting. Be the first to create a development team and find your coding partners!</p>
            </div>
        <?php endif; ?>

        <!-- Team Chat -->
        <?php if (isset($_GET['group_id'])): ?>
            <div class="form-container">
                <h3>Team Discussion</h3>
                <div class="chat-box">
                    <?php if ($chat_messages && $chat_messages->num_rows > 0): ?>
                        <?php while($chat = $chat_messages->fetch_assoc()): ?>
                            <div class="chat-message">
                                <a href="profile.php?id=<?php echo $chat['user_id']; ?>" class="username"><?php echo htmlspecialchars($chat['name']); ?></a>:<br>
                                <?php echo htmlspecialchars($chat['message']); ?><br>
                                <small><?php echo date('M j, Y - H:i', strtotime($chat['created_at'])); ?></small>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="no-chat-message">
                            <p>No messages yet. Start the conversation and discuss your project ideas!</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <form method="post" style="margin-top: 15px;">
                    <input type="hidden" name="group_id" value="<?php echo intval($_GET['group_id']); ?>">
                    <input type="text" name="message" placeholder="Discuss project ideas, coordinate tasks, share resources, plan your approach..." required style="width:55%;">
                    <button type="submit" name="send_message">Send Message</button>
                </form>
                
                <a href="collaboration.php">← Back to All Teams</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>