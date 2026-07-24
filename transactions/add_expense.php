<?php
require_once __DIR__ . '/../includes/functions.php';
check_auth();

$user_id = $_SESSION['user_id'];
$db = get_db();

// Fetch available categories (global + user specific)
$stmt = $db->prepare("SELECT * FROM categories WHERE user_id IS NULL OR user_id = :user_id ORDER BY category_name ASC");
$stmt->execute(['user_id' => $user_id]);
$categories = $stmt->fetchAll();

$errors = [];
$amount = '';
$category_id = '';
$payment_method = '';
$description = '';
$expense_date = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF verification
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "CSRF security token mismatch. Please try again.";
    } else {
        $amount = trim($_POST['amount'] ?? '');
        $category_id = trim($_POST['category_id'] ?? '');
        $payment_method = trim($_POST['payment_method'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $expense_date = trim($_POST['expense_date'] ?? '');

        // Validation
        if (empty($amount)) {
            $errors[] = "Amount is required.";
        } elseif (!is_numeric($amount) || floatval($amount) <= 0) {
            $errors[] = "Amount must be a number greater than 0.";
        }
        if (empty($category_id)) {
            $errors[] = "Category selection is required.";
        }
        if (empty($payment_method)) {
            $errors[] = "Payment Method is required.";
        }
        if (empty($expense_date)) {
            $errors[] = "Date is required.";
        }

        if (empty($errors)) {
            // Verify category actually exists and is accessible
            $stmt = $db->prepare("SELECT category_id FROM categories WHERE category_id = :category_id AND (user_id IS NULL OR user_id = :user_id)");
            $stmt->execute(['category_id' => $category_id, 'user_id' => $user_id]);
            if (!$stmt->fetch()) {
                $errors[] = "Selected category is invalid.";
            } else {
                $stmt = $db->prepare("
                    INSERT INTO expense (user_id, category_id, amount, payment_method, description, expense_date) 
                    VALUES (:user_id, :category_id, :amount, :payment_method, :description, :expense_date)
                ");
                try {
                    $stmt->execute([
                        'user_id' => $user_id,
                        'category_id' => intval($category_id),
                        'amount' => floatval($amount),
                        'payment_method' => $payment_method,
                        'description' => $description,
                        'expense_date' => $expense_date
                    ]);

                    set_flash_message('success', 'Expense successfully added!');
                    header("Location: /expense-tracker/dashboard.php");
                    exit();
                } catch (PDOException $e) {
                    $errors[] = "Database error: " . $e->getMessage();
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
            <h2 class="fw-bold mb-4 text-danger"><i class="bi bi-cart-dash me-2"></i>Add Expense</h2>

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
                    <input type="number" step="0.01" min="0.01" class="form-control" id="amount" name="amount" value="<?php echo sanitize($amount); ?>" placeholder="e.g. 45.50" required autofocus>
                </div>

                <div class="mb-3">
                    <label for="category_id" class="form-label">Category</label>
                    <select class="form-select" id="category_id" name="category_id" required>
                        <option value="" disabled selected>-- Select Category --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>" <?php echo $category_id == $cat['category_id'] ? 'selected' : ''; ?>>
                                <?php echo sanitize($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="payment_method" class="form-label">Payment Method</label>
                    <select class="form-select" id="payment_method" name="payment_method" required>
                        <option value="" disabled <?php echo empty($payment_method) ? 'selected' : ''; ?>>-- Select Method --</option>
                        <option value="Cash" <?php echo $payment_method === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                        <option value="Credit Card" <?php echo $payment_method === 'Credit Card' ? 'selected' : ''; ?>>Credit Card</option>
                        <option value="Debit Card" <?php echo $payment_method === 'Debit Card' ? 'selected' : ''; ?>>Debit Card</option>
                        <option value="Bank Transfer" <?php echo $payment_method === 'Bank Transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                        <option value="Mobile Wallet" <?php echo $payment_method === 'Mobile Wallet' ? 'selected' : ''; ?>>Mobile Wallet</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="expense_date" class="form-label">Date</label>
                    <input type="date" class="form-control" id="expense_date" name="expense_date" value="<?php echo sanitize($expense_date); ?>" required>
                </div>

                <div class="mb-4">
                    <label for="description" class="form-label">Description (Optional)</label>
                    <textarea class="form-control" id="description" name="description" rows="3" placeholder="Additional details..."><?php echo sanitize($description); ?></textarea>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <a href="/expense-tracker/dashboard.php" class="btn btn-outline-light">Cancel</a>
                    <button type="submit" class="btn btn-danger px-4">Save Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
