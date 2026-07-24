<?php
require_once __DIR__ . '/../includes/functions.php';
check_auth();

$user_id = $_SESSION['user_id'];
$db = get_db();

$type = sanitize($_GET['type'] ?? '');
$id = intval($_GET['id'] ?? 0);
$token = $_GET['csrf_token'] ?? '';

if ($id <= 0 || ($type !== 'income' && $type !== 'expense')) {
    set_flash_message('danger', 'Invalid request parameters.');
    header("Location: /expense-tracker/dashboard.php");
    exit();
}

// Verify CSRF
if (empty($token) || !verify_csrf_token($token)) {
    set_flash_message('danger', 'CSRF security token mismatch.');
    header("Location: /expense-tracker/dashboard.php");
    exit();
}

// Verify transaction belongs to logged in user and perform delete
if ($type === 'income') {
    $stmt = $db->prepare("SELECT income_id FROM income WHERE income_id = :id AND user_id = :user_id");
    $stmt->execute(['id' => $id, 'user_id' => $user_id]);
    if ($stmt->fetch()) {
        $stmt_del = $db->prepare("DELETE FROM income WHERE income_id = :id");
        $stmt_del->execute(['id' => $id]);
        set_flash_message('success', 'Income record deleted successfully.');
    } else {
        set_flash_message('danger', 'Transaction not found or access denied.');
    }
} else {
    $stmt = $db->prepare("SELECT expense_id FROM expense WHERE expense_id = :id AND user_id = :user_id");
    $stmt->execute(['id' => $id, 'user_id' => $user_id]);
    if ($stmt->fetch()) {
        $stmt_del = $db->prepare("DELETE FROM expense WHERE expense_id = :id");
        $stmt_del->execute(['id' => $id]);
        set_flash_message('success', 'Expense record deleted successfully.');
    } else {
        set_flash_message('danger', 'Transaction not found or access denied.');
    }
}

// Redirect back to referring page or default dashboard
$referrer = $_SERVER['HTTP_REFERER'] ?? '/expense-tracker/dashboard.php';
// Prevent redirection loop
if (strpos($referrer, 'delete.php') !== false) {
    $referrer = '/expense-tracker/dashboard.php';
}
header("Location: " . $referrer);
exit();
?>
