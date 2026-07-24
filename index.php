<?php
require_once __DIR__ . '/includes/header.php';
?>

<div class="row align-items-center hero-gradient py-5 rounded-4 px-4 my-4">
    <div class="col-lg-6 mb-4 mb-lg-0">
        <h1 class="display-4 fw-bold mb-3">Take Control of Your <span class="text-primary">Personal Finances</span></h1>
        <p class="lead text-secondary mb-4">Track your daily income, manage your expenses, set monthly budgets, and analyze your habits with beautiful, interactive visualizations.</p>
        <?php if (is_logged_in()): ?>
            <a href="/expense-tracker/dashboard.php" class="btn btn-primary btn-lg px-4 me-md-2">
                <i class="bi bi-speedometer2 me-2"></i>Go to Dashboard
            </a>
        <?php else: ?>
            <a href="/expense-tracker/auth/register.php" class="btn btn-primary btn-lg px-4 me-md-2">
                <i class="bi bi-person-plus me-2"></i>Get Started
            </a>
            <a href="/expense-tracker/auth/login.php" class="btn btn-outline-light btn-lg px-4">
                <i class="bi bi-box-arrow-in-right me-2"></i>Login
            </a>
        <?php endif; ?>
    </div>
    <div class="col-lg-6 text-center">
        <!-- Floating glassmorphism card for visual accent -->
        <div class="glass-card p-5 d-inline-block text-start mx-auto pulsate" style="max-width: 450px;">
            <div class="d-flex align-items-center mb-4">
                <div class="bg-primary bg-opacity-25 p-3 rounded-3 me-3 text-primary">
                    <i class="bi bi-piggy-bank fs-2"></i>
                </div>
                <div>
                    <h5 class="mb-0 fw-bold">Smart Saving</h5>
                    <small class="text-secondary">Set monthly budget thresholds</small>
                </div>
            </div>
            
            <div class="progress mb-3 bg-secondary bg-opacity-20" style="height: 10px;">
                <div class="progress-bar bg-primary" role="progressbar" style="width: 65%;" aria-valuenow="65" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
            <div class="d-flex justify-content-between mb-4 small text-secondary">
                <span>Spent: $650.00</span>
                <span>Budget: $1,000.00</span>
            </div>

            <div class="d-flex align-items-center text-success border-top border-secondary border-opacity-10 pt-3">
                <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                <span>You are within 65% of your budget. Keep it up!</span>
            </div>
        </div>
    </div>
</div>

<div class="row text-center mt-5 g-4">
    <div class="col-md-4">
        <div class="glass-card p-4 h-100">
            <div class="text-primary fs-1 mb-3"><i class="bi bi-shield-check"></i></div>
            <h4 class="fw-bold mb-2">Secure Accounts</h4>
            <p class="text-secondary small mb-0">Industry-standard password hashing, CSRF token validation, and SQL injection protections to keep your data safe.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="glass-card p-4 h-100">
            <div class="text-info fs-1 mb-3"><i class="bi bi-pie-chart"></i></div>
            <h4 class="fw-bold mb-2">Visual Analytics</h4>
            <p class="text-secondary small mb-0">Analyze your spending habits by categories using dynamically generated interactive Pie, Bar, and Line charts powered by Chart.js.</p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="glass-card p-4 h-100">
            <div class="text-warning fs-1 mb-3"><i class="bi bi-filetype-pdf"></i></div>
            <h4 class="fw-bold mb-2">Data Export</h4>
            <p class="text-secondary small mb-0">Generate daily, weekly, monthly, or yearly financial reports and instantly export them as PDF, Excel, or CSV files.</p>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
