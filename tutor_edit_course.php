<?php
session_start();
require 'db_connect.php';

// Only tutors can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$tutor_id = $_SESSION['user_id'];
$error = "";
$success = "";

// Get course ID from query
if (!isset($_GET['id'])) {
    header("Location: tutor_posts.php");
    exit();
}
$course_id = intval($_GET['id']);

// Fetch course to edit
$stmt = $conn->prepare("SELECT * FROM courses WHERE id=? AND tutor_id=?");
$stmt->bind_param("ii", $course_id, $tutor_id);
$stmt->execute();
$result = $stmt->get_result();
$course = $result->fetch_assoc();
$stmt->close();

if (!$course) {
    $error = "Course not found or you do not have permission.";
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_code = trim($_POST['course_code']);
    $description = trim($_POST['description']);
    $fees = trim($_POST['fees']);

    if (empty($course_code) || empty($description) || empty($fees)) {
        $error = "All fields are required.";
    } else {
        $stmt = $conn->prepare("UPDATE courses SET course_code=?, description=?, fees=? WHERE id=? AND tutor_id=?");
        $stmt->bind_param("ssdii", $course_code, $description, $fees, $course_id, $tutor_id);
        if ($stmt->execute()) {
            $success = "Course updated successfully.";
            // Refresh course data
            $course['course_code'] = $course_code;
            $course['description'] = $description;
            $course['fees'] = $fees;
        } else {
            $error = "Failed to update course.";
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Course</title>
    <style>
        body { font-family: Arial; background: #f9f9f9; padding: 20px; }
        .container { max-width: 600px; margin: auto; background: #fff; padding: 20px; border-radius: 8px; }
        input[type=text], input[type=number], textarea { width: 100%; padding: 5px; margin: 5px 0; }
        input[type=submit] { background: #3498db; color: white; padding: 10px; border: none; cursor: pointer; width: 100%; }
        .error { color: red; }
        .success { color: green; }
        a { text-decoration: none; color: #3498db; }
    </style>
</head>
<body>
<div class="container">
    <h2>Edit Course</h2>
    <p><a href="tutor_posts.php">← Back to Tutor Panel</a></p>
    <?php if($error) echo "<p class='error'>".htmlspecialchars($error)."</p>"; ?>
    <?php if($success) echo "<p class='success'>".htmlspecialchars($success)."</p>"; ?>

    <?php if($course): ?>
    <form method="post">
        Course Code: <input type="text" name="course_code" value="<?php echo htmlspecialchars($course['course_code']); ?>" required><br>
        Description:<br>
        <textarea name="description" rows="4" required><?php echo htmlspecialchars($course['description']); ?></textarea><br>
        Fees: <input type="number" name="fees" step="0.01" value="<?php echo htmlspecialchars($course['fees']); ?>" required><br><br>
        <input type="submit" value="Update Course">
    </form>
    <?php endif; ?>
</div>
</body>
</html>
