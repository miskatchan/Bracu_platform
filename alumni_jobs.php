<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_role = $_SESSION['user_role'];
$msg = "";

// ---------------------------
// Alumni posts a job
// ---------------------------
if ($user_role === 'alumni' && isset($_POST['post_job'])) {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $company     = trim($_POST['company'] ?? '');
    $requirements= trim($_POST['requirements'] ?? '');
    $salary      = trim($_POST['salary'] ?? '');

    if (!empty($title) && !empty($description)) {
        $stmt = $conn->prepare("INSERT INTO job_posts (title, description, company, salary, posted_by, requirements) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssis", $title, $description, $company, $salary, $user_id, $requirements);
        if ($stmt->execute()) {
            $msg = "Job posted successfully!";
        } else {
            $msg = "Error posting job: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $msg = "Title and description are required.";
    }
}

// ---------------------------
// Student applies to job
// ---------------------------
if ($user_role === 'student' && isset($_POST['apply_job'])) {
    $job_id = $_POST['job_id'];

    $check = $conn->prepare("SELECT * FROM job_applications WHERE job_id = ? AND student_id = ?");
    $check->bind_param("ii", $job_id, $user_id);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $msg = "You have already applied for this job.";
    } else {
        $stmt = $conn->prepare("INSERT INTO job_applications (job_id, student_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $job_id, $user_id);
        if ($stmt->execute()) {
            $msg = "Applied successfully! Waiting for alumni approval to chat.";
        } else {
            $msg = "Error applying: " . $stmt->error;
        }
        $stmt->close();
    }
    $check->close();
}

// ---------------------------
// Alumni approves student chat
// ---------------------------
if ($user_role === 'alumni' && isset($_POST['approve_chat'])) {
    $application_id = $_POST['application_id'];
    $stmt = $conn->prepare("UPDATE job_applications SET approved_chat = 1 WHERE id = ? AND job_id IN (SELECT id FROM job_posts WHERE posted_by = ?)");
    $stmt->bind_param("ii", $application_id, $user_id);
    $stmt->execute();
    $stmt->close();
    $msg = "Student chat request approved!";
}

// ---------------------------
// Fetch jobs
// ---------------------------
$result = $conn->query("
    SELECT jp.*, u.name AS alumni_name 
    FROM job_posts jp 
    JOIN users u ON jp.posted_by = u.id 
    ORDER BY jp.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Career Portal - BRAC University</title>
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
            max-width: 900px;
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
            font-size: 2.2rem;
            font-weight: bold;
            color: #000000;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .header .welcome {
            font-size: 1.1em;
            color: #000000;
            margin-bottom: 20px;
            font-style: italic;
        }
        
        .user-badge {
            display: inline-flex;
            align-items: center;
            background: linear-gradient(135deg, #a8b3e6 0%, #9bb0e6 100%);
            color: white;
            padding: 15px 30px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9em;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
            box-shadow: 0 4px 12px rgba(168, 179, 230, 0.3);
        }
        
        .role-badge {
            background: rgba(255, 255, 255, 0.3);
            padding: 6px 15px;
            border-radius: 15px;
            margin-left: 8px;
            font-size: 0.8em;
            font-weight: bold;
        }
        
        /* Messages */
        .message {
            padding: 15px 20px;
            margin-bottom: 25px;
            border-radius: 15px;
            font-size: 14px;
            font-weight: bold;
            background: rgba(125, 181, 153, 0.2);
            color: #7db599;
            border: 2px solid #9dd6b8;
        }
        
        /* Job posting form */
        .form-section {
            margin-bottom: 30px;
            background: rgba(240, 248, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 25px;
            box-shadow: 0 8px 32px rgba(106, 106, 144, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #5B7CDB, #7B68B8);
        }
        
        .form-title {
            font-size: 1.5em;
            margin-bottom: 24px;
            font-weight: 700;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 20px;
        }
        
        input, textarea {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid rgba(0,0,0,0.1);
            border-radius: 12px;
            font-size: 14px;
            background: rgba(255, 255, 255, 0.8);
            font-family: inherit;
        }
        
        input:focus, textarea:focus {
            outline: none;
            border-color: #5B7CDB;
            background: rgba(255, 255, 255, 1);
            box-shadow: 0 0 0 4px rgba(91, 124, 219, 0.1);
        }
        
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .btn {
            background: linear-gradient(135deg, #5B7CDB, #7B68B8);
            color: white;
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(91, 124, 219, 0.3);
        }
        
        .btn:hover {
            box-shadow: 0 6px 20px rgba(91, 124, 219, 0.4);
        }
        
        .btn-small {
            padding: 8px 16px;
            font-size: 12px;
        }
        
        .btn-secondary {
            background: rgba(255, 255, 255, 0.9);
            color: #5B7CDB;
            border: 1px solid rgba(91, 124, 219, 0.3);
        }
        
        .btn-secondary:hover {
            background: rgba(255, 255, 255, 1);
            border-color: #5B7CDB;
        }
        
        /* Jobs section */
        .jobs-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(20px);
            padding: 20px 30px;
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.05);
        }
        
        .jobs-title {
            font-size: 1.8em;
            font-weight: 700;
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .job-count {
            background: linear-gradient(135deg, #5B7CDB, #7B68B8);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.7em;
            font-weight: 600;
        }
        
        /* Job cards */
        .job-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 30px;
            margin-bottom: 24px;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }
        
        .job-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #5B7CDB, #7B68B8);
            opacity: 0;
        }
        
        .job-card:hover {
            box-shadow: 0 16px 40px rgba(0,0,0,0.12);
        }
        
        .job-card:hover::before {
            opacity: 1;
        }
        
        .job-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
        }
        
        .job-title {
            font-size: 1.4em;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 8px;
            line-height: 1.3;
        }
        
        .job-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 16px;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
            background: rgba(91, 124, 219, 0.1);
            color: #5B7CDB;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 500;
        }
        
        .job-description {
            margin-bottom: 20px;
            font-size: 14px;
            line-height: 1.6;
            color: #374151;
        }
        
        .job-section {
            margin-bottom: 16px;
        }
        
        .section-title {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .section-content {
            background: rgba(91, 124, 219, 0.05);
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 14px;
            line-height: 1.5;
            border-left: 3px solid #5B7CDB;
        }
        
        /* Applications section */
        .applications {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 2px solid rgba(0,0,0,0.05);
        }
        
        .applications-title {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .application-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(91, 124, 219, 0.05);
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 12px;
            border-left: 3px solid #5B7CDB;
        }
        
        .applicant-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .applicant-avatar {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, #5B7CDB, #7B68B8);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 14px;
        }
        
        .applicant-name {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .status-badge {
            background: rgba(34, 197, 94, 0.1);
            color: #15803d;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 500;
        }
        
        .status-pending {
            background: rgba(245, 158, 11, 0.1);
            color: #d97706;
        }
        
        .chat-link {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
            padding: 8px 16px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.85em;
        }
        
        .chat-link:hover {
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }
        
        .no-jobs {
            text-align: center;
            padding: 60px 20px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            color: #6b7280;
        }
        
        .no-jobs h3 {
            font-size: 1.4em;
            margin-bottom: 8px;
            color: #374151;
        }
        
        @media (max-width: 768px) {
            body {
                padding: 15px;
            }
            
            .header {
                padding: 30px 20px;
            }
            
            .header h1 {
                font-size: 2em;
            }
            
            .form-section {
                padding: 24px 20px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .job-card {
                padding: 20px;
            }
            
            .job-header {
                flex-direction: column;
                gap: 12px;
            }
            
            .job-meta {
                flex-direction: column;
                gap: 8px;
            }
            
            .application-item {
                flex-direction: column;
                gap: 12px;
                text-align: center;
            }
            
            .jobs-header {
                flex-direction: column;
                gap: 16px;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>💼 Career Portal</h1>
            <p class="welcome">Connect students with opportunities and alumni with talent</p>
            <div class="user-badge">
                👋 <?php echo htmlspecialchars($user_name); ?>
                <span class="role-badge"><?php echo ucfirst($user_role); ?></span>
            </div>
        </div>

        <?php if (!empty($msg)): ?>
            <div class="message">
                ✅ <?php echo htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>

        <?php if ($user_role === 'alumni'): ?>
        <div class="form-section">
            <h3 class="form-title">
                🚀 Post New Opportunity
            </h3>
            <form method="POST">
                <div class="form-row">
                    <input type="text" name="title" placeholder="💡 Job Title" required>
                    <input type="text" name="company" placeholder="🏢 Company Name">
                </div>
                
                <div class="form-group">
                    <textarea name="description" placeholder="📝 Job Description - Tell us about the role, responsibilities, and what makes this opportunity exciting..." required></textarea>
                </div>
                
                <div class="form-group">
                    <textarea name="requirements" placeholder="🎯 Requirements - Skills, qualifications, experience needed..."></textarea>
                </div>
                
                <div class="form-group">
                    <input type="text" name="salary" placeholder="💰 Salary Range (optional)">
                </div>
                
                <button type="submit" name="post_job" class="btn">
                    📤 Publish Job
                </button>
            </form>
        </div>
        <?php endif; ?>

        <div class="jobs-header">
            <h3 class="jobs-title">
                🌟 Available Opportunities
                <span class="job-count"><?php echo $result->num_rows; ?></span>
            </h3>
        </div>

        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
            <div class="job-card">
                <div class="job-header">
                    <div>
                        <div class="job-title"><?php echo htmlspecialchars($row['title']); ?></div>
                        <div class="job-meta">
                            <?php if (!empty($row['company'])): ?>
                                <span class="meta-item">🏢 <?php echo htmlspecialchars($row['company']); ?></span>
                            <?php endif; ?>
                            <span class="meta-item">👨‍🎓 <?php echo htmlspecialchars($row['alumni_name']); ?></span>
                            <?php if (!empty($row['salary'])): ?>
                                <span class="meta-item">💰 <?php echo htmlspecialchars($row['salary']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="job-description">
                    <?php echo nl2br(htmlspecialchars($row['description'])); ?>
                </div>

                <?php if (!empty($row['requirements'])): ?>
                    <div class="job-section">
                        <div class="section-title">🎯 Requirements</div>
                        <div class="section-content">
                            <?php echo nl2br(htmlspecialchars($row['requirements'])); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Student view -->
                <?php if ($user_role === 'student'): ?>
                    <?php
                    $app_check = $conn->prepare("SELECT * FROM job_applications WHERE job_id = ? AND student_id = ?");
                    $app_check->bind_param("ii", $row['id'], $user_id);
                    $app_check->execute();
                    $res = $app_check->get_result();
                    $applied = $res->fetch_assoc();
                    $app_check->close();
                    ?>
                    
                    <div style="margin-top: 20px; padding-top: 20px; border-top: 2px solid rgba(0,0,0,0.05);">
                        <?php if ($applied): ?>
                            <?php if ($applied['approved_chat']): ?>
                                <div class="application-item">
                                    <span class="status-badge">✅ Application Approved</span>
                                    <a href="chat.php?job_id=<?php echo $row['id']; ?>&alumni_id=<?php echo $row['posted_by']; ?>&student_id=<?php echo $user_id; ?>" class="chat-link">
                                        💬 Start Chat
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="application-item">
                                    <span class="status-badge status-pending">⏳ Waiting for Approval</span>
                                    <span style="color: #6b7280; font-size: 0.85em;">Your application has been submitted</span>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="job_id" value="<?php echo $row['id']; ?>">
                                <button type="submit" name="apply_job" class="btn">
                                    🎯 Apply Now
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Alumni view -->
                <?php if ($user_role === 'alumni'): ?>
                    <?php
                    $apps = $conn->query("SELECT ja.*, u.name AS student_name FROM job_applications ja 
                                          JOIN users u ON ja.student_id = u.id 
                                          WHERE ja.job_id = ".$row['id']);
                    if ($apps->num_rows > 0):
                    ?>
                        <div class="applications">
                            <div class="applications-title">
                                👥 Applications <span style="color: #6b7280;">( <?php echo $apps->num_rows; ?> )</span>
                            </div>
                            
                            <?php while ($a = $apps->fetch_assoc()): 
                                $student_initial = strtoupper(substr($a['student_name'], 0, 1));
                            ?>
                                <div class="application-item">
                                    <div class="applicant-info">
                                        <div class="applicant-avatar"><?php echo $student_initial; ?></div>
                                        <span class="applicant-name"><a href="profile.php?id=<?php echo $a['student_id']; ?>" style="color: #000000; text-decoration: none; font-weight: bold;"><?php echo htmlspecialchars($a['student_name']); ?></a></span>
                                    </div>
                                    
                                    <div style="display: flex; gap: 12px; align-items: center;">
                                        <?php if ($a['approved_chat']): ?>
                                            <span class="status-badge">✅ Approved</span>
                                            <a href="chat.php?job_id=<?php echo $row['id']; ?>&alumni_id=<?php echo $user_id; ?>&student_id=<?php echo $a['student_id']; ?>" class="chat-link">
                                                💬 Chat
                                            </a>
                                        <?php else: ?>
                                            <form method="POST" style="display: flex; gap: 8px; align-items: center;">
                                                <input type="hidden" name="application_id" value="<?php echo $a['id']; ?>">
                                                <input type="hidden" name="student_id" value="<?php echo $a['student_id']; ?>">
                                                <span class="status-badge status-pending">⏳ Pending</span>
                                                <button type="submit" name="approve_chat" class="btn btn-small">
                                                    ✅ Approve
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="no-jobs">
                <h3>🌟 No Jobs Available Yet</h3>
                <p>
                    <?php if ($user_role === 'alumni'): ?>
                        Be the first to post an opportunity for students!
                    <?php else: ?>
                        Check back soon for new opportunities from our alumni network.
                    <?php endif; ?>
                </p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>