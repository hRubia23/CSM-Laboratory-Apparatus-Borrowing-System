<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION["role"] != "admin" && $_SESSION["role"] != "staff" && $_SESSION["role"] != "teacher") {
    echo "<a href='dashboard.php'>Back to Dashboard</a>";
    exit("Access denied. Only admin, staff, and teacher can view apparatus.");
}

require_once "../classes/apparatus.php";

$apparatusObj = new Apparatus();
$all_apparatus = $apparatusObj->viewApparatus("");

$updated = isset($_GET["updated"]) ? true : false;
$deleted = isset($_GET["deleted"]) ? true : false;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apparatus Catalog - CSM Lab System</title>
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
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-weight: 500;
            border-left: 4px solid #28a745;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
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
        .btn-edit {
            color: #2196F3;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-block;
        }
        .btn-edit:hover {
            color: #1976D2;
            text-decoration: underline;
        }
        .btn-delete {
            color: #f44336;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-block;
        }
        .btn-delete:hover {
            color: #d32f2f;
            text-decoration: underline;
        }
        .btn-add {
            background: linear-gradient(135deg, #2e7d32 0%, #388e3c 100%);
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(46, 125, 50, 0.3);
        }
        .status-available {
            display: inline-block;
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            background: #c8e6c9;
            color: #1b5e20;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .status-unavailable {
            display: inline-block;
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            background: #ffcdd2;
            color: #b71c1c;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .status-maintenance {
            display: inline-block;
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            background: #fff9c4;
            color: #f57f17;
            font-weight: 600;
            font-size: 0.85rem;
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
        .back-link {
            display: inline-block;
            margin-top: 1.5rem;
            color: #2e7d32;
            text-decoration: none;
            font-weight: 600;
        }
        .back-link:hover {
            text-decoration: underline;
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
        <a href="addapparatus.php" class="nav-btn">Manage Apparatus</a>
        <a href="approvalborrow.php" class="nav-btn">Approve Requests</a>
        <a href="../public/logout.php" class="nav-btn logout">Logout</a>
    </div>
</div>

<div class="content">
    <div class="page-header">
        <h1 class="page-title">📚 Apparatus List</h1>
        <a href="addapparatus.php" class="btn-add">+ Add New Apparatus</a>
    </div>

    <?php if ($updated) { ?>
        <div class="alert alert-success">✓ Apparatus updated successfully!</div>
    <?php } ?>

    <?php if ($deleted) { ?>
        <div class="alert alert-success">✓ Apparatus deleted successfully!</div>
    <?php } ?>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Apparatus Name</th>
                    <th>Description</th>
                    <th>Quantity</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($all_apparatus && count($all_apparatus) > 0) {
                    $no = 1;
                    foreach ($all_apparatus as $app) {
                        $status_class = "status-" . strtolower($app["status"]);
                        echo "<tr>
                            <td>{$no}</td>
                            <td><strong>" . htmlspecialchars($app["name"]) . "</strong></td>
                            <td>" . htmlspecialchars($app["description"]) . "</td>
                            <td style='text-align: center; font-weight: bold;'>" . $app["quantity"] . "</td>
                            <td><span class='{$status_class}'>" . ucfirst($app["status"]) . "</span></td>
                            <td>
                                <a href='editapparatus.php?id={$app["id"]}' class='btn-edit'>Edit</a>
                                <form method='POST' action='editapparatus.php' style='display:inline; margin:0; padding:0;' onsubmit=\"return confirm('Delete this apparatus? This action cannot be undone.');\">
                                    <input type='hidden' name='apparatus_id' value='{$app["id"]}'>
                                    <input type='hidden' name='delete' value='1'>
                                    <button type='submit' class='btn-delete'>Delete</button>
                                </form>
                            </td>
                        </tr>";
                        $no++;
                    }
                } else {
                    echo "<tr><td colspan='6'><div class='empty-state'><div class='empty-state-icon'>📋</div><p>No apparatus found</p><p style='font-size: 14px; margin-top: 10px;'><a href='addapparatus.php' style='color: #2e7d32; text-decoration: none;'>Add the first apparatus →</a></p></div></td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

    <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
</div>

</body>
</html>
