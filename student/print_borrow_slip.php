<?php
session_start();
if(!isset($_SESSION["user_id"])){
    header("Location: ../public/login.php");
    exit();
}

// Set timezone to Asia/Manila for consistent timestamps
date_default_timezone_set('Asia/Manila');

require_once "../classes/borrowrequest.php";

// Get the borrow request ID from URL
if(!isset($_GET['id']) || empty($_GET['id'])){
    die("Invalid request ID");
}

$borrow_id = $_GET['id'];
$borrowObj = new BorrowRequest();
$request = $borrowObj->fetchBorrowRequest($borrow_id);

// Check if request exists
if(!$request){
    die("Borrow request not found");
}

// Security: Make sure user can only print their own requests (unless admin)
$is_admin = ($_SESSION["role"] == "admin" || $_SESSION["role"] == "staff" || $_SESSION["role"] == "teacher");
if(!$is_admin && $request['user_id'] != $_SESSION["user_id"]){
    die("Unauthorized access");
}

// Only allow printing for approved requests
if($request['status'] != 'approved'){
    die("Can only print approved requests");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrow Slip - <?= htmlspecialchars($request['username']) ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background: white;
        }
        
        .slip-container {
            max-width: 800px;
            margin: 0 auto;
            border: 2px solid #333;
            padding: 30px;
            background: white;
        }
        
        .header {
            text-align: center;
            border-bottom: 3px solid #2e7d32;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        
        .header h1 {
            font-size: 24px;
            color: #2e7d32;
            margin-bottom: 5px;
        }
        
        .header h2 {
            font-size: 18px;
            color: #333;
            margin-bottom: 10px;
        }
        
        .slip-id {
            text-align: right;
            font-size: 14px;
            color: #666;
            margin-bottom: 20px;
        }
        
        .info-section {
            margin-bottom: 25px;
        }
        
        .info-row {
            display: flex;
            padding: 10px 0;
            border-bottom: 1px solid #ddd;
        }
        
        .info-label {
            font-weight: bold;
            width: 200px;
            color: #333;
        }
        
        .info-value {
            flex: 1;
            color: #555;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            background: #4caf50;
            color: white;
            border-radius: 5px;
            font-weight: bold;
        }
        
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #333;
        }
        
        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 50px;
        }
        
        .signature-box {
            text-align: center;
            width: 45%;
        }
        
        .signature-line {
            border-top: 2px solid #333;
            margin-top: 50px;
            padding-top: 10px;
        }
        
        .note {
            margin-top: 30px;
            padding: 15px;
            background: #f5f5f5;
            border-left: 4px solid #2e7d32;
            font-size: 12px;
            color: #666;
        }
        
        .print-button {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .print-button button {
            background: #2e7d32;
            color: white;
            border: none;
            padding: 12px 30px;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .print-button button:hover {
            background: #1b5e20;
        }
        
        @media print {
            body {
                padding: 0;
            }
            
            .print-button {
                display: none;
            }
            
            .slip-container {
                border: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="print-button">
        <button onclick="window.print()">🖨️ Print This Slip</button>
    </div>

    <div class="slip-container">
        <div class="header">
            <h1>CSM LABORATORY</h1>
            <h2>Apparatus Borrowing Slip</h2>
        </div>
        
        <div class="slip-id">
            <strong>Slip ID:</strong> BRS-<?= str_pad($request['id'], 6, '0', STR_PAD_LEFT) ?>
        </div>
        
        <div class="info-section">
            <div class="info-row">
                <div class="info-label">Borrower Name:</div>
                <div class="info-value"><?= htmlspecialchars($request['username']) ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Apparatus:</div>
                <div class="info-value"><?= htmlspecialchars($request['name']) ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Quantity:</div>
                <div class="info-value"><?= htmlspecialchars($request['quantity']) ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Borrow Date:</div>
                <div class="info-value"><?= date('F d, Y', strtotime($request['borrow_date'])) ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Return Date:</div>
                <div class="info-value"><?= date('F d, Y', strtotime($request['return_date'])) ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Purpose:</div>
                <div class="info-value"><?= htmlspecialchars($request['purpose']) ?></div>
            </div>
            
            <div class="info-row">
                <div class="info-label">Status:</div>
                <div class="info-value">
                    <span class="status-badge"><?= strtoupper($request['status']) ?></span>
                </div>
            </div>
        </div>
        
        <div class="note">
            <strong>Important Reminders:</strong><br>
            • Please present this slip when picking up the apparatus.<br>
            • Return the apparatus on or before the return date to avoid penalties.<br>
            • Handle the apparatus with care and report any damages immediately.<br>
            • Late returns may be subject to penalties as per laboratory policy.
        </div>
        
        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line">
                    Borrower's Signature
                </div>
            </div>
            
            <div class="signature-box">
                <div class="signature-line">
                    Lab Staff Signature
                </div>
            </div>
        </div>
        
        <div class="footer">
            <p style="text-align: center; font-size: 12px; color: #666;">
                Printed on: <?= date('F d, Y h:i A') ?>
            </p>
        </div>
    </div>
</body>
</html>