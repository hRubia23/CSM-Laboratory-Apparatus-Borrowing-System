<?php
session_start();

require_once('../classes/user.php');

$userObj = new User();
$user = [];
$errors = [];

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $user["full_name"] = trim(htmlspecialchars($_POST["full_name"]));
    $user["username"] = trim(htmlspecialchars($_POST["username"]));
    $user["email"] = trim(htmlspecialchars($_POST["email"]));
    $user["password"] = trim(htmlspecialchars($_POST["password"]));
    $user["confirm_password"] = trim(htmlspecialchars($_POST["confirm_password"]));

    if(empty($user["full_name"])){
        $errors["full_name"] = "Full name is required";
    }

    if(empty($user["username"])){
        $errors["username"] = "Username is required";
    }elseif($userObj->isUserExist($user["username"])){
        $errors["username"] = "Username already exists";
    }

    if(empty($user["email"])){
        $errors["email"] = "Email is required";
    }elseif(!filter_var($user["email"], FILTER_VALIDATE_EMAIL)){
        $errors["email"] = "Invalid email format";
    }

    if(empty($user["password"])){
        $errors["password"] = "Password is required";
    }elseif(strlen($user["password"]) < 6){
        $errors["password"] = "Password must be at least 6 characters";
    }

    if(empty($user["confirm_password"])){
        $errors["confirm_password"] = "Confirm password is required";
    }elseif($user["password"] != $user["confirm_password"]){
        $errors["confirm_password"] = "Passwords do not match";
    }

    if(empty(array_filter($errors))){
        $userObj->username = $user["username"];
        $userObj->email = $user["email"];
        $userObj->password = $user["password"];
        $userObj->full_name = $user["full_name"];
        $userObj->role = "student"; // SECURITY: Force all public registrations to student role

        if($userObj->register()){
            // Send verification email
            if($userObj->sendVerificationEmail()){
                $_SESSION['registration_success'] = "Registration successful! Please check your email for the verification code.";
                $_SESSION['temp_username'] = $user["username"];
                header("Location: verify_email.php");
                exit();
            } else {
                $errors["general"] = "Registration successful but failed to send verification email. Please contact admin.";
            }
        }else{
            $errors["general"] = "Registration failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - CSM Lab Borrowing System</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        label{ display: block; margin-top: 10px; }
        span{ color: red; }
        p.error{ color: red; margin: 5px 0; font-size: 14px; }
    </style>
</head>
<body class="login-page">

<div class="login-container">
    <h1>CSM Laboratory Apparatus Borrowing System</h1>
    <h2>Student Registration</h2>
    
    <?php if(isset($errors["general"])){ ?>
        <p class="error" style="text-align: center;"><?= $errors["general"] ?></p>
    <?php } ?>
    
    <label>Fields with <span>*</span> are required</label>
    
    <form action="" method="post">
        <label for="full_name">Full Name <span>*</span></label>
        <input type="text" name="full_name" id="full_name" value="<?= $user["full_name"] ?? "" ?>">
        <p class="error"><?= $errors["full_name"] ?? "" ?></p>

        <label for="username">Username <span>*</span></label>
        <input type="text" name="username" id="username" value="<?= $user["username"] ?? "" ?>">
        <p class="error"><?= $errors["username"] ?? "" ?></p>

        <label for="email">Email <span>*</span></label>
        <input type="email" name="email" id="email" value="<?= $user["email"] ?? "" ?>">
        <p class="error"><?= $errors["email"] ?? "" ?></p>

        <label for="password">Password <span>*</span></label>
        <input type="password" name="password" id="password">
        <p class="error"><?= $errors["password"] ?? "" ?></p>

        <label for="confirm_password">Confirm Password <span>*</span></label>
        <input type="password" name="confirm_password" id="confirm_password">
        <p class="error"><?= $errors["confirm_password"] ?? "" ?></p>

        <input type="submit" value="Register">
    </form>

    <p>Already have an account? <a href="login.php">Login here</a></p>
</div>

</body>
</html>
