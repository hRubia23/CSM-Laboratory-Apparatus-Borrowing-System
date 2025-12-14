<?php
session_start();
if(!isset($_SESSION["user_id"])){
    header("Location: login.php");
    exit();
}

// Only allow admin/staff access
if($_SESSION["role"] != "admin" && $_SESSION["role"] != "staff"){
    header("Location: ../public/login.php");
    exit();
}

require_once "../classes/borrowrequest.php";
require_once "../classes/apparatus.php";
require_once "../classes/Return.php";

$borrowObj = new BorrowRequest();
$apparatusObj = new Apparatus();
$returnObj = new ReturnRecord();

$username = $_SESSION["username"] ?? "Admin";
$role = $_SESSION["role"] ?? "admin";
$user_id = $_SESSION["user_id"];

// Get all apparatus
$all_apparatus = $apparatusObj->viewApparatus("");
$total_apparatus_count = count($all_apparatus);
$available_apparatus = 0;

foreach ($all_apparatus as $app) {
    $status = strtolower(trim($app["status"] ?? ""));
    if ($status === "available" && (int)$app["quantity"] > 0) {
        $available_apparatus++;
    }
}

// Admin statistics
$total_pending = 0;
$total_approved = 0;
$total_returns = 0;
$total_penalties = 0;
$new_requests_count = 0;
$today = date('Y-m-d');

$all_requests = $borrowObj->viewBorrowRequests("");
$all_returns = $returnObj->viewReturns();

if($all_requests) {
    foreach($all_requests as $req) {
        if($req["status"] == "pending") {
            $total_pending++;
            if(date('Y-m-d', strtotime($req["borrow_date"])) == $today){
                $new_requests_count++;
            }
        }
        if($req["status"] == "approved") $total_approved++;
    }
}

$total_returns = count($all_returns ?? []);

if($all_returns) {
    foreach($all_returns as $ret) {
        $total_penalties += $ret["penalty_amount"];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - CSM Lab System</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../modern-dashboard.css">
</head>
<body class="modern-body">
    <!-- ===== TOP NAVIGATION BAR ===== -->
    <div class="modern-navbar">
        <div class="navbar-brand">
            <span class="brand-text">Admin Dashboard</span>
        </div>
        <div class="navbar-actions">
            <a href="addapparatus.php" class="nav-btn">Manage Apparatus</a>
            <a href="approvalborrow.php" class="nav-btn">
                Approve Requests
                <?php if($new_requests_count > 0){ ?>
                    <span class="badge"><?= $new_requests_count ?></span>
                <?php } ?>
            </a>
            <a href="users.php" class="nav-btn">Manage Users</a>
            <a href="viewreturns.php" class="nav-btn">Returns & Penalties</a>
            <a href="reports.php" class="nav-btn">Reports</a>
            <a href="../public/logout.php" class="nav-btn logout">Logout</a>
        </div>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="modern-container">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div>
                <h1 class="welcome-title">Welcome, <?= htmlspecialchars($username) ?>!</h1>
                <p class="welcome-subtitle">
                    Manage apparatus, approve requests, and maintain laboratory operations.
                </p>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="kpi-grid">
            <a href="viewapparatus.php" class="modern-kpi-card">
                <div class="kpi-content">
                    <div class="kpi-label">Total Apparatus</div>
                    <div class="kpi-value"><?= $total_apparatus_count ?></div>
                </div>
            </a>

            <a href="viewapparatus.php" class="modern-kpi-card">
                <div class="kpi-content">
                    <div class="kpi-label">Available</div>
                    <div class="kpi-value"><?= $available_apparatus ?></div>
                </div>
            </a>

            <a href="approvalborrow.php?filter=pending" class="modern-kpi-card">
                <div class="kpi-content">
                    <div class="kpi-label">Pending Requests</div>
                    <div class="kpi-value"><?= $total_pending ?></div>
                </div>
            </a>

            <a href="approvalborrow.php?filter=approved" class="modern-kpi-card">
                <div class="kpi-content">
                    <div class="kpi-label">Borrowed</div>
                    <div class="kpi-value"><?= $total_approved ?></div>
                </div>
            </a>

            <a href="viewreturns.php" class="modern-kpi-card">
                <div class="kpi-content">
                    <div class="kpi-label">Returns</div>
                    <div class="kpi-value"><?= $total_returns ?></div>
                </div>
            </a>

            <a href="viewreturns.php" class="modern-kpi-card">
                <div class="kpi-content">
                    <div class="kpi-label">Penalties</div>
                    <div class="kpi-value">₱<?= number_format($total_penalties, 2) ?></div>
                </div>
            </a>
        </div>

        <!-- ===== ADMIN: STATISTICS ===== -->
        <div class="section-header">System Statistics</div>
        <div class="modern-table-card">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Count</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Pending Requests</td>
                        <td><span class="badge-orange"><?= $total_pending ?></span></td>
                        <td><a href="approvalborrow.php?filter=pending" class="table-link">View →</a></td>
                    </tr>
                    <tr>
                        <td>Approved Requests</td>
                        <td><span class="badge-green"><?= $total_approved ?></span></td>
                        <td><a href="approvalborrow.php?filter=approved" class="table-link">View →</a></td>
                    </tr>
                    <tr>
                        <td>Total Returns</td>
                        <td><span class="badge-blue"><?= $total_returns ?></span></td>
                        <td><a href="viewreturns.php" class="table-link">View →</a></td>
                    </tr>
                    <tr>
                        <td>Total Penalties Collected</td>
                        <td><span class="badge-red">₱<?= number_format($total_penalties, 2) ?></span></td>
                        <td><a href="viewreturns.php" class="table-link">View →</a></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
