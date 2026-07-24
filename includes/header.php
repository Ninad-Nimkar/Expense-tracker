<?php
ob_start();
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/functions.php';

// Base path helper
$base_url = '/expense-tracker';
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Expense Tracker</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?php echo $base_url; ?>/assets/css/style.css?v=<?php echo time(); ?>" rel="stylesheet">
</head>
<body>

    <!-- Navigation Header -->
    <nav class="navbar navbar-expand-lg sticky-top">
        <div class="container">
            <a class="navbar-brand" href="<?php echo $base_url; ?>/index.php">
                <i class="bi bi-wallet2 me-2"></i>ExpenseTracker
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <?php if (is_logged_in()): ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($current_page == 'dashboard.php' && $current_dir == 'expense-tracker') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/dashboard.php">
                                <i class="bi bi-speedometer2 me-1"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($current_page == 'add_income.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/transactions/add_income.php">
                                <i class="bi bi-cash-coin me-1"></i>Add Income
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($current_page == 'add_expense.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/transactions/add_expense.php">
                                <i class="bi bi-cart-dash me-1"></i>Add Expense
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($current_dir == 'categories') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/categories/index.php">
                                <i class="bi bi-tags me-1"></i>Categories
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($current_dir == 'budget') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/budget/index.php">
                                <i class="bi bi-piggy-bank me-1"></i>Budget
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($current_dir == 'reports') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/reports/index.php">
                                <i class="bi bi-file-earmark-bar-graph me-1"></i>Reports
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($current_page == 'index.php' && $current_dir == 'expense-tracker') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/index.php">Home</a>
                        </li>
                    <?php endif; ?>
                </ul>
                <ul class="navbar-nav ms-auto align-items-center">
                    <?php if (is_logged_in()): ?>
                        <?php if (is_admin()): ?>
                            <li class="nav-item">
                                <a class="nav-link btn btn-outline-warning text-warning border-warning me-3 py-1 px-3 <?php echo ($current_dir == 'admin') ? 'active text-dark' : ''; ?>" href="<?php echo $base_url; ?>/admin/dashboard.php">
                                    <i class="bi bi-shield-lock me-1"></i>Admin Panel
                                </a>
                            </li>
                        <?php endif; ?>
                        
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <?php if (!empty($_SESSION['profile_pic']) && file_exists(__DIR__ . '/../uploads/profile_pics/' . $_SESSION['profile_pic'])): ?>
                                    <img src="<?php echo $base_url . '/uploads/profile_pics/' . $_SESSION['profile_pic']; ?>" class="profile-pic-sm me-2" alt="Profile">
                                <?php else: ?>
                                    <div class="profile-pic-sm d-inline-flex justify-content-center align-items-center me-2" style="font-size:0.8rem; background:#eef2ff; color:#4f46e5; font-weight:700;">
                                        <?php echo strtoupper(substr($_SESSION['fullname'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                                <span><?php echo sanitize($_SESSION['fullname']); ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end p-2">
                                <li>
                                    <a class="dropdown-item rounded-3 <?php echo ($current_dir == 'profile') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/profile/index.php">
                                        <i class="bi bi-person me-2"></i>My Profile
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider bg-secondary"></li>
                                <li>
                                    <a class="dropdown-item rounded-3 text-danger" href="<?php echo $base_url; ?>/auth/logout.php">
                                        <i class="bi bi-box-arrow-right me-2"></i>Logout
                                    </a>
                                </li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($current_page == 'login.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/auth/login.php">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link btn btn-primary text-white ms-2 px-3 <?php echo ($current_page == 'register.php') ? 'active' : ''; ?>" href="<?php echo $base_url; ?>/auth/register.php">
                                <i class="bi bi-person-plus me-1"></i>Register
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <div class="container my-4 flex-grow-1">
        <?php display_flash_messages(); ?>
