<?php
session_start();

if(!isset($_SESSION["user_id"])){
    header("Location: ../public/login.php");
    exit();
}

require_once "../classes/user.php";

$userObj = new User();
$errors = [];
$success = "";

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $current_password = trim(htmlspecialchars($_POST["current_password"]));
    $new_password = trim(htmlspecialchars($_POST["new_password"]));
    $confirm_password = trim(htmlspecialchars($_POST["confirm_password"]));

    if(empty($current_password)){
        $errors["current_password"] = "Current password is required";
    }

    if(empty($new_password)){
        $errors["new_password"] = "New password is required";
    }elseif(strlen($new_password) < 6){
        $errors["new_password"] = "Password must be at least 6 characters";
    }

    if(empty($confirm_password)){
        $errors["confirm_password"] = "Confirm password is required";
    }elseif($new_password != $confirm_password){
        $errors["confirm_password"] = "Passwords do not match";
    }

    if(empty(array_filter($errors))){
        // Verify current password
        $login_user = $userObj->login($_SESSION["username"], $current_password);
        
        if(!$login_user){
            $errors["current_password"] = "Current password is incorrect";
        } else {
            // Change password
            if($userObj->changePassword($_SESSION["user_id"], $new_password)){
                unset($_SESSION["must_change_password"]);
                $_SESSION["password_changed"] = "Password changed successfully!";
                header("Location: dashboard.php");
                exit();
            } else {
                $errors["general"] = "Failed to change password. Please try again.";
            }
        }
    }
}

$is_forced = isset($_SESSION["must_change_password"]) && $_SESSION["must_change_password"] === true;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - CSM Lab System</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../modern-dashboard.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #e8f5e9 0%, #f1f8f4 100%);
        }
        .password-container {
            max-width: 500px;
            margin: 5rem auto;
            background: white;
            padding: 2.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.1);
        }
        .page-title {
            color: #2e7d32;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
            font-weight: 700;
            text-align: center;
        }
        .page-subtitle {
            color: #999;
            text-align: center;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
        .warning-box {
            background: #fff3cd;
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid #ffc107;
            margin-bottom: 2rem;
        }
        .warning-box h3 {
            margin: 0 0 0.5rem 0;
            color: #856404;
            font-size: 1rem;
        }
        .warning-box p {
            margin: 0.3rem 0;
            color: #856404;
            font-size: 0.9rem;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #2c3e50;
        }
        .required {
            color: #d32f2f;
        }
        .form-group input {
            width: 100%;
            padding: 0.9rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
            transition: border-color 0.3s;
        }
        .form-group input:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }
        .form-hint {
            color: #999;
            font-size: 0.85rem;
            margin-top: 0.3rem;
        }
        .error-message {
            color: #d32f2f;
            font-size: 0.85rem;
            margin-top: 0.3rem;
        }
        .general-error {
            background: #ffebee;
            color: #c62828;
            padding: 1rem;
            border-radius: 6px;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }
        .submit-btn {
            width: 100%;
            background: linear-gradient(135deg, #2e7d32 0%, #388e3c 100%);
            color: white;
            padding: 0.95rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 1rem;
        }
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(46, 125, 50, 0.3);
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 1.5rem;
            color: #2e7d32;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s;
        }
        .back-link:hover {
            color: #1b5e20;
        }
        .forced-message {
            text-align: center;
            color: #999;
            font-size: 0.9rem;
            margin-top: 1rem;
        }
    </style>
</head>
<body class="modern-body">

<div class="password-container">
    <h1 class="page-title">🔐 Change Password</h1>
    <p class="page-subtitle">Update your account security</p>
    
    <?php if($is_forced): ?>
        <div class="warning-box">
            <h3>⚠️ Password Change Required</h3>
            <p>You are using a default password. For security reasons, you must change your password before continuing.</p>
        </div>
    <?php endif; ?>
    
    <?php if(isset($errors["general"])): ?>
        <div class="general-error">
            ⚠️ <?= htmlspecialchars($errors["general"]) ?>
        </div>
    <?php endif; ?>
    
    <form action="" method="post">
        <div class="form-group">
            <label for="current_password">Current Password <span class="required">*</span></label>
            <input type="password" name="current_password" id="current_password" required>
            <?php if(isset($errors["current_password"])): ?>
                <div class="error-message"><?= htmlspecialchars($errors["current_password"]) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="new_password">New Password <span class="required">*</span></label>
            <input type="password" name="new_password" id="new_password" required>
            <div class="form-hint">Must be at least 6 characters</div>
            <?php if(isset($errors["new_password"])): ?>
                <div class="error-message"><?= htmlspecialchars($errors["new_password"]) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm New Password <span class="required">*</span></label>
            <input type="password" name="confirm_password" id="confirm_password" required>
            <?php if(isset($errors["confirm_password"])): ?>
                <div class="error-message"><?= htmlspecialchars($errors["confirm_password"]) ?></div>
            <?php endif; ?>
        </div>

        <button type="submit" class="submit-btn">✓ Change Password</button>
    </form>
    
    <?php if(!$is_forced): ?>
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    <?php else: ?>
        <p class="forced-message">You must change your password to continue using the system</p>
    <?php endif; ?>
</div>

</body>
</html>
