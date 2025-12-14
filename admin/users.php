<?php

session_start();

if(!isset($_SESSION["user_id"])){
    header("Location: login.php");
    exit();
}

if($_SESSION["role"] != "admin" && $_SESSION["role"] != "staff"){
    header("Location: dashboard.php");
    exit();
}

require_once "../classes/user.php";

$userObj = new User();
$success = "";
$error = "";

// Handle actions
if($_SERVER["REQUEST_METHOD"] == "GET" && isset($_GET["action"]) && isset($_GET["id"])){
    $action = trim(htmlspecialchars($_GET["action"]));
    $uid = trim(htmlspecialchars($_GET["id"]));
    
    if($action == "delete"){
        // Prevent users from deleting themselves
        if($uid == $_SESSION["user_id"]){
            $error = "You cannot delete your own account!";
        } else {
            if($userObj->deleteUser($uid)){
                $success = "User deleted successfully!";
            } else {
                $error = "Cannot delete user. This might be the last admin account.";
            }
        }
    }
}

// Handle role update
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["update_role"])){
    $uid = trim(htmlspecialchars($_POST["user_id"]));
    $new_role = trim(htmlspecialchars($_POST["role"]));
    
    if($uid == $_SESSION["user_id"] && $new_role != "admin"){
        $error = "You cannot change your own admin role!";
    } else {
        if($userObj->updateUserRole($uid, $new_role)){
            $success = "User role updated successfully!";
        } else {
            $error = "Failed to update user role.";
        }
    }
}

// Handle new user creation (admin/staff/teacher only)
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["create_user"])){
    $username = trim(htmlspecialchars($_POST["username"]));
    $email = trim(htmlspecialchars($_POST["email"]));
    $password = trim($_POST["password"]);
    $confirm_password = trim($_POST["confirm_password"]);
    $role = trim(htmlspecialchars($_POST["role"]));
    
    if(empty($username)){
        $error = "Username is required";
    } elseif(empty($email)){
        $error = "Email is required";
    } elseif(empty($password)){
        $error = "Password is required";
    } elseif($password != $confirm_password){
        $error = "Passwords do not match";
    } elseif(strlen($password) < 6){
        $error = "Password must be at least 6 characters";
    } elseif(!in_array($role, ['admin', 'staff'])){
        $error = "Invalid role selected";
    } else {
        $userObj->username = $username;
        $userObj->email = $email;
        $userObj->password = $password;
        $userObj->role = $role;
        $userObj->is_verified = 1; // Auto-verify admin accounts
        
        if($userObj->register()){
            $success = "Admin/Staff account created successfully! User must change password on first login.";
            // Update to force password change
            $userObj->forceMustChangePassword($username);
        } else {
            $error = "Failed to create account. Username or email may already exist.";
        }
    }
}

$all_users = $userObj->viewUsers();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - CSM Lab System</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        table { 
            border-collapse: collapse; 
            width: 100%; 
            margin: 20px 0;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        table, th, td { 
            border: 1px solid #ddd; 
        }
        th {
            background: #66bb6a;
            color: white;
            padding: 12px;
            text-align: left;
        }
        td {
            padding: 10px;
        }
        tr:hover {
            background: #f5f5f5;
        }
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-admin { background: #ff5722; color: white; }
        .badge-staff { background: #2196f3; color: white; }
        .badge-teacher { background: #9c27b0; color: white; }
        .badge-student { background: #4caf50; color: white; }
        .badge-verified { background: #4caf50; color: white; }
        .badge-unverified { background: #f44336; color: white; }
        .btn-small {
            padding: 5px 10px;
            font-size: 12px;
            margin: 2px;
            cursor: pointer;
        }
        .btn-edit { background: #2196f3; color: white; border: none; border-radius: 4px; }
        .btn-delete { background: #f44336; color: white; border: none; border-radius: 4px; }
        .btn-edit:hover { background: #1976d2; }
        .btn-delete:hover { background: #d32f2f; }
        .success-msg {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .error-msg {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 5px;
            margin: 10px 0;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }
        .modal-content {
            background: white;
            margin: 10% auto;
            padding: 20px;
            width: 400px;
            border-radius: 10px;
        }
        .navbar {
            background: #66bb6a;
            padding: 15px 30px;
            color: white;
            margin-bottom: 20px;
        }
        .navbar h1 {
            margin: 0;
            font-size: 24px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .btn-create {
            background: #66bb6a;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        .btn-create:hover {
            background: #5ba35e;
        }
    </style>
</head>
<body>

<div class="navbar">
    <h1>🔐 User Management - Admin Panel</h1>
</div>

<div class="container">
    <button><a href="dashboard.php">← Back to Dashboard</a></button>

    <?php if($success): ?>
        <div class="success-msg"><?= $success ?></div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="error-msg"><?= $error ?></div>
    <?php endif; ?>

    <!-- Create New Admin/Staff Account -->
    <div style="background: #f9f9f9; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
        <h3>Create Admin/Staff Account</h3>
        <p style="color: #666; font-size: 14px;">Create new administrator or staff accounts. (Students register themselves)</p>
        
        <form method="POST" action="">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" name="username" id="username" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" required>
                </div>
                
                <div class="form-group">
                    <label for="role">Role</label>
                    <select name="role" id="role" required>
                        <option value="admin">Admin</option>
                        <option value="staff">Staff</option>
                    </select>
                </div>
            </div>
            
            <button type="submit" name="create_user" class="btn-create">Create Account</button>
        </form>
    </div>

    <h2>All Users (<?= count($all_users ?? []) ?>)</h2>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Registered</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if($all_users && count($all_users) > 0): ?>
                <?php foreach($all_users as $user): ?>
                    <tr>
                        <td><?= $user["id"] ?></td>
                        <td><strong><?= htmlspecialchars($user["username"]) ?></strong></td>
                        <td><?= htmlspecialchars($user["email"]) ?></td>
                        <td>
                            <span class="badge badge-<?= $user["role"] ?>">
                                <?= strtoupper($user["role"]) ?>
                            </span>
                        </td>
                        <td>
                            <?php if($user["is_verified"]): ?>
                                <span class="badge badge-verified">✓ Verified</span>
                            <?php else: ?>
                                <span class="badge badge-unverified">✗ Unverified</span>
                            <?php endif; ?>
                        </td>
                        <td><?= date('M d, Y', strtotime($user["created_at"])) ?></td>
                        <td>
                            <?php if($user["id"] != $_SESSION["user_id"]): ?>
                                <button class="btn-small btn-delete" onclick="confirmDelete(<?= $user['id'] ?>, '<?= htmlspecialchars($user['username']) ?>')">
                                    Delete
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" style="text-align: center;">No users found</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Role Change Modal -->
<div id="roleModal" class="modal">
    <div class="modal-content">
        <h3>Change User Role</h3>
        <form method="POST" action="">
            <input type="hidden" name="user_id" id="modal_user_id">
            <input type="hidden" name="update_role" value="1">
            
            <p>User: <strong id="modal_username"></strong></p>
            
            <label for="role">New Role:</label>
            <select name="role" id="modal_role" required style="width: 100%; padding: 8px; margin: 10px 0;">
                <option value="student">Student</option>
                <option value="staff">Staff</option>
                <option value="admin">Admin</option>
            </select>
            
            <button type="submit" style="background: #66bb6a; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">
                Update Role
            </button>
            <button type="button" onclick="closeRoleModal()" style="background: #999; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">
                Cancel
            </button>
        </form>
    </div>
</div>

<script>
function openRoleModal(userId, username, currentRole) {
    document.getElementById('modal_user_id').value = userId;
    document.getElementById('modal_username').textContent = username;
    document.getElementById('modal_role').value = currentRole;
    document.getElementById('roleModal').style.display = 'block';
}

function closeRoleModal() {
    document.getElementById('roleModal').style.display = 'none';
}

function confirmDelete(userId, username) {
    if(confirm('Are you sure you want to delete user "' + username + '"? This action cannot be undone.')) {
        window.location.href = 'users.php?action=delete&id=' + userId;
    }
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('roleModal');
    if (event.target == modal) {
        closeRoleModal();
    }
}
</script>

</body>
</html>
