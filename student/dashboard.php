<?php
session_start();
if(!isset($_SESSION["user_id"])){
    header("Location: ../public/login.php");
    exit();
}

require_once "../classes/borrowrequest.php";
require_once "../classes/apparatus.php";
require_once "../classes/Return.php";

$borrowObj = new BorrowRequest();
$apparatusObj = new Apparatus();
$returnObj = new ReturnRecord();

// Get user info with defaults
$username = $_SESSION["username"] ?? "User";
$role = $_SESSION["role"] ?? "student";
$user_id = $_SESSION["user_id"];

// Check if admin/staff
$is_admin = ($role == "admin" || $role == "staff" || $role == "teacher");

// Redirect administrators to their dedicated portal
if ($is_admin) {
    header("Location: ../admin/dashboard.php");
    exit();
}

$manageApparatusUrl = $is_admin ? '../admin/InventoryManagement.php' : 'viewapparatus.php';
$approveRequestsUrl = $is_admin ? '../admin/approvalborrow.php' : '#my-requests';
$pendingRequestsUrl = $is_admin ? '../admin/approvalborrow.php?filter=pending' : '#my-requests';
$approvedRequestsUrl = $is_admin ? '../admin/approvalborrow.php?filter=approved' : '#my-requests';
$returnsUrl = $is_admin ? '../admin/viewreturns.php' : '#my-requests';
$reportsUrl = $is_admin ? '../admin/reports.php' : '#my-requests';
$manageUsersUrl = '../admin/users.php';

// Get all apparatus (same for everyone)
$all_apparatus = $apparatusObj->viewApparatus("");
$total_apparatus_count = count($all_apparatus);
$available_apparatus = 0;

// Count apparatus availability (handle case-insensitive status)
foreach ($all_apparatus as $app) {
    $status = strtolower(trim($app["status"] ?? ""));
    if ($status === "available" && (int)$app["quantity"] > 0) {
        $available_apparatus++;
    }
}

// Initialize variables
$total_pending = 0;
$total_approved = 0;
$total_returns = 0;
$total_penalties = 0;
$new_requests_count = 0;
$today = date('Y-m-d');

if($is_admin) {
    // ADMIN: Show system-wide statistics
    $all_requests = $borrowObj->viewBorrowRequests("");
    $all_returns = $returnObj->viewReturns();
    
    // Count request statuses and NEW requests
    if($all_requests) {
        foreach($all_requests as $req) {
            if($req["status"] == "pending") {
                $total_pending++;
                // Check if request is from today (NEW)
                if(date('Y-m-d', strtotime($req["borrow_date"])) == $today){
                    $new_requests_count++;
                }
            }
            if($req["status"] == "approved") $total_approved++;
        }
    }
    
    $total_returns = count($all_returns ?? []);
    
    // Calculate penalties
    if($all_returns) {
        foreach($all_returns as $ret) {
            $total_penalties += $ret["penalty_amount"];
        }
    }
    
} else {
    // STUDENT: Show only their own statistics
    $my_requests = $borrowObj->viewUserBorrowRequests($user_id);
    
    // Count user's own request statuses
    if($my_requests) {
        foreach($my_requests as $req) {
            if($req["status"] == "pending") {
                $total_pending++;
            }
            if($req["status"] == "approved") {
                $total_approved++;
            }
            if($req["status"] == "returned") {
                $total_returns++;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CSM Laboratory Borrowing Apparatus</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../modern-dashboard.css">
    <style>
        html {
            scroll-behavior: smooth;
        }
        /* Offset scroll position for sticky navbar */
        :target {
            scroll-margin-top: 80px;
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Handle anchor clicks for KPI cards
            document.querySelectorAll('a[href^="#"]').forEach(link => {
                link.addEventListener('click', function(e) {
                    const href = this.getAttribute('href');
                    if (href.startsWith('#')) {
                        e.preventDefault();
                        const target = document.querySelector(href);
                        if (target) {
                            target.scrollIntoView({ behavior: 'smooth' });
                        }
                    }
                });
            });
        });
    </script>
</head>
<body class="modern-body">
    <!-- ===== TOP NAVIGATION BAR ===== -->
    <div class="modern-navbar">
        <div class="navbar-brand">
            <span class="brand-text">CSM Laboratory Borrowing Apparatus</span>
        </div>
        <div class="navbar-actions">
            <?php if($is_admin){ ?>
                <a href="<?= $manageApparatusUrl ?>" class="nav-btn">Manage Apparatus</a>
                <a href="<?= $approveRequestsUrl ?>" class="nav-btn">
                    Approve Requests
                    <?php if($new_requests_count > 0){ ?>
                        <span class="badge"><?= $new_requests_count ?></span>
                    <?php } ?>
                </a>
                <a href="<?= $manageUsersUrl ?>" class="nav-btn">Manage Users</a>
            <?php } ?>
            <a href="change_password.php" class="nav-btn">Change Password</a>
                <a href="../public/logout.php" class="nav-btn logout">Logout</a>
        </div>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="modern-container">
        <?php if(isset($_SESSION['password_changed'])): ?>
            <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border-left: 4px solid #28a745;">
                ✓ <?= htmlspecialchars($_SESSION['password_changed']) ?>
            </div>
            <?php unset($_SESSION['password_changed']); ?>
        <?php endif; ?>
        
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div>
                <h1 class="welcome-title">Welcome Back, <?= htmlspecialchars($username) ?>!</h1>
                <p class="welcome-subtitle">
                    <?php if($is_admin){ ?>
                        Monitor apparatus, manage requests, and keep the laboratory running smoothly.
                    <?php } else { ?>
                        Browse apparatus, submit borrow requests, and track your laboratory equipment usage.
                    <?php } ?>
                </p>
            </div>
        </div>

        <!-- KPI Cards -->
        <div class="kpi-grid">
            <a href="<?= $manageApparatusUrl ?>" class="modern-kpi-card">
                <div class="kpi-content">
                    <div class="kpi-label">Total Apparatus</div>
                    <div class="kpi-value"><?= $total_apparatus_count ?></div>
                </div>
            </a>

            <a href="<?= $manageApparatusUrl ?>" class="modern-kpi-card">
                <div class="kpi-content">
                    <div class="kpi-label">Available</div>
                    <div class="kpi-value"><?= $available_apparatus ?></div>
                </div>
            </a>

            <a href="<?= $pendingRequestsUrl ?>" class="modern-kpi-card">
                <div class="kpi-content">
                    <div class="kpi-label"><?= $is_admin ? 'Pending' : 'My Pending' ?></div>
                    <div class="kpi-value"><?= $total_pending ?></div>
                </div>
            </a>

            <a href="<?= $approvedRequestsUrl ?>" class="modern-kpi-card">
                <div class="kpi-content">
                    <div class="kpi-label"><?= $is_admin ? 'Borrowed' : 'My Borrowed' ?></div>
                    <div class="kpi-value"><?= $total_approved ?></div>
                </div>
            </a>

            <a href="<?= $returnsUrl ?>" class="modern-kpi-card">
                <div class="kpi-content">
                    <div class="kpi-label"><?= $is_admin ? 'Returns' : 'My Returns' ?></div>
                    <div class="kpi-value"><?= $total_returns ?></div>
                </div>
            </a>

            <?php if($is_admin){ ?>
            <a href="<?= $returnsUrl ?>" class="modern-kpi-card">
                <div class="kpi-content">
                    <div class="kpi-label">Penalties</div>
                    <div class="kpi-value">₱<?= number_format($total_penalties, 2) ?></div>
                </div>
            </a>
            <?php } ?>
        </div>

        <?php if($is_admin){ ?>
            <!-- ===== ADMIN: STATISTICS ===== -->
            <div class="section-header">Statistics Overview</div>
            <div class="modern-table-card">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Pending Requests</td>
                            <td><span class="badge-orange"><?= $total_pending ?></span></td>
                        </tr>
                        <tr>
                            <td>Approved Requests</td>
                            <td><span class="badge-green"><?= $total_approved ?></span></td>
                        </tr>
                        <tr>
                            <td>Total Returns</td>
                            <td><span class="badge-blue"><?= $total_returns ?></span></td>
                        </tr>
                        <tr>
                            <td>Total Penalties Collected</td>
                            <td><span class="badge-red">₱<?= number_format($total_penalties, 2) ?></span></td>
                        </tr>
                    </tbody>
                </table>
            </div>

        <?php } else { ?>
            <!-- ===== STUDENT: MY BORROW REQUESTS ===== -->
            <div class="section-header" id="my-requests">My Borrow Requests</div>
            <div class="modern-table-card">
                <table class="modern-table">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Apparatus</th>
                            <th>Quantity</th>
                            <th>Borrow Date</th>
                            <th>Return Date</th>
                            <th>Purpose</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        if ($my_requests && count($my_requests) > 0) {
                            foreach ($my_requests as $request) {
                                $status_class = "";
                                $status_text = ucfirst($request['status']);
                                
                                if($request['status'] == 'pending') {
                                    $status_class = "badge-orange";
                                    $status_text = "⏳ Pending";
                                }
                                if($request['status'] == 'approved') {
                                    $status_class = "badge-green";
                                    $status_text = "✓ Approved";
                                }
                                if($request['status'] == 'rejected') {
                                    $status_class = "badge-red";
                                    $status_text = "✗ Rejected";
                                }
                                if($request['status'] == 'returned') {
                                    $status_class = "badge-blue";
                                    $status_text = "↩️ Returned";
                                }
                                
                                echo "<tr>
                                    <td>{$no}</td>
                                    <td>" . htmlspecialchars($request['name']) . "</td>
                                    <td>{$request['quantity']}</td>
                                    <td>{$request['borrow_date']}</td>
                                    <td>{$request['return_date']}</td>
                                    <td>" . htmlspecialchars($request['purpose']) . "</td>
                                    <td><span class=\"{$status_class}\">{$status_text}</span></td>
                                    <td>";
                                
                                // Show appropriate action button based on status
                                if($request['status'] == 'approved') {
                                    echo "<a href='print_borrow_slip.php?id={$request['id']}' target='_blank' class='btn-print'>Print</a>";
                                } elseif($request['status'] == 'returned') {
                                    echo "<a href='view_returns.php' class='btn-view'>View</a>";
                                } else {
                                    echo "<span style='color: #999;'>-</span>";
                                }
                                
                                echo "</td>
                                </tr>";
                                $no++;
                            }
                        } else {
                            echo "<tr><td colspan='8' style='text-align: center; padding: 40px; color: #999;'>
                                <div style='font-size: 48px; margin-bottom: 10px;'>📋</div>
                                <div>No requests found</div>
                                <div style='font-size: 14px; margin-top: 5px;'>Start by browsing available apparatus</div>
                            </td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
    </div>
</body>
</html>