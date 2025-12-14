<?php
session_start();

require_once "../classes/user.php";

$userObj = new User();
$errors = [];
$message = "";

if(!isset($_SESSION['reset_email'])){
    header("Location: forgot_password.php");
    exit();
}

$email = $_SESSION['reset_email'];

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $reset_code = trim(htmlspecialchars($_POST["reset_code"]));
    
    if(empty($reset_code)){
        $errors["reset_code"] = "Verification code is required";
    } else {
        try {
            $conn = $userObj->connect();
            $query = "SELECT id, username, reset_code, reset_code_expires_at FROM user WHERE email = :email AND reset_code = :code LIMIT 1";
            $stmt = $conn->prepare($query);
            $stmt->execute([':email' => $email, ':code' => $reset_code]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if($user){
                // Check if code is still valid
                $current_time = new DateTime();
                $expiry_time = new DateTime($user['reset_code_expires_at']);
                
                if($current_time > $expiry_time){
                    $errors["reset_code"] = "Code has expired. Please request a new password reset.";
                } else {
                    // Code is valid, redirect to password reset page
                    $_SESSION['reset_user_id'] = $user['id'];
                    $_SESSION['reset_verified'] = true;
                    header("Location: reset_password.php");
                    exit();
                }
            } else {
                $errors["reset_code"] = "Invalid verification code";
            }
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
    <title>Verify Reset Code - CSM Lab Borrowing System</title>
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
        .login-container input[type="text"] {
            width: 100%;
            padding: 12px 15px;
            margin-bottom: 18px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
            transition: all 0.3s ease;
            text-align: center;
            letter-spacing: 2px;
            font-weight: bold;
            font-size: 18px;
        }
        .login-container input[type="text"]:focus {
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
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            border-left: 4px solid #28a745;
            text-align: center;
        }
        .error-message {
            color: #d32f2f;
            font-size: 12px;
            margin-top: 5px;
        }
        .timer {
            text-align: center;
            font-size: 14px;
            color: #d32f2f;
            font-weight: bold;
            margin-bottom: 15px;
        }
        .info-text {
            background: #e3f2fd;
            color: #1565c0;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 12px;
            border-left: 4px solid #1976d2;
            text-align: center;
        }
    </style>
</head>
<body class="login-page">

<div class="login-container">
    <h1>CSM Laboratory Apparatus Borrowing System</h1>
    <h2>Verify Code</h2>
    
    <div class="info-text">
        Verification code sent to: <?= htmlspecialchars($email) ?>
    </div>
    
    <div class="timer">
        Code expires in: <span id="countdown">5:00</span>
    </div>
    
    <?php if(isset($errors["general"])): ?>
        <div style="background: #ffebee; color: #c62828; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 12px; border-left: 4px solid #f44336;">
            <?= htmlspecialchars($errors["general"]) ?>
        </div>
    <?php endif; ?>
    
    <form action="verify_reset_code.php" method="POST">
        <label for="reset_code">Enter 6-Digit Code <span style="color: red;">*</span></label>
        <input type="text" id="reset_code" name="reset_code" placeholder="000000" maxlength="6" inputmode="numeric" required>
        <?php if(isset($errors["reset_code"])): ?>
            <p class="error-message"><?= htmlspecialchars($errors["reset_code"]) ?></p>
        <?php endif; ?>
        
        <input type="submit" value="Verify Code">
    </form>

    <p><a href="forgot_password.php">Request New Code</a></p>
</div>

<script>
    // Countdown timer - 5 minutes (300 seconds)
    let timeLeft = 300;
    
    function updateCountdown() {
        const minutes = Math.floor(timeLeft / 60);
        const seconds = timeLeft % 60;
        const display = minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
        document.getElementById('countdown').textContent = display;
        
        if(timeLeft <= 0) {
            document.querySelector('input[type="submit"]').disabled = true;
            document.querySelector('input[type="submit"]').style.opacity = '0.5';
            document.getElementById('countdown').style.color = '#d32f2f';
            document.getElementById('countdown').textContent = 'EXPIRED';
        } else {
            timeLeft--;
            setTimeout(updateCountdown, 1000);
        }
    }
    
    updateCountdown();
</script>

</body>
</html>
