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

$borrowObj = new BorrowRequest();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Process Returns - CSM Lab System</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../modern-dashboard.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #e8f5e9 0%, #f1f8f4 100%);
        }
        .content {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        .page-title {
            color: #2e7d32;
            font-size: 2rem;
            margin-bottom: 1rem;
            font-weight: 700;
        }
        .welcome {
            color: #666;
            font-size: 0.95rem;
            margin-bottom: 2rem;
            padding: 1rem;
            background: white;
            border-left: 4px solid #2e7d32;
            border-radius: 6px;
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
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
        }
        table td {
            padding: 1rem;
            border-bottom: 1px solid #f0f0f0;
            color: #555;
        }
        table tbody tr:hover {
            background: #f9f9f9;
        }
        .status-badge {
            display: inline-block;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            background: #c8e6c9;
            color: #1b5e20;
        }
        .btn-process {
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
        .btn-process:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(46, 125, 50, 0.3);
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
        <a href="dashboard.php" class="nav-btn">Dashboard</a>
        <a href="approvalborrow.php" class="nav-btn">Approve Requests</a>
        <a href="viewreturns.php" class="nav-btn">View Returns</a>
        <a href="../public/logout.php" class="nav-btn logout">Logout</a>
    </div>
</div>

<div class="content">
    <h1 class="page-title">📦 Process Returns</h1>
    <p class="welcome">Welcome, <strong><?= htmlspecialchars($_SESSION["username"]) ?></strong> (<?= htmlspecialchars($_SESSION["role"]) ?>)</p>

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
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php
            $no = 1;
            $approved_requests = $borrowObj->viewBorrowRequests("approved");
            
            if($approved_requests){
                foreach($approved_requests as $request){
            ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($request["full_name"] ?? $request["username"]) ?></td>
                <td><?= htmlspecialchars($request["name"]) ?></td>
                <td><?= htmlspecialchars($request["quantity"]) ?></td>
                <td><?= date("M d, Y", strtotime($request["borrow_date"])) ?></td>
                <td><?= date("M d, Y", strtotime($request["return_date"])) ?></td>
                <td><span class="status-badge">Out for Borrowing</span></td>
                <td>
                    <a href="returnprocess.php?id=<?= $request["id"] ?>" class="btn-process">Process Return</a>
                </td>
            </tr>
            <?php
                }
            } else {
                echo "<tr><td colspan='8'><div class='empty-state'><div class='empty-state-icon'>📭</div><p>No active borrows to process</p></div></td></tr>";
            }
            ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>