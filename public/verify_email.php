<?php
session_start();
require_once('../classes/user.php');

$userObj = new User();
$errors = [];
$success = "";

// If user came from registration, username is in session
$username = $_SESSION['temp_username'] ?? "";

// Handle resend code request
if(isset($_POST['resend_code']) && !empty($_POST['username'])) {
    $resend_username = trim(htmlspecialchars($_POST["username"]));
    
    if($userObj->resendVerificationCode($resend_username)) {
        $success = "A new verification code has been sent to your email!";
    } else {
        $errors["resend"] = "Failed to resend code. Please try registering again.";
    }
}

// Handle verification
if($_SERVER["REQUEST_METHOD"] == "POST" && !isset($_POST['resend_code'])){
    $username = trim(htmlspecialchars($_POST["username"]));
    $verification_code = trim(htmlspecialchars($_POST["verification_code"]));

    if(empty($username)){
        $errors["username"] = "Username is required";
    }

    if(empty($verification_code)){
        $errors["verification_code"] = "Verification code is required";
    }

    if(empty(array_filter($errors))){
        // Check if code expired first
        if($userObj->isCodeExpired($username)){
            $errors["verify"] = "Verification code has expired. Please click 'Resend Code' below.";
        } else {
            if($userObj->verifyAccount($username, $verification_code)){
                $_SESSION['registration_success'] = "Account verified successfully! You can now login.";
                unset($_SESSION['temp_username']);
                header("Location: login.php");
                exit();
            } else {
                $errors["verify"] = "Invalid username or verification code";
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
    <title>Verify Email - CSM Lab Borrowing System</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        label{ display: block; margin-top: 10px; }
        span{ color: red; }
        p.error{ color: red; margin: 5px 0; font-size: 14px; }
        p.success{ color: green; margin: 5px 0; font-size: 14px; background: #d4edda; padding: 10px; border-radius: 5px; text-align: center; }
        .info-box {
            background: #e3f2fd;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #2196f3;
        }
        .info-box p {
            margin: 5px 0;
            font-size: 14px;
            color: #1565c0;
        }
        .warning-box {
            background: #fff3cd;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #ffc107;
        }
        .warning-box p {
            margin: 5px 0;
            font-size: 14px;
            color: #856404;
        }
        .resend-form {
            text-align: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
        }
        .resend-btn {
            background: #2196f3;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        .resend-btn:hover {
            background: #1976d2;
        }
    </style>
</head>
<body class="login-page">
<div class="login-container">
    <h1>CSM Laboratory Apparatus Borrowing System</h1>
    <h2>Verify Your Email</h2>
   
    <?php if(isset($_SESSION['registration_success'])): ?>
        <div class="info-box">
            <p><?php echo htmlspecialchars($_SESSION['registration_success']); unset($_SESSION['registration_success']); ?></p>
        </div>
    <?php endif; ?>
   
    <?php if(!empty($success)): ?>
        <p class="success"><?= $success ?></p>
    <?php endif; ?>
   
    <div class="info-box">
        <p>📧 Please check your email for the 6-digit verification code.</p>
        <p>The code was sent to the email address you provided during registration.</p>
    </div>
   
    <div class="warning-box">
        <p>⏰ <strong>Important:</strong> Your verification code will expire in 10 minutes!</p>
    </div>
   
    <?php if(isset($errors["verify"])){ ?>
        <p class="error" style="text-align: center;"><?= $errors["verify"] ?></p>
    <?php } ?>
   
    <?php if(isset($errors["resend"])){ ?>
        <p class="error" style="text-align: center;"><?= $errors["resend"] ?></p>
    <?php } ?>
   
    <form action="" method="post">
        <label for="username">Username <span>*</span></label>
        <input type="text" name="username" id="username" value="<?= $username ?>" required>
        <p class="error"><?= $errors["username"] ?? "" ?></p>

        <label for="verification_code">Verification Code <span>*</span></label>
        <input type="text" name="verification_code" id="verification_code" maxlength="6" placeholder="Enter 6-digit code" required>
        <p class="error"><?= $errors["verification_code"] ?? "" ?></p>

        <input type="submit" value="Verify Account">
    </form>

    <div class="resend-form">
        <p style="color: #666; font-size: 14px; margin-bottom: 10px;">Didn't receive the code or it expired?</p>
        <form action="" method="post" style="display: inline;">
            <input type="hidden" name="username" value="<?= $username ?>">
            <button type="submit" name="resend_code" class="resend-btn">🔄 Resend Code</button>
        </form>
    </div>

    <p style="margin-top: 20px;">
        Already verified? <a href="login.php">Login here</a>
    </p>
</div>
</body>
</html>
