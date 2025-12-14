<?php
session_start();

require_once "../classes/user.php";

$userObj = new User();
$errors = [];

if(!isset($_SESSION['reset_verified']) || !isset($_SESSION['reset_user_id'])){
    header("Location: forgot_password.php");
    exit();
}

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $new_password = trim($_POST["new_password"]);
    $confirm_password = trim($_POST["confirm_password"]);
    
    if(empty($new_password)){
        $errors["new_password"] = "Password is required";
    } elseif(strlen($new_password) < 6){
        $errors["new_password"] = "Password must be at least 6 characters";
    }
    
    if(empty($confirm_password)){
        $errors["confirm_password"] = "Please confirm your password";
    }
    
    if(!empty($new_password) && !empty($confirm_password) && $new_password !== $confirm_password){
        $errors["confirm_password"] = "Passwords do not match";
    }
    
    if(empty($errors)){
        try {
            $conn = $userObj->connect();
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $updateQuery = "UPDATE user SET password = :password, reset_code = NULL, reset_code_expires_at = NULL WHERE id = :id";
            $updateStmt = $conn->prepare($updateQuery);
            $updateStmt->execute([
                ':password' => $hashed_password,
                ':id' => $_SESSION['reset_user_id']
            ]);
            
            // Clear session
            unset($_SESSION['reset_email']);
            unset($_SESSION['reset_user_id']);
            unset($_SESSION['reset_verified']);
            
            // Redirect to login with success message
            $_SESSION['password_reset_success'] = true;
            header("Location: login.php");
            exit();
        } catch(Exception $e) {
            $errors["general"] = "An error occurred. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - CSM Lab Borrowing System</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        body.login-page {
            background: linear-gradient(rgba(46, 125, 50, 0.85), rgba(27, 94, 32, 0.85)),
                        url('https://images.unsplash.com/photo-1532094349884-543bc11b234d?w=1920&q=80') center/cover no-repeat fixed;
            padding: 0;
        }
        .login-container {
            background: white;
            padding: 40px 45px;
            border-radius: 20px;
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.2);
            max-width: 350px;
            width: 100%;
            margin: auto;
        }
        .login-container h1 {
            color: #2e7d32;
            text-align: center;
            margin-bottom: 5px;
            font-size: 26px;
            font-weight: 700;
        }
        .login-container h2 {
            color: #333;
            text-align: center;
            margin-bottom: 30px;
            border: none;
            font-size: 16px;
            font-weight: 400;
        }
        .login-container label {
            color: #666;
            font-weight: 500;
            font-size: 13px;
            margin-bottom: 8px;
            display: block;
        }
        .login-container input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            margin-bottom: 18px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
            transition: all 0.3s ease;
        }
        .login-container input[type="password"]:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }
        .login-container input[type="submit"] {
            width: 100%;
            padding: 14px 28px;
            background: linear-gradient(135deg, #66bb6a 0%, #4caf50 100%);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 700;
            margin-top: 20px;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
            letter-spacing: 1px;
            text-transform: uppercase;
            transition: all 0.3s ease;
        }
        .login-container input[type="submit"]:hover {
            background: linear-gradient(135deg, #4caf50 0%, #388e3c 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.4);
        }
        .login-container p {
            text-align: center;
            margin-top: 20px;
            margin-bottom: 0;
            color: #777;
            font-size: 13px;
            line-height: 1.5;
        }
        .login-container a {
            color: #2e7d32;
            text-decoration: none;
            font-weight: 600;
        }
        .login-container a:hover {
            color: #1b5e20;
            text-decoration: underline;
        }
        .error-message {
            color: #d32f2f;
            font-size: 12px;
            margin-top: 5px;
        }
    </style>
</head>
<body class="login-page">

<div class="login-container">
    <h1>CSM Laboratory Apparatus Borrowing System</h1>
    <h2>Create New Password</h2>
    
    <?php if(isset($errors["general"])): ?>
        <div style="background: #ffebee; color: #c62828; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 12px; border-left: 4px solid #f44336;">
            <?= htmlspecialchars($errors["general"]) ?>
        </div>
    <?php endif; ?>
    
    <form action="reset_password.php" method="POST">
        <label for="new_password">New Password <span style="color: red;">*</span></label>
        <input type="password" id="new_password" name="new_password" placeholder="Enter new password" required>
        <?php if(isset($errors["new_password"])): ?>
            <p class="error-message"><?= htmlspecialchars($errors["new_password"]) ?></p>
        <?php endif; ?>
        
        <label for="confirm_password">Confirm Password <span style="color: red;">*</span></label>
        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required>
        <?php if(isset($errors["confirm_password"])): ?>
            <p class="error-message"><?= htmlspecialchars($errors["confirm_password"]) ?></p>
        <?php endif; ?>
        
        <input type="submit" value="Reset Password">
    </form>

    <p><a href="login.php">Back to Login</a></p>
</div>

</body>
</html>
