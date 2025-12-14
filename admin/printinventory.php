<?php
date_default_timezone_set('Asia/Manila');
session_start();

if(!isset($_SESSION["user_id"])){
    header("Location: login.php");
    exit();
}

if($_SESSION["role"] != "admin" && $_SESSION["role"] != "staff" && $_SESSION["role"] != "teacher"){
    echo "<a href='dashboard.php'>Back to Dashboard</a>";
    exit("Access denied.");
}

require_once "../classes/apparatus.php";
$apparatusObj = new Apparatus();
$all_apparatus = $apparatusObj->viewApparatus("");

// Calculate totals
$total_items = count($all_apparatus);
$total_quantity = 0;
$available_count = 0;
$maintenance_count = 0;

foreach($all_apparatus as $app){
    $total_quantity += $app["quantity"];
    if(strtolower($app["status"]) == "available" && $app["quantity"] > 0){
        $available_count++;
    }
    if(strtolower($app["status"]) == "maintenance"){
        $maintenance_count++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Report - <?= date('Y-m-d') ?></title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
<button class="print-button no-print" onclick="window.print()">🖨️ Print Report</button>

<div class="print-container">
    <div class="header">
        <h1>CSM LABORATORY</h1>
        <h2>Apparatus Borrowing System</h2>
        <h3>INVENTORY REPORT</h3>
        <p style="margin-top: 15px; font-size: 14px;">Report Date: <?= date('F d, Y h:i A') ?></p>
    </div>
   
    <div class="summary">
        <div class="summary-item">
            <div class="summary-label">Total Items</div>
            <div class="summary-number"><?= $total_items ?></div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Total Quantity</div>
            <div class="summary-number"><?= $total_quantity ?></div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Available</div>
            <div class="summary-number"><?= $available_count ?></div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Maintenance</div>
            <div class="summary-number"><?= $maintenance_count ?></div>
        </div>
    </div>
   
    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Apparatus Name</th>
                <th>Description</th>
                <th>Quantity</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if($all_apparatus){
                $no = 1;
                foreach($all_apparatus as $app){
                    $status_class = (strtolower($app["status"]) == "available") ? "status-available" : "status-maintenance";
            ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= $app["name"] ?></td>
                <td><?= $app["description"] ?></td>
                <td style="text-align: center; font-weight: bold;"><?= $app["quantity"] ?></td>
                <td class="<?= $status_class ?>"><?= $app["status"] ?></td>
            </tr>
            <?php
                }
            } else {
                echo "<tr><td colspan='5' style='text-align: center;'>No apparatus found</td></tr>";
            }
            ?>
        </tbody>
    </table>
   
    <div class="footer">
        <div class="signature-box">
            <p>Prepared by:</p>
            <div class="signature-line"><?= $_SESSION["username"] ?></div>
            <p style="font-size: 12px; margin-top: 5px;"><?= ucfirst($_SESSION["role"]) ?></p>
        </div>
        <div class="signature-box">
            <p>Verified by:</p>
            <div class="signature-line">Laboratory Head</div>
        </div>
    </div>
   
    <div class="print-info">
        <p>This is an official report from CSM Laboratory Apparatus Borrowing System</p>
        <p>Generated on: <?= date('F d, Y h:i A') ?></p>
    </div>
</div>

<div class="no-print" style="text-align: center; margin-top: 20px;">
    <a href="dashboard.php" style="color: #2e7d32; text-decoration: none; font-weight: bold;">← Back to Dashboard</a>
</div>
</body>
</html>