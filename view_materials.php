<?php
session_start();
require 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$search = $_GET['search'] ?? '';

if ($search) {
    $stmt = $conn->prepare("SELECT * FROM study_materials WHERE course_code LIKE ? OR title LIKE ? ORDER BY course_code, created_at DESC");
    $like = "%$search%";
    $stmt->bind_param("ss", $like, $like);
} else {
    $stmt = $conn->prepare("SELECT * FROM study_materials ORDER BY course_code, created_at DESC");
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Study Materials - View All | BRAC University Platform</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
        
        .header-section {
            background: rgba(248, 248, 255, 0.9);
            padding: 30px 0;
            text-align: center;
            border-bottom: 3px solid rgba(75, 85, 135, 0.1);
        }
        
        .header-section h1 {
            font-size: 2.5em;
            color: #4B5587;
            margin-bottom: 10px;
            font-weight: normal;
        }
        
        .header-section .subtitle {
            font-size: 1.1em;
            color: #6A7B8A;
            font-style: italic;
        }
        
        .main-content {
            display: flex;
            max-width: 1400px;
            margin: 0 auto;
            gap: 30px;
            padding: 40px 20px;
        }
        
        .sidebar {
            width: 280px;
            background: rgba(248, 248, 255, 0.9);
            border-radius: 15px;
            padding: 30px;
            height: fit-content;
            border: 2px solid rgba(75, 85, 135, 0.1);
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        }
        
        .sidebar h3 {
            color: #4B5587;
            margin-bottom: 25px;
            font-size: 1.3em;
            text-align: center;
            border-bottom: 2px solid rgba(75, 85, 135, 0.1);
            padding-bottom: 15px;
            font-weight: normal;
        }
        
        .nav-menu {
            list-style: none;
        }
        
        .nav-menu li {
            margin-bottom: 15px;
        }
        
        .nav-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #6A7B8A;
            text-decoration: none;
            padding: 12px 15px;
            border-radius: 8px;
            font-size: 0.95em;
        }
        
        .nav-menu a:hover {
            background: rgba(75, 85, 135, 0.1);
            color: #4B5587;
        }
        
        .nav-menu i {
            width: 20px;
            text-align: center;
            color: #4B5587;
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            color: #F8F8FF;
            background: linear-gradient(to bottom, #6A7B8A, #4B5587);
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: normal;
            font-size: 0.9em;
            margin-bottom: 20px;
        }
        
        .back-link:hover {
            background: linear-gradient(to bottom, #4B5587, #2F4F4F);
        }
        
        .main-panel {
            flex: 1;
        }
        
        .search-section {
            background: rgba(248, 248, 255, 0.9);
            border: 2px solid rgba(75, 85, 135, 0.1);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
        }
        
        .search-section h2 {
            color: #4B5587;
            margin-bottom: 20px;
            font-size: 1.4em;
            font-weight: normal;
            text-align: center;
        }
        
        .search-form {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .search-form input[type="text"] {
            flex: 1;
            min-width: 300px;
            padding: 12px 16px;
            font-size: 14px;
            border: 2px solid #B0C4DE;
            border-radius: 8px;
            background: #F8F8FF;
            font-family: 'Georgia', serif;
        }
        
        .search-form input[type="text"]:focus {
            outline: none;
            border-color: #4B5587;
            background: #FFFFFF;
        }
        
        .search-form input[type="submit"] {
            background: linear-gradient(to bottom, #6A7B8A, #4B5587);
            color: #F8F8FF;
            border: none;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: normal;
            cursor: pointer;
            font-family: 'Georgia', serif;
        }
        
        .search-form input[type="submit"]:hover {
            background: linear-gradient(to bottom, #4B5587, #2F4F4F);
        }
        
        .clear-link {
            color: #8B4A6B;
            text-decoration: none;
            font-weight: normal;
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid rgba(139, 74, 107, 0.3);
        }
        
        .clear-link:hover {
            background: rgba(139, 74, 107, 0.1);
        }
        
        .materials-section {
            background: rgba(248, 248, 255, 0.9);
            border: 2px solid rgba(75, 85, 135, 0.1);
            border-radius: 15px;
            padding: 0;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        
        .section-header {
            background: rgba(176, 196, 222, 0.3);
            padding: 20px 30px;
            border-bottom: 1px solid rgba(75, 85, 135, 0.1);
        }
        
        .section-header h2 {
            color: #4B5587;
            font-size: 1.5em;
            font-weight: normal;
            text-align: center;
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse;
        }
        
        th, td { 
            padding: 16px 20px; 
            text-align: left; 
            border-bottom: 1px solid rgba(75, 85, 135, 0.1); 
        }
        
        th { 
            background: rgba(176, 196, 222, 0.2);
            font-weight: normal;
            color: #2F4F4F;
            font-size: 0.9em;
            font-family: 'Georgia', serif;
        }
        
        td {
            color: #6A7B8A;
            font-family: 'Georgia', serif;
        }
        
        tbody tr:hover {
            background: rgba(240, 248, 255, 0.8);
        }
        
        tbody tr:last-child td {
            border-bottom: none;
        }
        
        .course-code {
            font-weight: bold;
            color: #4B5587;
        }
        
        .download-link {
            display: inline-flex;
            align-items: center;
            text-decoration: none;
            color: #F8F8FF;
            background: linear-gradient(to bottom, #6A7B8A, #4B5587);
            padding: 8px 16px;
            border-radius: 8px;
            font-weight: normal;
            font-size: 0.85em;
            font-family: 'Georgia', serif;
        }
        
        .download-link:hover {
            background: linear-gradient(to bottom, #4B5587, #2F4F4F);
        }
        
        .no-results {
            text-align: center;
            color: #6A7B8A;
            font-style: italic;
            padding: 60px 20px;
        }
        
        .no-results h3 {
            color: #4B5587;
            font-size: 1.5em;
            margin-bottom: 15px;
            font-weight: normal;
        }
        
        .no-results p {
            margin-bottom: 10px;
            line-height: 1.6;
        }
        
        .no-results a {
            color: #4B5587;
            text-decoration: none;
            border-bottom: 1px dotted #4B5587;
        }
        
        .no-results a:hover {
            color: #2F4F4F;
        }
        
        .logout-section {
            margin-top: 30px;
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid rgba(75, 85, 135, 0.1);
        }
        
        .logout-btn {
            color: #8B4A6B;
            text-decoration: none;
            font-size: 0.9em;
            padding: 8px 16px;
            border: 1px solid rgba(139, 74, 107, 0.3);
            border-radius: 20px;
        }
        
        .logout-btn:hover {
            background: rgba(139, 74, 107, 0.1);
        }
        
        @media (max-width: 1024px) {
            .main-content {
                flex-direction: column;
            }
            
            .sidebar {
                width: 100%;
                order: 2;
            }
        }
        
        @media (max-width: 768px) {
            .main-content { 
                padding: 20px 15px; 
                gap: 20px;
            }
            .header-section {
                padding: 20px 15px;
            }
            .header-section h1 { 
                font-size: 2em; 
            }
            .search-form {
                flex-direction: column;
                align-items: stretch;
            }
            .search-form input[type="text"] {
                min-width: auto;
            }
            table {
                font-size: 0.9em;
            }
            th, td {
                padding: 12px 8px;
            }
        }
        
        @media (max-width: 480px) {
            .header-section h1 { font-size: 1.8em; }
            table {
                font-size: 0.8em;
            }
            th, td {
                padding: 8px 6px;
            }
        }
    </style>
</head>
<body>
    <div class="header-section">
        <h1>Study Materials Library</h1>
        <p class="subtitle">A peaceful place to discover and share knowledge</p>
    </div>

    <div class="main-content">
        <aside class="sidebar">
            <h3><i class="fas fa-compass"></i> Navigation</h3>
            <ul class="nav-menu">
                <li><a href="index.php"><i class="fas fa-home"></i> Dashboard</a></li>
                <li><a href="study_materials.php"><i class="fas fa-upload"></i> Upload Materials</a></li>
                <li><a href="tutor_posts.php"><i class="fas fa-chalkboard-teacher"></i> Tutoring</a></li>
                <li><a href="<?php echo ($_SESSION['user_role'] === 'student') ? 'student_jobs.php' : 'alumni_jobs.php'; ?>"><i class="fas fa-briefcase"></i> Career Center</a></li>
                <li><a href="forum.php"><i class="fas fa-comments"></i> Discussion Forum</a></li>
                <li><a href="collaboration.php"><i class="fas fa-users"></i> Study Groups</a></li>
                <li><a href="profile.php"><i class="fas fa-user-circle"></i> Profile</a></li>
            </ul>
            
            <div class="logout-section">
                <a href="logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Sign Out
                </a>
            </div>
        </aside>
        
        <main class="main-panel">
            <a href="study_materials.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Back to Upload Materials
            </a>
            
            <div class="search-section">
                <h2>Search Materials</h2>
                <form method="get" class="search-form">
                    <input type="text" name="search" placeholder="Search by course code or title..." value="<?php echo htmlspecialchars($search); ?>">
                    <input type="submit" value="Search">
                    <?php if ($search): ?>
                        <a href="view_materials.php" class="clear-link">Clear Search</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <?php if ($result->num_rows > 0): ?>
                <div class="materials-section">
                    <div class="section-header">
                        <h2>Available Study Materials</h2>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Course Code</th>
                                <th>Title</th>
                                <th>Description</th>
                                <th>Tags</th>
                                <th>Upload Date</th>
                                <th>Download</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td class="course-code"><?php echo htmlspecialchars($row['course_code']); ?></td>
                                <td><?php echo htmlspecialchars($row['title']); ?></td>
                                <td><?php echo htmlspecialchars($row['description'] ?? 'No description'); ?></td>
                                <td><?php echo htmlspecialchars($row['tags'] ?? 'No tags'); ?></td>
                                <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                <td>
                                    <a href="download.php?file=<?php echo urlencode(basename($row['file_path'])); ?>&id=<?php echo $row['id']; ?>" 
                                       class="download-link" 
                                       target="_blank" 
                                       title="Download <?php echo htmlspecialchars($row['title']); ?>">
                                       <i class="fas fa-download"></i> Download
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="materials-section">
                    <div class="no-results">
                        <h3>No Materials Found</h3>
                        <?php if ($search): ?>
                            <p>No materials found matching "<strong><?php echo htmlspecialchars($search); ?></strong>"</p>
                            <p><a href="view_materials.php">View all materials</a> or try a different search term.</p>
                        <?php else: ?>
                            <p>No study materials available yet.</p>
                            <p><a href="study_materials.php">Upload the first material</a> to get started.</p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>

</body>
</html>