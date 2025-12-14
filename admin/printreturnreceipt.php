<?php
session_start();

if(!isset($_SESSION["user_id"])){
    header("Location: login.php");
    exit();
}

// Set timezone to Philippines (Asia/Manila)
date_default_timezone_set('Asia/Manila');

require_once "../classes/Return.php";
$returnObj = new ReturnRecord();

if(!isset($_GET["id"])){
    header("Location: dashboard.php");
    exit();
}

$rid = trim(htmlspecialchars($_GET["id"]));
$return = $returnObj->fetchReturn($rid);

if(!$return){
    echo "Return record not found";
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Receipt - #<?= $return["id"] ?></title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<button class="print-button no-print" onclick="window.print()">🖨️ Print Receipt</button>

<div class="print-container">
    <div class="header">
        <h1>CSM LABORATORY</h1>
        <h2>Apparatus Borrowing System</h2>
        <h3>RETURN RECEIPT</h3>
    </div>
   
    <div class="info-section">
        <div class="info-row">
            <div class="info-label">Receipt No:</div>
            <div class="info-value">#<?= str_pad($return["id"], 5, '0', STR_PAD_LEFT) ?></div>
        </div>
       
        <div class="info-row">
            <div class="info-label">Student Name:</div>
            <div class="info-value"><?= strtoupper($return["full_name"] ?? $return["username"]) ?></div>
        </div>
       
        <div class="info-row">
            <div class="info-label">Course & Year:</div>
            <div class="info-value"><?= strtoupper($return["course_year"] ?? 'N/A') ?></div>
        </div>
       
        <div class="info-row">
            <div class="info-label">Apparatus:</div>
            <div class="info-value"><?= strtoupper($return["name"]) ?></div>
        </div>
       
        <div class="info-row">
            <div class="info-label">Quantity Returned:</div>
            <div class="info-value"><?= $return["quantity"] ?> unit(s)</div>
        </div>
       
        <div class="info-row">
            <div class="info-label">Borrowed Date:</div>
            <div class="info-value"><?= date('F d, Y', strtotime($return["borrow_date"])) ?></div>
        </div>
       
        <div class="info-row">
            <div class="info-label">Expected Return:</div>
            <div class="info-value"><?= date('F d, Y', strtotime($return["expected_return"])) ?></div>
        </div>
       
        <div class="info-row">
            <div class="info-label">Actual Return:</div>
            <div class="info-value"><?= date('F d, Y', strtotime($return["return_date"])) ?></div>
        </div>
       
        <div class="info-row">
            <div class="info-label">Condition:</div>
            <div class="info-value">
                <span class="condition-box"><?= strtoupper($return["condition"]) ?></span>
            </div>
        </div>
       
        <?php if(!empty($return["remarks"])){ ?>
        <div class="info-row">
            <div class="info-label">Remarks:</div>
            <div class="info-value"><?= ucfirst($return["remarks"]) ?></div>
        </div>
        <?php } ?>
    </div>
   
    <div class="penalty-box">
        <h3 style="text-align: center; margin-bottom: 10px;">PENALTY AMOUNT</h3>
        <div class="penalty-amount">₱ <?= number_format($return["penalty_amount"], 2) ?></div>
        <?php if($return["penalty_amount"] > 0){ ?>
            <p style="text-align: center; margin-top: 10px; font-weight: bold;">⚠️ Please settle this amount at the Cashier's Office</p>
        <?php } else { ?>
            <p style="text-align: center; margin-top: 10px; font-weight: bold;">✓ No Penalty - Good Standing</p>
        <?php } ?>
    </div>
   
    <div class="signatures">
        <div class="signature-box">
            <div class="signature-line">Student Signature</div>
        </div>
        <div class="signature-box">
            <div class="signature-line">Laboratory Staff</div>
        </div>
    </div>
   
    <div class="footer">
        <p>This is an official receipt from CSM Laboratory Apparatus Borrowing System</p>
        <p>Printed on: <?= date('F d, Y h:i A') ?></p>
    </div>
</div>

<div class="no-print" style="text-align: center; margin-top: 20px;">
    <a href="viewreturns.php" style="color: #2e7d32; text-decoration: none; font-weight: bold;">← Back to Returns</a>
</div>
</body>
</html>