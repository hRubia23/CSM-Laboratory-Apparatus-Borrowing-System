<?php
session_start();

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
                    // Check if user is admin/staff - redirect to admin portal
                    if($login_user["role"] == "admin" || $login_user["role"] == "staff"){
                        $errors["login"] = "Please use the Admin Portal to login.";
                        echo "<script>
                            setTimeout(() => {
                                window.location.href = '../admin/login.php';
                            }, 2000);
                        </script>";
                        exit();
                    }
                    
                    // Successful login - clear attempts
                    $userObj->clearLoginAttempts($user["username"]);
                    
                    $_SESSION["user_id"] = $login_user["id"];
                    $_SESSION["username"] = $login_user["username"];
                    $_SESSION["role"] = $login_user["role"];
                    
                    // Check if user must change password
                    if($login_user["must_change_password"] == 1){
                        $_SESSION["must_change_password"] = true;
                        header("Location: ../student/change_password.php");
                        exit();
                    }
                    
                    header("Location: ../student/dashboard.php");
                    exit();
                }
            }else{
                $errors["login"] = "Invalid username or password";
                $userObj->recordLoginAttempt($user["username"], $ip_address);
                
                $remaining_attempts = $max_attempts - ($recent_attempts + 1);
                if($remaining_attempts > 0 && $remaining_attempts < $max_attempts){
                    $errors["login"] .= " ({$remaining_attempts} attempts remaining)";
                }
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
    <title>Login - CSM Lab Borrowing System</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        p.error{ color: red; margin: 10px 0; text-align: center; }
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 12px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            border-left: 4px solid #28a745;
            text-align: center;
            animation: fadeIn 0.5s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="login-page">

<div class="login-container">
    <h1>CSM Laboratory Apparatus Borrowing System</h1>
    <h2>Student Login</h2>
    
    <?php if(isset($_SESSION['registration_success'])): ?>
        <div class="success-message">
            <?php 
            echo htmlspecialchars($_SESSION['registration_success']); 
            unset($_SESSION['registration_success']);
            ?>
        </div>
    <?php endif; ?>
    
    <?php if(isset($_SESSION['password_reset_success'])): ?>
        <div class="success-message">
            Password reset successful! Please login with your new password.
            <?php 
            unset($_SESSION['password_reset_success']);
            ?>
        </div>
    <?php endif; ?>
    
    <?php if(isset($errors["login"])){ ?>
        <p class="error"><?= $errors["login"] ?></p>
    <?php } ?>
    
    <form action="login.php" method="POST">
        <label>Username <span style="color: red;">*</span></label>
        <input type="text" name="username" value="<?= $user["username"] ?? "" ?>">
        <?php if(isset($errors["username"])){ ?>
            <p class="error"><?= $errors["username"] ?></p>
        <?php } ?>

        <label>Password <span style="color: red;">*</span></label>
        <input type="password" name="password">
        <?php if(isset($errors["password"])){ ?>
            <p class="error"><?= $errors["password"] ?></p>
        <?php } ?>

        <input type="submit" value="Login">
    </form>

    <p>Don't have an account? <a href="register.php">Register here</a></p>
    <p style="margin-top: 15px; font-size: 13px;">
        <a href="forgot_password.php">Forgot Password?</a>
    </p>
</div>

</body>
</html>
