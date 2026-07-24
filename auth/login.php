<?php
require_once __DIR__ . '/../includes/functions.php';

// Redirect if already logged in
if (is_logged_in()) {
    header("Location: /expense-tracker/dashboard.php");
    exit();
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF verification
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "CSRF security token mismatch. Please try again.";
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email)) {
            $errors[] = "Email is required.";
        }
        if (empty($password)) {
            $errors[] = "Password is required.";
        }

        if (empty($errors)) {
            $db = get_db();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['profile_pic'] = $user['profile_pic'];

                set_flash_message('success', "Welcome back, " . $user['fullname'] . "!");
                
                // Redirect user based on role or simple dashboard
                if ($user['role'] === 'admin') {
                    header("Location: /expense-tracker/admin/dashboard.php");
                } else {
                    header("Location: /expense-tracker/dashboard.php");
                }
                exit();
            } else {
                $errors[] = "Invalid email or password.";
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center my-5">
    <div class="col-md-6 col-lg-5">
        <div class="glass-card p-5">
            <h2 class="fw-bold text-center mb-4"><i class="bi bi-box-arrow-in-right me-2 text-primary"></i>Sign In</h2>
            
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
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?php echo sanitize($email); ?>" required autofocus>
                </div>
                
                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                
                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-primary">Login</button>
                </div>
                
                <div class="text-center small text-secondary mb-3">
                    Don't have an account? <a href="/expense-tracker/auth/register.php" class="text-primary text-decoration-none">Register here</a>
                </div>

                <div class="text-center border-top border-secondary border-opacity-10 pt-3 small text-secondary">
                    <p class="mb-1"><strong>Quick Login Credentials:</strong></p>
                    <ul class="list-unstyled mb-0">
                        <li>Demo User: <code class="text-info">demo@expensetracker.com</code> / <code class="text-info">user123</code></li>
                        <li>Admin User: <code class="text-info">admin@expensetracker.com</code> / <code class="text-info">admin123</code></li>
                    </ul>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
