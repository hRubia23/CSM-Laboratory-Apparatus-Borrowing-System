<?php
session_start();

if(!isset($_SESSION["user_id"])){
    header("Location: login.php");
    exit();
}

if($_SESSION["role"] != "admin" && $_SESSION["role"] != "staff" && $_SESSION["role"] != "teacher"){
    echo "<a href='dashboard.php'>Back to Dashboard</a>";
    exit("Access denied. Only admin, staff, and teacher can view returns.");
}

require_once "../classes/Return.php";

$returnObj = new ReturnRecord();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Records - CSM Lab System</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../modern-dashboard.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #e8f5e9 0%, #f1f8f4 100%);
        }
        .content {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        .page-title {
            color: #2e7d32;
            font-size: 2rem;
            font-weight: 700;
        }
        .welcome-banner {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            border-left: 4px solid #2e7d32;
            margin-bottom: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
        .welcome-text {
            color: #666;
            font-size: 0.95rem;
        }
        .welcome-text strong {
            color: #2c3e50;
        }
        .table-container {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        table thead {
            background: #2e7d32;
            color: white;
        }
        table th {
            padding: 1.2rem;
            text-align: left;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }
        table td {
            padding: 1rem 1.2rem;
            border-bottom: 1px solid #f0f0f0;
            color: #555;
        }
        table tbody tr:hover {
            background: #f9f9f9;
        }
        table tbody tr:last-child td {
            border-bottom: none;
        }
        .condition-badge {
            display: inline-block;
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .condition-good {
            background: #c8e6c9;
            color: #1b5e20;
        }
        .condition-damaged {
            background: #fff9c4;
            color: #f57f17;
        }
        .condition-lost {
            background: #ffcdd2;
            color: #b71c1c;
        }
        .penalty-amount {
            font-weight: 600;
            color: #2e7d32;
            font-size: 0.8rem;
        }
        .btn-print {
            background: linear-gradient(135deg, #2e7d32 0%, #388e3c 100%);
            color: white;
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-block;
        }
        .btn-print:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(46, 125, 50, 0.3);
        }
        .btn-back {
            background: #f5f5f5;
            color: #2c3e50;
            padding: 0.6rem 1.5rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-back:hover {
            background: #e0e0e0;
        }
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #999;
        }
        .empty-state-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        .remarks-cell {
            max-width: 200px;
            word-break: break-word;
            color: #777;
            font-size: 0.9rem;
        }
    </style>
</head>
<body class="modern-body">

<!-- Navbar -->
<div class="modern-navbar">
    <div class="navbar-brand">
        <span class="brand-icon">📦</span>
        <span style="font-size: 1.3rem; font-weight: 600;">CSM Laboratory Apparatus Borrowing System</span>
    </div>
    <div class="navbar-actions">
        <a href="dashboard.php" class="nav-btn">← Back to Dashboard</a>
        <a href="../public/logout.php" class="nav-btn logout">Logout</a>
    </div>
</div>

<div class="content">
    <div class="page-header">
        <h1 class="page-title">📋 Return Records</h1>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Requester</th>
                    <th>Apparatus</th>
                    <th>Quantity</th>
                    <th>Borrow Date</th>
                    <th>Expected Return</th>
                    <th>Actual Return</th>
                    <th>Condition</th>
                    <th>Penalty</th>
                    <th>Remarks</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
    <?php
    $no = 1;
    $returns = $returnObj->viewReturns();
    
    if($returns){
        foreach($returns as $return){
    ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($return["full_name"] ?? $return["username"]) ?></td>
                    <td><?= htmlspecialchars($return["name"]) ?></td>
                    <td><?= htmlspecialchars($return["quantity"]) ?></td>
                    <td><?= date("M d, Y", strtotime($return["borrow_date"])) ?></td>
                    <td><?= date("M d, Y", strtotime($return["expected_return"])) ?></td>
                    <td><?= date("M d, Y", strtotime($return["return_date"])) ?></td>
                    <td>
                        <?php
                            $condition = strtolower($return["condition"]);
                            $badge_class = "condition-good";
                            if ($condition == "damaged") $badge_class = "condition-damaged";
                            elseif ($condition == "lost") $badge_class = "condition-lost";
                        ?>
                        <span class="condition-badge <?= $badge_class ?>"><?= htmlspecialchars($return["condition"]) ?></span>
                    </td>
                    <td><span class="penalty-amount">₱<?= number_format($return["penalty_amount"], 2) ?></span></td>
                    <td><span class="remarks-cell"><?= htmlspecialchars($return["remarks"]) ?></span></td>
                    <td>
                        <a href="printreturnreceipt.php?id=<?= $return["id"] ?>" target="_blank" class="btn-print">🖨️ Print Receipt</a>
                    </td>
                </tr>
    <?php
        }
    } else {
        echo "<tr><td colspan='11'><div class='empty-state'><div class='empty-state-icon'>📭</div><p>No return records found</p></div></td></tr>";
    }
    ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>