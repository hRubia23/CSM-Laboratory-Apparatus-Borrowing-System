<?php
// Admin config shim to support legacy admin pages that expect these helpers.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Basic auth guard: only allow admin/staff by default.
function requireAdmin(): void {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }
    $role = $_SESSION['role'] ?? '';
    if (!in_array($role, ['admin', 'staff'], true)) {
        header('Location: ../public/login.php');
        exit();
    }
}

// Simple sanitizer for form inputs.
function cleanInput(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

// Session-based flash messaging.
function setMessage(string $message, string $type = 'success'): void {
    $_SESSION['flash_message'] = ['message' => $message, 'type' => $type];
}

function getMessage(): ?array {
    if (!empty($_SESSION['flash_message'])) {
        $msg = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $msg;
    }
    return null;
}

// MySQLi connection helper aligned with database.php defaults/env.
function getDBConnection(): mysqli {
    $host = getenv('DB_HOST') ?: 'localhost';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASSWORD') ?: '';
    $db   = getenv('DB_NAME') ?: 'csm_lab_db';

    $conn = @new mysqli($host, $user, $pass, $db);
    if ($conn->connect_errno) {
        http_response_code(500);
        exit('Database connection failed: ' . $conn->connect_error);
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}
