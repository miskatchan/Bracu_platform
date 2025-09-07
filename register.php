<?php
session_start();
require 'db_connect.php';

$error = $success = "";

// Handle Registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['reg_id']);
    $name = trim($_POST['reg_name']);
    $email = trim($_POST['reg_email']);
    $password = trim($_POST['reg_password']);

    if (empty($id) || empty($name) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } else {
        // Check if ID or Email exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE id = ? OR email = ?");
        $stmt->bind_param("is", $id, $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "User ID or Email already exists.";
        } else {
            $stmt->close();
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user with pending status for approval
            $stmt = $conn->prepare("INSERT INTO users (id, name, email, password, role, status, created_at) VALUES (?, ?, ?, ?, 'student', 'pending', NOW())");
            $stmt->bind_param("isss", $id, $name, $email, $hashed_password);
            if ($stmt->execute()) {
                $success = "Registration successful! Your account is pending admin approval. You will be able to log in once approved.";
            } else {
                $error = "Error registering user. Please try again.";
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>BRACU Platform - Register</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .container {
            max-width: 500px;
            width: 100%;
            background: rgba(240, 248, 255, 0.9);
            padding: 40px;
            border-radius: 25px;
            box-shadow: 0 8px 32px rgba(106, 106, 144, 0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        h2 {
            color: #000000;
            margin-bottom: 30px;
            font-size: 2.2rem;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        
        input[type=text], input[type=number], input[type=password] {
            width: 100%;
            padding: 15px;
            margin: 10px 0;
            border: 2px solid #d4d7f0;
            border-radius: 15px;
            font-family: Georgia, serif;
            font-size: 16px;
            background: rgba(255, 255, 255, 0.8);
            color: #000000;
        }
        
        input[type=text]:focus, input[type=number]:focus, input[type=password]:focus {
            outline: none;
            border-color: #a8b3e6;
            background: rgba(255, 255, 255, 0.95);
        }
        
        input[type=submit] {
            background: linear-gradient(135deg, #a8b3e6 0%, #9bb0e6 100%);
            color: white;
            padding: 15px 24px;
            border: none;
            cursor: pointer;
            width: 100%;
            font-weight: bold;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.2);
            border-radius: 20px;
            box-shadow: 0 4px 12px rgba(168, 179, 230, 0.3);
            font-size: 16px;
            font-family: Georgia, serif;
            margin-top: 15px;
        }
        
        input[type=submit]:hover {
            background: linear-gradient(135deg, #9bb0e6 0%, #a8b3e6 100%);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(168, 179, 230, 0.4);
        }
        
        .error {
            color: #c98a8a;
            background: rgba(217, 147, 147, 0.2);
            padding: 15px;
            border-radius: 15px;
            border: 2px solid #d99393;
            margin: 15px 0;
            font-weight: bold;
        }
        
        .success {
            color: #7db599;
            background: rgba(125, 181, 153, 0.2);
            padding: 15px;
            border-radius: 15px;
            border: 2px solid #9dd6b8;
            margin: 15px 0;
            font-weight: bold;
        }
        
        a {
            color: #000000;
            text-decoration: none;
            font-weight: bold;
        }
        
        a:hover {
            text-decoration: underline;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #000000;
            font-size: 16px;
        }
        
        .login-link {
            text-align: center;
            margin-top: 25px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.5);
            border-radius: 15px;
            border: 1px solid rgba(212, 215, 240, 0.5);
        }
        
        .form-section {
            background: rgba(255, 255, 255, 0.5);
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 4px 16px rgba(106, 106, 144, 0.1);
            border: 1px solid rgba(212, 215, 240, 0.5);
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Register for BRACU Platform</h2>

        <?php 
        if ($error) echo "<p class='error'>".htmlspecialchars($error)."</p>"; 
        if ($success) echo "<p class='success'>".$success."</p>"; 
        ?>

        <div class="form-section">
            <form method="post" action="">
                <div class="form-group">
                    <label for="reg_id">Student/Employee ID:</label>
                    <input type="number" id="reg_id" name="reg_id" placeholder="Enter your ID number" required>
                </div>
                
                <div class="form-group">
                    <label for="reg_name">Full Name:</label>
                    <input type="text" id="reg_name" name="reg_name" placeholder="Enter your full name" required>
                </div>
                
                <div class="form-group">
                    <label for="reg_email">Email Address:</label>
                    <input type="text" id="reg_email" name="reg_email" placeholder="Enter your email address" required>
                </div>
                
                <div class="form-group">
                    <label for="reg_password">Password:</label>
                    <input type="password" id="reg_password" name="reg_password" placeholder="Create a strong password" required>
                </div>
                
                <input type="submit" value="Create Account">
            </form>
        </div>

        <div class="login-link">
            <p>Already have an account? <a href="login.php">Sign in here</a></p>
        </div>
    </div>
</body>
</html>

