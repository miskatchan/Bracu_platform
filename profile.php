<?php
// Start a PHP session to store user login information
session_start();

// Database connection settings
$servername = "localhost";  // Usually localhost for local development
$username = "root";         // Default MySQL username
$password = "";             // Default MySQL password (empty for XAMPP/WAMP)
$dbname = "bracu_platform"; // Your database name

// Initialize variables
$user = null;               // Will store user information
$error = null;              // Will store any error messages
$is_own_profile = false;    // Check if user is viewing their own profile

try {
    // Create database connection using PDO (PHP Data Objects)
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    // Set error mode to throw exceptions for better error handling
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // For testing: automatically log in user with ID 1 if no one is logged in
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['user_id'] = 1; // You can change this number for testing different users
    }
    
    // Determine which user profile to show
    if (isset($_GET['id']) && !empty($_GET['id'])) {
        // If there's an 'id' in the URL, show that user's profile
        $user_id = intval($_GET['id']); // Convert to integer for security
        $is_own_profile = ($user_id == $_SESSION['user_id']); // Check if it's their own profile
    } else {
        // If no ID in URL, show the logged-in user's own profile
        $user_id = $_SESSION['user_id'];
        $is_own_profile = true;
    }
    
    // Get user information from database
    $stmt = $pdo->prepare("SELECT id, name, email, role, created_at FROM users WHERE id = :id");
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC); // Get user data as associative array
    
    // Check if user was found
    if (!$user) {
        $error = "User not found";
    }
    
    // Determine user's department based on email or role
    $department = 'CS'; // Default department
    if ($user && (strpos($user['email'], 'cse') !== false || $user['role'] === 'alumni')) {
        $department = 'CSE';
    }
    
} catch(PDOException $e) {
    // If database connection fails, show error message
    $error = "Database connection failed: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $user ? htmlspecialchars($user['name']) . ' - Profile' : 'Profile'; ?> | BRAC University Platform</title>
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
            position: relative;
            color: #000000;
        }
        
        /* Navbar */
        .navbar {
            background: rgba(240, 248, 255, 0.9);
            backdrop-filter: blur(10px);
            color: #000000;
            padding: 20px 30px;
            box-shadow: 0 4px 20px rgba(106, 106, 144, 0.2);
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 2px solid #c4c9e8;
        }
        
        .navbar-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar .brand {
            font-size: 1.5em;
            font-weight: bold;
            color: #000000;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .nav-links a {
            color: #000000;
            margin-left: 10px;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 20px;
            background: rgba(212, 215, 240, 0.3);
            border: 1px solid rgba(212, 215, 240, 0.5);
        }
        
        .nav-links a:hover {
            background: rgba(212, 215, 240, 0.5);
            text-decoration: none;
        }
        
        /* Container */
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        /* Header section */
        .header {
            text-align: center;
            margin-bottom: 40px;
            color: #000000;
        }
        
        .header h1 {
            font-size: 2.8em;
            font-weight: 800;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .subtitle {
            font-size: 1.2em;
            opacity: 0.8;
            font-weight: 300;
        }
        
        /* Profile card */
        .profile-card {
            background: rgba(255, 255, 255, 0.9);
            padding: 50px 40px;
            border-radius: 25px;
            box-shadow: 0 8px 32px rgba(106, 106, 144, 0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            text-align: center;
            margin-bottom: 30px;
            position: relative;
            overflow: hidden;
        }
        
        .profile-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, #e6e6fa, #6394b6, #f0f8ff);
        }
        
        /* Avatar styling */
        .avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #a8b3e6 0%, #9bb0e6 100%);
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 42px;
            font-weight: 700;
            margin-bottom: 25px;
            box-shadow: 0 8px 24px rgba(168, 179, 230, 0.4);
            border: 4px solid rgba(255, 255, 255, 0.8);
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
        }
        
        /* User name */
        .user-name {
            font-size: 2.2em;
            font-weight: 700;
            margin-bottom: 8px;
            color: #000000;
        }
        
        /* User role */
        .user-role {
            background: linear-gradient(45deg, #a8b3e6, #9bb0e6);
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 30px;
            box-shadow: 0 4px 16px rgba(168, 179, 230, 0.4);
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
        }
        
        /* Information section */
        .info-section {
            margin-bottom: 30px;
        }
        
        .info-grid {
            display: grid;
            gap: 20px;
        }
        
        .info-item {
            background: rgba(255, 255, 255, 0.8);
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 16px rgba(106, 106, 144, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 2px solid #e8eaf5;
        }
        
        .info-label {
            font-weight: 600;
            color: #000000;
            font-size: 1em;
        }
        
        .info-value {
            color: #000000;
            font-size: 1em;
            font-weight: 500;
        }
        
        /* Back button */
        .back-button {
            display: inline-block;
            color: white;
            text-decoration: none;
            background: linear-gradient(135deg, #a8b3e6 0%, #9bb0e6 100%);
            padding: 12px 25px;
            border-radius: 25px;
            font-weight: 600;
            box-shadow: 0 6px 20px rgba(168, 179, 230, 0.4);
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
        }
        
        .back-button:hover {
            background: linear-gradient(135deg, #9bb0e6 0%, #a8b3e6 100%);
            text-decoration: none;
        }
        
        /* Error section */
        .error-section {
            text-align: center;
            padding: 60px 40px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 25px;
            box-shadow: 0 8px 32px rgba(106, 106, 144, 0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .error-section p {
            color: #c98a8a;
            font-size: 1.2em;
            font-weight: 600;
        }
        
        /* Organic shapes */
        .profile-card {
            border-radius: 25px 15px 25px 15px;
        }
        
        .info-item:nth-child(even) {
            border-radius: 25px 10px 25px 10px;
        }
        
        .info-item:nth-child(odd) {
            border-radius: 10px 25px 10px 25px;
        }
        
        /* Responsive design */
        @media (max-width: 768px) {
            .container { 
                padding: 20px 15px; 
            }
            .profile-card { 
                padding: 40px 25px; 
            }
            .header h1 { 
                font-size: 2.2em; 
            }
            .subtitle { 
                font-size: 1em; 
            }
            .nav-links a { 
                font-size: 0.9em;
                padding: 6px 12px;
                margin-left: 10px;
            }
        }
        
        @media (max-width: 480px) {
            .avatar { 
                width: 100px; 
                height: 100px; 
                font-size: 36px; 
            }
            .user-name { 
                font-size: 1.8em; 
            }
            .header h1 { 
                font-size: 1.8em; 
            }
            .profile-card { 
                padding: 30px 20px; 
            }
            .nav-links a { 
                font-size: 0.8em;
                padding: 5px 10px;
                margin-left: 8px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation bar -->
    <div class="navbar">
        <div class="navbar-content">
            <div class="brand">BRAC University Platform</div>
            <div class="nav-links">
                <a href="index.php">Home</a>
                <a href="study_materials.php">Study Materials</a>
                <a href="tutor_posts.php">Tutors</a>
                <a href="<?php echo ($user['role'] === 'student') ? 'student_jobs.php' : 'alumni_jobs.php'; ?>">Jobs</a>
                <a href="forum.php">Forum</a>
                <a href="collaboration.php">Groups</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Page header -->
        <div class="header">
            <h1>BRAC University Platform</h1>
            <p class="subtitle">Here you can find all the necessary things that will help you to smooth your journey</p>
        </div>

        <?php if ($error): ?>
            <!-- Show error message if something went wrong -->
            <div class="error-section">
                <p><?php echo htmlspecialchars($error); ?></p>
                <a href="index.php" class="back-button">Back to Dashboard</a>
            </div>
        <?php elseif ($user): ?>
            <?php
            // Generate initials for avatar
            // Take first letter of first name
            $initials = strtoupper(substr($user['name'], 0, 1));
            // If there's a space in the name, take first letter of first and last name
            if (strpos($user['name'], ' ') !== false) {
                $name_parts = explode(' ', $user['name']);
                $initials = strtoupper(substr($name_parts[0], 0, 1) . substr(end($name_parts), 0, 1));
            }
            ?>
            
            <!-- Main profile card -->
            <div class="profile-card">
                <div class="avatar"><?php echo $initials; ?></div>
                <div class="user-name">
                    <?php echo htmlspecialchars($user['name']); ?>
                </div>
                <div class="user-role"><?php echo htmlspecialchars($user['role']); ?></div>
            </div>

            <!-- User information section -->
            <div class="info-section">
                <div class="info-grid">
                    <!-- Email information -->
                    <div class="info-item">
                        <span class="info-label">Email</span>
                        <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
                    </div>
                    <!-- Department information -->
                    <div class="info-item">
                        <span class="info-label">Department</span>
                        <span class="info-value"><?php echo $department; ?></span>
                    </div>
                    <!-- Join date (if available) -->
                    <?php if (isset($user['created_at'])): ?>
                    <div class="info-item">
                        <span class="info-label">Joined</span>
                        <span class="info-value"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Back to dashboard -->
            <div style="text-align: center;">
                <a href="index.php" class="back-button">Back to Dashboard</a>
            </div>
            
        <?php else: ?>
            <!-- Show this if user data couldn't be loaded -->
            <div class="error-section">
                <p>Unable to load profile</p>
                <a href="index.php" class="back-button">Back to Dashboard</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>