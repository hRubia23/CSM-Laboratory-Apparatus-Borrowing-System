<?php
session_start();

if(!isset($_SESSION["user_id"])){
    header("Location: login.php");
    exit();
}

if($_SESSION["role"] != "admin" && $_SESSION["role"] != "staff" && $_SESSION["role"] != "teacher"){
    echo "<a href='dashboard.php'>Back to Dashboard</a>";
    exit("Access denied.");
}

require_once "../classes/BorrowRequest.php";
require_once "../classes/Return.php";

$borrowObj = new BorrowRequest();
$returnObj = new ReturnRecord();

$report_type = "";
$start_date = "";
$end_date = "";
$results = [];

if($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET["report_type"])){
    $report_type = trim(htmlspecialchars($_GET["report_type"]));
    $start_date = isset($_GET["start_date"]) ? trim(htmlspecialchars($_GET["start_date"])) : "";
    $end_date = isset($_GET["end_date"]) ? trim(htmlspecialchars($_GET["end_date"])) : "";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - CSM Lab System</title>
    <link rel="stylesheet" href="../modern-dashboard.css">
</head>
<body>
    <nav class="modern-navbar">
        <div class="nav-brand">CSM Laboratory Apparatus Borrowing System</div>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="viewapparatus.php">Apparatus Catalog</a>
            <a href="approvalborrow.php">Approvals</a>
            <a href="logout.php" class="logout-link">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>Reports & Printables</h1>
        </div>

        <!-- Quick print links for common exports -->
        <div class="filter-section">
            <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center;">
                <a href="printinventory.php" target="_blank" class="btn btn-primary">Print Inventory</a>
                <form action="printreturnreceipt.php" method="get" target="_blank" style="display:flex; gap:8px; align-items:center;">
                    <label for="receipt_id">Return Receipt ID:</label>
                    <input type="number" min="1" name="id" id="receipt_id" placeholder="e.g. 12" class="form-input">
                    <button type="submit" class="btn btn-primary">Print Receipt</button>
                    <small>Get the ID from Returns list.</small>
                </form>
            </div>
        </div>

        <div class="filter-section">
            <form action="" method="get">
                <div class="form-group">
                    <label for="report_type">Report Type:</label>
                    <select name="report_type" id="report_type" class="form-input" required>
                        <option value="">--Select Report--</option>
                        <option value="all_borrows" <?= ($report_type == "all_borrows")? "selected":"" ?>>All Borrow Requests</option>
                        <option value="pending_borrows" <?= ($report_type == "pending_borrows")? "selected":"" ?>>Pending Requests</option>
                        <option value="approved_borrows" <?= ($report_type == "approved_borrows")? "selected":"" ?>>Approved Requests</option>
                        <option value="all_returns" <?= ($report_type == "all_returns")? "selected":"" ?>>All Returns</option>
                        <option value="penalties" <?= ($report_type == "penalties")? "selected":"" ?>>Returns with Penalties</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="start_date">Start Date (Optional):</label>
                    <input type="date" name="start_date" id="start_date" class="form-input" value="<?= $start_date ?>">
                </div>

                <div class="form-group">
                    <label for="end_date">End Date (Optional):</label>
                    <input type="date" name="end_date" id="end_date" class="form-input" value="<?= $end_date ?>">
                </div>

                <button type="submit" class="btn btn-primary">Generate Report</button>
            </form>
        </div>

<?php if($report_type){ ?>
        <div class="section-header">
            <h2>Report Results: <?= ucwords(str_replace("_", " ", $report_type)) ?></h2>
        </div>
        
        <?php if($start_date || $end_date) { ?>
            <p style="color: #666; margin-bottom: 15px; margin-left: 20px;">
                <strong>Date Range:</strong> 
                <?= $start_date ? date("M d, Y", strtotime($start_date)) : "Start" ?> 
                to 
                <?= $end_date ? date("M d, Y", strtotime($end_date)) : "Present" ?>
            </p>
        <?php } ?>

        <div class="table-container">
<?php

if($report_type == "all_borrows"){
    $results = $borrowObj->viewBorrowRequests("");
?>
            <table>
                <tr>
                    <th>No.</th>
                    <th>Requester</th>
                    <th>Apparatus</th>
                    <th>Quantity</th>
                    <th>Borrow Date</th>
                    <th>Return Date</th>
                    <th>Purpose</th>
                    <th>Status</th>
                </tr>
                <?php
                $no = 1;
                if($results){
                    foreach($results as $req){
                        if($start_date && $req["borrow_date"] < $start_date) continue;
                        if($end_date && $req["borrow_date"] > $end_date) continue;
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= $req["username"] ?></td>
                    <td><?= $req["name"] ?></td>
                    <td><?= $req["quantity"] ?></td>
                    <td><?= date("M d, Y", strtotime($req["borrow_date"])) ?></td>
                    <td><?= date("M d, Y", strtotime($req["return_date"])) ?></td>
                    <td><?= htmlspecialchars($req["purpose"]) ?></td>
                    <td><?= ucfirst($req["status"]) ?></td>
                </tr>
                <?php
                    }
                } else {
                    echo "<tr><td colspan='8' style='text-align: center;'>No records found</td></tr>";
                }
                ?>
            </table>
<?php

} elseif($report_type == "pending_borrows"){
    $results = $borrowObj->viewBorrowRequests("pending");
?>
            <table>
                <tr>
                    <th>No.</th>
                    <th>Requester</th>
                    <th>Apparatus</th>
                    <th>Quantity</th>
                    <th>Borrow Date</th>
                    <th>Purpose</th>
                </tr>
                <?php
                $no = 1;
                if($results){
                    foreach($results as $req){
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= $req["username"] ?></td>
                    <td><?= $req["name"] ?></td>
                    <td><?= $req["quantity"] ?></td>
                    <td><?= date("M d, Y", strtotime($req["borrow_date"])) ?></td>
                    <td><?= htmlspecialchars($req["purpose"]) ?></td>
                </tr>
                <?php
                    }
                } else {
                    echo "<tr><td colspan='6' style='text-align: center;'>No pending requests</td></tr>";
                }
                ?>
            </table>
<?php

} elseif($report_type == "approved_borrows"){
    $results = $borrowObj->viewBorrowRequests("approved");
?>
            <table>
                <tr>
                    <th>No.</th>
                    <th>Requester</th>
                    <th>Apparatus</th>
                    <th>Quantity</th>
                    <th>Expected Return</th>
                    <th>Days Out</th>
                </tr>
                <?php
                $no = 1;
                if($results){
                    foreach($results as $req){
                        $days_out = (strtotime(date("Y-m-d")) - strtotime($req["borrow_date"])) / (60 * 60 * 24);
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= $req["username"] ?></td>
                    <td><?= $req["name"] ?></td>
                    <td><?= $req["quantity"] ?></td>
                    <td><?= date("M d, Y", strtotime($req["return_date"])) ?></td>
                    <td><?= floor($days_out) ?> days</td>
                </tr>
                <?php
                    }
                } else {
                    echo "<tr><td colspan='6' style='text-align: center;'>No approved requests</td></tr>";
                }
                ?>
            </table>
<?php

} elseif($report_type == "all_returns"){
    $results = $returnObj->viewReturns();
?>
            <table>
                <tr>
                    <th>No.</th>
                    <th>Requester</th>
                    <th>Apparatus</th>
                    <th>Quantity</th>
                    <th>Return Date</th>
                    <th>Condition</th>
                    <th>Penalty</th>
                </tr>
                <?php
                $no = 1;
                if($results){
                    foreach($results as $ret){
                        if($start_date && $ret["return_date"] < $start_date) continue;
                        if($end_date && $ret["return_date"] > $end_date) continue;
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= $ret["username"] ?></td>
                    <td><?= $ret["name"] ?></td>
                    <td><?= $ret["quantity"] ?></td>
                    <td><?= date("M d, Y", strtotime($ret["return_date"])) ?></td>
                    <td><?= $ret["condition"] ?></td>
                    <td>₱<?= number_format($ret["penalty_amount"], 2) ?></td>
                </tr>
                <?php
                    }
                } else {
                    echo "<tr><td colspan='7' style='text-align: center;'>No return records</td></tr>";
                }
                ?>
            </table>
<?php

} elseif($report_type == "penalties"){
    $results = $returnObj->viewReturns();
?>
            <table>
                <tr>
                    <th>No.</th>
                    <th>Requester</th>
                    <th>Apparatus</th>
                    <th>Return Date</th>
                    <th>Condition</th>
                    <th>Penalty</th>
                    <th>Remarks</th>
                </tr>
                <?php
                $no = 1;
                $total = 0;
                if($results){
                    foreach($results as $ret){
                        if($ret["penalty_amount"] <= 0) continue;
                        if($start_date && $ret["return_date"] < $start_date) continue;
                        if($end_date && $ret["return_date"] > $end_date) continue;
                        $total += $ret["penalty_amount"];
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= $ret["username"] ?></td>
                    <td><?= $ret["name"] ?></td>
                    <td><?= date("M d, Y", strtotime($ret["return_date"])) ?></td>
                    <td><?= $ret["condition"] ?></td>
                    <td>₱<?= number_format($ret["penalty_amount"], 2) ?></td>
                    <td><?= htmlspecialchars($ret["remarks"]) ?></td>
                </tr>
                <?php
                    }
                }
                ?>
                <tr style="background: #667eea; color: white; font-weight: bold;">
                    <td colspan="5">TOTAL PENALTIES COLLECTED:</td>
                    <td colspan="2">₱<?= number_format($total, 2) ?></td>
                </tr>
            </table>
<?php
}
?>
        </div>
<?php } ?>
    </div>
</body>
</html>