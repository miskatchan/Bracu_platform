<?php
session_start();
require 'db_connect.php';

// Allow both students and tutors
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['student', 'tutor'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$error = "";
$success = "";

// -------------------------
// Handle Course CRUD (Only for course owners)
// -------------------------

// Add Course
if (isset($_POST['add_course'])) {
    $course_code = trim($_POST['course_code']);
    $description = trim($_POST['description']);
    $fees = trim($_POST['fees']);
    if ($course_code && $description && $fees) {
        // Any logged-in user can create a course (becomes tutor for that course)
        $stmt = $conn->prepare("INSERT INTO courses (tutor_id, course_code, description, fees) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $user_id, $course_code, $description, $fees);
        if ($stmt->execute()) {
            $_SESSION['success'] = "Course added successfully. You are now the tutor for this course.";
        } else {
            $_SESSION['error'] = "Failed to add course.";
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "All fields are required.";
    }
    header("Location: tutor_posts.php");
    exit();
}

// Update Course (only course owner)
if (isset($_POST['update_course'])) {
    $course_id = intval($_POST['course_id']);
    $course_code = trim($_POST['course_code']);
    $description = trim($_POST['description']);
    $fees = trim($_POST['fees']);
    if ($course_code && $description && $fees) {
        $stmt = $conn->prepare("UPDATE courses SET course_code=?, description=?, fees=? WHERE id=? AND tutor_id=?");
        $stmt->bind_param("sssii", $course_code, $description, $fees, $course_id, $user_id);
        $stmt->execute();
        if ($stmt->affected_rows > 0) {
            $_SESSION['success'] = "Course updated successfully.";
        } else {
            $_SESSION['error'] = "Failed to update course or not authorized.";
        }
        $stmt->close();
    } else {
        $_SESSION['error'] = "All fields are required.";
    }
    header("Location: tutor_posts.php");
    exit();
}

// Delete Course (only course owner)
if (isset($_GET['delete_course'])) {
    $course_id = intval($_GET['delete_course']);
    $stmt = $conn->prepare("DELETE FROM courses WHERE id=? AND tutor_id=?");
    $stmt->bind_param("ii", $course_id, $user_id);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        $_SESSION['success'] = "Course deleted successfully.";
    } else {
        $_SESSION['error'] = "Failed to delete course or not authorized.";
    }
    $stmt->close();
    header("Location: tutor_posts.php");
    exit();
}

// -------------------------
// Handle Student Interest Requests
// -------------------------

// Show Interest (for non-course owners)
if (isset($_POST['show_interest'])) {
    $course_id = intval($_POST['course_id']);
    
    // Check if user is not the course owner
    $stmt = $conn->prepare("SELECT tutor_id FROM courses WHERE id=?");
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $course = $result->fetch_assoc();
    $stmt->close();
    
    if ($course && $course['tutor_id'] != $user_id) {
        // Check if already requested
        $stmt = $conn->prepare("SELECT id FROM course_requests WHERE student_id=? AND course_id=?");
        $stmt->bind_param("ii", $user_id, $course_id);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$existing) {
            // Add new interest request
            $stmt = $conn->prepare("INSERT INTO course_requests (student_id, course_id, status) VALUES (?, ?, 'pending')");
            $stmt->bind_param("ii", $user_id, $course_id);
            if ($stmt->execute()) {
                $_SESSION['success'] = "Interest shown successfully! Wait for tutor approval.";
            } else {
                $_SESSION['error'] = "Failed to show interest.";
            }
            $stmt->close();
        } else {
            $_SESSION['error'] = "You have already shown interest in this course.";
        }
    } else {
        $_SESSION['error'] = "You cannot show interest in your own course.";
    }
    header("Location: tutor_posts.php");
    exit();
}

// -------------------------
// Approve/Reject student requests (only course owners)
// -------------------------
if (isset($_GET['approve_request'])) {
    $request_id = intval($_GET['approve_request']);
    $stmt = $conn->prepare("
        UPDATE course_requests cr
        JOIN courses c ON cr.course_id = c.id
        SET cr.status = 'approved'
        WHERE cr.id = ? AND c.tutor_id = ?
    ");
    $stmt->bind_param("ii", $request_id, $user_id);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        $_SESSION['success'] = "Request approved.";
    } else {
        $_SESSION['error'] = "You are not authorized to approve this request.";
    }
    $stmt->close();
    header("Location: tutor_posts.php");
    exit();
}

if (isset($_GET['reject_request'])) {
    $request_id = intval($_GET['reject_request']);
    $stmt = $conn->prepare("
        UPDATE course_requests cr
        JOIN courses c ON cr.course_id = c.id
        SET cr.status = 'rejected'
        WHERE cr.id = ? AND c.tutor_id = ?
    ");
    $stmt->bind_param("ii", $request_id, $user_id);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        $_SESSION['success'] = "Request rejected.";
    } else {
        $_SESSION['error'] = "You are not authorized to reject this request.";
    }
    $stmt->close();
    header("Location: tutor_posts.php");
    exit();
}

// -------------------------
// Fetch ALL courses (visible to everyone)
// -------------------------
$stmt = $conn->prepare("
    SELECT c.*, u.name as tutor_name,
    (SELECT COUNT(*) FROM course_requests cr WHERE cr.course_id = c.id AND cr.student_id = ? AND cr.status = 'pending') as user_requested,
    (SELECT COUNT(*) FROM course_requests cr WHERE cr.course_id = c.id AND cr.student_id = ? AND cr.status = 'approved') as user_approved
    FROM courses c 
    JOIN users u ON c.tutor_id = u.id 
    ORDER BY c.id DESC
");
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$courses_result = $stmt->get_result();
$all_courses = $courses_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// -------------------------
// Fetch user's own courses (courses they created)
// -------------------------
$stmt = $conn->prepare("SELECT * FROM courses WHERE tutor_id=? ORDER BY id DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$my_courses_result = $stmt->get_result();
$my_courses = $my_courses_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// -------------------------
// Fetch student requests for user's courses
// -------------------------
$stmt = $conn->prepare("
    SELECT cr.id, cr.student_id, cr.course_id, cr.status, c.course_code, u.name as student_name
    FROM course_requests cr 
    JOIN courses c ON cr.course_id = c.id 
    JOIN users u ON cr.student_id = u.id
    WHERE c.tutor_id=? 
    ORDER BY cr.id DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$requests_result = $stmt->get_result();
$requests = $requests_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// -------------------------
// Fetch user's approved courses (courses they're enrolled in)
// -------------------------
$stmt = $conn->prepare("
    SELECT c.*, u.name as tutor_name, cr.id as request_id
    FROM course_requests cr
    JOIN courses c ON cr.course_id = c.id
    JOIN users u ON c.tutor_id = u.id
    WHERE cr.student_id = ? AND cr.status = 'approved'
    ORDER BY cr.id DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$enrolled_courses_result = $stmt->get_result();
$enrolled_courses = $enrolled_courses_result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Course Platform</title>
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
            color: #000000;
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
        
        h2 {
            color: #000000;
            margin-bottom: 20px;
            font-size: 2.2rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        h3 {
            color: #000000;
            margin: 25px 0 15px 0;
            font-size: 1.5rem;
            border-bottom: 2px solid #c4c9e8;
            padding-bottom: 8px;
        }
        
        h4 {
            color: #000000;
            margin-bottom: 10px;
            font-size: 1.3rem;
        }
        
        p {
            line-height: 1.6;
            margin-bottom: 10px;
        }
        
        a {
            color: #000000;
            text-decoration: none;
        }
        
        a:hover {
            text-decoration: underline;
        }
        
        input, textarea {
            width: 100%;
            padding: 12px;
            margin: 8px 0;
            border: 2px solid #d4d7f0;
            border-radius: 15px;
            font-family: Georgia, serif;
            font-size: 14px;
            background: rgba(255, 255, 255, 0.8);
            color: #000000;
        }
        
        input:focus, textarea:focus {
            outline: none;
            border-color: #a8b3e6;
            background: rgba(255, 255, 255, 0.95);
        }
        
        input[type=submit] {
            background: linear-gradient(135deg, #a8b3e6 0%, #9bb0e6 100%);
            color: white;
            padding: 12px 24px;
            border: none;
            cursor: pointer;
            width: auto;
            font-weight: bold;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
            border-radius: 20px;
            box-shadow: 0 4px 12px rgba(168, 179, 230, 0.3);
        }
        
        input[type=submit]:hover {
            background: linear-gradient(135deg, #9bb0e6 0%, #a8b3e6 100%);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: rgba(255, 255, 255, 0.7);
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(106, 106, 144, 0.15);
        }
        
        th, td {
            border: none;
            padding: 15px;
            text-align: left;
        }
        
        th {
            background: linear-gradient(135deg, #a8b3e6 0%, #9bb0e6 100%);
            color: white;
            font-weight: bold;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
        }
        
        td {
            border-bottom: 1px solid #e8eaf5;
        }
        
        tr:hover {
            background: rgba(212, 215, 240, 0.3);
        }
        
        .button {
            padding: 8px 16px;
            background: linear-gradient(135deg, #b5c4f0 0%, #a8b3e6 100%);
            color: white;
            text-decoration: none;
            border-radius: 20px;
            margin-right: 8px;
            display: inline-block;
            font-size: 13px;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
            box-shadow: 0 3px 8px rgba(181, 196, 240, 0.4);
            border: none;
            cursor: pointer;
            font-family: Georgia, serif;
        }
        
        .button.edit {
            background: linear-gradient(135deg, #d4a574 0%, #c9996b 100%);
            box-shadow: 0 3px 8px rgba(212, 165, 116, 0.4);
        }
        
        .button.delete {
            background: linear-gradient(135deg, #d49999 0%, #c98a8a 100%);
            box-shadow: 0 3px 8px rgba(212, 153, 153, 0.4);
        }
        
        .button.reject {
            background: linear-gradient(135deg, #d49999 0%, #c98a8a 100%);
            box-shadow: 0 3px 8px rgba(212, 153, 153, 0.4);
        }
        
        .button.chat {
            background: linear-gradient(135deg, #7eb3d6 0%, #6ba8d1 100%);
            box-shadow: 0 3px 8px rgba(126, 179, 214, 0.4);
        }
        
        .button.interest {
            background: linear-gradient(135deg, #c4a8d6 0%, #b896d1 100%);
            box-shadow: 0 3px 8px rgba(196, 168, 214, 0.4);
        }
        
        .button:hover {
            transform: translateY(-1px);
            box-shadow: 0 5px 12px rgba(106, 106, 144, 0.3);
        }
        
        .error {
            color: #c98a8a;
            background: rgba(217, 147, 147, 0.2);
            padding: 12px;
            border-radius: 15px;
            border: 2px solid #d99393;
            margin: 15px 0;
        }
        
        .success {
            color: #7db599;
            background: rgba(125, 181, 153, 0.2);
            padding: 12px;
            border-radius: 15px;
            border: 2px solid #9dd6b8;
            margin: 15px 0;
        }
        
        .section {
            margin-bottom: 40px;
            background: rgba(255, 255, 255, 0.5);
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 4px 16px rgba(106, 106, 144, 0.1);
            border: 1px solid rgba(212, 215, 240, 0.5);
        }
        
        .course-card {
            border: 2px solid #e8eaf5;
            padding: 20px;
            margin: 15px 0;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.8);
            box-shadow: 0 4px 16px rgba(106, 106, 144, 0.1);
        }
        
        .course-card.own {
            background: rgba(212, 241, 212, 0.8);
            border-color: #b8d6b8;
        }
        
        .course-card.enrolled {
            background: rgba(212, 232, 255, 0.8);
            border-color: #b8d0ff;
        }
        
        form {
            margin-bottom: 20px;
        }
        
        em {
            color: #000000;
            font-style: italic;
        }
        
        strong {
            color: #000000;
        }
        
        /* Gentle organic shapes */
        .section:nth-child(even) {
            border-radius: 25px 15px 25px 15px;
        }
        
        .section:nth-child(odd) {
            border-radius: 15px 25px 15px 25px;
        }
        
        .course-card:nth-child(even) {
            border-radius: 25px 10px 25px 10px;
        }
        
        .course-card:nth-child(odd) {
            border-radius: 10px 25px 10px 25px;
        }
    </style>
</head>
<body>
<div class="container">
<h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></h2>
<p><a href="logout.php">Logout</a></p>

<!-- Messages -->
<?php
if(isset($_SESSION['error'])) { echo "<p class='error'>".htmlspecialchars($_SESSION['error'])."</p>"; unset($_SESSION['error']); }
if(isset($_SESSION['success'])) { echo "<p class='success'>".htmlspecialchars($_SESSION['success'])."</p>"; unset($_SESSION['success']); }
?>

<!-- Add Course Section -->
<div class="section">
<h3>Create a New Course (Become a Tutor)</h3>
<form method="post">
    Course Code: <input type="text" name="course_code" required><br>
    Description:<br>
    <textarea name="description" rows="4" required></textarea><br>
    Fees: <input type="number" name="fees" step="0.01" required><br><br>
    <input type="submit" name="add_course" value="Create Course">
</form>
</div>

<!-- All Available Courses -->
<div class="section">
<h3>All Available Courses</h3>
<?php if ($all_courses): ?>
    <?php foreach ($all_courses as $c): ?>
        <div class="course-card <?php echo ($c['tutor_id'] == $user_id) ? 'own' : ''; ?>">
            <h4><?php echo htmlspecialchars($c['course_code']); ?></h4>
            <p><strong>Tutor:</strong> <a href="profile.php?id=<?php echo $c['tutor_id']; ?>"><?php echo htmlspecialchars($c['tutor_name']); ?></a></p>
            <p><strong>Description:</strong> <?php echo htmlspecialchars($c['description']); ?></p>
            <p><strong>Fees:</strong> $<?php echo $c['fees']; ?></p>
            
            <?php if ($c['tutor_id'] == $user_id): ?>
                <p><em>This is your course</em></p>
                <a class='button edit' href='tutor_edit_course.php?id=<?php echo $c['id']; ?>'>Edit</a>
                <a class='button delete' href='?delete_course=<?php echo $c['id']; ?>' onclick='return confirm("Delete this course?")'>Delete</a>
            <?php elseif ($c['user_approved'] > 0): ?>
                <p><em>You are enrolled in this course</em></p>
                <a class='button chat' href='course_chat.php?course_id=<?php echo $c['id']; ?>&student_id=<?php echo $user_id; ?>&tutor_id=<?php echo $c['tutor_id']; ?>'>Chat with Tutor</a>
            <?php elseif ($c['user_requested'] > 0): ?>
                <p><em>Interest shown - Waiting for approval</em></p>
            <?php else: ?>
                <form method="post" style="display:inline;">
                    <input type="hidden" name="course_id" value="<?php echo $c['id']; ?>">
                    <input type="submit" name="show_interest" value="Show Interest" class="button interest" onclick="return confirm('Show interest in this course?')">
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p>No courses available yet.</p>
<?php endif; ?>
</div>

<!-- My Courses Section -->
<?php if ($my_courses): ?>
<div class="section">
<h3>My Courses (I'm the Tutor)</h3>
<table>
<tr><th>ID</th><th>Code</th><th>Description</th><th>Fees</th><th>Actions</th></tr>
<?php foreach ($my_courses as $c): ?>
    <tr>
        <td><?php echo $c['id']; ?></td>
        <td><?php echo htmlspecialchars($c['course_code']); ?></td>
        <td><?php echo htmlspecialchars($c['description']); ?></td>
        <td>$<?php echo $c['fees']; ?></td>
        <td>
            <a class='button edit' href='tutor_edit_course.php?id=<?php echo $c['id']; ?>'>Edit</a>
            <a class='button delete' href='?delete_course=<?php echo $c['id']; ?>' onclick='return confirm("Delete this course?")'>Delete</a>
        </td>
    </tr>
<?php endforeach; ?>
</table>
</div>
<?php endif; ?>

<!-- Student Requests for My Courses -->
<?php if ($requests): ?>
<div class="section">
<h3>Student Requests for My Courses</h3>
<table>
<tr><th>ID</th><th>Student Name</th><th>Student ID</th><th>Course</th><th>Status</th><th>Actions</th></tr>
<?php foreach ($requests as $r): ?>
    <?php
    $action = '';
    if ($r['status']=='pending') {
        $action = "<a class='button' href='?approve_request={$r['id']}'>Approve</a>
                   <a class='button reject' href='?reject_request={$r['id']}'>Reject</a>";
    } elseif ($r['status']=='approved') {
        $action = "<a class='button chat' href='course_chat.php?course_id={$r['course_id']}&student_id={$r['student_id']}&tutor_id={$user_id}'>Chat</a>";
    } else {
        $action = htmlspecialchars($r['status']); // rejected
    }
    ?>
    <tr>
        <td><?php echo $r['id']; ?></td>
        <td><a href="profile.php?id=<?php echo $r['student_id']; ?>"><?php echo htmlspecialchars($r['student_name']); ?></a></td>
        <td><?php echo $r['student_id']; ?></td>
        <td><?php echo htmlspecialchars($r['course_code']); ?></td>
        <td><?php echo htmlspecialchars($r['status']); ?></td>
        <td><?php echo $action; ?></td>
    </tr>
<?php endforeach; ?>
</table>
</div>
<?php endif; ?>

<!-- My Enrolled Courses -->
<?php if ($enrolled_courses): ?>
<div class="section">
<h3>My Enrolled Courses (I'm a Student)</h3>
<table>
<tr><th>Course Code</th><th>Description</th><th>Tutor</th><th>Fees</th><th>Actions</th></tr>
<?php foreach ($enrolled_courses as $c): ?>
    <tr>
        <td><?php echo htmlspecialchars($c['course_code']); ?></td>
        <td><?php echo htmlspecialchars($c['description']); ?></td>
        <td><a href="profile.php?id=<?php echo $c['tutor_id']; ?>"><?php echo htmlspecialchars($c['tutor_name']); ?></a></td>
        <td>$<?php echo $c['fees']; ?></td>
        <td>
            <a class='button chat' href='course_chat.php?course_id=<?php echo $c['id']; ?>&student_id=<?php echo $user_id; ?>&tutor_id=<?php echo $c['tutor_id']; ?>'>Chat with Tutor</a>
        </td>
    </tr>
<?php endforeach; ?>
</table>
</div>
<?php endif; ?>

</div>
</body>
</html>