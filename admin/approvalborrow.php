<?php
session_start();

if(!isset($_SESSION["user_id"])){
    header("Location: login.php");
    exit();
}

if($_SESSION["role"] != "admin" && $_SESSION["role"] != "staff"){
    echo "<a href='dashboard.php'>Back to Dashboard</a>";
    exit("Access denied.");
}

require_once "../classes/borrowrequest.php";
require_once "../classes/apparatus.php";

$borrowObj = new BorrowRequest();
$apparatusObj = new Apparatus();

if($_SERVER["REQUEST_METHOD"] == "GET"){
    if(isset($_GET["action"]) && isset($_GET["id"])){
        $action = trim(htmlspecialchars($_GET["action"]));
        $brid = trim(htmlspecialchars($_GET["id"]));
        
        if($action == "approve"){
            $borrow_request = $borrowObj->fetchBorrowRequest($brid);
            
            if($borrow_request && $borrow_request["status"] == "pending"){
                // Check if equipment is available for the requested dates
                $availability = $borrowObj->checkAvailability(
                    $borrow_request["apparatus_id"],
                    $borrow_request["borrow_date"],
                    $borrow_request["return_date"],
                    $borrow_request["quantity"]
                );
                
                if($availability['available']){
                    $apparatus = $apparatusObj->fetchApparatus($borrow_request["apparatus_id"]);
                    
                    if($apparatus && $apparatus["quantity"] >= $borrow_request["quantity"]){
                        $new_quantity = $apparatus["quantity"] - $borrow_request["quantity"];
                        
                        $apparatusObj->name = $apparatus["name"];
                        $apparatusObj->description = $apparatus["description"];
                        $apparatusObj->quantity = $new_quantity;
                        $apparatusObj->status = $apparatus["status"];
                        $apparatusObj->editApparatus($borrow_request["apparatus_id"]);
                        
                        if($borrowObj->updateBorrowRequestStatus($brid, "approved")){
                            $borrow_request['status'] = 'approved';
                            $borrowObj->sendStatusNotification($borrow_request, 'approved');
                        }
                        
                        header("Location: approvalborrow.php?success=1");
                        exit();
                    } else {
                        header("Location: approvalborrow.php?error=1");
                        exit();
                    }
                } else {
                    // Not available - conflict detected
                    header("Location: approvalborrow.php?error=2&msg=" . urlencode($availability['message']));
                    exit();
                }
            }
            
        }elseif($action == "reject"){
            $borrow_request = $borrowObj->fetchBorrowRequest($brid);
            if($borrow_request && $borrow_request["status"] == "pending"){
                if($borrowObj->updateBorrowRequestStatus($brid, "rejected")) {
                    $borrow_request['status'] = 'rejected';
                    $borrowObj->sendStatusNotification($borrow_request, 'rejected');
                }
            }
            header("Location: approvalborrow.php");
            exit();
        }
    }
}

$filter = "";
if(isset($_GET["filter"])){
    $filter = trim(htmlspecialchars($_GET["filter"]));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Requests</title>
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
        .filter-section {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }
        .filter-group {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
        }
        .filter-group label {
            margin-bottom: 0;
            color: #333;
            font-weight: 600;
            font-size: 0.95rem;
        }
        .filter-group select {
            padding: 0.6rem 0.8rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
            flex: 1;
            min-width: 200px;
        }
        .filter-group select:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }
        .filter-group button {
            background: linear-gradient(135deg, #2e7d32 0%, #388e3c 100%);
            color: white;
            padding: 0.6rem 1.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        .filter-group button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(46, 125, 50, 0.3);
        }
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-weight: 500;
            border-left: 4px solid;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left-color: #28a745;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left-color: #f44336;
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
        .btn-view {
            color: #2196F3;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-view:hover {
            color: #1976D2;
            text-decoration: underline;
        }
        .btn-action {
            color: #2e7d32;
            text-decoration: none;
            font-weight: 600;
            margin: 0 0.3rem;
            transition: all 0.3s;
        }
        .btn-action:hover {
            color: #1b5e20;
            text-decoration: underline;
        }
        .status-badge {
            display: inline-block;
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        .status-approved {
            background: #d1ecf1;
            color: #0c5460;
        }
        .status-returned {
            background: #c8e6c9;
            color: #1b5e20;
        }
        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #999;
        }
    </style>
</head>
<body class="modern-body">

<!-- Navbar -->
<div class="modern-navbar">
    <div class="navbar-brand">
        <span class="brand-text">Approve Requests</span>
    </div>
    <div class="navbar-actions">
        <a href="dashboard.php" class="nav-btn">Dashboard</a>
        <a href="viewapparatus.php" class="nav-btn">Manage Apparatus</a>
        <a href="viewreturns.php" class="nav-btn">View Returns</a>
        <a href="../public/logout.php" class="nav-btn logout">Logout</a>
    </div>
</div>

<div class="content">
    <div class="page-header">
        <h1 class="page-title">Approve Requests</h1>
    </div>

    <?php if(isset($_GET["success"])){ ?>
        <div class="alert alert-success">✓ Request approved successfully!</div>
    <?php } ?>

    <?php if(isset($_GET["error"])){ ?>
        <?php if($_GET["error"] == "2" && isset($_GET["msg"])): ?>
            <div class="alert alert-error">✗ Cannot approve: <?= htmlspecialchars(urldecode($_GET["msg"])) ?></div>
        <?php else: ?>
            <div class="alert alert-error">✗ Not enough quantity available!</div>
        <?php endif; ?>
    <?php } ?>

    <div class="filter-section">
        <form action="" method="get" class="filter-group">
            <label for="filter">Filter:</label>
            <select name="filter" id="filter">
                <option value="active" <?= ($filter == "active" || $filter == "")? "selected":"" ?>>Active (Pending & Approved)</option>
                <option value="pending" <?= ($filter == "pending")? "selected":"" ?>>Pending Only</option>
                <option value="approved" <?= ($filter == "approved")? "selected":"" ?>>Approved Only</option>
                <option value="all" <?= ($filter == "all")? "selected":"" ?>>All Requests</option>
            </select>
            <button type="submit">Filter</button>
        </form>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Student</th>
                    <th>Apparatus</th>
                    <th>Quantity</th>
                    <th>Borrow Date</th>
                    <th>Return Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Default to showing only active requests (pending & approved)
                if($filter == "" || $filter == "active"){
                    $filter = ""; // Get all first
                }
                
                $requests = $borrowObj->viewBorrowRequests($filter);
                
                if($requests){
                    $no = 1;
                    foreach($requests as $request){
                        // Skip returned and rejected if showing "active"
                        if(($filter == "" || $filter == "active") && ($request["status"] == "returned" || $request["status"] == "rejected")){
                            continue;
                        }
                        
                        $status_class = "status-" . strtolower($request["status"]);
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($request["full_name"] ?? $request["username"]) ?></td>
                    <td><?= $request["name"] ?></td>
                    <td style="text-align: center; font-weight: bold;"><?= $request["quantity"] ?></td>
                    <td><?= $request["borrow_date"] ?></td>
                    <td><?= $request["return_date"] ?></td>
                    <td><span class="<?= $status_class ?>"><?= ucfirst($request["status"]) ?></span></td>
                    <td>
                        <a href="viewborrow.php?id=<?= $request["id"] ?>" class="btn-view">View</a>
                        <?php if($request["status"] == "pending"){ ?>
                            <a href="approvalborrow.php?action=approve&id=<?= $request["id"] ?>" class="btn-action" onclick="return confirm('Approve this request?')">Approve</a>
                            <a href="approvalborrow.php?action=reject&id=<?= $request["id"] ?>" class="btn-action" onclick="return confirm('Reject this request?')">Reject</a>
                        <?php } elseif($request["status"] == "approved"){ ?>
                            <a href="returnprocess.php?id=<?= $request["id"] ?>" class="btn-action">Process Return</a>
                        <?php } ?>
                    </td>
                </tr>
                <?php
                    }
                } else {
                    echo "<tr><td colspan='8'><div class='empty-state'><p>No requests found</p></div></td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>