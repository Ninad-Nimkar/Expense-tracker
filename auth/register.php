<?php
require_once __DIR__ . '/../includes/functions.php';

// Redirect if already logged in
if (is_logged_in()) {
    header("Location: /expense-tracker/dashboard.php");
    exit();
}

$errors = [];
$fullname = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF verification
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "CSRF security token mismatch. Please try again.";
    } else {
        $fullname = trim($_POST['fullname'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Form validations
        if (empty($fullname)) {
            $errors[] = "Full Name is required.";
        }
        if (empty($email)) {
            $errors[] = "Email is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        }
        if (empty($password)) {
            $errors[] = "Password is required.";
        } elseif (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters long.";
        }
        if ($password !== $confirm_password) {
            $errors[] = "Passwords do not match.";
        }

        // Database duplicate check
        if (empty($errors)) {
            $db = get_db();
            $stmt = $db->prepare("SELECT user_id FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            if ($stmt->fetch()) {
                $errors[] = "A user with this email address already exists.";
            } else {
                // Hashing password
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                
                // Save user to database
                $stmt = $db->prepare("INSERT INTO users (fullname, email, password, role) VALUES (:fullname, :email, :password, 'user')");
                try {
                    $stmt->execute([
                        'fullname' => $fullname,
                        'email' => $email,
                        'password' => $hashed_password
                    ]);
                    
                    set_flash_message('success', 'Registration successful! You can now log in.');
                    header("Location: /expense-tracker/auth/login.php");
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

<div class="row justify-content-center my-5">
    <div class="col-md-6 col-lg-5">
        <div class="glass-card p-5">
            <h2 class="fw-bold text-center mb-4"><i class="bi bi-person-plus me-2 text-primary"></i>Create Account</h2>
            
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
                    <label for="fullname" class="form-label">Full Name</label>
                    <input type="text" class="form-control" id="fullname" name="fullname" value="<?php echo sanitize($fullname); ?>" required>
                </div>
                
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?php echo sanitize($email); ?>" required>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Password (Min. 8 characters)</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                </div>
                
                <div class="mb-4">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                </div>
                
                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-primary">Sign Up</button>
                </div>
                
                <div class="text-center small text-secondary">
                    Already have an account? <a href="/expense-tracker/auth/login.php" class="text-primary text-decoration-none">Login here</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
