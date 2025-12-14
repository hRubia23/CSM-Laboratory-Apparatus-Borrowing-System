<?php
session_start();

// If already logged in as admin/staff, redirect to dashboard
if(isset($_SESSION["user_id"]) && ($_SESSION["role"] == "admin" || $_SESSION["role"] == "staff")){
    header("Location: dashboard.php");
    exit();
}

require_once "../classes/user.php";

$userObj = new User();
$user = [];
$errors = [];
$lockout_time = 15; // minutes
$max_attempts = 5;

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $user["username"] = trim(htmlspecialchars($_POST["username"]));
    $user["password"] = trim(htmlspecialchars($_POST["password"]));
    $ip_address = $_SERVER['REMOTE_ADDR'];

    if(empty($user["username"])){
        $errors["username"] = "Username is required";
    }

    if(empty($user["password"])){
        $errors["password"] = "Password is required";
    }

    if(empty(array_filter($errors))){
        // Check login attempts
        $recent_attempts = $userObj->getRecentLoginAttempts($user["username"], $lockout_time);
        
        if($recent_attempts >= $max_attempts){
            $errors["login"] = "Too many failed login attempts. Please try again after {$lockout_time} minutes.";
        } else {
            $login_user = $userObj->login($user["username"], $user["password"]);

            if($login_user){
                // Check if account is verified
                if($login_user["is_verified"] == 0){
                    $errors["login"] = "Account not verified. Please check your email for the verification code.";
                    $userObj->recordLoginAttempt($user["username"], $ip_address);
                } else {
                    // Check if user is admin or staff
                    if($login_user["role"] != "admin" && $login_user["role"] != "staff"){
                        $errors["login"] = "Access denied. This portal is for administrators only.";
                        $userObj->recordLoginAttempt($user["username"], $ip_address);
                    } else {
                        // Successful login - clear attempts
                        $userObj->clearLoginAttempts($user["username"]);
                        
                        $_SESSION["user_id"] = $login_user["id"];
                        $_SESSION["username"] = $login_user["username"];
                        $_SESSION["role"] = $login_user["role"];
                        
                        // Check if user must change password
                        if($login_user["must_change_password"] == 1){
                            $_SESSION["must_change_password"] = true;
                            header("Location: ../student/change_password.php");
                        } else {
                            header("Location: dashboard.php");
                        }
                        exit();
                    }
                }
            } else {
                $remaining = $max_attempts - $recent_attempts - 1;
                $errors["login"] = "Invalid username or password. ({$remaining} attempts remaining)";
                $userObj->recordLoginAttempt($user["username"], $ip_address);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - CSM Lab System</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        body {
            background: linear-gradient(rgba(46, 125, 50, 0.85), rgba(27, 94, 32, 0.85)),
                        url('https://images.unsplash.com/photo-1532094349884-543bc11b234d?w=1920&q=80') center/cover no-repeat fixed;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .login-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
            width: 100%;
            max-width: 400px;
        }
        .login-container h1 {
            color: #333;
            text-align: center;
            margin-bottom: 10px;
            font-size: 28px;
        }
        .login-container p {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            box-sizing: border-box;
            transition: border-color 0.3s;
        }
        input[type="text"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #2e7d32;
        }
        .error-message {
            color: #d32f2f;
            font-size: 14px;
            margin-top: 5px;
        }
        .login-btn {
            width: 100%;
            padding: 12px;
            background: #66bb6a;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        .login-btn:hover {
            background: #4caf50;
        }
        .login-btn:active {
            transform: scale(0.98);
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #f44336;
        }
        .footer-links {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }
        .footer-links a {
            color: #667eea;
            text-decoration: none;
        }
        .footer-links a:hover {
            text-decoration: underline;
        }
        .badge-admin {
            background: #ff5722;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            display: inline-block;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="login-container">
    <h1>Admin Portal</h1>
    <p>CSM Laboratory Borrowing Apparatus</p>

    <?php if(!empty(array_filter($errors))): ?>
        <div class="alert-error">
            <?php foreach($errors as $error): ?>
                <div><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= htmlspecialchars($user["username"] ?? "") ?>" required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button type="submit" class="login-btn">Sign In</button>
    </form>

    <div class="footer-links">
        <p style="margin-top: 15px; color: #999; font-size: 12px;">Admin accounts are created by administrators only.</p>
    </div>
</div>

</body>
</html>
