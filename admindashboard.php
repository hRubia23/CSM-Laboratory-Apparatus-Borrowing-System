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

require_once "../classes/apparatus.php";
require_once "../classes/BorrowRequest.php";
require_once "../classes/Return.php";
require_once "../classes/user.php";

$apparatusObj = new Apparatus();
$borrowObj = new BorrowRequest();
$returnObj = new ReturnRecord();
$userObj = new User();

$total_apparatus = count($apparatusObj->viewApparatus(""));
$total_users = 0;

$all_requests = $borrowObj->viewBorrowRequests("");
$pending_count = 0;
$approved_count = 0;
$rejected_count = 0;
$returned_count = 0;

if($all_requests){
    foreach($all_requests as $req){
        if($req["status"] == "pending") $pending_count++;
        if($req["status"] == "approved") $approved_count++;
        if($req["status"] == "rejected") $rejected_count++;
        if($req["status"] == "returned") $returned_count++;
    }
}

$total_returns = count($returnObj->viewReturns() ?? []);

$all_returns = $returnObj->viewReturns();
$total_penalties = 0;
if($all_returns){
    foreach($all_returns as $ret){
        $total_penalties += $ret["penalty_amount"];
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <style>
        .stats-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin: 20px 0;
        }
        .stat-box {
            border: 2px solid #333;
            padding: 20px;
            min-width: 200px;
            text-align: center;
        }
        .stat-box h3 {
            margin: 0 0 10px 0;
            font-size: 2em;
        }
        .stat-box p {
            margin: 0;
            color: #666;
        }
        table { border-collapse: collapse; width: 100%; margin: 20px 0; }
        table, th, td { border: 1px solid black; padding: 8px; }
    </style>
</head>
<body>

<h1>Admin Dashboard - System Statistics</h1>

<p>Welcome, <?= $_SESSION["username"] ?> (<?= $_SESSION["role"] ?>)</p>

<button><a href="dashboard.php">Back to Dashboard</a></button>

<h2>Overview</h2>

<div class="stats-container">
    <div class="stat-box">
        <h3><?= $total_apparatus ?></h3>
        <p>Total Apparatus</p>
    </div>
    
    <div class="stat-box">
        <h3><?= $pending_count ?></h3>
        <p>Pending Requests</p>
    </div>
    
    <div class="stat-box">
        <h3><?= $approved_count ?></h3>
        <p>Approved (Out)</p>
    </div>
    
    <div class="stat-box">
        <h3><?= $returned_count ?></h3>
        <p>Total Returns</p>
    </div>
    
    <div class="stat-box">
        <h3><?= number_format($total_penalties, 2) ?></h3>
        <p>Total Penalties (₱)</p>
    </div>
</div>

<h2>Recent Borrow Requests</h2>
<table border="1">
    <tr>
        <th>Requester</th>
        <th>Apparatus</th>
        <th>Borrow Date</th>
        <th>Status</th>
    </tr>
    <?php
    $recent_requests = array_slice($all_requests ?? [], 0, 5);
    if($recent_requests){
        foreach($recent_requests as $req){
    ?>
    <tr>
        <td><?= $req["username"] ?></td>
        <td><?= $req["name"] ?></td>
        <td><?= $req["borrow_date"] ?></td>
        <td><?= $req["status"] ?></td>
    </tr>
    <?php
        }
    } else {
        echo "<tr><td colspan='4'>No requests found</td></tr>";
    }
    ?>
</table>

<h2>Low Stock Apparatus (Quantity < 5)</h2>
<table border="1">
    <tr>
        <th>Apparatus</th>
        <th>Quantity</th>
        <th>Status</th>
    </tr>
    <?php
    $all_apparatus = $apparatusObj->viewApparatus("");
    $low_stock_found = false;
    if($all_apparatus){
        foreach($all_apparatus as $app){
            if($app["quantity"] < 5){
                $low_stock_found = true;
    ?>
    <tr>
        <td><?= $app["name"] ?></td>
        <td style="color: red; font-weight: bold;"><?= $app["quantity"] ?></td>
        <td><?= $app["status"] ?></td>
    </tr>
    <?php
            }
        }
    }
    
    if(!$low_stock_found){
        echo "<tr><td colspan='3'>All apparatus have sufficient stock</td></tr>";
    }
    ?>
</table>

</body>
</html>