<?php 
session_start(); 
require 'db_connect.php';  
ini_set('display_errors', 1); 
ini_set('display_startup_errors', 1); 
error_reporting(E_ALL);  

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {     
    header("Location: login.php");     
    exit; 
}  

$user_id   = $_SESSION['user_id']; 
$user_name = $_SESSION['user_name']; 
$msg = "";  

// Handle job application 
if (isset($_POST['apply_job'])) {     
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

// Fetch all jobs 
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
    <title>Student Career Portal</title>     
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
            color: #000000;
            line-height: 1.6;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: rgba(240, 248, 255, 0.9);
            padding: 30px;
            border-radius: 25px;
            box-shadow: 0 8px 32px rgba(106, 106, 144, 0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            padding: 25px;
            background: rgba(255, 255, 255, 0.5);
            border-radius: 20px;
            border: 1px solid rgba(212, 215, 240, 0.5);
        }

        .header h1 {
            color: #000000;
            font-size: 2.2rem;
            font-weight: bold;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }

        .header p {
            color: #000000;
            font-size: 1.1rem;
            font-style: italic;
        }

        .section-title {
            color: #000000;
            font-size: 1.6rem;
            font-weight: bold;
            margin-bottom: 20px;
            text-align: center;
        }

        .job-card { 
            background: rgba(255, 255, 255, 0.8);
            border: 1px solid rgba(212, 215, 240, 0.5);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 16px rgba(106, 106, 144, 0.1);
        }

        .job-card:hover {
            background: rgba(255, 255, 255, 0.9);
        }

        .job-title {
            color: #000000;
            font-size: 1.3rem;
            font-weight: bold;
            margin-bottom: 15px;
            border-bottom: 1px solid rgba(212, 215, 240, 0.5);
            padding-bottom: 10px;
        }

        .job-info {
            margin-bottom: 20px;
        }

        .job-info p {
            color: #000000;
            font-size: 0.95rem;
            margin-bottom: 8px;
        }

        .job-info p strong {
            color: #000000;
            font-weight: bold;
        }
            display: inline-block;
            min-width: 100px;
        }

        .job-description {
            background: rgba(255, 255, 255, 0.5);
            padding: 15px;
            border-radius: 15px;
            margin: 15px 0;
            border-left: 3px solid #a8b3e6;
            font-size: 0.95rem;
            color: #000000;
        }

        .apply-btn { 
            background: linear-gradient(135deg, #a8b3e6 0%, #9bb0e6 100%);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 16px;
            cursor: pointer;
            font-family: Georgia, serif;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
            box-shadow: 0 4px 12px rgba(168, 179, 230, 0.3);
        }

        .apply-btn:hover {
            background: linear-gradient(135deg, #9bb0e6 0%, #a8b3e6 100%);
        }

        .status-link {
            color: white;
            text-decoration: none;
            font-weight: bold;
            padding: 12px 24px;
            background: linear-gradient(135deg, #7db599 0%, #6ba590 100%);
            border-radius: 20px;
            display: inline-block;
            font-family: Georgia, serif;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
            box-shadow: 0 4px 12px rgba(125, 181, 153, 0.3);
        }

        .status-link:hover {
            background: linear-gradient(135deg, #6ba590 0%, #7db599 100%);
        }

        .status-pending {
            color: #000000;
            font-style: italic;
            padding: 12px 24px;
            background: rgba(255, 193, 7, 0.2);
            border-radius: 20px;
            border: 1px solid #ffc107;
            font-weight: bold;
        }

        .message { 
            background: rgba(125, 181, 153, 0.2);
            border: 2px solid #9dd6b8;
            border-radius: 15px;
            padding: 15px;
            margin-bottom: 25px;
            color: #7db599;
            font-weight: bold;
        }

        .no-jobs {
            text-align: center;
            padding: 40px;
            color: #000000;
            font-size: 1.1rem;
            background: rgba(255, 255, 255, 0.5);
            border-radius: 20px;
            border: 1px dashed rgba(212, 215, 240, 0.5);
        }

        @media (max-width: 768px) {
            .container {
                padding: 1rem;
            }
            
            .job-card {
                padding: 1.5rem;
            }
            
            .header {
                padding: 1.5rem;
            }
            
            .header h1 {
                font-size: 1.6rem;
            }
            
            .job-info {
                grid-template-columns: 1fr;
            }
        }


    </style> 
</head> 
<body> 
    <div class="container">
        <div class="header">
            <h1>Career Journey Portal</h1>
            <p>Welcome, <?php echo htmlspecialchars($user_name); ?> • Student Dashboard</p>
        </div>

        <?php if ($msg): ?>
            <div class="message"><?php echo htmlspecialchars($msg); ?></div>
        <?php endif; ?>

        <h2 class="section-title">Available Opportunities</h2>

        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?> 
                <div class="job-card">     
                    <h3 class="job-title"><?php echo htmlspecialchars($row['title']); ?></h3>     
                    
                    <div class="job-info">
                        <p><strong>Company:</strong> <?php echo htmlspecialchars($row['company']); ?></p>     
                        <p><strong>Alumni Contact:</strong> <a href="profile.php?id=<?php echo $row['posted_by']; ?>" style="color: #000000; text-decoration: none; font-weight: bold;"><?php echo htmlspecialchars($row['alumni_name']); ?></a></p>     
                        <?php if (!empty($row['salary'])): ?>
                            <p><strong>Compensation:</strong> <?php echo htmlspecialchars($row['salary']); ?></p>     
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($row['description'])): ?>
                        <div class="job-description">
                            <?php echo nl2br(htmlspecialchars($row['description'])); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($row['requirements'])): ?>         
                        <div class="job-info">
                            <p><strong>Requirements:</strong></p>
                            <div style="margin-left: 1rem; color: var(--deep-blue);">
                                <?php echo nl2br(htmlspecialchars($row['requirements'])); ?>
                            </div>
                        </div>
                    <?php endif; ?>      
                    
                    <?php     
                    $app_check = $conn->prepare("SELECT * FROM job_applications WHERE job_id = ? AND student_id = ?");     
                    $app_check->bind_param("ii", $row['id'], $user_id);     
                    $app_check->execute();     
                    $res = $app_check->get_result();     
                    $applied = $res->fetch_assoc();     
                    $app_check->close();     
                    ?>      
                    
                    <div style="margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid var(--sky-blue);">
                        <?php if ($applied): ?>         
                            <?php if ($applied['approved_chat']): ?>
                                <a href="chat.php?job_id=<?php echo $row['id']; ?>&alumni_id=<?php echo $row['posted_by']; ?>&student_id=<?php echo $user_id; ?>" class="status-link">
                                    Begin Conversation
                                </a>
                            <?php else: ?>
                                <span class="status-pending">Application Under Review</span>
                            <?php endif; ?>
                        <?php else: ?>         
                            <form method="POST" style="margin: 0;">             
                                <input type="hidden" name="job_id" value="<?php echo $row['id']; ?>">             
                                <button type="submit" name="apply_job" class="apply-btn">Apply for Position</button>         
                            </form>     
                        <?php endif; ?>
                    </div>
                </div> 
            <?php endwhile; ?>
        <?php else: ?>
            <div class="no-jobs">
                <p>No opportunities available at this time.</p>
                <p style="margin-top: 0.5rem; font-size: 0.9rem; opacity: 0.8;">Check back soon for new postings from our alumni network.</p>
            </div>
        <?php endif; ?>
    </div>
</body> 
</html>