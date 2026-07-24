<?php
require_once __DIR__ . '/includes/functions.php';
check_auth();

$user_id = $_SESSION['user_id'];
$db = get_db();
$current_month = date('Y-m');
$current_month_name = date('F, Y');

// 1. Fetch aggregates
$total_income = 0.00;
$stmt = $db->prepare("SELECT SUM(amount) as total FROM income WHERE user_id = :user_id");
$stmt->execute(['user_id' => $user_id]);
$res = $stmt->fetch();
if ($res && $res['total'] !== null) {
    $total_income = (float)$res['total'];
}

$total_expenses = 0.00;
$stmt = $db->prepare("SELECT SUM(amount) as total FROM expense WHERE user_id = :user_id");
$stmt->execute(['user_id' => $user_id]);
$res = $stmt->fetch();
if ($res && $res['total'] !== null) {
    $total_expenses = (float)$res['total'];
}

$current_balance = $total_income - $total_expenses;

// 2. Fetch monthly totals
$monthly_income = 0.00;
$stmt = $db->prepare("SELECT SUM(amount) as total FROM income WHERE user_id = :user_id AND DATE_FORMAT(income_date, '%Y-%m') = :current_month");
$stmt->execute(['user_id' => $user_id, 'current_month' => $current_month]);
$res = $stmt->fetch();
if ($res && $res['total'] !== null) {
    $monthly_income = (float)$res['total'];
}

$monthly_expense = 0.00;
$stmt = $db->prepare("SELECT SUM(amount) as total FROM expense WHERE user_id = :user_id AND DATE_FORMAT(expense_date, '%Y-%m') = :current_month");
$stmt->execute(['user_id' => $user_id, 'current_month' => $current_month]);
$res = $stmt->fetch();
if ($res && $res['total'] !== null) {
    $monthly_expense = (float)$res['total'];
}

// 3. Fetch monthly budget and check warning
$budget_amount = null;
$stmt = $db->prepare("SELECT budget_amount FROM budget WHERE user_id = :user_id AND month = :current_month");
$stmt->execute(['user_id' => $user_id, 'current_month' => $current_month]);
$res = $stmt->fetch();
if ($res) {
    $budget_amount = (float)$res['budget_amount'];
}

$budget_exceeded = false;
if ($budget_amount !== null && $monthly_expense > $budget_amount) {
    $budget_exceeded = true;
}

// 4. Fetch category expense distribution (for Pie Chart)
$stmt = $db->prepare("
    SELECT c.category_name, SUM(e.amount) AS total 
    FROM expense e 
    JOIN categories c ON e.category_id = c.category_id 
    WHERE e.user_id = :user_id 
    GROUP BY c.category_id, c.category_name
");
$stmt->execute(['user_id' => $user_id]);
$category_data = $stmt->fetchAll();

$pie_labels = [];
$pie_values = [];
foreach ($category_data as $row) {
    $pie_labels[] = $row['category_name'];
    $pie_values[] = (float)$row['total'];
}

// 5. Fetch last 6 months trend (for Bar/Line Chart)
$months_list = [];
$bar_income_values = [];
$bar_expense_values = [];

for ($i = 5; $i >= 0; $i--) {
    $month_str = date('Y-m', strtotime("-$i months"));
    $month_name = date('M Y', strtotime("-$i months"));
    $months_list[] = $month_name;

    // Income
    $stmt = $db->prepare("SELECT SUM(amount) as total FROM income WHERE user_id = :user_id AND DATE_FORMAT(income_date, '%Y-%m') = :month");
    $stmt->execute(['user_id' => $user_id, 'month' => $month_str]);
    $res = $stmt->fetch();
    $bar_income_values[] = $res && $res['total'] !== null ? (float)$res['total'] : 0.00;

    // Expense
    $stmt = $db->prepare("SELECT SUM(amount) as total FROM expense WHERE user_id = :user_id AND DATE_FORMAT(expense_date, '%Y-%m') = :month");
    $stmt->execute(['user_id' => $user_id, 'month' => $month_str]);
    $res = $stmt->fetch();
    $bar_expense_values[] = $res && $res['total'] !== null ? (float)$res['total'] : 0.00;
}

// 6. Fetch recent 5 transactions
$stmt = $db->prepare("
    SELECT 'income' AS type, income_id AS id, amount, source AS details, NULL AS category_name, income_date AS t_date, description 
    FROM income 
    WHERE user_id = :user_id
    UNION ALL
    SELECT 'expense' AS type, expense_id AS id, amount, payment_method AS details, c.category_name, expense_date AS t_date, description 
    FROM expense 
    JOIN categories c ON expense.category_id = c.category_id 
    WHERE expense.user_id = :user_id
    ORDER BY t_date DESC, id DESC 
    LIMIT 5
");
$stmt->execute(['user_id' => $user_id]);
$recent_transactions = $stmt->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<!-- Alert if Budget Exceeded -->
<?php if ($budget_exceeded): ?>
    <div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill fs-4 me-3"></i>
        <div>
            <strong>Budget Alert!</strong> Your expenses for <strong><?php echo $current_month_name; ?></strong> ($<?php echo number_of_format($monthly_expense); ?>) have exceeded your monthly budget limit of <strong>$<?php echo number_of_format($budget_amount); ?></strong>!
        </div>
    </div>
<?php endif; ?>

<!-- Summary Cards Row -->
<div class="row g-4 mb-4">
    <!-- Total Income -->
    <div class="col-md-3">
        <div class="glass-card p-4 dashboard-stat-card border-start border-success border-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-secondary small fw-bold text-uppercase">Total Income</span>
                    <h3 class="fw-bold mt-1 text-success">$<?php echo number_of_format($total_income); ?></h3>
                </div>
                <div class="bg-success bg-opacity-25 p-3 rounded-3 text-success">
                    <i class="bi bi-wallet2 fs-3"></i>
                </div>
            </div>
        </div>
    </div>
    <!-- Total Expenses -->
    <div class="col-md-3">
        <div class="glass-card p-4 dashboard-stat-card border-start border-danger border-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-secondary small fw-bold text-uppercase">Total Expenses</span>
                    <h3 class="fw-bold mt-1 text-danger">$<?php echo number_of_format($total_expenses); ?></h3>
                </div>
                <div class="bg-danger bg-opacity-25 p-3 rounded-3 text-danger">
                    <i class="bi bi-cart-dash fs-3"></i>
                </div>
            </div>
        </div>
    </div>
    <!-- Net Balance -->
    <div class="col-md-3">
        <div class="glass-card p-4 dashboard-stat-card border-start border-primary border-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-secondary small fw-bold text-uppercase">Net Balance</span>
                    <h3 class="fw-bold mt-1 <?php echo $current_balance >= 0 ? 'text-primary' : 'text-danger'; ?>">
                        $<?php echo number_of_format($current_balance); ?>
                    </h3>
                </div>
                <div class="bg-primary bg-opacity-25 p-3 rounded-3 text-primary">
                    <i class="bi bi-cash-stack fs-3"></i>
                </div>
            </div>
        </div>
    </div>
    <!-- Monthly Budget -->
    <div class="col-md-3">
        <div class="glass-card p-4 dashboard-stat-card border-start border-warning border-4">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-secondary small fw-bold text-uppercase">Budget (Month)</span>
                    <h3 class="fw-bold mt-1 text-warning">
                        <?php echo $budget_amount !== null ? '$' . number_of_format($budget_amount) : 'Not Set'; ?>
                    </h3>
                </div>
                <div class="bg-warning bg-opacity-25 p-3 rounded-3 text-warning">
                    <i class="bi bi-piggy-bank fs-3"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Stats for Current Month -->
<div class="row mb-4 g-4">
    <div class="col-md-6">
        <div class="glass-card p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-calendar2-month me-2 text-primary"></i>This Month: <?php echo $current_month_name; ?></h5>
            <div class="row text-center my-auto">
                <div class="col-6 border-end border-secondary border-opacity-10 py-2">
                    <span class="text-secondary small">Income logged</span>
                    <h4 class="fw-bold mt-1 text-success">+$<?php echo number_of_format($monthly_income); ?></h4>
                </div>
                <div class="col-6 py-2">
                    <span class="text-secondary small">Expenses logged</span>
                    <h4 class="fw-bold mt-1 text-danger">-$<?php echo number_of_format($monthly_expense); ?></h4>
                </div>
            </div>
            
            <?php if ($budget_amount !== null): ?>
                <div class="mt-4">
                    <div class="d-flex justify-content-between mb-1 small text-secondary">
                        <span>Budget Progress: <?php echo round(($monthly_expense / $budget_amount) * 100); ?>%</span>
                        <span>$<?php echo number_of_format($monthly_expense); ?> / $<?php echo number_of_format($budget_amount); ?></span>
                    </div>
                    <div class="progress bg-secondary bg-opacity-20" style="height: 12px; border-radius: 6px;">
                        <?php 
                        $percent = ($monthly_expense / $budget_amount) * 100;
                        $percent = $percent > 100 ? 100 : $percent;
                        $bar_color = $percent >= 100 ? 'bg-danger' : ($percent >= 80 ? 'bg-warning' : 'bg-success');
                        ?>
                        <div class="progress-bar <?php echo $bar_color; ?>" role="progressbar" style="width: <?php echo $percent; ?>%; border-radius: 6px;" aria-valuenow="<?php echo $percent; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            <?php else: ?>
                <div class="mt-4 text-center">
                    <a href="/expense-tracker/budget/index.php" class="btn btn-sm btn-outline-warning">
                        <i class="bi bi-plus-circle me-1"></i>Set Monthly Budget limit
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="glass-card p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-lightning-charge me-2 text-primary"></i>Quick Actions</h5>
            <div class="row g-3">
                <div class="col-6">
                    <a href="/expense-tracker/transactions/add_income.php" class="btn btn-success w-100 py-3 rounded-3">
                        <i class="bi bi-cash-coin d-block fs-3 mb-1"></i> Add Income
                    </a>
                </div>
                <div class="col-6">
                    <a href="/expense-tracker/transactions/add_expense.php" class="btn btn-danger w-100 py-3 rounded-3">
                        <i class="bi bi-cart-dash d-block fs-3 mb-1"></i> Add Expense
                    </a>
                </div>
                <div class="col-6">
                    <a href="/expense-tracker/reports/index.php" class="btn btn-primary w-100 py-3 rounded-3">
                        <i class="bi bi-file-earmark-bar-graph d-block fs-3 mb-1"></i> Reports & Export
                    </a>
                </div>
                <div class="col-6">
                    <a href="/expense-tracker/profile/index.php" class="btn btn-outline-light w-100 py-3 rounded-3">
                        <i class="bi bi-person-gear d-block fs-3 mb-1"></i> Profile Setup
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row mb-4 g-4">
    <!-- Category Distribution (Pie Chart) -->
    <div class="col-lg-5">
        <div class="glass-card p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-pie-chart-fill me-2 text-primary"></i>Expense by Category</h5>
            <div class="chart-container" style="position: relative; height:280px; width:100%">
                <?php if (empty($pie_labels)): ?>
                    <div class="d-flex h-100 justify-content-center align-items-center text-secondary">
                        <span>No expenses logged yet.</span>
                    </div>
                <?php else: ?>
                    <canvas id="categoryPieChart"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- 6-Month Trend (Bar/Line Chart) -->
    <div class="col-lg-7">
        <div class="glass-card p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="bi bi-graph-up-arrow me-2 text-primary"></i>Income vs Expenses (Last 6 Months)</h5>
            <div class="chart-container" style="position: relative; height:280px; width:100%">
                <canvas id="trendsChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Transactions List -->
<div class="glass-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-clock-history me-2 text-primary"></i>Recent Transactions</h5>
        <a href="/expense-tracker/reports/index.php" class="btn btn-sm btn-outline-primary">View All</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Detail / Method</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th class="text-end">Amount</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recent_transactions)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4">No transactions found. Start by logging an income or expense!</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recent_transactions as $t): ?>
                        <tr>
                            <td><?php echo format_date($t['t_date']); ?></td>
                            <td>
                                <?php if ($t['type'] === 'income'): ?>
                                    <span class="badge badge-income rounded-pill">Income</span>
                                <?php else: ?>
                                    <span class="badge badge-expense rounded-pill">Expense</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo sanitize($t['details']); ?></td>
                            <td><?php echo $t['type'] === 'income' ? '<span class="text-muted">-</span>' : sanitize($t['category_name']); ?></td>
                            <td class="text-truncate" style="max-width: 180px;"><?php echo sanitize($t['description'] ?? ''); ?></td>
                            <td class="text-end fw-bold <?php echo $t['type'] === 'income' ? 'text-success' : 'text-danger'; ?>">
                                <?php echo $t['type'] === 'income' ? '+' : '-'; ?>$<?php echo number_of_format($t['amount']); ?>
                            </td>
                            <td class="text-center">
                                <a href="/expense-tracker/transactions/edit.php?type=<?php echo $t['type']; ?>&id=<?php echo $t['id']; ?>" class="btn btn-sm btn-outline-info me-1" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="/expense-tracker/transactions/delete.php?type=<?php echo $t['type']; ?>&id=<?php echo $t['id']; ?>&csrf_token=<?php echo get_csrf_token(); ?>" class="btn btn-sm btn-outline-danger confirm-delete" data-confirm-message="Are you sure you want to delete this transaction?" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Render Javascript Charts -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Pie Chart
    <?php if (!empty($pie_labels)): ?>
    const pieCtx = document.getElementById('categoryPieChart').getContext('2d');
    new Chart(pieCtx, {
        type: 'pie',
        data: {
            labels: <?php echo json_encode($pie_labels); ?>,
            datasets: [{
                data: <?php echo json_encode($pie_values); ?>,
                backgroundColor: [
                    '#6366f1', '#8b5cf6', '#10b981', '#f43f5e', '#f59e0b', 
                    '#0ea5e9', '#ec4899', '#14b8a6', '#f97316', '#a855f7',
                    '#84cc16', '#64748b'
                ],
                borderWidth: 2,
                borderColor: '#1e293b'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        color: '#94a3b8',
                        font: { family: 'Outfit', size: 12 }
                    }
                }
            }
        }
    });
    <?php endif; ?>

    // 2. 6-Month Trend Chart (Bar & Line Combo)
    const trendCtx = document.getElementById('trendsChart').getContext('2d');
    new Chart(trendCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($months_list); ?>,
            datasets: [
                {
                    label: 'Income',
                    data: <?php echo json_encode($bar_income_values); ?>,
                    backgroundColor: 'rgba(16, 185, 129, 0.65)',
                    borderColor: '#10b981',
                    borderWidth: 1.5,
                    borderRadius: 5
                },
                {
                    label: 'Expenses',
                    data: <?php echo json_encode($bar_expense_values); ?>,
                    backgroundColor: 'rgba(244, 63, 94, 0.65)',
                    borderColor: '#f43f5e',
                    borderWidth: 1.5,
                    borderRadius: 5
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#94a3b8', font: { family: 'Outfit' } }
                },
                y: {
                    grid: { color: 'rgba(255, 255, 255, 0.05)' },
                    ticks: { color: '#94a3b8', font: { family: 'Outfit' } }
                }
            },
            plugins: {
                legend: {
                    labels: {
                        color: '#94a3b8',
                        font: { family: 'Outfit', size: 12 }
                    }
                }
            }
        }
    });
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
