<?php
require_once 'config.php';
requireAdmin();

$conn = getDBConnection();

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_equipment'])) {
        $name = cleanInput($_POST['name']);
        $category = cleanInput($_POST['category']);
        $model = cleanInput($_POST['model']);
        $description = cleanInput($_POST['description']);
        $total_quantity = (int)$_POST['total_quantity'];
        $condition_status = cleanInput($_POST['condition_status']);
        $location = cleanInput($_POST['location']);
        $admin_id = $_SESSION['user_id'];
        
        $stmt = $conn->prepare("INSERT INTO equipment (name, category, model, description, total_quantity, available_quantity, condition_status, location) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssiiis", $name, $category, $model, $description, $total_quantity, $total_quantity, $condition_status, $location);
        
        if ($stmt->execute()) {
            $equipment_id = $conn->insert_id;
            
            // Log the action
            $log_stmt = $conn->prepare("INSERT INTO inventory_logs (equipment_id, action_type, quantity_change, new_quantity, notes, performed_by) VALUES (?, 'add', ?, ?, 'New equipment added', ?)");
            $log_stmt->bind_param("iiii", $equipment_id, $total_quantity, $total_quantity, $admin_id);
            $log_stmt->execute();
            $log_stmt->close();
            
            setMessage("Equipment added successfully!");
        } else {
            setMessage("Error adding equipment.", "error");
        }
        $stmt->close();
    }
    
    if (isset($_POST['update_equipment'])) {
        $equipment_id = (int)$_POST['equipment_id'];
        $name = cleanInput($_POST['name']);
        $category = cleanInput($_POST['category']);
        $model = cleanInput($_POST['model']);
        $description = cleanInput($_POST['description']);
        $condition_status = cleanInput($_POST['condition_status']);
        $location = cleanInput($_POST['location']);
        $admin_id = $_SESSION['user_id'];
        
        $stmt = $conn->prepare("UPDATE equipment SET name = ?, category = ?, model = ?, description = ?, condition_status = ?, location = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("ssssssi", $name, $category, $model, $description, $condition_status, $location, $equipment_id);
        
        if ($stmt->execute()) {
            // Log the action
            $log_stmt = $conn->prepare("INSERT INTO inventory_logs (equipment_id, action_type, notes, performed_by) VALUES (?, 'update', 'Equipment details updated', ?)");
            $log_stmt->bind_param("ii", $equipment_id, $admin_id);
            $log_stmt->execute();
            $log_stmt->close();
            
            setMessage("Equipment updated successfully!");
        } else {
            setMessage("Error updating equipment.", "error");
        }
        $stmt->close();
    }
    
    if (isset($_POST['update_quantity'])) {
        $equipment_id = (int)$_POST['equipment_id'];
        $new_quantity = (int)$_POST['new_quantity'];
        $notes = cleanInput($_POST['notes']);
        $admin_id = $_SESSION['user_id'];
        
        // Get current quantity
        $current = $conn->query("SELECT total_quantity, available_quantity FROM equipment WHERE id = $equipment_id")->fetch_assoc();
        $old_quantity = $current['total_quantity'];
        $quantity_change = $new_quantity - $old_quantity;
        $new_available = $current['available_quantity'] + $quantity_change;
        
        $stmt = $conn->prepare("UPDATE equipment SET total_quantity = ?, available_quantity = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("iii", $new_quantity, $new_available, $equipment_id);
        
        if ($stmt->execute()) {
            // Log the action
            $action_type = $quantity_change > 0 ? 'add' : 'remove';
            $log_stmt = $conn->prepare("INSERT INTO inventory_logs (equipment_id, action_type, quantity_change, old_quantity, new_quantity, notes, performed_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $log_stmt->bind_param("isiissi", $equipment_id, $action_type, $quantity_change, $old_quantity, $new_quantity, $notes, $admin_id);
            $log_stmt->execute();
            $log_stmt->close();
            
            setMessage("Quantity updated successfully!");
        } else {
            setMessage("Error updating quantity.", "error");
        }
        $stmt->close();
    }
    
    if (isset($_POST['delete_equipment'])) {
        $equipment_id = (int)$_POST['equipment_id'];
        $admin_id = $_SESSION['user_id'];
        
        // Check if equipment is currently borrowed
        $check = $conn->query("SELECT COUNT(*) as count FROM borrowings WHERE equipment_id = $equipment_id AND status IN ('approved', 'borrowed')")->fetch_assoc();
        
        if ($check['count'] == 0) {
            $stmt = $conn->prepare("DELETE FROM equipment WHERE id = ?");
            $stmt->bind_param("i", $equipment_id);
            
            if ($stmt->execute()) {
                setMessage("Equipment deleted successfully!");
            } else {
                setMessage("Error deleting equipment.", "error");
            }
            $stmt->close();
        } else {
            setMessage("Cannot delete equipment that is currently borrowed.", "error");
        }
    }
    
    header("Location: InventoryManagement.php");
    exit();
}

// Get equipment list with borrowing status
$equipment_list = $conn->query("
    SELECT e.*, 
           (e.total_quantity - COALESCE(borrowed.count, 0)) as available_count,
           COALESCE(borrowed.count, 0) as borrowed_count
    FROM equipment e
    LEFT JOIN (
        SELECT equipment_id, COUNT(*) as count 
        FROM borrowings 
        WHERE status IN ('approved', 'borrowed') 
        GROUP BY equipment_id
    ) borrowed ON e.id = borrowed.equipment_id
    ORDER BY e.name
");

// Get categories for dropdown
$categories = $conn->query("SELECT DISTINCT category FROM equipment ORDER BY category");

// Get recent inventory logs
$recent_logs = $conn->query("
    SELECT il.*, e.name as equipment_name, u.full_name as performed_by_name
    FROM inventory_logs il
    JOIN equipment e ON il.equipment_id = e.id
    JOIN users u ON il.performed_by = u.id
    ORDER BY il.action_date DESC
    LIMIT 10
");

$message = getMessage();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management - CSM Lab System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: #343a40;
        }
        .nav-link {
            color: white !important;
        }
        .nav-link:hover {
            background: #495057;
        }
        .low-stock {
            background-color: #fff3cd;
        }
        .out-of-stock {
            background-color: #f8d7da;
        }
        .stats-card {
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Admin Sidebar -->
            <nav class="col-md-2 d-md-block sidebar p-3">
                <div class="text-white mb-4">
                    <h4>Admin Panel</h4>
                    <small>Welcome, <?php echo $_SESSION['full_name']; ?></small>
                </div>
                
                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="admin-dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="inventory-management.php">Inventory Management</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="borrowing-records.php?admin=1">All Borrowing Records</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="return-system.php">Return System</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="penalties.php?admin=1">Penalty Management</a>
                    </li>
                    <li class="nav-item mt-3">
                        <a class="nav-link text-danger" href="logout.php">Logout</a>
                    </li>
                </ul>
            </nav>

            <!-- Main content -->
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Inventory Management</h1>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addEquipmentModal">
                        Add New Equipment
                    </button>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message['type'] === 'error' ? 'danger' : 'success'; ?> alert-dismissible fade show">
                        <?php echo $message['message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Equipment List -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Equipment Inventory</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Equipment</th>
                                        <th>Category</th>
                                        <th>Model</th>
                                        <th>Location</th>
                                        <th>Quantity</th>
                                        <th>Availability</th>
                                        <th>Condition</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($equipment = $equipment_list->fetch_assoc()): ?>
                                        <tr class="<?php 
                                            echo $equipment['available_count'] == 0 ? 'out-of-stock' : 
                                                ($equipment['available_count'] <= 2 ? 'low-stock' : ''); 
                                        ?>">
                                            <td>#<?php echo str_pad($equipment['id'], 3, '0', STR_PAD_LEFT); ?></td>
                                            <td>
                                                <strong><?php echo $equipment['name']; ?></strong><br>
                                                <small class="text-muted"><?php echo substr($equipment['description'], 0, 50) . '...'; ?></small>
                                            </td>
                                            <td><?php echo $equipment['category']; ?></td>
                                            <td><?php echo $equipment['model']; ?></td>
                                            <td><?php echo $equipment['location']; ?></td>
                                            <td class="text-center">
                                                <strong><?php echo $equipment['total_quantity']; ?></strong>
                                                <br>
                                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#quantityModal<?php echo $equipment['id']; ?>">
                                                    Update
                                                </button>
                                            </td>
                                            <td class="text-center">
                                                <span class="text-<?php echo $equipment['available_count'] == 0 ? 'danger' : ($equipment['available_count'] <= 2 ? 'warning' : 'success'); ?>">
                                                    <strong><?php echo $equipment['available_count']; ?></strong> available
                                                </span>
                                                <br>
                                                <small class="text-muted"><?php echo $equipment['borrowed_count']; ?> borrowed</small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $equipment['condition_status'] === 'excellent' ? 'success' : 
                                                        ($equipment['condition_status'] === 'good' ? 'primary' : 
                                                        ($equipment['condition_status'] === 'fair' ? 'warning' : 'danger')); 
                                                ?>">
                                                    <?php echo ucfirst($equipment['condition_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-outline-secondary me-1" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editModal<?php echo $equipment['id']; ?>">
                                                    Edit
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#deleteModal<?php echo $equipment['id']; ?>">
                                                    Delete
                                                </button>
                                            </td>
                                        </tr>

                                        <!-- Edit Modal -->
                                        <div class="modal fade" id="editModal<?php echo $equipment['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog modal-lg">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Edit Equipment</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="equipment_id" value="<?php echo $equipment['id']; ?>">
                                                            <div class="row">
                                                                <div class="col-md-6">
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Equipment Name</label>
                                                                        <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($equipment['name']); ?>" required>
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Category</label>
                                                                        <input type="text" class="form-control" name="category" value="<?php echo htmlspecialchars($equipment['category']); ?>" required>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="row">
                                                                <div class="col-md-6">
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Model</label>
                                                                        <input type="text" class="form-control" name="model" value="<?php echo htmlspecialchars($equipment['model']); ?>">
                                                                    </div>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Location</label>
                                                                        <input type="text" class="form-control" name="location" value="<?php echo htmlspecialchars($equipment['location']); ?>" required>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Description</label>
                                                                <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($equipment['description']); ?></textarea>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Condition Status</label>
                                                                <select class="form-select" name="condition_status" required>
                                                                    <option value="excellent" <?php echo $equipment['condition_status'] === 'excellent' ? 'selected' : ''; ?>>Excellent</option>
                                                                    <option value="good" <?php echo $equipment['condition_status'] === 'good' ? 'selected' : ''; ?>>Good</option>
                                                                    <option value="fair" <?php echo $equipment['condition_status'] === 'fair' ? 'selected' : ''; ?>>Fair</option>
                                                                    <option value="poor" <?php echo $equipment['condition_status'] === 'poor' ? 'selected' : ''; ?>>Poor</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" name="update_equipment" class="btn btn-primary">Update Equipment</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Quantity Update Modal -->
                                        <div class="modal fade" id="quantityModal<?php echo $equipment['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Update Quantity: <?php echo $equipment['name']; ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="equipment_id" value="<?php echo $equipment['id']; ?>">
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Current Total Quantity</label>
                                                                <input type="text" class="form-control" value="<?php echo $equipment['total_quantity']; ?>" readonly>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">New Total Quantity</label>
                                                                <input type="number" class="form-control" name="new_quantity" 
                                                                       value="<?php echo $equipment['total_quantity']; ?>" 
                                                                       min="<?php echo $equipment['borrowed_count']; ?>" required>
                                                                <div class="form-text">
                                                                    Minimum quantity: <?php echo $equipment['borrowed_count']; ?> (currently borrowed)
                                                                </div>
                                                            </div>
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Reason for Change</label>
                                                                <textarea class="form-control" name="notes" rows="3" 
                                                                          placeholder="Describe why the quantity is being changed..."></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" name="update_quantity" class="btn btn-warning">Update Quantity</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Delete Modal -->
                                        <div class="modal fade" id="deleteModal<?php echo $equipment['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Delete Equipment</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p>Are you sure you want to delete <strong><?php echo $equipment['name']; ?></strong>?</p>
                                                        <?php if ($equipment['borrowed_count'] > 0): ?>
                                                            <div class="alert alert-warning">
                                                                <strong>Warning:</strong> This equipment is currently borrowed by <?php echo $equipment['borrowed_count']; ?> user(s). 
                                                                You cannot delete it until all items are returned.
                                                            </div>
                                                        <?php else: ?>
                                                            <div class="alert alert-danger">
                                                                <strong>Warning:</strong> This action cannot be undone. All related records will be permanently deleted.
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <?php if ($equipment['borrowed_count'] == 0): ?>
                                                            <form method="POST" style="display: inline;">
                                                                <input type="hidden" name="equipment_id" value="<?php echo $equipment['id']; ?>">
                                                                <button type="submit" name="delete_equipment" class="btn btn-danger">Delete Equipment</button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Recent Inventory Logs -->
                <div class="card">
                    <div class="card-header">
                        <h5>Recent Inventory Changes</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($recent_logs->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Equipment</th>
                                            <th>Action</th>
                                            <th>Change</th>
                                            <th>Performed By</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($log = $recent_logs->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo formatDate($log['action_date']); ?></td>
                                                <td><?php echo $log['equipment_name']; ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $log['action_type'] === 'add' ? 'success' : 
                                                            ($log['action_type'] === 'remove' ? 'danger' : 'primary'); 
                                                    ?>">
                                                        <?php echo ucfirst($log['action_type']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($log['quantity_change'] != 0): ?>
                                                        <span class="text-<?php echo $log['quantity_change'] > 0 ? 'success' : 'danger'; ?>">
                                                            <?php echo ($log['quantity_change'] > 0 ? '+' : '') . $log['quantity_change']; ?>
                                                        </span>
                                                        <?php if ($log['old_quantity'] && $log['new_quantity']): ?>
                                                            <br><small class="text-muted"><?php echo $log['old_quantity']; ?> → <?php echo $log['new_quantity']; ?></small>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo $log['performed_by_name']; ?></td>
                                                <td><?php echo $log['notes']; ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">No recent inventory changes.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Add Equipment Modal -->
    <div class="modal fade" id="addEquipmentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Equipment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Equipment Name</label>
                                    <input type="text" class="form-control" name="name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Category</label>
                                    <input type="text" class="form-control" name="category" list="categories" required>
                                    <datalist id="categories">
                                        <?php 
                                        $categories->data_seek(0);
                                        while ($cat = $categories->fetch_assoc()): ?>
                                            <option value="<?php echo $cat['category']; ?>">
                                        <?php endwhile; ?>
                                    </datalist>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Model</label>
                                    <input type="text" class="form-control" name="model">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Location</label>
                                    <input type="text" class="form-control" name="location" required>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Total Quantity</label>
                                    <input type="number" class="form-control" name="total_quantity" min="1" value="1" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Condition Status</label>
                                    <select class="form-select" name="condition_status" required>
                                        <option value="excellent">Excellent</option>
                                        <option value="good" selected>Good</option>
                                        <option value="fair">Fair</option>
                                        <option value="poor">Poor</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" 
                                      placeholder="Detailed description of the equipment..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_equipment" class="btn btn-primary">Add Equipment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.1.3/js/bootstrap.bundle.min.js"></script>
</body>
</html>