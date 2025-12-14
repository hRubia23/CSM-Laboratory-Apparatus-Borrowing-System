<?php

require_once "../database.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class User extends Database {

    public $id = "";
    public $username = "";
    public $email = "";
    public $password = "";
    public $full_name = "";
    public $role = "";
    public $verification_code = "";
    public $is_verified = 0;

    public function register() {
        // Generate 6-digit verification code
        $this->verification_code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
       
        // Set expiration time to 10 minutes from now
        $expiration_time = date('Y-m-d H:i:s', strtotime('+10 minutes'));
       
        $sql = "INSERT INTO user (username, email, password, full_name, role, verification_code, verification_code_expires_at, is_verified) VALUES (:username, :email, :password, :full_name, :role, :verification_code, :expiration_time, 0)";
        $query = $this->connect()->prepare($sql);
        
        // FIX: Store hashed password in a variable first
        $hashed_password = password_hash($this->password, PASSWORD_DEFAULT);
        
        $query->bindParam(":username", $this->username);
        $query->bindParam(":email", $this->email);
        $query->bindParam(":password", $hashed_password);
        $query->bindParam(":full_name", $this->full_name);
        $query->bindParam(":role", $this->role);
        $query->bindParam(":verification_code", $this->verification_code);
        $query->bindParam(":expiration_time", $expiration_time);
       
        return $query->execute();
    }

    public function login($username, $password) {
        $sql = "SELECT * FROM user WHERE username = :username";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":username", $username);
       
        if ($query->execute()) {
            $user = $query->fetch();
            if ($user && password_verify($password, $user["password"])) {
                return $user;
            }
        }
        return null;
    }

    public function verifyAccount($username, $code) {
        // First check if user exists
        $checkSql = "SELECT username, verification_code, verification_code_expires_at, is_verified 
                     FROM user WHERE username = :username";
        $checkQuery = $this->connect()->prepare($checkSql);
        $checkQuery->bindParam(":username", $username);
        $checkQuery->execute();
        $user = $checkQuery->fetch();
        
        // Debug: Log for troubleshooting
        error_log("Verify attempt - Username: $username, Code: $code");
        if($user) {
            error_log("Found user - Stored code: {$user['verification_code']}, Expires: {$user['verification_code_expires_at']}, Already verified: {$user['is_verified']}");
        }
        
        if(!$user) {
            error_log("User not found");
            return false;
        }
        
        if($user['is_verified'] == 1) {
            error_log("User already verified");
            return false;
        }
        
        // Check if code matches (trim whitespace)
        if(trim($user['verification_code']) !== trim($code)) {
            error_log("Code mismatch");
            return false;
        }
        
        // Check if expired
        if(strtotime($user['verification_code_expires_at']) < time()) {
            error_log("Code expired");
            return false;
        }
        
        // All checks passed, update user
        $sql = "UPDATE user SET is_verified = 1 WHERE username = :username";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":username", $username);
       
        if($query->execute() && $query->rowCount() > 0){
            error_log("Verification successful");
            return true;
        }
        
        error_log("Update failed");
        return false;
    }

    public function isUserExist($username) {
        $sql = "SELECT COUNT(*) as total FROM user WHERE username = :username";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":username", $username);
       
        $record = null;
        if ($query->execute()) {
            $record = $query->fetch();
        }
       
        if ($record["total"] > 0) {
            return true;
        } else {
            return false;
        }
    }
   
    public function getVerificationCode($username) {
        $sql = "SELECT verification_code FROM user WHERE username = :username";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":username", $username);
       
        if ($query->execute()) {
            $result = $query->fetch();
            return $result["verification_code"] ?? null;
        }
        return null;
    }

    public function isCodeExpired($username) {
        $sql = "SELECT verification_code_expires_at FROM user WHERE username = :username";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":username", $username);
       
        if ($query->execute()) {
            $result = $query->fetch();
            if($result && $result['verification_code_expires_at']){
                return strtotime($result['verification_code_expires_at']) < time();
            }
        }
        return true;
    }

    public function resendVerificationCode($username) {
        // Generate new 6-digit verification code
        $new_code = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Set new expiration time to 10 minutes from now
        $expiration_time = date('Y-m-d H:i:s', strtotime('+10 minutes'));
        
        // Update the user's verification code and expiration
        $sql = "UPDATE user SET verification_code = :code, verification_code_expires_at = :expiration 
                WHERE username = :username AND is_verified = 0";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":code", $new_code);
        $query->bindParam(":expiration", $expiration_time);
        $query->bindParam(":username", $username);
        
        if($query->execute() && $query->rowCount() > 0) {
            // Get user's email
            $emailSql = "SELECT email FROM user WHERE username = :username";
            $emailQuery = $this->connect()->prepare($emailSql);
            $emailQuery->bindParam(":username", $username);
            $emailQuery->execute();
            $user = $emailQuery->fetch();
            
            if($user) {
                // Set properties for email sending
                $this->username = $username;
                $this->email = $user['email'];
                $this->verification_code = $new_code;
                
                // Send the new verification email
                return $this->sendVerificationEmail();
            }
        }
        return false;
    }

    public function sendVerificationEmail() {
        require_once __DIR__ . '/../vendor/autoload.php';
        require_once __DIR__ . '/../config/email_config.php';
       
        $mail = new PHPMailer(true);
       
        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = SMTP_PORT;
           
            // Recipients
            $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
            $mail->addAddress($this->email, $this->username);
           
            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Verify Your Account - CSM Lab Borrowing System';
            $mail->Body = $this->getEmailTemplate();
            $mail->AltBody = "Your verification code is: {$this->verification_code}. Please use this code to verify your account. This code will expire in 10 minutes.";
           
            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Email could not be sent. Error: {$mail->ErrorInfo}");
            return false;
        }
    }

    private function getEmailTemplate() {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; background-color: #f4f4f4; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 30px auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
                .header { background: #66bb6a; color: white; padding: 30px; text-align: center; }
                .content { padding: 40px 30px; }
                .code-box { background: #e8f5e9; border: 3px solid #66bb6a; border-radius: 10px; padding: 30px; text-align: center; margin: 30px 0; }
                .code { font-size: 42px; font-weight: bold; color: #2e7d32; letter-spacing: 8px; font-family: monospace; }
                .footer { background: #f4f4f4; padding: 20px; text-align: center; font-size: 12px; color: #666; }
                .warning { background: #fff3cd; padding: 15px; border-radius: 8px; border-left: 4px solid #ffc107; margin: 20px 0; }
                .warning p { margin: 0; color: #856404; font-size: 14px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Welcome to CSM Lab Borrowing System</h1>
                </div>
                <div class='content'>
                    <h2>Hello, {$this->username}!</h2>
                    <p>Thank you for registering. Please verify your account using the code below:</p>
                   
                    <div class='code-box'>
                        <p style='margin: 0 0 15px 0; color: #555;'>Your Verification Code:</p>
                        <div class='code'>{$this->verification_code}</div>
                    </div>
                   
                    <div class='warning'>
                        <p>⏰ <strong>Important:</strong> This code will expire in 10 minutes for security purposes.</p>
                    </div>
                   
                    <p>Enter this code on the verification page to activate your account.</p>
                </div>
                <div class='footer'>
                    <p>This is an automated email. Please do not reply.</p>
                    <p>&copy; 2024 CSM Laboratory Apparatus Borrowing System</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }

    public function viewUsers() {
        $sql = "SELECT id, username, email, role, is_verified, created_at FROM user ORDER BY created_at DESC";
        $query = $this->connect()->prepare($sql);
        
        if ($query->execute()) {
            return $query->fetchAll();
        }
        return null;
    }

    public function deleteUser($user_id) {
        // Prevent deleting the last admin
        $sql = "SELECT COUNT(*) as admin_count FROM user WHERE role = 'admin'";
        $query = $this->connect()->prepare($sql);
        $query->execute();
        $result = $query->fetch();
        
        if($result['admin_count'] <= 1) {
            $checkSql = "SELECT role FROM user WHERE id = :id";
            $checkQuery = $this->connect()->prepare($checkSql);
            $checkQuery->bindParam(":id", $user_id);
            $checkQuery->execute();
            $user = $checkQuery->fetch();
            
            if($user && $user['role'] == 'admin') {
                return false; // Cannot delete last admin
            }
        }
        
        $sql = "DELETE FROM user WHERE id = :id";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":id", $user_id);
        return $query->execute();
    }

    public function updateUserRole($user_id, $new_role) {
        $sql = "UPDATE user SET role = :role WHERE id = :id";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":role", $new_role);
        $query->bindParam(":id", $user_id);
        return $query->execute();
    }

    public function changePassword($user_id, $new_password) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $sql = "UPDATE user SET password = :password, must_change_password = 0 WHERE id = :id";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":password", $hashed_password);
        $query->bindParam(":id", $user_id);
        return $query->execute();
    }

    public function recordLoginAttempt($username, $ip_address) {
        $sql = "INSERT INTO login_attempts (username, ip_address) VALUES (:username, :ip_address)";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":username", $username);
        $query->bindParam(":ip_address", $ip_address);
        return $query->execute();
    }

    public function getRecentLoginAttempts($username, $minutes = 15) {
        $sql = "SELECT COUNT(*) as attempt_count FROM login_attempts 
                WHERE username = :username 
                AND attempt_time > DATE_SUB(NOW(), INTERVAL :minutes MINUTE)";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":username", $username);
        $query->bindParam(":minutes", $minutes);
        
        if ($query->execute()) {
            $result = $query->fetch();
            return $result['attempt_count'];
        }
        return 0;
    }

    public function clearLoginAttempts($username) {
        $sql = "DELETE FROM login_attempts WHERE username = :username";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":username", $username);
        return $query->execute();
    }

    public function forceMustChangePassword($username) {
        $sql = "UPDATE user SET must_change_password = 1 WHERE username = :username";
        $query = $this->connect()->prepare($sql);
        $query->bindParam(":username", $username);
        return $query->execute();
    }

}

?>