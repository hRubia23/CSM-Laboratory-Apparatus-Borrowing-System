<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../database.php";
require_once "../classes/borrowrequest.php";
require_once "../classes/apparatus.php";

$borrow = new BorrowRequest();
$apparatus = new Apparatus();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../public/login.php");
    exit();
}

// Get apparatus ID from GET parameter
$apparatus_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$apparatus_id) {
    header("Location: viewapparatus.php?error=no_id");
    exit();
}

// Fetch apparatus details
$app_details = $apparatus->fetchApparatus($apparatus_id);
if (!$app_details) {
    header("Location: viewapparatus.php?error=not_found");
    exit();
}

$success_message = "";
$error_message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $borrow->user_id = $_SESSION["user_id"];
    $borrow->apparatus_id = (int)$_POST["apparatus_id"];
    $borrow->quantity = (int)$_POST["quantity"];
    $borrow->borrow_date = $_POST["borrow_date"];
    $borrow->return_date = $_POST["return_date"];
    $borrow->purpose = $_POST["purpose"];
    $borrow->status = "pending";
    
    // Get full_name and course_year from form (optional fields for tracking)
    $full_name = isset($_POST["full_name"]) ? $_POST["full_name"] : "";
    $course_year = isset($_POST["course_year"]) ? $_POST["course_year"] : "";
    
    // Set these values on the borrow object for database storage
    $borrow->full_name = $full_name;
    $borrow->course_year = $course_year;

    // Validate apparatus_id
    if ($borrow->apparatus_id <= 0) {
        $error_message = "Invalid apparatus selected.";
    } elseif ($borrow->quantity <= 0) {
        $error_message = "Quantity must be greater than 0.";
    } elseif (empty($full_name)) {
        $error_message = "Full name is required.";
    } elseif (empty($course_year)) {
        $error_message = "Course & Year is required.";
    } elseif (strtotime($borrow->borrow_date) < strtotime(date('Y-m-d'))) {
        $error_message = "Borrow date cannot be in the past!";
    } elseif (strtotime($borrow->return_date) <= strtotime($borrow->borrow_date)) {
        $error_message = "Return date must be after borrow date!";
    } else {
        // Check availability
        $availability = $borrow->checkAvailability(
            $borrow->apparatus_id,
            $borrow->borrow_date,
            $borrow->return_date,
            $borrow->quantity
        );

        if ($borrow->addBorrowRequest()) {
            // Successful submission - redirect with anchor
            header("Location: dashboard.php#my-requests");
            exit();
        } else {
            $error_message = "Failed to submit borrow request. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrow Apparatus - CSM Lab System</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../modern-dashboard.css">
    <style>
        .borrow-form-container {
            max-width: 600px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .apparatus-info {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 25px;
            border-left: 4px solid #66bb6a;
        }
        .apparatus-info h3 {
            margin: 0 0 10px 0;
            color: #333;
        }
        .apparatus-info p {
            margin: 5px 0;
            color: #666;
            font-size: 14px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            font-size: 14px;
        }
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: Arial, sans-serif;
            box-sizing: border-box;
        }
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #66bb6a;
            box-shadow: 0 0 5px rgba(102,187,106,0.3);
        }
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            background-color: white;
            box-sizing: border-box;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        .submit-btn {
            width: 100%;
            padding: 14px;
            background: #66bb6a;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        .submit-btn:hover {
            background: #5cb860;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #66bb6a;
            text-decoration: none;
            font-weight: 600;
        }
        .back-link:hover {
            text-decoration: underline;
        }
        .alert {
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #f44336;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
    </style>
</head>
<body class="modern-body">

<div class="modern-navbar">
    <div class="navbar-brand">
        <span class="brand-icon">🔬</span>
        <span class="brand-text">Borrow Apparatus</span>
    </div>
    <div class="navbar-actions">
        <a href="dashboard.php" class="nav-btn">Back to Dashboard</a>
        <a href="../public/logout.php" class="nav-btn logout">Logout</a>
    </div>
</div>

<div class="modern-container">
    <div class="borrow-form-container">
        <?php if ($error_message): ?>
            <div class="alert alert-error">⚠️ <?= htmlspecialchars($error_message) ?></div>
        <?php endif; ?>

        <?php if ($app_details): ?>
            <div class="apparatus-info">
                <h3><?= htmlspecialchars($app_details['name']) ?></h3>
                <p><strong>Description:</strong> <?= htmlspecialchars($app_details['description']) ?></p>
                <p><strong>Available Quantity:</strong> <?= $app_details['quantity'] ?> unit(s)</p>
                <p><strong>Status:</strong> <span style="color: <?= strtolower($app_details['status']) === 'available' ? 'green' : 'red' ?>; font-weight: bold;"><?= ucfirst($app_details['status']) ?></span></p>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="apparatus_id" value="<?= htmlspecialchars($apparatus_id) ?>">

            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" name="full_name" id="full_name" placeholder="Your full name" value="<?= htmlspecialchars($_SESSION['username'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="course_year">Course & Year *</label>
                <input type="text" name="course_year" id="course_year" placeholder="e.g., BS Biology - 1A" required>
            </div>

            <div class="form-group">
                <label for="quantity">Quantity *</label>
                <input type="number" name="quantity" id="quantity" min="1" max="<?= $app_details['quantity'] ?>" value="1" required>
                <small style="color: #999;">Maximum available: <?= $app_details['quantity'] ?> unit(s)</small>
            </div>

            <div class="form-group">
                <label for="borrow_date">Borrow Date *</label>
                <input type="date" name="borrow_date" id="borrow_date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
            </div>

            <div class="form-group">
                <label for="return_date">Return Date *</label>
                <input type="date" name="return_date" id="return_date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
            </div>

            <div class="form-group">
                <label for="purpose">Purpose *</label>
                <textarea name="purpose" id="purpose" placeholder="Explain why you need this apparatus..." required></textarea>
            </div>

            <button type="submit" class="submit-btn">Submit Borrow Request</button>
        </form>

        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </div>
</div>

</body>
</html>

