<?php
require_once __DIR__ . '/../includes/functions.php';
check_auth();

$errors = [];
$amount = '';
$source = '';
$description = '';
$income_date = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF verification
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "CSRF security token mismatch. Please try again.";
    } else {
        $amount = trim($_POST['amount'] ?? '');
        $source = trim($_POST['source'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $income_date = trim($_POST['income_date'] ?? '');

        // Validation
        if (empty($amount)) {
            $errors[] = "Amount is required.";
        } elseif (!is_numeric($amount) || floatval($amount) <= 0) {
            $errors[] = "Amount must be a number greater than 0.";
        }
        if (empty($source)) {
            $errors[] = "Source is required.";
        }
        if (empty($income_date)) {
            $errors[] = "Date is required.";
        }

        if (empty($errors)) {
            $db = get_db();
            $stmt = $db->prepare("
                INSERT INTO income (user_id, amount, source, description, income_date) 
                VALUES (:user_id, :amount, :source, :description, :income_date)
            ");
            try {
                $stmt->execute([
                    'user_id' => $_SESSION['user_id'],
                    'amount' => floatval($amount),
                    'source' => $source,
                    'description' => $description,
                    'income_date' => $income_date
                ]);

                set_flash_message('success', 'Income successfully added!');
                header("Location: /expense-tracker/dashboard.php");
                exit();
            } catch (PDOException $e) {
                $errors[] = "Database error: " . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-md-8 col-lg-6">
        <div class="glass-card p-5">
            <h2 class="fw-bold mb-4 text-success"><i class="bi bi-cash-coin me-2"></i>Add Income</h2>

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
                    <input type="number" step="0.01" min="0.01" class="form-control" id="amount" name="amount" value="<?php echo sanitize($amount); ?>" placeholder="e.g. 1500.00" required autofocus>
                </div>

                <div class="mb-3">
                    <label for="source" class="form-label">Source / Sender</label>
                    <input type="text" class="form-control" id="source" name="source" value="<?php echo sanitize($source); ?>" placeholder="e.g. Salary, Client payment, Bonus" required>
                </div>

                <div class="mb-3">
                    <label for="income_date" class="form-label">Date</label>
                    <input type="date" class="form-control" id="income_date" name="income_date" value="<?php echo sanitize($income_date); ?>" required>
                </div>

                <div class="mb-4">
                    <label for="description" class="form-label">Description (Optional)</label>
                    <textarea class="form-control" id="description" name="description" rows="3" placeholder="Additional details..."><?php echo sanitize($description); ?></textarea>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    <a href="/expense-tracker/dashboard.php" class="btn btn-outline-light">Cancel</a>
                    <button type="submit" class="btn btn-success px-4">Save Income</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
