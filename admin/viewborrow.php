<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION["role"] != "admin" && $_SESSION["role"] != "staff") {
    echo "<a href='dashboard.php'>Back to Dashboard</a>";
    exit("Access denied.");
}

require_once "../classes/borrowrequest.php";
require_once "../classes/apparatus.php";

$borrowObj = new BorrowRequest();
$apparatusObj = new Apparatus();

if (!isset($_GET["id"])) {
    header("Location: approvalborrow.php");
    exit();
}

$borrow_id = (int)$_GET["id"];
$borrow = $borrowObj->fetchBorrowRequest($borrow_id);

if (!$borrow) {
    header("Location: approvalborrow.php?error=not_found");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Borrow Request</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            margin: 0;
            padding: 20px;
        }
        .navbar {
            background: #66bb6a;
            padding: 15px 30px;
            color: white;
            margin-bottom: 20px;
            border-radius: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .navbar h1 {
            margin: 0;
            font-size: 24px;
        }
        .navbar a {
            color: white;
            text-decoration: none;
            background: rgba(255,255,255,0.2);
            padding: 10px 15px;
            border-radius: 4px;
            margin-left: 10px;
            transition: all 0.3s;
        }
        .navbar a:hover {
            background: rgba(255,255,255,0.3);
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .detail-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        .detail-section:last-child {
            border-bottom: none;
        }
        .detail-section h2 {
            color: #66bb6a;
            font-size: 18px;
            margin-top: 0;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #66bb6a;
        }
        .detail-row {
            display: flex;
            margin-bottom: 12px;
            align-items: flex-start;
        }
        .detail-label {
            font-weight: 600;
            color: #333;
            min-width: 180px;
            padding: 8px 0;
        }
        .detail-value {
            color: #666;
            padding: 8px 0;
            flex: 1;
        }
        .status-pending {
            background: #fff3cd;
            color: #856404;
            padding: 5px 12px;
            border-radius: 4px;
            font-weight: 600;
            display: inline-block;
        }
        .status-approved {
            background: #d4edda;
            color: #155724;
            padding: 5px 12px;
            border-radius: 4px;
            font-weight: 600;
            display: inline-block;
        }
        .status-rejected {
            background: #f8d7da;
            color: #721c24;
            padding: 5px 12px;
            border-radius: 4px;
            font-weight: 600;
            display: inline-block;
        }
        .action-buttons {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #66bb6a;
            display: flex;
            gap: 10px;
        }
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        .btn-approve {
            background: #28a745;
            color: white;
        }
        .btn-approve:hover {
            background: #218838;
        }
        .btn-reject {
            background: #dc3545;
            color: white;
        }
        .btn-reject:hover {
            background: #c82333;
        }
        .btn-back {
            background: #6c757d;
            color: white;
        }
        .btn-back:hover {
            background: #5a6268;
        }
    </style>
</head>
<body>

<div class="navbar">
    <h1>View Borrow Request</h1>
    <a href="approvalborrow.php">← Back to Requests</a>
</div>

<div class="container">
    <!-- Student Information -->
    <div class="detail-section">
        <h2>Student Information</h2>
        <div class="detail-row">
            <div class="detail-label">Username:</div>
            <div class="detail-value"><?= htmlspecialchars($borrow['username']) ?></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Full Name:</div>
            <div class="detail-value"><?= htmlspecialchars($borrow['full_name'] ?? 'N/A') ?></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Email:</div>
            <div class="detail-value"><?= htmlspecialchars($borrow['email']) ?></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Course & Year:</div>
            <div class="detail-value"><?= htmlspecialchars($borrow['course_year'] ?? 'N/A') ?></div>
        </div>
    </div>

    <!-- Request Details -->
    <div class="detail-section">
        <h2>Request Details</h2>
        <div class="detail-row">
            <div class="detail-label">Request ID:</div>
            <div class="detail-value">#<?= str_pad($borrow['id'], 5, '0', STR_PAD_LEFT) ?></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Apparatus:</div>
            <div class="detail-value"><?= htmlspecialchars($borrow['name']) ?></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Quantity:</div>
            <div class="detail-value"><?= $borrow['quantity'] ?> unit(s)</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Borrow Date:</div>
            <div class="detail-value"><?= date('F d, Y', strtotime($borrow['borrow_date'])) ?></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Return Date:</div>
            <div class="detail-value"><?= date('F d, Y', strtotime($borrow['return_date'])) ?></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Purpose:</div>
            <div class="detail-value"><?= htmlspecialchars($borrow['purpose']) ?></div>
        </div>
    </div>

    <!-- Status -->
    <div class="detail-section">
        <h2>Request Status</h2>
        <div class="detail-row">
            <div class="detail-label">Current Status:</div>
            <div class="detail-value">
                <?php
                $status = $borrow['status'];
                $status_class = "status-" . $status;
                echo "<span class=\"{$status_class}\">" . ucfirst($status) . "</span>";
                ?>
            </div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Submitted On:</div>
            <div class="detail-value"><?= date('F d, Y h:i A', strtotime($borrow['created_at'])) ?></div>
        </div>
    </div>

    <!-- Action Buttons -->
    <?php if ($borrow['status'] == 'pending') { ?>
    <div class="action-buttons">
        <a href="approvalborrow.php?action=approve&id=<?= $borrow['id'] ?>" class="btn btn-approve" onclick="return confirm('Approve this request?')">✓ Approve Request</a>
        <a href="approvalborrow.php?action=reject&id=<?= $borrow['id'] ?>" class="btn btn-reject" onclick="return confirm('Reject this request?')">✗ Reject Request</a>
        <a href="approvalborrow.php" class="btn btn-back">← Back</a>
    </div>
    <?php } else { ?>
    <div class="action-buttons">
        <a href="approvalborrow.php" class="btn btn-back">← Back to Requests</a>
    </div>
    <?php } ?>
</div>

</body>
</html>
