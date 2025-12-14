<?php
session_start();

require_once "../vendor/autoload.php";
require_once "../classes/user.php";
require_once "../config/email_config.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$userObj = new User();
$message = "";
$errors = [];

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $email = trim(htmlspecialchars($_POST["email"]));
    
    if(empty($email)){
        $errors["email"] = "Email is required";
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $errors["email"] = "Invalid email format";
    } else {
        try {
            $conn = $userObj->connect();
            $query = "SELECT id, username, email FROM user WHERE email = :email LIMIT 1";
            $stmt = $conn->prepare($query);
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if($user){
                // Generate 6-digit verification code
                $reset_code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
                $code_expiry = date('Y-m-d H:i:s', strtotime('+5 minutes'));
                
                // Save code to database
                $updateQuery = "UPDATE user SET reset_code = :reset_code, reset_code_expires_at = :expiry WHERE id = :id";
                $updateStmt = $conn->prepare($updateQuery);
                $updateStmt->execute([
                    ':reset_code' => $reset_code,
                    ':expiry' => $code_expiry,
                    ':id' => $user['id']
                ]);
                
                // Send email with verification code
                try {
                    // Check if SMTP credentials are configured
                    if(empty(SMTP_USERNAME) || empty(SMTP_PASSWORD)){
                        // For testing/demo: skip email and just show success message
                        error_log("WARNING: SMTP credentials not configured. Email not sent for reset code: {$reset_code}");
                        $_SESSION['reset_email'] = $email;
                        header("Location: verify_reset_code.php");
                        exit();
                    } else {
                        $mail = new PHPMailer(true);
                        $mail->isSMTP();
                        $mail->Host = SMTP_HOST;
                        $mail->SMTPAuth = true;
                        $mail->Username = SMTP_USERNAME;
                        $mail->Password = SMTP_PASSWORD;
                        $mail->SMTPSecure = SMTP_ENCRYPTION;
                        $mail->Port = SMTP_PORT;
                        
                        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
                        $mail->addAddress($email);
                        $mail->isHTML(true);
                        $mail->Subject = 'Password Reset Code - CSM Laboratory Apparatus Borrowing System';
                        $mail->Body = "
                        <h2>Password Reset Request</h2>
                        <p>Hello {$user['username']},</p>
                        <p>Your password reset code is:</p>
                        <h1 style='color: #2e7d32; font-size: 36px; letter-spacing: 5px;'>{$reset_code}</h1>
                        <p><strong>This code will expire in 5 minutes.</strong></p>
                        <p>If you did not request a password reset, please ignore this email.</p>
                        <br>
                        <p>CSM Laboratory Apparatus Borrowing System</p>
                        ";
                        
                        $mail->send();
                        
                        // Store email in session and redirect to verification page
                        $_SESSION['reset_email'] = $email;
                        header("Location: verify_reset_code.php");
                        exit();
                    }
                } catch(Exception $e) {
                    error_log("Email Error: " . $e->getMessage());
                    $errors["general"] = "Error sending email: " . $e->getMessage();
                }
            } else {
                // Security: Don't reveal if email exists
                $message = "If an account exists with this email, you will receive password reset instructions.";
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
    <title>Forgot Password - CSM Lab Borrowing System</title>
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
        .login-container input[type="email"] {
            width: 100%;
            padding: 12px 15px;
            margin-bottom: 18px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
            transition: all 0.3s ease;
        }
        .login-container input[type="email"]:focus {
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
    </style>
</head>
<body class="login-page">

<div class="login-container">
    <h1>CSM Laboratory Apparatus Borrowing System</h1>
    <h2>Reset Password</h2>
    
    <?php if($message): ?>
        <div class="success-message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
    
    <form action="forgot_password.php" method="POST">
        <label for="email">Email Address <span style="color: red;">*</span></label>
        <input type="email" id="email" name="email" placeholder="Enter your email" required>
        <?php if(isset($errors["email"])): ?>
            <p class="error-message"><?= $errors["email"] ?></p>
        <?php endif; ?>
        
        <input type="submit" value="Send Reset Link">
    </form>

    <p>Remember your password? <a href="login.php">Back to Login</a></p>
</div>

</body>
</html>
