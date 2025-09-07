<?php
session_start();
require 'db_connect.php';

// Check if running from command line
if (php_sapi_name() === 'cli') {
    echo "This script is designed to be run through a web browser.\n";
    echo "Please access it via: http://localhost:8080/study_materials.php\n";
    exit;
}

// If not logged in, redirect to login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Handle DELETE action
$action = $_GET['action'] ?? '';
$edit_id = $_GET['edit'] ?? 0;

if ($action === 'delete' && isset($_GET['id'])) {
    $delete_id = (int)$_GET['id'];
    $user_id = $_SESSION['user_id'];
    
    // Get file path before deletion
    $stmt = $conn->prepare("SELECT file_path FROM study_materials WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $delete_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        // Delete file from server
        if (file_exists($row['file_path'])) {
            unlink($row['file_path']);
        }
        
        // Delete from database
        $stmt2 = $conn->prepare("DELETE FROM study_materials WHERE id = ? AND user_id = ?");
        $stmt2->bind_param("ii", $delete_id, $user_id);
        if ($stmt2->execute()) {
            $upload_msg = "Material deleted successfully.";
        } else {
            $upload_msg = "Failed to delete material.";
        }
        $stmt2->close();
    } else {
        $upload_msg = "Material not found or access denied.";
    }
    $stmt->close();
    
    // Redirect to avoid re-deletion on refresh
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}

// Handle UPDATE action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_material'])) {
    $update_id = (int)$_POST['material_id'];
    $course_code = trim($_POST['course_code']);
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $tags = trim($_POST['tags']);
    $user_id = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("UPDATE study_materials SET course_code=?, title=?, description=?, tags=? WHERE id=? AND user_id=?");
    $stmt->bind_param("ssssii", $course_code, $title, $description, $tags, $update_id, $user_id);
    
    if ($stmt->execute()) {
        $upload_msg = "Material updated successfully.";
        $edit_id = 0; // Exit edit mode
    } else {
        $upload_msg = "Failed to update material.";
    }
    $stmt->close();
}

// Handle file upload
$upload_msg = '';
$debug_info = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['material_file'])) {
    $course_code = trim($_POST['course_code']);
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $tags = trim($_POST['tags']);
    $user_id = $_SESSION['user_id'];

    // Validate input fields
    if (empty($course_code) || empty($title)) {
        $upload_msg = "Course code and title are required.";
    } else if (!isset($_FILES['material_file']) || $_FILES['material_file']['error'] !== UPLOAD_ERR_OK) {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds PHP upload_max_filesize setting',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds form MAX_FILE_SIZE setting',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
            UPLOAD_ERR_EXTENSION => 'File upload stopped by extension'
        ];
        $error_code = $_FILES['material_file']['error'] ?? -1;
        $upload_msg = "Upload error: " . ($error_messages[$error_code] ?? "Unknown error code: $error_code");
    } else {
        // Validate file type and extension
        $file_extension = strtolower(pathinfo($_FILES['material_file']['name'], PATHINFO_EXTENSION));
        $file_type = $_FILES['material_file']['type'];
        $allowed_types = ['application/pdf', 'application/x-pdf'];
        
        if ($file_extension !== 'pdf') {
            $upload_msg = "Only PDF files are allowed. File extension detected: .$file_extension";
        } else if ($_FILES['material_file']['size'] > 10 * 1024 * 1024) { // 10MB limit
            $upload_msg = "File size too large. Maximum 10MB allowed. Your file: " . round($_FILES['material_file']['size'] / (1024*1024), 2) . "MB";
        } else if ($_FILES['material_file']['size'] == 0) {
            $upload_msg = "File appears to be empty.";
        } else {
            $upload_dir = 'uploads/';
            
            // Create uploads directory if it doesn't exist
            if (!is_dir($upload_dir)) {
                if (!mkdir($upload_dir, 0755, true)) {
                    $upload_msg = "Failed to create upload directory.";
                } else {
                    chmod($upload_dir, 0755);
                }
            }
            
            if (empty($upload_msg)) {
                // Generate unique filename to prevent conflicts
                $original_name = basename($_FILES['material_file']['name']);
                $safe_name = preg_replace('/[^a-zA-Z0-9._-]/', '_', $original_name);
                $file_name = time() . '_' . $safe_name;
                $target_file = $upload_dir . $file_name;

                if (move_uploaded_file($_FILES['material_file']['tmp_name'], $target_file)) {
                    // Set proper file permissions
                    chmod($target_file, 0644);
                    
                    // Insert into database
                    $stmt = $conn->prepare("INSERT INTO study_materials (user_id, course_code, title, description, tags, file_path, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                    $stmt->bind_param("isssss", $user_id, $course_code, $title, $description, $tags, $target_file);
                    
                    if ($stmt->execute()) {
                        $upload_msg = "Study material uploaded successfully.";
                        // Clear form data on successful upload
                        $_POST = array();
                    } else {
                        $upload_msg = "Database error: " . $stmt->error;
                        // Remove uploaded file if database insertion fails
                        if (file_exists($target_file)) {
                            unlink($target_file);
                        }
                    }
                    $stmt->close();
                } else {
                    $upload_msg = "Failed to upload file.";
                }
            }
        }
    }
}

// Fetch material for editing
$edit_material = null;
if ($edit_id > 0) {
    $stmt = $conn->prepare("SELECT * FROM study_materials WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $edit_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_material = $result->fetch_assoc();
    $stmt->close();
}

// Get all study materials grouped by course
$res = $conn->query("SELECT sm.*, u.name AS uploader FROM study_materials sm JOIN users u ON sm.user_id = u.id ORDER BY sm.course_code, sm.created_at DESC");

$materials = [];
while ($row = $res->fetch_assoc()) {
    $materials[$row['course_code']][] = $row;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Study Materials Library</title>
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
            margin: auto; 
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
            margin-bottom: 10px;
            font-weight: 600;
        }

        h2 { 
            color: #4682B4; 
            border-bottom: 2px solid rgba(70, 130, 180, 0.3);
            padding-bottom: 10px;
            margin-top: 30px;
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

        .message { 
            color: #4682B4; 
            background: rgba(70, 130, 180, 0.1);
            padding: 12px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #4682B4;
        }

        .upload-section {
            background: linear-gradient(135deg, rgba(248, 250, 255, 0.8) 0%, rgba(245, 248, 255, 0.9) 100%);
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            border: 2px solid rgba(70, 130, 180, 0.2);
            backdrop-filter: blur(5px);
        }

        .section-title {
            color: #4682B4;
            margin-bottom: 20px;
            font-size: 1.4em;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 600;
            color: #2F4F4F;
            margin-bottom: 5px;
            font-size: 0.95em;
        }

        input, select, textarea { 
            padding: 12px; 
            border: 2px solid rgba(70, 130, 180, 0.3);
            border-radius: 10px;
            font-family: 'Georgia', serif;
            background: rgba(255, 255, 255, 0.9);
            color: #2F4F4F;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #4682B4;
            box-shadow: 0 0 0 3px rgba(70, 130, 180, 0.1);
        }

        .upload-btn {
            background: linear-gradient(135deg, #4682B4 0%, #5F9EA0 50%, #708090 100%);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-family: 'Georgia', serif;
            font-size: 1.1em;
            font-weight: 600;
        }

        .upload-btn:hover {
            box-shadow: 0 5px 15px rgba(70, 130, 180, 0.4);
        }

        .file-info {
            font-size: 0.85em;
            color: #708090;
            margin-top: 5px;
            font-style: italic;
        }

        .course-section {
            margin-bottom: 40px;
        }

        .course-title {
            background: linear-gradient(135deg, #4682B4 0%, #5F9EA0 50%, #708090 100%);
            color: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 1.3em;
        }

        .materials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
        }

        .material-card { 
            background: linear-gradient(135deg, rgba(248, 250, 255, 0.8) 0%, rgba(245, 248, 255, 0.9) 100%);
            padding: 20px; 
            border-radius: 15px;
            border: 2px solid rgba(70, 130, 180, 0.2);
            backdrop-filter: blur(5px);
        }

        .material-card:hover {
            box-shadow: 0 8px 25px rgba(70, 130, 180, 0.2);
        }

        .material-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .material-title {
            color: #2F4F4F;
            margin: 0;
            font-size: 1.2em;
            flex-grow: 1;
            margin-right: 15px;
        }

        .material-actions {
            display: flex;
            gap: 8px;
        }

        .action-btn {
            padding: 6px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.85em;
            font-weight: 500;
        }

        .btn-edit {
            background: rgba(70, 130, 180, 0.8);
            color: white;
        }

        .btn-delete {
            background: rgba(205, 92, 92, 0.8);
            color: white;
        }

        .action-btn:hover {
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
        }

        .material-description {
            color: #2F4F4F;
            margin-bottom: 15px;
            line-height: 1.5;
            font-style: italic;
        }

        .material-tags {
            margin-bottom: 15px;
        }

        .tag {
            background: rgba(70, 130, 180, 0.2);
            color: #4682B4;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.8em;
            margin-right: 8px;
            display: inline-block;
            margin-bottom: 5px;
        }

        .download-link { 
            background: linear-gradient(135deg, #4682B4 0%, #5F9EA0 50%, #708090 100%);
            color: white; 
            padding: 10px 20px; 
            text-decoration: none; 
            border-radius: 8px;
            display: inline-block;
            margin-bottom: 15px;
            font-weight: 500;
        }

        .download-link:hover {
            box-shadow: 0 4px 12px rgba(70, 130, 180, 0.4);
        }

        .material-meta {
            font-size: 0.85em;
            color: #708090;
            border-top: 1px solid rgba(70, 130, 180, 0.2);
            padding-top: 10px;
            margin-top: 15px;
        }

        .edit-form {
            background: rgba(255, 255, 255, 0.8);
            padding: 20px;
            border-radius: 10px;
            margin-top: 15px;
            border: 2px solid rgba(70, 130, 180, 0.3);
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .btn-save {
            background: #5F9EA0;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-family: 'Georgia', serif;
        }

        .btn-cancel {
            background: #708090;
            color: white;
            padding: 8px 16px;
            text-decoration: none;
            border-radius: 6px;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: rgba(248, 250, 255, 0.6);
            border-radius: 15px;
            margin: 30px 0;
            border: 2px dashed rgba(70, 130, 180, 0.3);
        }

        .empty-state h3 {
            color: #4682B4;
            font-size: 1.5em;
            margin-bottom: 10px;
        }

        .empty-state p {
            color: #708090;
            font-style: italic;
        }

        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .materials-grid {
                grid-template-columns: 1fr;
            }
            
            .material-header {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="inspiration-quote">
            Knowledge is the key that unlocks endless possibilities
        </div>
        
        <h1>Study Materials Library</h1>
        
        <div class="nav-links">
            <a href="view_materials.php">View All Materials</a>
            <a href="index.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        </div>

        <?php if($upload_msg): ?>
            <div class="message">
                <?php echo $upload_msg; ?>
            </div>
        <?php endif; ?>

        <div class="upload-section">
            <h2 class="section-title">Upload New Material</h2>
            <form method="post" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="course_code">Course Code</label>
                        <select name="course_code" id="course_code" required>
                            <option value="">Select Course</option>
                            <option value="CSE220" <?php echo (isset($_POST['course_code']) && $_POST['course_code'] == 'CSE220') ? 'selected' : ''; ?>>CSE220 - Data Structures</option>
                            <option value="CSE221" <?php echo (isset($_POST['course_code']) && $_POST['course_code'] == 'CSE221') ? 'selected' : ''; ?>>CSE221 - Algorithms</option>
                            <option value="CSE330" <?php echo (isset($_POST['course_code']) && $_POST['course_code'] == 'CSE330') ? 'selected' : ''; ?>>CSE330 - Numerical Methods</option>
                            <option value="CSE331" <?php echo (isset($_POST['course_code']) && $_POST['course_code'] == 'CSE331') ? 'selected' : ''; ?>>CSE331 - Microprocessor</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="title">Material Title</label>
                        <input type="text" name="title" id="title" value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>" placeholder="Enter material title" required>
                    </div>

                    <div class="form-group">
                        <label for="tags">Tags (comma separated)</label>
                        <input type="text" name="tags" id="tags" value="<?php echo isset($_POST['tags']) ? htmlspecialchars($_POST['tags']) : ''; ?>" placeholder="assignment, lecture, notes, quiz">
                    </div>

                    <div class="form-group">
                        <label for="material_file">PDF File (Max 10MB)</label>
                        <input type="file" name="material_file" id="material_file" accept=".pdf,application/pdf" required>
                        <div class="file-info">
                            Only PDF files are accepted. Maximum file size: 10MB
                        </div>
                    </div>

                    <div class="form-group" style="grid-column: 1 / -1;">
                        <label for="description">Description</label>
                        <textarea name="description" id="description" placeholder="Brief description of the material" rows="4"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    </div>
                </div>
                
                <button type="submit" class="upload-btn">Upload Material</button>
            </form>
        </div>

        <?php if(empty($materials)): ?>
            <div class="empty-state">
                <h3>No materials uploaded yet</h3>
                <p>Start building your study materials collection by uploading your first PDF file above.</p>
            </div>
        <?php endif; ?>

        <?php foreach($materials as $course => $list): ?>
            <div class="course-section">
                <h2 class="course-title"><?php echo htmlspecialchars($course); ?></h2>
                <div class="materials-grid">
                    <?php foreach($list as $mat): ?>
                        <div class="material-card">
                            <div class="material-header">
                                <h3 class="material-title"><?php echo htmlspecialchars($mat['title']); ?></h3>
                                <div class="material-actions">
                                    <a href="?edit=<?php echo $mat['id']; ?>" class="action-btn btn-edit">Edit</a>
                                    <a href="?action=delete&id=<?php echo $mat['id']; ?>" 
                                       class="action-btn btn-delete"
                                       onclick="return confirm('Are you sure you want to delete this material?')">Delete</a>
                                </div>
                            </div>
                            
                            <?php if($mat['description']): ?>
                                <div class="material-description">
                                    <?php echo nl2br(htmlspecialchars($mat['description'])); ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if($mat['tags']): ?>
                                <div class="material-tags">
                                    <?php 
                                    $tags = explode(',', $mat['tags']);
                                    foreach($tags as $tag): 
                                        $tag = trim($tag);
                                        if($tag): ?>
                                            <span class="tag"><?php echo htmlspecialchars($tag); ?></span>
                                        <?php endif;
                                    endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <a href="download.php?file=<?php echo urlencode(basename($mat['file_path'])); ?>&id=<?php echo $mat['id']; ?>" 
                               target="_blank" class="download-link">
                                Download PDF
                            </a>

                            <div class="material-meta">
                                Uploaded by: <?php echo htmlspecialchars($mat['uploader']); ?> | 
                                <?php echo date('M j, Y', strtotime($mat['created_at'])); ?>
                            </div>

                            <?php if($edit_id == $mat['id'] && $edit_material): ?>
                                <div class="edit-form">
                                    <h4>Edit Material</h4>
                                    <form method="post">
                                        <input type="hidden" name="material_id" value="<?php echo $mat['id']; ?>">
                                        <div class="form-group">
                                            <label>Course Code</label>
                                            <select name="course_code" required>
                                                <option value="CSE220" <?php echo $edit_material['course_code'] == 'CSE220' ? 'selected' : ''; ?>>CSE220</option>
                                                <option value="CSE221" <?php echo $edit_material['course_code'] == 'CSE221' ? 'selected' : ''; ?>>CSE221</option>
                                                <option value="CSE330" <?php echo $edit_material['course_code'] == 'CSE330' ? 'selected' : ''; ?>>CSE330</option>
                                                <option value="CSE331" <?php echo $edit_material['course_code'] == 'CSE331' ? 'selected' : ''; ?>>CSE331</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Title</label>
                                            <input type="text" name="title" value="<?php echo htmlspecialchars($edit_material['title']); ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Description</label>
                                            <textarea name="description" rows="3"><?php echo htmlspecialchars($edit_material['description']); ?></textarea>
                                        </div>
                                        <div class="form-group">
                                            <label>Tags</label>
                                            <input type="text" name="tags" value="<?php echo htmlspecialchars($edit_material['tags']); ?>">
                                        </div>
                                        <div class="form-actions">
                                            <button type="submit" name="update_material" class="btn-save">Save Changes</button>
                                            <a href="?" class="btn-cancel">Cancel</a>
                                        </div>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>