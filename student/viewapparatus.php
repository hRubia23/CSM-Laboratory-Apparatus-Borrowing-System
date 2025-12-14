<?php
session_start();

if(!isset($_SESSION["user_id"])){
    header("Location: ../public/login.php");
    exit();
}

require_once "../classes/apparatus.php";

$apparatusObj = new Apparatus();

// Get user info with defaults to prevent undefined array key errors
$username = $_SESSION["username"] ?? "User";
$role = $_SESSION["role"] ?? "student";
$user_id = $_SESSION["user_id"];

$search = "";
if($_SERVER["REQUEST_METHOD"] == "GET"){
    $search = isset($_GET["search"])? trim(htmlspecialchars($_GET["search"])) : "";
    
    // Handle delete action
    if(isset($_GET["action"]) && $_GET["action"] == "delete" && isset($_GET["id"])){
        if($role == "admin" || $role == "staff"){
            $aid = trim(htmlspecialchars($_GET["id"]));
            
            // Check if apparatus has borrow requests
            require_once "../classes/borrowrequest.php";
            $borrowObj = new BorrowRequest();
            $all_requests = $borrowObj->viewBorrowRequests("");
            
            $has_requests = false;
            if($all_requests){
                foreach($all_requests as $req){
                    if($req["apparatus_id"] == $aid){
                        $has_requests = true;
                        break;
                    }
                }
            }
            
            if($has_requests){
                header("Location: viewapparatus.php?error=has_requests");
                exit();
            } else {
                if($apparatusObj->deleteApparatus($aid)){
                    header("Location: viewapparatus.php?deleted=1");
                    exit();
                }
            }
        }
    }
}

// Check if user is admin/staff
$is_admin = ($role == "admin" || $role == "staff" || $role == "teacher");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apparatus Catalog</title>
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
        .header-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        .search-section {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
        }
        .search-box {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        .search-box input[type="search"] {
            flex: 1;
            min-width: 300px;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.95rem;
            transition: border-color 0.3s;
        }
        .search-box input[type="search"]:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            white-space: nowrap;
        }
        .btn-primary {
            background: linear-gradient(135deg, #2e7d32 0%, #388e3c 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(46, 125, 50, 0.3);
        }
        .btn-secondary {
            color: #2e7d32;
            background: transparent;
            border: 2px solid #2e7d32;
        }
        .btn-secondary:hover {
            background: #f0f7f0;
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
        .status-badge {
            display: inline-block;
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .status-available {
            background: #c8e6c9;
            color: #1b5e20;
        }
        .status-unavailable {
            background: #ffcdd2;
            color: #b71c1c;
        }
        .status-outofstock {
            background: #fff9c4;
            color: #f57f17;
        }
        .action-link {
            color: #2196f3;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        .action-link:hover {
            color: #1976D2;
            text-decoration: underline;
        }
        .action-delete {
            color: #f44336;
        }
        .action-delete:hover {
            color: #d32f2f;
        }
        .disabled-link {
            color: #999;
            cursor: not-allowed;
            text-decoration: none;
            font-weight: 600;
        }
        .quantity-badge {
            font-weight: bold;
            color: #2e7d32;
        }
        .quantity-low {
            color: #ff9800;
        }
        .quantity-out {
            color: #f44336;
        }
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #999;
        }
        .action-separator {
            margin: 0 0.3rem;
            color: #ddd;
        }
    </style>
</head>
<body class="modern-body">

<!-- Navbar -->
<div class="modern-navbar">
    <div class="navbar-brand">
        <span class="brand-text">Apparatus Catalog</span>
    </div>
    <div class="navbar-actions">
        <a href="dashboard.php" class="nav-btn">Dashboard</a>
        <a href="../public/logout.php" class="nav-btn logout">Logout</a>
    </div>
</div>

<div class="content">
    <div class="page-header">
        <h1 class="page-title">Apparatus Catalog</h1>
        <?php if($is_admin){ ?>
            <div class="header-actions">
                <a href="addapparatus.php" class="btn btn-primary">+ Add New Apparatus</a>
            </div>
        <?php } ?>
    </div>

    <?php if(isset($_GET["deleted"])){ ?>
        <div class="alert alert-success">✓ Apparatus deleted successfully!</div>
    <?php } ?>

    <?php if(isset($_GET["error"]) && $_GET["error"] == "has_requests"){ ?>
        <div class="alert alert-error">✗ Cannot delete apparatus - it has active borrow requests!</div>
    <?php } ?>

    <div class="search-section">
        <form action="" method="get" class="search-box">
            <input type="search" name="search" id="search" placeholder="Search apparatus by name or description..." value="<?= $search ?>">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
    </div>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Apparatus Name</th>
                    <th>Description</th>
                    <th>Available Quantity</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
        <?php
        $no = 1;
        $apparatus_list = $apparatusObj->viewApparatus($search);
        
        if($apparatus_list){
            foreach($apparatus_list as $apparatus){
                // CHECK IF APPARATUS IS TRULY AVAILABLE
                $statusValue = strtolower($apparatus["status"]);
                $is_available = ($statusValue == "available" && $apparatus["quantity"] > 0);
                
                // Determine display status
                $display_status = ucfirst($statusValue);
                $status_class = "status-available";
                
                if($apparatus["quantity"] == 0){
                    $display_status = "Out of Stock";
                    $status_class = "status-outofstock";
                } elseif(!$is_available) {
                    $status_class = "status-unavailable";
                }
                
                // Quantity badge class
                $qty_class = "quantity-badge";
                if($apparatus["quantity"] == 0) {
                    $qty_class = "quantity-out";
                } elseif($apparatus["quantity"] < 5) {
                    $qty_class = "quantity-low";
                }
        ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><strong><?= htmlspecialchars($apparatus["name"]) ?></strong></td>
            <td><?= htmlspecialchars($apparatus["description"]) ?></td>
            <td style="text-align: center; font-weight: bold;"><span class="<?= $qty_class ?>"><?= $apparatus["quantity"] ?></span></td>
            <td><span class="status-badge <?= $status_class ?>"><?= $display_status ?></span></td>
            <td>
                <?php if($is_admin){ ?>
                    <a href="editapparatus.php?id=<?= $apparatus["id"] ?>" class="action-link">Edit</a>
                    <span class="action-separator">|</span>
                    <a href="viewapparatus.php?action=delete&id=<?= $apparatus["id"] ?>" 
                       onclick="return confirm('Are you sure you want to delete this apparatus?')" 
                       class="action-link action-delete">Delete</a>
                <?php } else { ?>
                    <?php if($is_available){ ?>
                        <a href="borrowrequest.php?id=<?= $apparatus["id"] ?>" class="action-link">Borrow</a>
                    <?php } else { ?>
                        <span class="disabled-link">Unavailable</span>
                    <?php } ?>
                <?php } ?>
            </td>
        </tr>
        <?php
            }
        } else {
            echo "<tr><td colspan='6'><div class='empty-state'><p>No apparatus found</p></div></td></tr>";
        }
        ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>