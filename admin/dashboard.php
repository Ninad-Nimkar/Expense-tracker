<?php
require_once __DIR__ . '/../includes/functions.php';
check_admin();

$db = get_db();
$errors = [];

// Handle Database Maintenance actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "CSRF security token mismatch.";
    } else {
        // Optimize Database
        if (isset($_POST['optimize_db'])) {
            try {
                $db->query("OPTIMIZE TABLE users, categories, income, expense, budget");
                set_flash_message('success', 'Database tables optimized successfully!');
                header("Location: /expense-tracker/admin/dashboard.php");
                exit();
            } catch (PDOException $e) {
                $errors[] = "Optimization error: " . $e->getMessage();
            }
        }
        
        // Backup / Download Database SQL
        elseif (isset($_POST['backup_db'])) {
            // Generate basic mysqldump-like sql script
            header("Content-Type: application/octet-stream");
            header("Content-Disposition: attachment; filename=\"expense_tracker_backup_" . date('Ymd_His') . ".sql\"");
            
            echo "-- Personal Expense Tracker Database Backup\n";
            echo "-- Generated on: " . date('Y-m-d H:i:s') . "\n\n";
            
            $tables = ['users', 'categories', 'income', 'expense', 'budget'];
            foreach ($tables as $table) {
                // Drop table statement
                echo "DROP TABLE IF EXISTS `{$table}`;\n";
                
                // Create table statement
                $stmt = $db->query("SHOW CREATE TABLE `{$table}`");
                $create_res = $stmt->fetch();
                echo $create_res['Create Table'] . ";\n\n";
                
                // Select records
                $stmt_rows = $db->query("SELECT * FROM `{$table}`");
                $rows = $stmt_rows->fetchAll(PDO::FETCH_ASSOC);
                
                if (count($rows) > 0) {
                    echo "INSERT INTO `{$table}` VALUES \n";
                    $values = [];
                    foreach ($rows as $row) {
                        $escaped_vals = array_map(function($val) use ($db) {
                            if ($val === null) return 'NULL';
                            return $db->quote($val);
                        }, $row);
                        $values[] = "(" . implode(", ", $escaped_vals) . ")";
                    }
                    echo implode(",\n", $values) . ";\n\n";
                }
            }
            exit();
        }
    }
}

// 1. Gather statistics
// User count
$stmt = $db->query("SELECT COUNT(*) AS total FROM users");
$user_count = $stmt->fetch()['total'];

// Income count
$stmt = $db->query("SELECT COUNT(*) AS total, SUM(amount) AS sum_amt FROM income");
$income_res = $stmt->fetch();
$income_count = $income_res['total'];
$income_sum = $income_res['sum_amt'] ?? 0.00;

// Expense count
$stmt = $db->query("SELECT COUNT(*) AS total, SUM(amount) AS sum_amt FROM expense");
$expense_res = $stmt->fetch();
$expense_count = $expense_res['total'];
$expense_sum = $expense_res['sum_amt'] ?? 0.00;

// Category count (global)
$stmt = $db->query("SELECT COUNT(*) AS total FROM categories WHERE user_id IS NULL");
$global_cat_count = $stmt->fetch()['total'];

// Category count (custom)
$stmt = $db->query("SELECT COUNT(*) AS total FROM categories WHERE user_id IS NOT NULL");
$custom_cat_count = $stmt->fetch()['total'];

// Database size estimate
$stmt = $db->query("
    SELECT SUM(data_length + index_length) AS size 
    FROM information_schema.tables 
    WHERE table_schema = 'expense_tracker'
");
$db_size_res = $stmt->fetch();
$db_size_bytes = $db_size_res['size'] ?? 0;
$db_size_kb = round($db_size_bytes / 1024, 2);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <!-- Admin Menu (Sidebar column) -->
    <div class="col-md-3">
        <div class="glass-card p-4">
            <h5 class="fw-bold mb-3 text-warning"><i class="bi bi-shield-lock me-2"></i>Admin Actions</h5>
            <div class="list-group list-group-flush bg-transparent">
                <a href="/expense-tracker/admin/dashboard.php" class="list-group-item list-group-item-action bg-transparent text-white active border-0 rounded-3 mb-1">
                    <i class="bi bi-speedometer me-2"></i>Admin Dashboard
                </a>
                <a href="/expense-tracker/admin/users.php" class="list-group-item list-group-item-action bg-transparent text-secondary hover-bg border-0 rounded-3 mb-1">
                    <i class="bi bi-people me-2"></i>Manage Users
                </a>
                <a href="/expense-tracker/admin/categories.php" class="list-group-item list-group-item-action bg-transparent text-secondary hover-bg border-0 rounded-3">
                    <i class="bi bi-tags me-2"></i>Global Categories
                </a>
            </div>
        </div>
    </div>

    <!-- Main Admin Content Area -->
    <div class="col-md-9">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger mb-4" role="alert">
                <ul class="mb-0 small">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo sanitize($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Stats Overview Grid -->
        <h4 class="fw-bold mb-4"><i class="bi bi-grid-fill me-2 text-warning"></i>System Overview</h4>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="glass-card p-3 border-start border-warning border-4 text-center">
                    <span class="text-secondary small">Total Registered Users</span>
                    <h3 class="fw-bold mt-1 text-light"><?php echo $user_count; ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="glass-card p-3 border-start border-success border-4 text-center">
                    <span class="text-secondary small">Total Logged Income</span>
                    <h3 class="fw-bold mt-1 text-success">$<?php echo number_of_format($income_sum); ?></h3>
                    <small class="text-secondary">(<?php echo $income_count; ?> transactions)</small>
                </div>
            </div>
            <div class="col-md-4">
                <div class="glass-card p-3 border-start border-danger border-4 text-center">
                    <span class="text-secondary small">Total Logged Expenses</span>
                    <h3 class="fw-bold mt-1 text-danger">$<?php echo number_of_format($expense_sum); ?></h3>
                    <small class="text-secondary">(<?php echo $expense_count; ?> transactions)</small>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Details -->
            <div class="col-md-6">
                <div class="glass-card p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-info-circle me-2 text-primary"></i>System Details</h5>
                    <ul class="list-group list-group-flush bg-transparent">
                        <li class="list-group-item bg-transparent text-secondary border-secondary border-opacity-10 d-flex justify-content-between">
                            <span>Database Name:</span>
                            <span class="text-white fw-bold">expense_tracker</span>
                        </li>
                        <li class="list-group-item bg-transparent text-secondary border-secondary border-opacity-10 d-flex justify-content-between">
                            <span>Database Size:</span>
                            <span class="text-white fw-bold"><?php echo $db_size_kb; ?> KB</span>
                        </li>
                        <li class="list-group-item bg-transparent text-secondary border-secondary border-opacity-10 d-flex justify-content-between">
                            <span>Global Categories:</span>
                            <span class="text-white fw-bold"><?php echo $global_cat_count; ?></span>
                        </li>
                        <li class="list-group-item bg-transparent text-secondary border-0 d-flex justify-content-between">
                            <span>Custom Categories:</span>
                            <span class="text-white fw-bold"><?php echo $custom_cat_count; ?></span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- DB Maintenance -->
            <div class="col-md-6">
                <div class="glass-card p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-database-fill-gear me-2 text-primary"></i>Database Maintenance</h5>
                    
                    <p class="text-secondary small">Perform maintenance operations on the MySQL system tables directly.</p>

                    <form method="POST" action="" class="d-grid gap-3 mt-4">
                        <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                        
                        <button type="submit" name="optimize_db" class="btn btn-outline-primary text-start">
                            <i class="bi bi-speedometer2 me-2"></i> Optimize Database Tables
                        </button>
                        
                        <button type="submit" name="backup_db" class="btn btn-outline-warning text-start">
                            <i class="bi bi-download me-2"></i> Backup & Download Database (.sql)
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
