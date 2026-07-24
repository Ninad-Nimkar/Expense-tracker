<?php
require_once __DIR__ . '/../includes/functions.php';
check_admin();

$user_id = $_SESSION['user_id'];
$db = get_db();

// Handle User Deletion
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $target_user_id = intval($_GET['id'] ?? 0);
    $token = $_GET['csrf_token'] ?? '';
    
    if (empty($token) || !verify_csrf_token($token)) {
        set_flash_message('danger', 'CSRF security token mismatch.');
    } elseif ($target_user_id === $user_id) {
        set_flash_message('danger', 'You cannot delete your own admin account while logged in.');
    } elseif ($target_user_id > 0) {
        // Verify user exists and is not the primary admin
        $stmt = $db->prepare("SELECT user_id, fullname, role FROM users WHERE user_id = :id");
        $stmt->execute(['id' => $target_user_id]);
        $target_user = $stmt->fetch();
        
        if ($target_user) {
            // Block deleting other admins for safety, unless needed
            if ($target_user['role'] === 'admin') {
                set_flash_message('danger', 'Deleting other administrator accounts is blocked.');
            } else {
                $stmt_del = $db->prepare("DELETE FROM users WHERE user_id = :id");
                try {
                    $stmt_del->execute(['id' => $target_user_id]);
                    set_flash_message('success', "User '{$target_user['fullname']}' and all their financial logs deleted successfully.");
                } catch (PDOException $e) {
                    set_flash_message('danger', "Error deleting user: " . $e->getMessage());
                }
            }
        } else {
            set_flash_message('danger', 'User not found.');
        }
    }
    header("Location: /expense-tracker/admin/users.php");
    exit();
}

// Fetch all users with counts of income and expenses
$stmt = $db->prepare("
    SELECT u.*, 
           (SELECT COUNT(*) FROM income WHERE user_id = u.user_id) AS income_count,
           (SELECT COUNT(*) FROM expense WHERE user_id = u.user_id) AS expense_count
    FROM users u 
    ORDER BY u.created_at DESC
");
$stmt->execute();
$users = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <!-- Admin Menu (Sidebar) -->
    <div class="col-md-3">
        <div class="glass-card p-4">
            <h5 class="fw-bold mb-3 text-warning"><i class="bi bi-shield-lock me-2"></i>Admin Actions</h5>
            <div class="list-group list-group-flush bg-transparent">
                <a href="/expense-tracker/admin/dashboard.php" class="list-group-item list-group-item-action bg-transparent text-secondary hover-bg border-0 rounded-3 mb-1">
                    <i class="bi bi-speedometer me-2"></i>Admin Dashboard
                </a>
                <a href="/expense-tracker/admin/users.php" class="list-group-item list-group-item-action bg-transparent text-white active border-0 rounded-3 mb-1">
                    <i class="bi bi-people me-2"></i>Manage Users
                </a>
                <a href="/expense-tracker/admin/categories.php" class="list-group-item list-group-item-action bg-transparent text-secondary hover-bg border-0 rounded-3">
                    <i class="bi bi-tags me-2"></i>Global Categories
                </a>
            </div>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="col-md-9">
        <div class="glass-card p-4">
            <h5 class="fw-bold mb-4"><i class="bi bi-people-fill me-2 text-warning"></i>User Management</h5>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Registered</th>
                            <th class="text-center">Transactions</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>#<?php echo $u['user_id']; ?></td>
                                <td class="fw-bold">
                                    <div class="d-flex align-items-center">
                                        <?php if (!empty($u['profile_pic']) && file_exists(__DIR__ . '/../uploads/profile_pics/' . $u['profile_pic'])): ?>
                                            <img src="/expense-tracker/uploads/profile_pics/<?php echo $u['profile_pic']; ?>" class="profile-pic-sm me-2" alt="">
                                        <?php else: ?>
                                            <div class="profile-pic-sm bg-primary d-inline-flex justify-content-center align-items-center me-2 text-white font-weight-bold" style="font-size:0.7rem; width:24px; height:24px;">
                                                <?php echo strtoupper(substr($u['fullname'], 0, 1)); ?>
                                            </div>
                                        <?php endif; ?>
                                        <span><?php echo sanitize($u['fullname']); ?></span>
                                    </div>
                                </td>
                                <td><?php echo sanitize($u['email']); ?></td>
                                <td>
                                    <span class="badge <?php echo $u['role'] === 'admin' ? 'bg-warning text-dark' : 'bg-secondary'; ?>">
                                        <?php echo ucfirst($u['role']); ?>
                                    </span>
                                </td>
                                <td class="small text-secondary"><?php echo format_date($u['created_at']); ?></td>
                                <td class="text-center small">
                                    <span class="text-success"><i class="bi bi-plus-circle me-1"></i><?php echo $u['income_count']; ?></span>
                                    <span class="text-muted mx-1">/</span>
                                    <span class="text-danger"><i class="bi bi-dash-circle me-1"></i><?php echo $u['expense_count']; ?></span>
                                </td>
                                <td class="text-end">
                                    <?php if ($u['user_id'] !== $user_id && $u['role'] !== 'admin'): ?>
                                        <a href="/expense-tracker/admin/users.php?action=delete&id=<?php echo $u['user_id']; ?>&csrf_token=<?php echo get_csrf_token(); ?>" class="btn btn-sm btn-outline-danger confirm-delete" data-confirm-message="Danger: Deleting this user will permanently remove all their income logs, expenses, budgets, and profile data. Proceed?" title="Delete Account">
                                            <i class="bi bi-trash-fill"></i> Delete
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
