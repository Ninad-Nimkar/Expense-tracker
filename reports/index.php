<?php
require_once __DIR__ . '/../includes/functions.php';
check_auth();

$user_id = $_SESSION['user_id'];
$db = get_db();

// 1. Fetch available categories for the category filter dropdown
$stmt = $db->prepare("SELECT * FROM categories WHERE user_id IS NULL OR user_id = :user_id ORDER BY category_name ASC");
$stmt->execute(['user_id' => $user_id]);
$categories = $stmt->fetchAll();

// 2. Read filter parameters
$search = trim($_GET['search'] ?? '');
$type_filter = trim($_GET['type'] ?? '');
$category_filter = trim($_GET['category'] ?? '');
$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');
$sort_by = trim($_GET['sort_by'] ?? 'date_desc');

// 3. Build SQL query using UNION of income and expenses
$params = ['user_id' => $user_id];
$where_income = "i.user_id = :user_id";
$where_expense = "e.user_id = :user_id";

if (!empty($search)) {
    $where_income .= " AND (i.source LIKE :search OR i.description LIKE :search)";
    $where_expense .= " AND (e.payment_method LIKE :search OR e.description LIKE :search OR c.category_name LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if (!empty($start_date)) {
    $where_income .= " AND i.income_date >= :start_date";
    $where_expense .= " AND e.expense_date >= :start_date";
    $params['start_date'] = $start_date;
}

if (!empty($end_date)) {
    $where_income .= " AND i.income_date <= :end_date";
    $where_expense .= " AND e.expense_date <= :end_date";
    $params['end_date'] = $end_date;
}

if (!empty($category_filter)) {
    $where_expense .= " AND e.category_id = :category_id";
    $params['category_id'] = intval($category_filter);
}

// Assemble query depending on type filter
$query = "";
if ($type_filter === 'income') {
    $query = "
        SELECT 'income' AS type, i.income_id AS id, i.amount, i.source AS details, NULL AS category_name, i.income_date AS t_date, i.description 
        FROM income i
        WHERE {$where_income}
    ";
} elseif ($type_filter === 'expense') {
    $query = "
        SELECT 'expense' AS type, e.expense_id AS id, e.amount, e.payment_method AS details, c.category_name, e.expense_date AS t_date, e.description 
        FROM expense e
        JOIN categories c ON e.category_id = c.category_id
        WHERE {$where_expense}
    ";
} else {
    // If filtering by category, we only want expenses, or we fetch both but income category is null
    if (!empty($category_filter)) {
        // Only expenses match a category filter
        $query = "
            SELECT 'expense' AS type, e.expense_id AS id, e.amount, e.payment_method AS details, c.category_name, e.expense_date AS t_date, e.description 
            FROM expense e
            JOIN categories c ON e.category_id = c.category_id
            WHERE {$where_expense}
        ";
    } else {
        // Select both
        $query = "
            SELECT 'income' AS type, i.income_id AS id, i.amount, i.source AS details, NULL AS category_name, i.income_date AS t_date, i.description 
            FROM income i
            WHERE {$where_income}
            UNION ALL
            SELECT 'expense' AS type, e.expense_id AS id, e.amount, e.payment_method AS details, c.category_name, e.expense_date AS t_date, e.description 
            FROM expense e
            JOIN categories c ON e.category_id = c.category_id
            WHERE {$where_expense}
        ";
    }
}

// Apply Sorting
switch ($sort_by) {
    case 'date_asc':
        $query .= " ORDER BY t_date ASC, id ASC";
        break;
    case 'amount_asc':
        $query .= " ORDER BY amount ASC";
        break;
    case 'amount_desc':
        $query .= " ORDER BY amount DESC";
        break;
    case 'date_desc':
    default:
        $query .= " ORDER BY t_date DESC, id DESC";
        break;
}

$stmt = $db->prepare($query);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// 4. Calculate aggregates for filtered list
$total_income_filtered = 0.00;
$total_expense_filtered = 0.00;

foreach ($transactions as $t) {
    if ($t['type'] === 'income') {
        $total_income_filtered += (float)$t['amount'];
    } else {
        $total_expense_filtered += (float)$t['amount'];
    }
}

$net_savings = $total_income_filtered - $total_expense_filtered;

// Build query string for export URLs
$query_string = http_build_query([
    'search' => $search,
    'type' => $type_filter,
    'category' => $category_filter,
    'start_date' => $start_date,
    'end_date' => $end_date,
    'sort_by' => $sort_by
]);

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Filter Form -->
<div class="glass-card p-4 mb-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-filter-left me-2 text-primary"></i>Filter Transactions</h5>
    <form method="GET" action="" class="row g-3">
        <div class="col-md-3">
            <label for="search" class="form-label">Search Keyword</label>
            <input type="text" class="form-control form-control-sm" id="search" name="search" value="<?php echo sanitize($search); ?>" placeholder="Source, method, desc...">
        </div>
        <div class="col-md-2">
            <label for="type" class="form-label">Type</label>
            <select class="form-select form-select-sm" id="type" name="type">
                <option value="">All Transactions</option>
                <option value="income" <?php echo $type_filter === 'income' ? 'selected' : ''; ?>>Income Only</option>
                <option value="expense" <?php echo $type_filter === 'expense' ? 'selected' : ''; ?>>Expense Only</option>
            </select>
        </div>
        <div class="col-md-2">
            <label for="category" class="form-label">Category</label>
            <select class="form-select form-select-sm" id="category" name="category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['category_id']; ?>" <?php echo $category_filter == $cat['category_id'] ? 'selected' : ''; ?>>
                        <?php echo sanitize($cat['category_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label for="start_date" class="form-label">From</label>
            <input type="date" class="form-control form-control-sm" id="start_date" name="start_date" value="<?php echo sanitize($start_date); ?>">
        </div>
        <div class="col-md-2">
            <label for="end_date" class="form-label">To</label>
            <input type="date" class="form-control form-control-sm" id="end_date" name="end_date" value="<?php echo sanitize($end_date); ?>">
        </div>
        <div class="col-md-2">
            <label for="sort_by" class="form-label">Sort By</label>
            <select class="form-select form-select-sm" id="sort_by" name="sort_by">
                <option value="date_desc" <?php echo $sort_by === 'date_desc' ? 'selected' : ''; ?>>Date (Newest First)</option>
                <option value="date_asc" <?php echo $sort_by === 'date_asc' ? 'selected' : ''; ?>>Date (Oldest First)</option>
                <option value="amount_desc" <?php echo $sort_by === 'amount_desc' ? 'selected' : ''; ?>>Amount (Highest First)</option>
                <option value="amount_asc" <?php echo $sort_by === 'amount_asc' ? 'selected' : ''; ?>>Amount (Lowest First)</option>
            </select>
        </div>
        
        <div class="col-12 d-flex justify-content-between align-items-center mt-4">
            <div>
                <a href="/expense-tracker/reports/index.php" class="btn btn-sm btn-outline-light">Reset Filters</a>
            </div>
            <div>
                <button type="submit" class="btn btn-sm btn-primary px-4"><i class="bi bi-search me-1"></i> Apply Filters</button>
            </div>
        </div>
    </form>
</div>

<!-- Aggregates Card -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="glass-card p-3 border-start border-success border-4 text-center">
            <span class="text-secondary small">Filtered Income</span>
            <h4 class="fw-bold mt-1 text-success">$<?php echo number_of_format($total_income_filtered); ?></h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="glass-card p-3 border-start border-danger border-4 text-center">
            <span class="text-secondary small">Filtered Expenses</span>
            <h4 class="fw-bold mt-1 text-danger">$<?php echo number_of_format($total_expense_filtered); ?></h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="glass-card p-3 border-start border-primary border-4 text-center">
            <span class="text-secondary small">Net Savings</span>
            <h4 class="fw-bold mt-1 <?php echo $net_savings >= 0 ? 'text-primary' : 'text-danger'; ?>">$<?php echo number_of_format($net_savings); ?></h4>
        </div>
    </div>
</div>

<!-- Transactions Table -->
<div class="glass-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 g-2">
        <h5 class="fw-bold mb-0"><i class="bi bi-file-earmark-spreadsheet me-2 text-primary"></i>Filtered Records (<?php echo count($transactions); ?>)</h5>
        
        <?php if (!empty($transactions)): ?>
            <div class="btn-group">
                <a href="/expense-tracker/reports/export.php?format=pdf&<?php echo $query_string; ?>" class="btn btn-sm btn-danger" target="_blank">
                    <i class="bi bi-file-pdf me-1"></i> PDF
                </a>
                <a href="/expense-tracker/reports/export.php?format=excel&<?php echo $query_string; ?>" class="btn btn-sm btn-success" target="_blank">
                    <i class="bi bi-file-earmark-excel me-1"></i> Excel
                </a>
                <a href="/expense-tracker/reports/export.php?format=csv&<?php echo $query_string; ?>" class="btn btn-sm btn-info" target="_blank">
                    <i class="bi bi-filetype-csv me-1"></i> CSV
                </a>
            </div>
        <?php endif; ?>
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
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4">No records found matching filters.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $t): ?>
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
                            <td class="text-wrap" style="max-width: 250px;"><?php echo sanitize($t['description'] ?? ''); ?></td>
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

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
