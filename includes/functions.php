<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Get database connection instance helper
function get_db() {
    static $db = null;
    if ($db === null) {
        $database = new Database();
        $db = $database->getConnection();
    }
    return $db;
}

// Input sanitization
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Enforce authentication
function check_auth() {
    if (!is_logged_in()) {
        set_flash_message('warning', 'Please login to access this page.');
        // We need to determine the project subfolder path or use absolute root relative path
        $root = '/expense-tracker';
        header("Location: " . $root . "/auth/login.php");
        exit();
    }
}

// Check if user is administrator
function is_admin() {
    return is_logged_in() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Enforce administrator role
function check_admin() {
    check_auth();
    if (!is_admin()) {
        set_flash_message('danger', 'Access denied. Administrator privileges required.');
        header("Location: /expense-tracker/dashboard.php");
        exit();
    }
}

// CSRF Token Generation
function get_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// CSRF Token Verification
function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// Set alert flash message
function set_flash_message($type, $message) {
    $_SESSION['flash_messages'][] = [
        'type' => $type, // success, danger, warning, info
        'message' => $message
    ];
}

// Display alert flash messages
function display_flash_messages() {
    if (!empty($_SESSION['flash_messages'])) {
        foreach ($_SESSION['flash_messages'] as $flash) {
            $type = $flash['type'];
            $msg = $flash['message'];
            echo "<div class='alert alert-{$type} alert-dismissible fade show' role='alert'>
                    {$msg}
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
        }
        unset($_SESSION['flash_messages']);
    }
}

// Helper to format currency values
function format_currency($amount) {
    return '$' . number_of_format($amount);
}

// Helper formatting function for values (forces float, 2 decimals)
function number_of_format($amount) {
    return number_format((float)$amount, 2, '.', ',');
}

// Helper to format dates
function format_date($date) {
    return date('d M, Y', strtotime($date));
}
?>
