<?php
session_start();
require 'db_connect.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_role = $_SESSION['user_role'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>BRAC University Platform - Dashboard</title>
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        body { 
            font-family: 'Georgia', serif;
            background: linear-gradient(135deg, #e6e6fa 0%, #6394b6 50%, #f0f8ff 100%);
            min-height: 100vh;
            color: #2F4F4F;
        }
        
        .navbar { 
            background: rgba(248, 248, 255, 0.95);
            border-bottom: 1px solid rgba(75, 85, 135, 0.2);
            padding: 15px 30px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .navbar .brand {
            font-size: 1.4em;
            font-weight: normal;
            color: #4B5587;
            font-family: 'Georgia', serif;
        }
        
        .navbar .nav-links {
            display: flex;
            gap: 5px;
        }
        
        .navbar a { 
            color: #6A7B8A; 
            text-decoration: none; 
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: normal;
            font-size: 0.9em;
            font-family: 'Georgia', serif;
        }
        
        .navbar a:hover { 
            background: rgba(75, 85, 135, 0.1);
            color: #4B5587;
        }
        
        .container { 
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px; 
        }
        
        .hero-section { 
            background: rgba(248, 248, 255, 0.95);
            border-radius: 15px;
            padding: 60px 40px;
            text-align: center;
            margin-bottom: 40px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            border: 2px solid rgba(75, 85, 135, 0.1);
        }
        
        .hero-section h1 {
            font-size: 2.5em;
            font-weight: normal;
            color: #2F4F4F;
            margin-bottom: 16px;
            font-family: 'Georgia', serif;
        }
        
        .hero-section .subtitle {
            font-size: 1.1em;
            color: #6A7B8A;
            font-weight: normal;
            margin-bottom: 30px;
            font-style: italic;
        }
        
        .welcome-badge {
            display: inline-flex;
            align-items: center;
            background: linear-gradient(to bottom, #6A7B8A, #4B5587);
            color: #F8F8FF;
            padding: 12px 24px;
            border-radius: 15px;
            font-weight: normal;
            font-family: 'Georgia', serif;
        }
        
        .features-grid { 
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            margin-top: 40px;
        }
        
        .feature-card { 
            background: rgba(248, 248, 255, 0.95);
            border: 2px solid rgba(75, 85, 135, 0.1);
            padding: 32px 24px;
            border-radius: 15px; 
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        }
        
        .feature-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(to bottom, #6A7B8A, #4B5587);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            color: #F8F8FF;
            font-size: 1.5em;
        }
        
        .feature-card h3 {
            color: #2F4F4F;
            margin-bottom: 12px;
            font-size: 1.3em;
            font-weight: normal;
            font-family: 'Georgia', serif;
        }
        
        .feature-card p {
            color: #6A7B8A;
            margin-bottom: 24px;
            line-height: 1.6;
            font-size: 0.95em;
        }
        
        .feature-card a { 
            display: inline-flex;
            align-items: center;
            text-decoration: none; 
            color: #F8F8FF;
            background: linear-gradient(to bottom, #6A7B8A, #4B5587);
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: normal;
            font-size: 0.9em;
            font-family: 'Georgia', serif;
        }
        
        .feature-card a:hover {
            background: linear-gradient(to bottom, #4B5587, #2F4F4F);
        }
        
        .recent-activity {
            background: rgba(248, 248, 255, 0.95);
            border: 2px solid rgba(75, 85, 135, 0.1);
            border-radius: 15px;
            padding: 30px;
            margin-top: 40px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        }
        
        .recent-activity h3 {
            color: #2F4F4F;
            margin-bottom: 20px;
            font-size: 1.4em;
            font-weight: normal;
            font-family: 'Georgia', serif;
        }
        
        .activity-item {
            padding: 12px 0;
            border-bottom: 1px solid rgba(75, 85, 135, 0.1);
            color: #6A7B8A;
            font-size: 0.9em;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        @media (max-width: 768px) {
            .container { padding: 20px 15px; }
            .hero-section { 
                padding: 40px 20px; 
                margin-bottom: 30px;
            }
            .hero-section h1 { font-size: 2em; }
            .hero-section .subtitle { font-size: 1em; }
            .navbar { 
                padding: 15px 20px; 
                flex-direction: column; 
                gap: 15px; 
            }
            .navbar .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }
            .features-grid { 
                grid-template-columns: 1fr; 
                gap: 20px;
            }
        }
        
        @media (max-width: 480px) {
            .hero-section h1 { font-size: 1.8em; }
            .hero-section .subtitle { font-size: 0.9em; }
            .feature-card { padding: 24px 20px; }
        }
    </style>
</head>
<body>

<div class="navbar">
    <div class="brand">BRAC University</div>
    <div class="nav-links">
        <a href="index.php">Home</a>
        <a href="study_materials.php">Materials</a>
        <?php if ($user_role !== 'alumni'): ?>
            <a href="tutor_posts.php">Tutors</a>
        <?php endif; ?>
        <a href="<?php echo ($user_role === 'student') ? 'student_jobs.php' : 'alumni_jobs.php'; ?>">Jobs</a>
        <a href="forum.php">Forum</a>
        <a href="collaboration.php">Groups</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="container">
    <div class="hero-section">
        <h1>Welcome to BRAC University</h1>
        <p class="subtitle">Your comprehensive platform for academic success and collaboration</p>
        <div class="welcome-badge">
            Hello, <?php echo htmlspecialchars($user_name); ?>! 👋
        </div>
    </div>

    <div class="features-grid">
        <div class="feature-card">
            <div class="feature-icon">📚</div>
            <h3>Study Materials</h3>
            <p>Access and share study resources, notes, and materials with your peers</p>
            <a href="study_materials.php">Browse Materials →</a>
        </div>
        
        <?php if ($user_role !== 'alumni'): ?>
        <div class="feature-card">
            <div class="feature-icon">👨‍🏫</div>
            <h3>Find Tutors</h3>
            <p>Connect with experienced tutors or offer your tutoring services</p>
            <a href="tutor_posts.php">Find Tutors →</a>
        </div>
        <?php endif; ?>
        
        <div class="feature-card">
            <div class="feature-icon">💼</div>
            <h3>Career Opportunities</h3>
            <p>Discover internships and job opportunities tailored for <?php echo $user_role === 'alumni' ? 'professionals' : 'students'; ?></p>
            <a href="<?php echo ($user_role === 'student') ? 'student_jobs.php' : 'alumni_jobs.php'; ?>">Explore Jobs →</a>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon">💬</div>
            <h3>Discussion Forum</h3>
            <p>Join discussions, ask questions, and share knowledge with the community</p>
            <a href="forum.php">Join Discussion →</a>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon">👥</div>
            <h3>Study Groups</h3>
            <p>Form study groups and collaborate on projects with fellow <?php echo $user_role === 'alumni' ? 'professionals' : 'students'; ?></p>
            <a href="collaboration.php">Create Group →</a>
        </div>
        
        <div class="feature-card">
            <div class="feature-icon">⚙️</div>
            <h3>Profile Settings</h3>
            <p>Manage your account information and customize your experience</p>
            <a href="profile.php">Edit Profile →</a>
        </div>
    </div>

    <div class="recent-activity">
        <h3>Quick Stats</h3>
        <div class="activity-item">🎯 Platform designed to enhance your <?php echo $user_role === 'alumni' ? 'professional' : 'academic'; ?> journey</div>
        <div class="activity-item">📖 Access study materials from various courses and departments</div>
        <?php if ($user_role !== 'alumni'): ?>
        <div class="activity-item">🤝 Connect with tutors and form study partnerships</div>
        <?php endif; ?>
        <div class="activity-item">🚀 Explore career opportunities and <?php echo $user_role === 'alumni' ? 'professional networking' : 'internship programs'; ?></div>
    </div>
</div>

</body>
</html>