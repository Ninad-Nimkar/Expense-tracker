    </div> <!-- End container -->

    <footer class="footer mt-auto py-3">
        <div class="container text-center">
            <span class="text-muted">&copy; <?php echo date('Y'); ?> Personal Expense Tracker. All Rights Reserved. Built with PHP & MySQL.</span>
        </div>
    </footer>

    <!-- Bootstrap 5 Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Custom App JavaScript -->
    <script src="/expense-tracker/assets/js/app.js"></script>
</body>
</html>
<?php
ob_end_flush();
?>
