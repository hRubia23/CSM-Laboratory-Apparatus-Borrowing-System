<?php

session_start();

if(!isset($_SESSION["user_id"])){
    header("Location: login.php");
    exit();
}

if($_SESSION["role"] != "admin" && $_SESSION["role"] != "staff" && $_SESSION["role"] != "teacher"){
    echo "<a href='dashboard.php'>Back to Dashboard</a>";
    exit("Access denied. Only admin, staff, and teacher can process returns.");
}

require_once "../classes/BorrowRequest.php";
require_once "../classes/Return.php";
require_once "../classes/apparatus.php";

$borrowObj = new BorrowRequest();
$returnObj = new ReturnRecord();
$apparatusObj = new Apparatus();

$borrow = [];
$return = [];
$errors = [];

if($_SERVER["REQUEST_METHOD"] == "GET"){
    if(isset($_GET["id"])){
        $brid = trim(htmlspecialchars($_GET["id"]));
        $borrow = $borrowObj->fetchBorrowRequest($brid);

        if(!$borrow){
            echo "<a href='approvalborrow.php'>View Borrow Requests</a>";
            exit("No borrow request found");
        }

        if($borrow["status"] != "approved"){
            echo "<a href='approvalborrow.php'>View Borrow Requests</a>";
            exit("Only approved requests can be returned");
        }
    }else{
        echo "<a href='approvalborrow.php'>View Borrow Requests</a>";
        exit("No borrow request specified");
    }
}

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $return["borrow_request_id"] = trim(htmlspecialchars($_POST["borrow_request_id"]));
    $return["return_date"] = trim(htmlspecialchars($_POST["return_date"]));
    $return["condition"] = trim(htmlspecialchars($_POST["condition"]));
    $return["penalty_amount"] = trim(htmlspecialchars($_POST["penalty_amount"]));
    $return["remarks"] = trim(htmlspecialchars($_POST["remarks"]));

    if(empty($return["return_date"])){
        $errors["return_date"] = "Return date is required";
    }

    if(empty($return["condition"])){
        $errors["condition"] = "Please select condition";
    }

    if(empty($return["penalty_amount"]) && $return["penalty_amount"] != 0){
        $errors["penalty_amount"] = "Penalty amount is required";
    }elseif(!is_numeric($return["penalty_amount"]) || $return["penalty_amount"] < 0){
        $errors["penalty_amount"] = "Penalty amount must be a number greater than or equal to 0";
    }

    if(empty(array_filter($errors))){
        $returnObj->borrow_request_id = $return["borrow_request_id"];
        $returnObj->return_date = $return["return_date"];
        $returnObj->condition = $return["condition"];
        $returnObj->penalty_amount = $return["penalty_amount"];
        $returnObj->remarks = $return["remarks"];

        if($returnObj->addReturn()){
           
            $borrowObj->updateBorrowRequestStatus($return["borrow_request_id"], "returned");
            $borrow_data = $borrowObj->fetchBorrowRequest($return["borrow_request_id"]);
            $apparatus = $apparatusObj->fetchApparatus($borrow_data["apparatus_id"]);
            $apparatusObj->quantity = $apparatus["quantity"] + $borrow_data["quantity"];
            $apparatusObj->name = $apparatus["name"];
            $apparatusObj->description = $apparatus["description"];
            $apparatusObj->status = $apparatus["status"];
            $apparatusObj->editApparatus($borrow_data["apparatus_id"]);

            header("Location: viewreturns.php");
        }else{
            $errors["submit"] = "Error processing return";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Process Return - CSM Lab System</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../modern-dashboard.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #e8f5e9 0%, #f1f8f4 100%);
        }
        .form-container {
            max-width: 900px;
            margin: 2rem auto;
            background: white;
            padding: 2.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }
        .form-title {
            color: #2e7d32;
            font-size: 2rem;
            margin-bottom: 0.5rem;
            font-weight: 700;
        }
        .form-subtitle {
            color: #666;
            margin-bottom: 2rem;
            font-size: 0.9rem;
        }
        .detail-section {
            background: #f5f5f5;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            border-left: 4px solid #2e7d32;
        }
        .detail-section h3 {
            color: #2e7d32;
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }
        .detail-row {
            display: grid;
            grid-template-columns: 150px 1fr;
            gap: 1rem;
            margin-bottom: 0.8rem;
        }
        .detail-label {
            font-weight: 600;
            color: #2c3e50;
        }
        .detail-value {
            color: #555;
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
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }
        .form-group textarea {
            resize: vertical;
            min-height: 120px;
        }
        .error-message {
            color: #d32f2f;
            font-size: 0.85rem;
            margin-top: 0.3rem;
        }
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2.5rem;
            padding-top: 2rem;
            border-top: 2px solid #e0e0e0;
        }
        .btn-submit {
            background: linear-gradient(135deg, #2e7d32 0%, #388e3c 100%);
            color: white;
            padding: 0.9rem 2.5rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 1rem;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(46, 125, 50, 0.3);
        }
        .btn-back {
            background: #f5f5f5;
            color: #2c3e50;
            padding: 0.9rem 2rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-back:hover {
            background: #e0e0e0;
        }
        .navbar-title {
            color: white;
            font-size: 1.2rem;
            font-weight: 600;
        }
    </style>
</head>
<body class="modern-body">

<!-- Navbar -->
<div class="modern-navbar">
    <div class="navbar-brand">
        <span class="brand-icon">📦</span>
        <span class="navbar-title">Process Return</span>
    </div>
    <div class="navbar-actions">
        <a href="dashboard.php" class="nav-btn">Back to Dashboard</a>
        <a href="../public/logout.php" class="nav-btn logout">Logout</a>
    </div>
</div>

<div class="form-container">
    <h1 class="form-title">Process Return</h1>
    <p class="form-subtitle">Fields marked with <span style="color: #d32f2f;">*</span> are required</p>

    <!-- Borrow Details Section -->
    <div class="detail-section">
        <h3>📋 Borrow Details</h3>
        <div class="detail-row">
            <div class="detail-label">Requester:</div>
            <div class="detail-value"><?= htmlspecialchars($borrow["full_name"] ?? $borrow["username"] ?? "N/A") ?></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Course & Year:</div>
            <div class="detail-value"><?= htmlspecialchars($borrow["course_year"] ?? "N/A") ?></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Apparatus:</div>
            <div class="detail-value"><?= htmlspecialchars($borrow["name"] ?? "N/A") ?></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Quantity:</div>
            <div class="detail-value"><?= htmlspecialchars($borrow["quantity"] ?? "N/A") ?></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Borrow Date:</div>
            <div class="detail-value"><?= htmlspecialchars($borrow["borrow_date"] ?? "N/A") ?></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Expected Return:</div>
            <div class="detail-value"><?= htmlspecialchars($borrow["return_date"] ?? "N/A") ?></div>
        </div>
    </div>

    <!-- Return Form Section -->
    <form action="" method="post">
        <input type="hidden" name="borrow_request_id" value="<?= htmlspecialchars($borrow["id"] ?? "") ?>">

        <div class="form-group">
            <label for="return_date">Actual Return Date <span class="required">*</span></label>
            <input type="date" name="return_date" id="return_date" value="<?= htmlspecialchars($return["return_date"] ?? date('Y-m-d')) ?>" required>
            <?php if(isset($errors["return_date"])): ?>
                <div class="error-message"><?= htmlspecialchars($errors["return_date"]) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="condition">Condition <span class="required">*</span></label>
            <select name="condition" id="condition" required>
                <option value="">-- Select Condition --</option>
                <option value="Good" <?= (isset($return["condition"]) && $return["condition"] == "Good") ? "selected" : "" ?>>Good</option>
                <option value="Damaged" <?= (isset($return["condition"]) && $return["condition"] == "Damaged") ? "selected" : "" ?>>Damaged</option>
                <option value="Lost" <?= (isset($return["condition"]) && $return["condition"] == "Lost") ? "selected" : "" ?>>Lost</option>
            </select>
            <?php if(isset($errors["condition"])): ?>
                <div class="error-message"><?= htmlspecialchars($errors["condition"]) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="penalty_amount">Penalty Amount (₱) <span class="required">*</span></label>
            <input type="text" name="penalty_amount" id="penalty_amount" value="<?= htmlspecialchars($return["penalty_amount"] ?? "0") ?>" required>
            <?php if(isset($errors["penalty_amount"])): ?>
                <div class="error-message"><?= htmlspecialchars($errors["penalty_amount"]) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="remarks">Remarks / Notes</label>
            <textarea name="remarks" id="remarks"><?= htmlspecialchars($return["remarks"] ?? "") ?></textarea>
            <?php if(isset($errors["remarks"])): ?>
                <div class="error-message"><?= htmlspecialchars($errors["remarks"]) ?></div>
            <?php endif; ?>
        </div>

        <?php if(isset($errors["submit"])): ?>
            <div style="background: #ffebee; color: #c62828; padding: 1rem; border-radius: 6px; margin-bottom: 1.5rem;">
                <?= htmlspecialchars($errors["submit"]) ?>
            </div>
        <?php endif; ?>

        <div class="action-buttons">
            <button type="submit" class="btn-submit">✓ Process Return</button>
            <a href="approvalborrow.php" class="btn-back">← Back to Borrow Requests</a>
        </div>
    </form>
</div>

</body>
</html>