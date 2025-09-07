<?php
// Start the session to track logged in users
session_start();

// Database connection details
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "bracu_platform";

// Connect to database
$conn = new mysqli($servername, $username, $password, $dbname);

// Check if connection worked
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// If user is not logged in, set a default user for testing
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
}
$current_user = $_SESSION['user_id'];

$message = "";
$show_replies_for = isset($_GET['show_replies']) ? intval($_GET['show_replies']) : 0;

// Handle form submissions
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['create_post'])) {
        // Create new post
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        
        if (!empty($title) && !empty($content)) {
            $stmt = $conn->prepare("INSERT INTO forum_posts (title, content, user_id, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->bind_param("ssi", $title, $content, $current_user);
            
            if ($stmt->execute()) {
                $message = "<div class='message success'>Post created successfully!</div>";
            } else {
                $message = "<div class='message error'>Error creating post.</div>";
            }
            $stmt->close();
        } else {
            $message = "<div class='message warning'>Please fill in both title and content.</div>";
        }
    }
    
    if (isset($_POST['reply_post'])) {
        // Add reply to post
        $post_id = intval($_POST['post_id']);
        $reply_content = trim($_POST['reply_content']);
        
        if (!empty($reply_content)) {
            $stmt = $conn->prepare("INSERT INTO forum_replies (post_id, user_id, content, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->bind_param("iis", $post_id, $current_user, $reply_content);
            
            if ($stmt->execute()) {
                $message = "<div class='message success'>Reply added successfully!</div>";
                $show_replies_for = $post_id; // Show replies for this post after adding reply
            } else {
                $message = "<div class='message error'>Error adding reply.</div>";
            }
            $stmt->close();
        }
    }
}

// Handle GET actions
if (isset($_GET['action']) && !empty($_GET['action'])) {
    $action = $_GET['action'];
    
    if ($action == 'save' && isset($_GET['post_id']) && !empty($_GET['post_id'])) {
        $post_id = intval($_GET['post_id']);
        
        // Check if post is already saved
        $check_stmt = $conn->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND post_id = ?");
        $check_stmt->bind_param("ii", $current_user, $post_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Unsave post
            $delete_stmt = $conn->prepare("DELETE FROM bookmarks WHERE user_id = ? AND post_id = ?");
            $delete_stmt->bind_param("ii", $current_user, $post_id);
            $delete_stmt->execute();
            $delete_stmt->close();
        } else {
            // Save post
            $insert_stmt = $conn->prepare("INSERT INTO bookmarks (user_id, post_id, created_at) VALUES (?, ?, NOW())");
            $insert_stmt->bind_param("ii", $current_user, $post_id);
            $insert_stmt->execute();
            $insert_stmt->close();
        }
        
        $check_stmt->close();
        header("Location: forum.php");
        exit;
    }
    
    if ($action == 'delete' && isset($_GET['post_id']) && !empty($_GET['post_id'])) {
        $post_id = intval($_GET['post_id']);
        
        // Check if user owns the post
        $check_stmt = $conn->prepare("SELECT user_id FROM forum_posts WHERE id = ?");
        $check_stmt->bind_param("i", $post_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $post_data = $check_result->fetch_assoc();
        
        if ($post_data && $post_data['user_id'] == $current_user) {
            // Delete replies first
            $delete_replies = $conn->prepare("DELETE FROM forum_replies WHERE post_id = ?");
            $delete_replies->bind_param("i", $post_id);
            $delete_replies->execute();
            $delete_replies->close();
            
            // Delete bookmarks
            $delete_bookmarks = $conn->prepare("DELETE FROM bookmarks WHERE post_id = ?");
            $delete_bookmarks->bind_param("i", $post_id);
            $delete_bookmarks->execute();
            $delete_bookmarks->close();
            
            // Delete post
            $delete_stmt = $conn->prepare("DELETE FROM forum_posts WHERE id = ?");
            $delete_stmt->bind_param("i", $post_id);
            $delete_stmt->execute();
            $delete_stmt->close();
            
            $message = "<div class='message success'>Post deleted successfully!</div>";
        }
        $check_stmt->close();
    }
}

// Get all posts with user names and additional info
$sql = "SELECT forum_posts.*, users.name,
               (SELECT COUNT(*) FROM forum_replies WHERE post_id = forum_posts.id) as reply_count,
               (SELECT COUNT(*) FROM bookmarks WHERE post_id = forum_posts.id AND user_id = ?) as is_saved
        FROM forum_posts 
        JOIN users ON forum_posts.user_id = users.id 
        ORDER BY forum_posts.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $current_user);
$stmt->execute();
$posts_result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forum - BRAC University Platform</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Georgia, serif;
            background: linear-gradient(135deg, #e6e6fa 0%, #6394b6 50%, #f0f8ff 100%);
            min-height: 100vh;
            padding: 20px;
            line-height: 1.6;
            color: #000000;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
            background: rgba(240, 248, 255, 0.9);
            backdrop-filter: blur(10px);
            border-radius: 25px;
            padding: 40px 30px;
            box-shadow: 0 8px 32px rgba(106, 106, 144, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .header h1 {
            font-size: 2.8em;
            font-weight: 800;
            color: #2c3e50;
            margin-bottom: 10px;
            letter-spacing: -1px;
        }
        
        .header p {
            font-size: 1.1em;
            color: #666;
            font-weight: 400;
        }
        
        /* Messages */
        .message {
            padding: 15px 20px;
            margin-bottom: 25px;
            border-radius: 15px;
            font-size: 14px;
            font-weight: bold;
        }
        
        .success { 
            background: rgba(125, 181, 153, 0.2);
            color: #7db599;
            border: 2px solid #9dd6b8;
        }
        .error { 
            background: rgba(217, 147, 147, 0.2);
            color: #c98a8a;
            border: 2px solid #d99393;
        }
        .warning { 
            background: rgba(255, 193, 7, 0.2);
            color: #856404;
            border: 2px solid #ffc107;
        }
        
        /* Form */
        .form-section {
            margin-bottom: 30px;
            background: rgba(240, 248, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 25px;
            box-shadow: 0 8px 32px rgba(106, 106, 144, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .form-title {
            font-size: 1.4em;
            margin-bottom: 20px;
            font-weight: bold;
            color: #000000;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-size: 16px;
            font-weight: bold;
            color: #000000;
        }
        
        input, textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #d4d7f0;
            border-radius: 15px;
            font-size: 16px;
            background: rgba(255, 255, 255, 0.8);
            color: #000000;
            font-family: Georgia, serif;
        }
        
        input:focus, textarea:focus {
            outline: none;
            border-color: #a8b3e6;
            background: rgba(255, 255, 255, 0.95);
        }
        
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .btn {
            background: linear-gradient(135deg, #a8b3e6 0%, #9bb0e6 100%);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-size: 16px;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            font-family: Georgia, serif;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
            box-shadow: 0 4px 12px rgba(168, 179, 230, 0.3);
        }
        
        .btn:hover {
            background: linear-gradient(135deg, #9bb0e6 0%, #a8b3e6 100%);
        }
        
        /* Posts */
        .post {
            background: rgba(240, 248, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 25px;
            margin-bottom: 25px;
            border-radius: 25px;
            box-shadow: 0 8px 32px rgba(106, 106, 144, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .post:hover {
            background: rgba(255, 255, 255, 0.9);
        }
        
        .post-header {
            display: flex;
            align-items: center;
            margin-bottom: 16px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #a8b3e6 0%, #9bb0e6 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            color: white;
            font-weight: bold;
            font-size: 14px;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
        }
        
        .post-meta {
            flex: 1;
        }
        
        .username {
            font-weight: bold;
            color: #000000;
            text-decoration: none;
            font-size: 15px;
            display: block;
            margin-bottom: 2px;
        }
        
        .username:hover {
            color: #000000;
            text-decoration: underline;
        }
        
        .post-date {
            color: #000000;
            font-size: 12px;
            opacity: 0.7;
        }
        
        .post-title {
            font-size: 1.3em;
            font-weight: bold;
            margin-bottom: 12px;
            color: #000000;
            line-height: 1.4;
        }
        
        .post-content {
            margin-bottom: 16px;
            font-size: 14px;
            line-height: 1.6;
            color: #374151;
        }
        
        .post-stats {
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 16px;
            padding: 8px 12px;
            background: rgba(0,0,0,0.02);
            border-radius: 8px;
            display: inline-block;
        }
        
        .post-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .action-btn {
            background: rgba(255, 255, 255, 0.8);
            color: #374151;
            padding: 8px 16px;
            text-decoration: none;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 500;
            border: 1px solid rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
        }
        
        .action-btn:hover {
            background: rgba(255, 255, 255, 1);
        }
        
        .action-btn.saved {
            background: linear-gradient(135deg, #5B7CDB, #7B68B8);
            color: white;
            border-color: transparent;
        }
        
        /* Replies */
        .replies-section {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid rgba(0,0,0,0.05);
        }
        
        .reply {
            background: rgba(91, 124, 219, 0.05);
            padding: 16px;
            margin-bottom: 12px;
            border-radius: 12px;
            border-left: 3px solid #5B7CDB;
        }
        
        .reply-header {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
        }
        
        .reply-avatar {
            width: 28px;
            height: 28px;
            background: linear-gradient(135deg, #5B7CDB, #7B68B8);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 8px;
            color: white;
            font-weight: 600;
            font-size: 11px;
        }
        
        .reply-username {
            font-weight: 600;
            color: #5B7CDB;
            text-decoration: none;
            font-size: 13px;
            margin-right: 8px;
        }
        
        .reply-username:hover {
            text-decoration: underline;
        }
        
        .reply-date {
            color: #6b7280;
            font-size: 11px;
        }
        
        .reply-content {
            font-size: 13px;
            line-height: 1.5;
            color: #374151;
        }
        
        .reply-form {
            margin-top: 16px;
            padding: 20px;
            background: rgba(91, 124, 219, 0.03);
            border-radius: 12px;
            border: 1px dashed rgba(91, 124, 219, 0.2);
        }
        
        .reply-form textarea {
            min-height: 80px;
            margin-bottom: 12px;
        }
        
        .no-posts {
            text-align: center;
            padding: 60px 20px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            color: #6b7280;
        }
        
        .no-posts h3 {
            font-size: 1.4em;
            margin-bottom: 8px;
            color: #374151;
        }
        
        @media (max-width: 600px) {
            body { 
                padding: 15px; 
            }
            
            .header {
                padding: 30px 20px;
            }
            
            .header h1 {
                font-size: 2.2em;
            }
            
            .form-section {
                padding: 24px 20px;
            }
            
            .post {
                padding: 20px;
            }
            
            .post-actions { 
                flex-direction: column; 
            }
            
            .action-btn {
                text-align: center;
                justify-content: center;
            }
        }
        

    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>💬 Discussion Forum</h1>
            <p>Share ideas, ask questions, and connect with the BRAC community</p>
        </div>
        
        <?php echo $message; ?>
        
        <!-- Create new post form -->
        <div class="form-section">
            <h3 class="form-title">✨ Create New Post</h3>
            <form method="POST">
                <div class="form-group">
                    <label for="title">📝 Post Title</label>
                    <input type="text" id="title" name="title" required placeholder="What would you like to discuss?">
                </div>
                
                <div class="form-group">
                    <label for="content">💭 Your Thoughts</label>
                    <textarea id="content" name="content" required placeholder="Share your thoughts, questions, or ideas with the community..."></textarea>
                </div>
                
                <button type="submit" name="create_post" class="btn">🚀 Share Post</button>
            </form>
        </div>
        
        <!-- Display all posts -->
        <div class="posts-section">
            <?php 
            if ($posts_result->num_rows > 0) {
                while($post = $posts_result->fetch_assoc()) { 
                    $user_initial = strtoupper(substr($post['name'], 0, 1));
            ?>
                <div class="post">
                    <div class="post-header">
                        <div class="user-avatar"><?php echo $user_initial; ?></div>
                        <div class="post-meta">
                            <a class="username" href="profile.php?id=<?php echo $post['user_id']; ?>">
                                <?php echo htmlspecialchars($post['name']); ?>
                            </a>
                            <div class="post-date">
                                <?php echo date('M j, Y \a\t g:i A', strtotime($post['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="post-title">
                        <?php echo htmlspecialchars($post['title']); ?>
                    </div>
                    
                    <div class="post-content">
                        <?php echo nl2br(htmlspecialchars($post['content'])); ?>
                    </div>
                    
                    <div class="post-stats">
                        👀 <?php echo $post['views']; ?> views • 💬 <?php echo $post['reply_count']; ?> replies
                    </div>
                    
                    <div class="post-actions">
                        <a href="forum.php?action=save&post_id=<?php echo $post['id']; ?>" 
                           class="action-btn <?php echo $post['is_saved'] ? 'saved' : ''; ?>">
                            <?php echo $post['is_saved'] ? '⭐ Saved' : '🔖 Save'; ?>
                        </a>
                        
                        <?php if ($show_replies_for == $post['id']) { ?>
                            <a href="forum.php" class="action-btn">🔼 Hide Replies</a>
                        <?php } else { ?>
                            <a href="forum.php?show_replies=<?php echo $post['id']; ?>" class="action-btn">
                                💬 Show Replies (<?php echo $post['reply_count']; ?>)
                            </a>
                        <?php } ?>
                        
                        <?php if ($post['user_id'] == $current_user) { ?>
                            <a href="forum.php?action=delete&post_id=<?php echo $post['id']; ?>" 
                               class="action-btn"
                               onclick="return confirm('Are you sure you want to delete this post?')">
                                🗑️ Delete
                            </a>
                        <?php } ?>
                    </div>
                    
                    <!-- Replies section - only show if this post is selected -->
                    <?php if ($show_replies_for == $post['id']) { ?>
                        <div class="replies-section">
                            <?php
                            // Get replies for this post
                            $replies_sql = "SELECT forum_replies.*, users.name 
                                           FROM forum_replies 
                                           JOIN users ON forum_replies.user_id = users.id 
                                           WHERE forum_replies.post_id = ? 
                                           ORDER BY forum_replies.created_at ASC";
                            $replies_stmt = $conn->prepare($replies_sql);
                            $replies_stmt->bind_param("i", $post['id']);
                            $replies_stmt->execute();
                            $replies_result = $replies_stmt->get_result();
                            
                            if ($replies_result->num_rows > 0) {
                                while($reply = $replies_result->fetch_assoc()) {
                                    $reply_initial = strtoupper(substr($reply['name'], 0, 1));
                            ?>
                                <div class="reply">
                                    <div class="reply-header">
                                        <div class="reply-avatar"><?php echo $reply_initial; ?></div>
                                        <a class="reply-username" href="profile.php?id=<?php echo $reply['user_id']; ?>">
                                            <?php echo htmlspecialchars($reply['name']); ?>
                                        </a>
                                        <span class="reply-date">
                                            <?php echo date('M j, Y \a\t g:i A', strtotime($reply['created_at'])); ?>
                                        </span>
                                    </div>
                                    <div class="reply-content">
                                        <?php echo nl2br(htmlspecialchars($reply['content'])); ?>
                                    </div>
                                </div>
                            <?php 
                                }
                            } else {
                                echo "<p style='color: #9ca3af; font-style: italic; padding: 20px; text-align: center; font-size: 14px;'>💭 No replies yet. Be the first to respond!</p>";
                            }
                            $replies_stmt->close();
                            ?>
                            
                            <!-- Reply form -->
                            <div class="reply-form">
                                <form method="POST">
                                    <input type="hidden" name="post_id" value="<?php echo $post['id']; ?>">
                                    <div class="form-group">
                                        <textarea name="reply_content" 
                                                 placeholder="💬 Share your thoughts on this post..." required></textarea>
                                    </div>
                                    <button type="submit" name="reply_post" class="btn">📝 Post Reply</button>
                                </form>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            <?php 
                }
            } else {
            ?>
                <div class="no-posts">
                    <h3>🌟 Welcome to the Forum!</h3>
                    <p>No discussions yet. Start the conversation by creating the first post!</p>
                </div>
            <?php } ?>
        </div>
    </div>
</body>
</html>

<?php
$conn->close();
?>