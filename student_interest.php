<?php
session_start();
require 'db_connect.php';

// Only allow students
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];
$student_name = $_SESSION['user_name'];

// -------------------------
// Handle express interest
// -------------------------
if (isset($_GET['course_id'])) {
    $course_id = intval($_GET['course_id']);

    // Check if already requested
    $stmt = $conn->prepare("SELECT id FROM course_requests WHERE course_id=? AND student_id=?");
    $stmt->bind_param("ii", $course_id, $student_id);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows == 0) {
        $stmt_insert = $conn->prepare("INSERT INTO course_requests (course_id, student_id, status) VALUES (?, ?, 'pending')");
        $stmt_insert->bind_param("ii", $course_id, $student_id);
        $stmt_insert->execute();
        $stmt_insert->close();
        $_SESSION['success'] = "Interest submitted. Wait for tutor approval.";
    } else {
        $_SESSION['error'] = "You have already requested this course.";
    }
    $stmt->close();
    header("Location: student_interest.php");
    exit();
}

// -------------------------
// Fetch all courses
// -------------------------
$stmt = $conn->prepare("SELECT c.*, u.name AS tutor_name FROM courses c JOIN users u ON c.tutor_id = u.id ORDER BY c.id DESC");
$stmt->execute();
$courses_result = $stmt->get_result();
$courses = $courses_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// -------------------------
// Fetch student's requests
// -------------------------
$stmt = $conn->prepare("
    SELECT cr.*, c.tutor_id
    FROM course_requests cr
    JOIN courses c ON cr.course_id = c.id
    WHERE cr.student_id=? ORDER BY cr.id DESC
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$requests_result = $stmt->get_result();
$requests = $requests_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Student Courses</title>
    <style>
        body { font-family: Arial; background: #f9f9f9; padding: 20px; }
        .container { max-width: 1000px; margin:auto; background: #fff; padding:20px; border-radius:8px; }
        table { width:100%; border-collapse:collapse; margin-top:20px; }
        th, td { border:1px solid #ccc; padding:10px; text-align:left; }
        th { background:#3498db; color:white; }
        a.button { padding:5px 10px; background:#2ecc71; color:white; text-decoration:none; border-radius:4px; margin-right:5px; }
        a.button.chat { background:#3498db; }
        .error { color:red; }
        .success { color:green; }
    </style>
</head>
<body>
<div class="container">
<h2>Welcome, <?php echo htmlspecialchars($student_name); ?> (Student)</h2>
<p><a href="logout.php">Logout</a></p>

<!-- Messages -->
<?php
if(isset($_SESSION['error'])) { echo "<p class='error'>".htmlspecialchars($_SESSION['error'])."</p>"; unset($_SESSION['error']); }
if(isset($_SESSION['success'])) { echo "<p class='success'>".htmlspecialchars($_SESSION['success'])."</p>"; unset($_SESSION['success']); }
?>

<!-- Courses List -->
<h3>Available Courses</h3>
<table>
<tr><th>ID</th><th>Code</th><th>Description</th><th>Fees</th><th>Tutor</th><th>Action</th></tr>
<?php
if ($courses) {
    foreach ($courses as $c) {
        // Check if student already requested this course
        $requested = false;
        foreach ($requests as $r) {
            if ($r['course_id'] == $c['id']) {
                $requested = true;
                $status = $r['status'];
                $tutor_id = $r['tutor_id'];
                break;
            }
        }

        echo "<tr>
            <td>{$c['id']}</td>
            <td>".htmlspecialchars($c['course_code'])."</td>
            <td>".htmlspecialchars($c['description'])."</td>
            <td>{$c['fees']}</td>
            <td>".htmlspecialchars($c['tutor_name'])."</td>
            <td>";

        if (!$requested) {
            echo "<a class='button' href='?course_id={$c['id']}'>Show Interest</a>";
        } elseif ($status == 'pending') {
            echo "Pending approval";
        } elseif ($status == 'approved') {
            echo "<a class='button chat' href='course_chat.php?course_id={$c['id']}&student_id={$student_id}&tutor_id={$tutor_id}'>Chat</a>";
        } else {
            echo "Rejected";
        }

        echo "</td></tr>";
    }
} else {
    echo "<tr><td colspan='6'>No courses available.</td></tr>";
}
?>
</table>
</div>
</body>
</html>
