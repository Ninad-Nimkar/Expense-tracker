<?php
require_once __DIR__ . '/../includes/functions.php';
check_auth();

$user_id = $_SESSION['user_id'];
$db = get_db();

$errors = [];
$month = date('Y-m');
$budget_amount = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "CSRF security token mismatch. Please try again.";
    } else {
        $month = trim($_POST['month'] ?? '');
        $budget_amount = trim($_POST['budget_amount'] ?? '');

        // Validation
        if (empty($month)) {
            $errors[] = "Month is required.";
        }
        if (empty($budget_amount)) {
            $errors[] = "Budget amount is required.";
        } elseif (!is_numeric($budget_amount) || floatval($budget_amount) <= 0) {
            $errors[] = "Budget amount must be a number greater than 0.";
        }

        if (empty($errors)) {
            // Check if budget already exists for that month
            $stmt = $db->prepare("SELECT budget_id FROM budget WHERE user_id = :user_id AND month = :month");
            $stmt->execute(['user_id' => $user_id, 'month' => $month]);
            $existing = $stmt->fetch();

            if ($existing) {
                // UPDATE
                $stmt = $db->prepare("UPDATE budget SET budget_amount = :amount WHERE budget_id = :id");
                try {
                    $stmt->execute(['amount' => floatval($budget_amount), 'id' => $existing['budget_id']]);
                    set_flash_message('success', "Budget for " . date('F, Y', strtotime($month . '-01')) . " updated successfully.");
                    header("Location: /expense-tracker/budget/index.php");
                    exit();
                } catch (PDOException $e) {
                    $errors[] = "Database error: " . $e->getMessage();
                }
            } else {
                // INSERT
                $stmt = $db->prepare("INSERT INTO budget (user_id, month, budget_amount) VALUES (:user_id, :month, :amount)");
                try {
                    $stmt->execute(['user_id' => $user_id, 'month' => $month, 'amount' => floatval($budget_amount)]);
                    set_flash_message('success', "Budget for " . date('F, Y', strtotime($month . '-01')) . " created successfully.");
                    header("Location: /expense-tracker/budget/index.php");
                    exit();
                } catch (PDOException $e) {
                    $errors[] = "Database error: " . $e->getMessage();
                }
            }
        }
    }
}

// Fetch all budgets for the user
$stmt = $db->prepare("SELECT * FROM budget WHERE user_id = :user_id ORDER BY month DESC");
$stmt->execute(['user_id' => $user_id]);
$budgets = $stmt->fetchAll();

// Add progress calculation for each budget
$budget_list = [];
foreach ($budgets as $b) {
    // Fetch expenses for this month
    $stmt_exp = $db->prepare("
        SELECT SUM(amount) AS total 
        FROM expense 
        WHERE user_id = :user_id AND DATE_FORMAT(expense_date, '%Y-%m') = :month
    ");
    $stmt_exp->execute(['user_id' => $user_id, 'month' => $b['month']]);
    $exp_res = $stmt_exp->fetch();
    $total_exp = $exp_res && $exp_res['total'] !== null ? (float)$exp_res['total'] : 0.00;

    $pct = ($b['budget_amount'] > 0) ? ($total_exp / $b['budget_amount']) * 100 : 0;
    
    $budget_list[] = [
        'budget_id' => $b['budget_id'],
        'month' => $b['month'],
        'budget_amount' => (float)$b['budget_amount'],
        'spent' => $total_exp,
        'percentage' => round($pct, 1)
    ];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <!-- Set Budget -->
    <div class="col-md-5">
        <div class="glass-card p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-piggy-bank me-2 text-primary"></i>Set Monthly Budget</h5>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0 small">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo sanitize($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">

                <div class="mb-3">
                    <label for="month" class="form-label">Month</label>
                    <input type="month" class="form-control" id="month" name="month" value="<?php echo sanitize($month); ?>" required>
                </div>

                <div class="mb-4">
                    <label for="budget_amount" class="form-label">Budget Limit ($)</label>
                    <input type="number" step="0.01" min="0.01" class="form-control" id="budget_amount" name="budget_amount" value="<?php echo sanitize($budget_amount); ?>" placeholder="e.g. 1000.00" required>
                    <div class="form-text text-secondary">If a budget already exists for this month, it will be updated.</div>
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">Save Budget Limit</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Budgets List -->
    <div class="col-md-7">
        <div class="glass-card p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-calendar-check me-2 text-primary"></i>Budget Overview & Progress</h5>

            <?php if (empty($budget_list)): ?>
                <p class="text-secondary small my-4 text-center">No budgets set yet. Start by setting your spending limit on the left.</p>
            <?php else: ?>
                <?php foreach ($budget_list as $b): ?>
                    <div class="mb-4 p-3 rounded-3 bg-secondary bg-opacity-10 border border-secondary border-opacity-10">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold text-light"><?php echo date('F, Y', strtotime($b['month'] . '-01')); ?></span>
                            <span class="small <?php echo $b['spent'] > $b['budget_amount'] ? 'text-danger fw-bold' : 'text-secondary'; ?>">
                                Spent: $<?php echo number_of_format($b['spent']); ?> / $<?php echo number_of_format($b['budget_amount']); ?>
                            </span>
                        </div>
                        
                        <?php 
                        $capped_pct = $b['percentage'] > 100 ? 100 : $b['percentage'];
                        $bar_color = $b['percentage'] >= 100 ? 'bg-danger' : ($b['percentage'] >= 80 ? 'bg-warning' : 'bg-success');
                        ?>
                        <div class="progress mb-2" style="height: 10px; border-radius:5px;">
                            <div class="progress-bar <?php echo $bar_color; ?>" role="progressbar" style="width: <?php echo $capped_pct; ?>%; border-radius:5px;" aria-valuenow="<?php echo $capped_pct; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center small mt-1">
                            <span class="<?php echo $b['percentage'] >= 100 ? 'text-danger fw-bold' : 'text-muted'; ?>">
                                <?php echo $b['percentage']; ?>% Used
                            </span>
                            <?php if ($b['spent'] > $b['budget_amount']): ?>
                                <span class="badge bg-danger bg-opacity-25 text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i> Budget Exceeded</span>
                            <?php else: ?>
                                <span class="text-success small"><i class="bi bi-check-circle-fill me-1"></i> Under Budget</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
