<?php
session_start();

if(!isset($_SESSION["user_id"])){
    header("Location: login.php");
    exit();
}

if($_SESSION["role"] != "admin" && $_SESSION["role"] != "staff" && $_SESSION["role"] != "teacher"){
    echo "<a href='dashboard.php'>Back to Dashboard</a>";
    exit("Access denied. Only admin, staff, and teacher can edit apparatus.");
}

require_once "../classes/apparatus.php";

$apparatusObj = new Apparatus();
$apparatus = [];
$errors = [];

// GET APPARATUS ID
if(isset($_GET["id"])){
    $aid = trim(htmlspecialchars($_GET["id"]));
    $apparatus = $apparatusObj->fetchApparatus($aid);
    
    if(!$apparatus){
        echo "<a href='viewapparatus.php'>Back to Catalog</a>";
        exit("Apparatus not found");
    }
} else {
    header("Location: viewapparatus.php");
    exit();
}

// UPDATE APPARATUS
if($_SERVER["REQUEST_METHOD"] == "POST"){
    $apparatus["name"] = trim(htmlspecialchars($_POST["name"]));
    $apparatus["description"] = trim(htmlspecialchars($_POST["description"]));
    $apparatus["quantity"] = trim(htmlspecialchars($_POST["quantity"]));
    $apparatus["status"] = trim(htmlspecialchars($_POST["status"]));

    if(empty($apparatus["name"])){
        $errors["name"] = "Apparatus name is required";
    }

    if(empty($apparatus["description"])){
        $errors["description"] = "Description is required";
    }

    if(empty($apparatus["quantity"])){
        $errors["quantity"] = "Quantity is required";
    }elseif(!is_numeric($apparatus["quantity"]) || $apparatus["quantity"] < 0){
        $errors["quantity"] = "Quantity must be a number greater than or equal to 0";
    }

    if(empty($apparatus["status"])){
        $errors["status"] = "Please select a status";
    }

    if(empty(array_filter($errors))){
        $apparatusObj->name = $apparatus["name"];
        $apparatusObj->description = $apparatus["description"];
        $apparatusObj->quantity = $apparatus["quantity"];
        $apparatusObj->status = $apparatus["status"];

        if($apparatusObj->editApparatus($aid)){
            header("Location: viewapparatus.php?updated=1");
            exit();
        }else{
            $errors["submit"] = "Error updating apparatus";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Apparatus - CSM Lab Equipment</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../modern-dashboard.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #e8f5e9 0%, #f1f8f4 100%);
            min-height: 100vh;
        }
        .content {
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        .page-header {
            margin-bottom: 2rem;
        }
        .page-title {
            color: #2e7d32;
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
        }
        .form-container {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }
        .form-header {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid #2e7d32;
        }
        .form-header h2 {
            color: #333;
            font-size: 1.3rem;
            margin: 0 0 0.5rem 0;
        }
        .required-note {
            color: #666;
            font-size: 0.9rem;
        }
        .required-note span {
            color: #f44336;
            font-weight: bold;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
            font-size: 0.95rem;
        }
        label span {
            color: #f44336;
        }
        input[type="text"],
        input[type="number"],
        textarea,
        select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
            box-sizing: border-box;
            transition: border-color 0.3s;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        input[type="text"]:focus,
        input[type="number"]:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }
        textarea {
            resize: vertical;
            min-height: 120px;
        }
        .error {
            color: #f44336;
            font-size: 0.85rem;
            margin-top: 0.3rem;
            display: block;
        }
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e0e0e0;
        }
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-primary {
            background: linear-gradient(135deg, #2e7d32 0%, #388e3c 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(46, 125, 50, 0.3);
        }
        .btn-secondary {
            color: #2e7d32;
            background: transparent;
            border: 2px solid #2e7d32;
        }
        .btn-secondary:hover {
            background: #f0f7f0;
        }
    </style>
</head>
<body class="modern-body">

<!-- Navbar -->
<div class="modern-navbar">
    <div class="navbar-brand">
        <span class="brand-text">Edit Apparatus</span>
    </div>
    <div class="navbar-actions">
        <a href="dashboard.php" class="nav-btn">Dashboard</a>
        <a href="viewapparatus.php" class="nav-btn">Back to Catalog</a>
        <a href="../public/logout.php" class="nav-btn logout">Logout</a>
    </div>
</div>

<div class="content">
    <div class="page-header">
        <h1 class="page-title">Edit Apparatus</h1>
    </div>

    <div class="form-container">
    <div class="form-header">
        <h2>Update Equipment Details</h2>
        <p class="required-note">Fields with <span>*</span> are required</p>
    </div>

    <form action="" method="post">
        <div class="form-group">
            <label for="name">Apparatus Name <span>*</span></label>
            <input type="text" name="name" id="name" value="<?= $apparatus["name"] ?? "" ?>" placeholder="e.g., Beaker Set">
            <?php if(isset($errors["name"])): ?>
                <span class="error"><?= $errors["name"] ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="description">Description <span>*</span></label>
            <textarea name="description" id="description" placeholder="Enter detailed description of the apparatus"><?= $apparatus["description"] ?? "" ?></textarea>
            <?php if(isset($errors["description"])): ?>
                <span class="error"><?= $errors["description"] ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="quantity">Quantity <span>*</span></label>
            <input type="number" name="quantity" id="quantity" value="<?= $apparatus["quantity"] ?? "" ?>" min="0" placeholder="0">
            <?php if(isset($errors["quantity"])): ?>
                <span class="error"><?= $errors["quantity"] ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="status">Status <span>*</span></label>
            <select name="status" id="status">
                <option value="">--Select--</option>
                <option value="Available" <?= (isset($apparatus["status"]) && $apparatus["status"] == "Available")? "selected":"" ?>>Available</option>
                <option value="Maintenance" <?= (isset($apparatus["status"]) && $apparatus["status"] == "Maintenance")? "selected":"" ?>>Maintenance</option>
            </select>
            <?php if(isset($errors["status"])): ?>
                <span class="error"><?= $errors["status"] ?></span>
            <?php endif; ?>
        </div>

        <?php if(isset($errors["submit"])): ?>
            <div class="form-group">
                <span class="error"><?= $errors["submit"] ?></span>
            </div>
        <?php endif; ?>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update Apparatus</button>
            <a href="viewapparatus.php" class="btn btn-secondary">Back to Catalog</a>
        </div>
    </form>
    </div>
</div>

</body>
</html>