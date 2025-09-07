<?php
session_start();
require 'db_connect.php';

// Only allow tutors (students with tutor role)
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$tutor_id = $_SESSION['user_id'];
$error = "";
$success = "";

// Handle new course submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_course'])) {
    $course_code = trim($_POST['course_code']);
    $description = trim($_POST['description']);
    $fees = trim($_POST['fees']);

    if (empty($course_code) || empty($description) || empty($fees)) {
        $error = "All fields are required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO courses (tutor_id, course_code, description, fees) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("issd", $tutor_id, $course_code, $description, $fees);
        if ($stmt->execute()) {
            $success = "Course added successfully.";
        } else {
            $error = "Failed to add course.";
        }
        $stmt->close();
    }
}

// Approve student request
if (isset($_GET['approve_request'])) {
    $request_id = intval($_GET['approve_request']);
    $stmt = $conn->prepare("UPDATE course_requests SET status='approved' WHERE id=?");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $stmt->close();
    header("Location: tutor_courses.php");
    exit();
}

// Reject student request
if (isset($_GET['reject_request'])) {
    $request_id = intval($_GET['reject_request']);
    $stmt = $conn->prepare("UPDATE course_requests SET status='rejected' WHERE id=?");
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $stmt->close();
    header("Location: tutor_courses.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Tutor Courses - BRACU Platform</title>
    <style>
        body { font-family: Arial; background: #f9f9f9; padding: 20px; }
        .container { max-width: 900px; margin: auto; background: #fff; padding: 20px; border-radius: 8px; }
        input[type=text], input[type=number], textarea { width: 100%; padding: 10px; margin: 5px 0; }
        input[type=submit] { background: #3498db; color: white; padding: 10px; border: none; cursor: pointer; width: 100%; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 10px; text-align: left; }
        th { background: #3498db; color: white; }
        a.button { padding: 5px 10px; background: #2ecc71; color: white; text-decoration: none; border-radius: 4px; }
        a.button.reject { background: #e74c3c; }
        .error { color: red; }
        .success { color: green; }
    </style>
</head>
<body>
<div class="container">
    <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?> (Tutor)</h2>
    <p><a href="logout.php">Logout</a></p>

    <!-- Add Course Form -->
    <h3>Add a New Course</h3>
    <?php 
    if ($error) echo "<p class='error'>".htmlspecialchars($error)."</p>";
    if ($success) echo "<p class='success'>".htmlspecialchars($success)."</p>";
    ?>
    <form method="post" action="">
        Course Code: <input type="text" name="course_code" required><br>
        Description:<br>
        <textarea name="description" rows="4" required></textarea><br>
        Fees: <input type="number" name="fees" step="0.01" required><br><br>
        <input type="submit" name="add_course" value="Add Course">
    </form>

    <!-- Tutor's Courses -->
    <h3>Your Courses</h3>
    <table>
        <tr>
            <th>ID</th>
            <th>Course Code</th>
            <th>Description</th>
            <th>Fees</th>
        </tr>
        <?php
        $stmt = $conn->prepare("SELECT id, course_code, description, fees FROM courses WHERE tutor_id=? ORDER BY id DESC");
        $stmt->bind_param("i", $tutor_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            while ($course = $result->fetch_assoc()) {
                echo "<tr>
                    <td>".htmlspecialchars($course['id'])."</td>
                    <td>".htmlspecialchars($course['course_code'])."</td>
                    <td>".htmlspecialchars($course['description'])."</td>
                    <td>".htmlspecialchars($course['fees'])."</td>
                </tr>";
            }
        } else {
            echo "<tr><td colspan='4'>No courses added yet.</td></tr>";
        }
        $stmt->close();
        ?>
    </table>

    <!-- Student Requests -->
    <h3>Student Requests for Your Courses</h3>
    <table>
        <tr>
            <th>Request ID</th>
            <th>Student ID</th>
            <th>Course ID</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
        <?php
        $stmt = $conn->prepare("SELECT cr.id, cr.student_id, cr.course_id, cr.status FROM course_requests cr
                                JOIN courses c ON cr.course_id = c.id
                                WHERE c.tutor_id=? ORDER BY cr.id DESC");
        $stmt->bind_param("i", $tutor_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            while ($req = $result->fetch_assoc()) {
                $action = '';
                if ($req['status'] === 'pending') {
                    $action = "<a class='button' href='?approve_request=".$req['id']."'>Approve</a> 
                               <a class='button reject' href='?reject_request=".$req['id']."'>Reject</a>";
                } else {
                    $action = "<span>".htmlspecialchars($req['status'])."</span>";
                }

                echo "<tr>
                    <td>".htmlspecialchars($req['id'])."</td>
                    <td>".htmlspecialchars($req['student_id'])."</td>
                    <td>".htmlspecialchars($req['course_id'])."</td>
                    <td>".htmlspecialchars($req['status'])."</td>
                    <td>$action</td>
                </tr>";
            }
        } else {
            echo "<tr><td colspan='5'>No requests yet.</td></tr>";
        }
        $stmt->close();
        ?>
    </table>
</div>
</body>
</html>

