<?php
require_once __DIR__ . '/../includes/functions.php';
check_auth();

$user_id = $_SESSION['user_id'];
$db = get_db();

$type = sanitize($_GET['type'] ?? '');
$id = intval($_GET['id'] ?? 0);

if ($id <= 0 || ($type !== 'income' && $type !== 'expense')) {
    set_flash_message('danger', 'Invalid request parameters.');
    header("Location: /expense-tracker/dashboard.php");
    exit();
}

$errors = [];
$transaction = null;

// Fetch transaction detail
if ($type === 'income') {
    $stmt = $db->prepare("SELECT * FROM income WHERE income_id = :id AND user_id = :user_id");
    $stmt->execute(['id' => $id, 'user_id' => $user_id]);
    $transaction = $stmt->fetch();
} else {
    $stmt = $db->prepare("SELECT * FROM expense WHERE expense_id = :id AND user_id = :user_id");
    $stmt->execute(['id' => $id, 'user_id' => $user_id]);
    $transaction = $stmt->fetch();

    // If expense, we also need categories list
    $stmt_cat = $db->prepare("SELECT * FROM categories WHERE user_id IS NULL OR user_id = :user_id ORDER BY category_name ASC");
    $stmt_cat->execute(['user_id' => $user_id]);
    $categories = $stmt_cat->fetchAll();
}

if (!$transaction) {
    set_flash_message('danger', 'Transaction not found or access denied.');
    header("Location: /expense-tracker/dashboard.php");
    exit();
}

// Processing Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "CSRF security token mismatch. Please try again.";
    } else {
        $amount = trim($_POST['amount'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $t_date = trim($_POST['t_date'] ?? '');

        // Basic Validation
        if (empty($amount)) {
            $errors[] = "Amount is required.";
        } elseif (!is_numeric($amount) || floatval($amount) <= 0) {
            $errors[] = "Amount must be a number greater than 0.";
        }
        if (empty($t_date)) {
            $errors[] = "Date is required.";
        }

        if ($type === 'income') {
            $source = trim($_POST['source'] ?? '');
            if (empty($source)) {
                $errors[] = "Source is required.";
            }

            if (empty($errors)) {
                $stmt = $db->prepare("
                    UPDATE income 
                    SET amount = :amount, source = :source, description = :description, income_date = :t_date 
                    WHERE income_id = :id AND user_id = :user_id
                ");
                try {
                    $stmt->execute([
                        'amount' => floatval($amount),
                        'source' => $source,
                        'description' => $description,
                        't_date' => $t_date,
                        'id' => $id,
                        'user_id' => $user_id
                    ]);
                    set_flash_message('success', 'Income transaction updated successfully.');
                    header("Location: /expense-tracker/dashboard.php");
                    exit();
                } catch (PDOException $e) {
                    $errors[] = "Database error: " . $e->getMessage();
                }
            }
        } else {
            $category_id = trim($_POST['category_id'] ?? '');
            $payment_method = trim($_POST['payment_method'] ?? '');

            if (empty($category_id)) {
                $errors[] = "Category is required.";
            }
            if (empty($payment_method)) {
                $errors[] = "Payment Method is required.";
            }

            if (empty($errors)) {
                // Verify category
                $stmt_v = $db->prepare("SELECT category_id FROM categories WHERE category_id = :category_id AND (user_id IS NULL OR user_id = :user_id)");
                $stmt_v->execute(['category_id' => $category_id, 'user_id' => $user_id]);
                if (!$stmt_v->fetch()) {
                    $errors[] = "Selected category is invalid.";
                } else {
                    $stmt = $db->prepare("
                        UPDATE expense 
                        SET category_id = :category_id, amount = :amount, payment_method = :payment_method, description = :description, expense_date = :t_date 
                        WHERE expense_id = :id AND user_id = :user_id
                    ");
                    try {
                        $stmt->execute([
                            'category_id' => intval($category_id),
                            'amount' => floatval($amount),
                            'payment_method' => $payment_method,
                            'description' => $description,
                            't_date' => $t_date,
                            'id' => $id,
                            'user_id' => $user_id
                        ]);
                        set_flash_message('success', 'Expense transaction updated successfully.');
                        header("Location: /expense-tracker/dashboard.php");
                        exit();
                    } catch (PDOException $e) {
                        $errors[] = "Database error: " . $e->getMessage();
                    }
                }
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-md-8 col-lg-6">
        <div class="glass-card p-5">
            <h2 class="fw-bold mb-4 <?php echo $type === 'income' ? 'text-success' : 'text-danger'; ?>">
                <i class="bi <?php echo $type === 'income' ? 'bi-cash-coin' : 'bi-cart-dash'; ?> me-2"></i>Edit <?php echo ucfirst($type); ?>
            </h2>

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
                    <label for="amount" class="form-label">Amount ($)</label>
                    <input type="number" step="0.01" min="0.01" class="form-control" id="amount" name="amount" value="<?php echo sanitize($transaction['amount']); ?>" required autofocus>
                </div>

                <?php if ($type === 'income'): ?>
                    <div class="mb-3">
                        <label for="source" class="form-label">Source / Sender</label>
                        <input type="text" class="form-control" id="source" name="source" value="<?php echo sanitize($transaction['source']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="t_date" class="form-label">Date</label>
                        <input type="date" class="form-control" id="t_date" name="t_date" value="<?php echo sanitize($transaction['income_date']); ?>" required>
                    </div>
                <?php else: ?>
                    <div class="mb-3">
                        <label for="category_id" class="form-label">Category</label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['category_id']; ?>" <?php echo $transaction['category_id'] == $cat['category_id'] ? 'selected' : ''; ?>>
                                    <?php echo sanitize($cat['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="payment_method" class="form-label">Payment Method</label>
                        <select class="form-select" id="payment_method" name="payment_method" required>
                            <option value="Cash" <?php echo $transaction['payment_method'] === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                            <option value="Credit Card" <?php echo $transaction['payment_method'] === 'Credit Card' ? 'selected' : ''; ?>>Credit Card</option>
                            <option value="Debit Card" <?php echo $transaction['payment_method'] === 'Debit Card' ? 'selected' : ''; ?>>Debit Card</option>
                            <option value="Bank Transfer" <?php echo $transaction['payment_method'] === 'Bank Transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                            <option value="Mobile Wallet" <?php echo $transaction['payment_method'] === 'Mobile Wallet' ? 'selected' : ''; ?>>Mobile Wallet</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="t_date" class="form-label">Date</label>
                        <input type="date" class="form-control" id="t_date" name="t_date" value="<?php echo sanitize($transaction['expense_date']); ?>" required>
                    </div>
                <?php endif; ?>

                <div class="mb-4">
                    <label for="description" class="form-label">Description (Optional)</label>
                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo sanitize($transaction['description'] ?? ''); ?></textarea>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <a href="/expense-tracker/dashboard.php" class="btn btn-outline-light">Cancel</a>
                    <button type="submit" class="btn <?php echo $type === 'income' ? 'btn-success' : 'btn-danger'; ?> px-4">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
