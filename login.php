<?php 
session_start(); 
require 'db_connect.php';  

$error = "";  

// Handle Login 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {     
    $id = trim($_POST['login_id']);     
    $password = trim($_POST['login_password']);      
    
    if (empty($id) || empty($password)) {         
        $error = "Both ID and Password are required.";     
    } else {         
        $stmt = $conn->prepare("SELECT id, name, email, password, role, status FROM users WHERE id = ?");         
        $stmt->bind_param("i", $id);         
        $stmt->execute();         
        $stmt->store_result();         
        $stmt->bind_result($uid, $uname, $uemail, $hashed_pass, $urole, $ustatus);          
        
        if ($stmt->num_rows == 1) {             
            $stmt->fetch();              
            
            // Check password (plain text or hashed)             
            if ($password === $hashed_pass || password_verify($password, $hashed_pass)) {
                $_SESSION['user_id'] = $uid;                 
                $_SESSION['user_name'] = $uname;                 
                $_SESSION['user_email'] = $uemail;                 
                $_SESSION['user_role'] = $urole;                  
                
                // Admin recognition                 
                if ($uid == 23301288 && $uemail == 'pallab.roy@g.bracu.ac.bd') {                     
                    header("Location: admin_panel.php"); // Admin dashboard                 
                } else {                     
                    header("Location: index.php"); // Normal user dashboard                 
                }                 
                exit();             
            } else {                 
                $error = "Incorrect password.";             
            }         
        } else {             
            $error = "ID not found.";         
        }         
        $stmt->close();     
    } 
} 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BRACU Platform - Login</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
        }

        .container {
            max-width: 420px;
            width: 100%;
            background: rgba(248, 248, 255, 0.9);
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 2px solid rgba(75, 85, 135, 0.1);
            position: relative;
        }

        .logo {
            text-align: center;
            margin-bottom: 25px;
        }

        .logo i {
            font-size: 2.5em;
            color: #4B5587;
        }

        h2 {
            text-align: center;
            color: #2F4F4F;
            margin-bottom: 30px;
            font-weight: normal;
            font-size: 1.8em;
            font-family: 'Georgia', serif;
        }

        .bracu-brand {
            text-align: center;
            margin-bottom: 20px;
            color: #4B5587;
            font-size: 14px;
            font-weight: normal;
            letter-spacing: 1px;
            font-family: 'Georgia', serif;
        }

        .welcome-text {
            text-align: center;
            color: #6A7B8A;
            margin-bottom: 25px;
            font-size: 14px;
            line-height: 1.5;
            font-style: italic;
        }

        .form-group {
            position: relative;
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2F4F2F;
            font-weight: normal;
            font-size: 14px;
            font-family: 'Georgia', serif;
        }

        .form-group i {
            position: absolute;
            left: 15px;
            top: 65%;
            transform: translateY(-50%);
            color: #8B4513;
            z-index: 2;
        }

        input[type=number], input[type=password] {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid #D2B48C;
            border-radius: 8px;
            font-size: 16px;
            background: #FFFEF7;
            font-family: 'Georgia', serif;
            transition: border-color 0.3s ease;
        }

        input[type=number]:focus, input[type=password]:focus {
            outline: none;
            border-color: #8B4513;
            background: #FFFFFF;
        }

        input[type=submit] {
            background: linear-gradient(to bottom, #CD853F, #8B4513);
            color: #FFF8DC;
            padding: 14px;
            border: none;
            border-radius: 8px;
            width: 100%;
            cursor: pointer;
            font-size: 16px;
            font-weight: normal;
            font-family: 'Georgia', serif;
            margin-top: 10px;
            transition: background 0.3s ease;
        }

        input[type=submit]:hover {
            background: linear-gradient(to bottom, #8B4513, #654321);
        }

        .error {
            color: #B22222;
            background: rgba(255, 182, 193, 0.3);
            border: 1px solid rgba(178, 34, 34, 0.3);
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 20px;
            text-align: center;
            font-family: 'Georgia', serif;
        }

        .register-link {
            text-align: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #D2B48C;
        }

        .register-link a {
            color: #8B4513;
            text-decoration: none;
            font-family: 'Georgia', serif;
            transition: color 0.3s ease;
        }

        .register-link a:hover {
            color: #654321;
            text-decoration: underline;
        }

        /* Responsive design */
        @media (max-width: 480px) {
            .container {
                margin: 20px;
                padding: 30px 25px;
            }
            
            h2 {
                font-size: 1.5em;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <i class="fas fa-graduation-cap"></i>
        </div>
        
        <div class="bracu-brand">BRAC University</div>
        
        <h2>Welcome Back</h2>
        
        <div class="welcome-text">
            Please sign in to access your BRACU Platform account
        </div>

        <?php if ($error) echo "<div class='error'><i class='fas fa-exclamation-triangle'></i> ".htmlspecialchars($error)."</div>"; ?>

        <form method="post" action="">
            <div class="form-group">
                <label for="login_id">Student/Alumni ID</label>
                <input type="number" name="login_id" id="login_id" required>
                <i class="fas fa-id-card"></i>
            </div>
            
            <div class="form-group">
                <label for="login_password">Password</label>
                <input type="password" name="login_password" id="login_password" required>
                <i class="fas fa-lock"></i>
            </div>
            
            <input type="submit" value="Sign In">
        </form>

        <div class="register-link">
            <p>Not a member? <a href="register.php">Create your account</a></p>
        </div>
    </div>
</body>
</html>