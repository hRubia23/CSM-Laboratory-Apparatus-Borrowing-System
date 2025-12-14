<?php
session_start();
if(!isset($_SESSION["user_id"])){
    header("Location: ../public/login.php");
    exit();
}

// Set timezone to Asia/Manila
date_default_timezone_set('Asia/Manila');

require_once "../classes/Return.php";

$user_id = $_SESSION["user_id"];
$returnObj = new ReturnRecord();
$my_returns = $returnObj->viewUserReturns($user_id);

// Calculate total penalties
$total_penalties = 0;
if($my_returns) {
    foreach($my_returns as $ret) {
        $total_penalties += $ret["penalty_amount"];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Returns & Penalties - CSM Laboratory Borrowing Apparatus</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../modern-dashboard.css">
    <style>
        .return-detail {
            display: none;
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            margin-top: 10px;
            border-left: 4px solid #2e7d32;
        }

        .return-detail.active {
            display: block;
        }

        .detail-row {
            display: flex;
            padding: 10px 0;
            border-bottom: 1px solid #ddd;
        }

        .detail-label {
            font-weight: bold;
            width: 150px;
            color: #333;
        }

        .detail-value {
            flex: 1;
            color: #555;
        }

        .remarks-box {
            background: #fff;
            padding: 15px;
            border-radius: 5px;
            margin-top: 10px;
            border: 1px solid #ddd;
            font-size: 14px;
            line-height: 1.6;
            color: #333;
        }

        .no-remarks {
            color: #999;
            font-style: italic;
        }

        .penalty-badge {
            background: #ff5252;
            color: white;
            padding: 8px 16px;
            border-radius: 5px;
            font-weight: bold;
            display: inline-block;
        }

        .penalty-badge.none {
            background: #4caf50;
        }

        .condition-good {
            background: #4caf50;
            color: white;
            padding: 5px 12px;
            border-radius: 5px;
            font-size: 12px;
        }

        .condition-fair {
            background: #ff9800;
            color: white;
            padding: 5px 12px;
            border-radius: 5px;
            font-size: 12px;
        }

        .condition-poor {
            background: #f44336;
            color: white;
            padding: 5px 12px;
            border-radius: 5px;
            font-size: 12px;
        }

        .btn-view {
            background: #2e7d32;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
            transition: background 0.3s;
        }

        .btn-view:hover {
            background: #1b5e20;
        }

        .penalty-summary {
            background: #2e7d32;
            border: 1px solid #1b5e20;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .penalty-summary-content h3 {
            margin: 0 0 5px 0;
            color: white;
        }

        .penalty-summary-content p {
            margin: 0;
            color: rgba(255, 255, 255, 0.9);
            font-size: 14px;
        }

        .penalty-summary-amount {
            font-size: 32px;
            font-weight: bold;
            color: white;
        }
    </style>
</head>
<body class="modern-body">
    <!-- ===== TOP NAVIGATION BAR ===== -->
    <div class="modern-navbar">
        <div class="navbar-brand">
            <span class="brand-text">CSM Laboratory Borrowing Apparatus</span>
        </div>
        <div class="navbar-actions">
            <a href="dashboard.php" class="nav-btn">Dashboard</a>
            <a href="borrowrequest.php" class="nav-btn">New Request</a>
            <a href="change_password.php" class="nav-btn">Change Password</a>
            <a href="../public/logout.php" class="nav-btn logout">Logout</a>
        </div>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="modern-container">
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div>
                <h1 class="welcome-title">My Returns & Penalties</h1>
                <p class="welcome-subtitle">View all your returned apparatus and any penalties incurred</p>
            </div>
        </div>

        <!-- Penalty Summary -->
        <?php if($my_returns && count($my_returns) > 0): ?>
        <div class="penalty-summary">
            <div class="penalty-summary-content">
                <h3>Penalty Summary</h3>
                <p>Total penalties from all returns</p>
            </div>
            <div class="penalty-summary-amount">
                <?php if($total_penalties > 0): ?>
                    ₱<?= number_format($total_penalties, 2) ?>
                <?php else: ?>
                    <span style="color: white;">₱0.00</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Returns Table -->
        <div class="modern-table-card">
            <table class="modern-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Apparatus</th>
                        <th>Return Date</th>
                        <th>Condition</th>
                        <th>Penalty</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    if ($my_returns && count($my_returns) > 0) {
                        foreach ($my_returns as $ret) {
                            $condition_class = "condition-good";
                            if($ret['condition'] == 'fair') $condition_class = "condition-fair";
                            if($ret['condition'] == 'poor') $condition_class = "condition-poor";
                            
                            $penalty = $ret['penalty_amount'] > 0 ? "₱" . number_format($ret['penalty_amount'], 2) : "None";
                            $penalty_class = $ret['penalty_amount'] > 0 ? "" : "none";

                            echo "<tr>
                                <td>{$no}</td>
                                <td>" . htmlspecialchars($ret['name']) . "</td>
                                <td>{$ret['return_date']}</td>
                                <td><span class='{$condition_class}'>" . ucfirst($ret['condition']) . "</span></td>
                                <td><span class='penalty-badge {$penalty_class}'>{$penalty}</span></td>
                                <td><button class='btn-view' onclick='toggleDetails({$ret['id']})'>View</button></td>
                            </tr>
                            
                            <!-- Expandable Details Row -->
                            <tr id='details-row-{$ret['id']}' style='display: none;'>
                                <td colspan='6'>
                                    <div class='return-detail active' id='details-{$ret['id']}'>
                                        <div class='detail-row'>
                                            <div class='detail-label'>Apparatus:</div>
                                            <div class='detail-value'>" . htmlspecialchars($ret['name']) . "</div>
                                        </div>
                                        <div class='detail-row'>
                                            <div class='detail-label'>Quantity:</div>
                                            <div class='detail-value'>{$ret['quantity']}</div>
                                        </div>
                                        <div class='detail-row'>
                                            <div class='detail-label'>Borrow Date:</div>
                                            <div class='detail-value'>{$ret['borrow_date']}</div>
                                        </div>
                                        <div class='detail-row'>
                                            <div class='detail-label'>Expected Return:</div>
                                            <div class='detail-value'>{$ret['expected_return']}</div>
                                        </div>
                                        <div class='detail-row'>
                                            <div class='detail-label'>Actual Return Date:</div>
                                            <div class='detail-value'>{$ret['return_date']}</div>
                                        </div>
                                        <div class='detail-row'>
                                            <div class='detail-label'>Condition:</div>
                                            <div class='detail-value'><span class='{$condition_class}'>" . ucfirst($ret['condition']) . "</span></div>
                                        </div>
                                        <div class='detail-row'>
                                            <div class='detail-label'>Penalty Amount:</div>
                                            <div class='detail-value'><span class='penalty-badge {$penalty_class}'>{$penalty}</span></div>
                                        </div>
                                        <div class='detail-row'>
                                            <div class='detail-label'>Admin Remarks:</div>
                                            <div class='detail-value'>
                                                <div class='remarks-box'>
                                                    " . (empty($ret['remarks']) ? "<span class='no-remarks'>No remarks</span>" : htmlspecialchars($ret['remarks'])) . "
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>";
                            $no++;
                        }
                    } else {
                        echo "<tr><td colspan='6' style='text-align: center; padding: 40px; color: #999;'>
                            <div style='font-size: 48px; margin-bottom: 10px;'>✓</div>
                            <div>No returns yet</div>
                            <div style='font-size: 14px; margin-top: 5px;'>All your apparatus returns will appear here</div>
                        </td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function toggleDetails(returnId) {
            const detailsRow = document.getElementById(`details-row-${returnId}`);
            if (detailsRow.style.display === 'none' || detailsRow.style.display === '') {
                detailsRow.style.display = 'table-row';
            } else {
                detailsRow.style.display = 'none';
            }
        }
    </script>
</body>
</html>
