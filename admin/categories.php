<?php
require_once __DIR__ . '/../includes/functions.php';
check_admin();

$db = get_db();
$errors = [];
$category_name = '';
$edit_id = 0;
$edit_name = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "CSRF security token mismatch.";
    } else {
        // ADD GLOBAL CATEGORY
        if (isset($_POST['add_category'])) {
            $category_name = trim($_POST['category_name'] ?? '');
            if (empty($category_name)) {
                $errors[] = "Category name is required.";
            } else {
                // Check duplicate (global)
                $stmt = $db->prepare("SELECT category_id FROM categories WHERE LOWER(category_name) = LOWER(:name) AND user_id IS NULL");
                $stmt->execute(['name' => $category_name]);
                if ($stmt->fetch()) {
                    $errors[] = "This global category already exists.";
                } else {
                    $stmt = $db->prepare("INSERT INTO categories (category_name, user_id) VALUES (:name, NULL)");
                    try {
                        $stmt->execute(['name' => $category_name]);
                        set_flash_message('success', "Global Category '{$category_name}' added successfully.");
                        header("Location: /expense-tracker/admin/categories.php");
                        exit();
                    } catch (PDOException $e) {
                        $errors[] = "Error: " . $e->getMessage();
                    }
                }
            }
        }
        
        // EDIT GLOBAL CATEGORY
        elseif (isset($_POST['edit_category'])) {
            $edit_id = intval($_POST['edit_id'] ?? 0);
            $edit_name = trim($_POST['edit_name'] ?? '');

            if ($edit_id <= 0 || empty($edit_name)) {
                $errors[] = "Category name cannot be empty.";
            } else {
                // Verify global category
                $stmt = $db->prepare("SELECT category_id FROM categories WHERE category_id = :id AND user_id IS NULL");
                $stmt->execute(['id' => $edit_id]);
                if (!$stmt->fetch()) {
                    $errors[] = "This is not a global category or was not found.";
                } else {
                    // Check duplicate
                    $stmt = $db->prepare("SELECT category_id FROM categories WHERE LOWER(category_name) = LOWER(:name) AND user_id IS NULL AND category_id != :id");
                    $stmt->execute(['name' => $edit_name, 'id' => $edit_id]);
                    if ($stmt->fetch()) {
                        $errors[] = "A global category with that name already exists.";
                    } else {
                        $stmt = $db->prepare("UPDATE categories SET category_name = :name WHERE category_id = :id AND user_id IS NULL");
                        try {
                            $stmt->execute(['name' => $edit_name, 'id' => $edit_id]);
                            set_flash_message('success', "Global category updated successfully.");
                            header("Location: /expense-tracker/admin/categories.php");
                            exit();
                        } catch (PDOException $e) {
                            $errors[] = "Error: " . $e->getMessage();
                        }
                    }
                }
            }
        }
    }
}

// Handle GET Delete Action
if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $del_id = intval($_GET['id'] ?? 0);
    $token = $_GET['csrf_token'] ?? '';
    
    if (empty($token) || !verify_csrf_token($token)) {
        set_flash_message('danger', 'CSRF security token mismatch.');
    } elseif ($del_id > 0) {
        $stmt = $db->prepare("SELECT category_id, category_name FROM categories WHERE category_id = :id AND user_id IS NULL");
        $stmt->execute(['id' => $del_id]);
        $cat = $stmt->fetch();
        
        if ($cat) {
            $stmt = $db->prepare("DELETE FROM categories WHERE category_id = :id AND user_id IS NULL");
            try {
                $stmt->execute(['id' => $del_id]);
                set_flash_message('success', "Global Category '{$cat['category_name']}' and its related user expenses deleted successfully.");
            } catch (PDOException $e) {
                set_flash_message('danger', "Error: " . $e->getMessage());
            }
        } else {
            set_flash_message('danger', 'Global category not found.');
        }
    }
    header("Location: /expense-tracker/admin/categories.php");
    exit();
}

// Fetch global categories
$stmt = $db->prepare("SELECT * FROM categories WHERE user_id IS NULL ORDER BY category_name ASC");
$stmt->execute();
$global_categories = $stmt->fetchAll();

// Edit Mode Check
$edit_mode = false;
if (isset($_GET['action']) && $_GET['action'] === 'edit') {
    $target_id = intval($_GET['id'] ?? 0);
    if ($target_id > 0) {
        $stmt = $db->prepare("SELECT * FROM categories WHERE category_id = :id AND user_id IS NULL");
        $stmt->execute(['id' => $target_id]);
        $target_cat = $stmt->fetch();
        if ($target_cat) {
            $edit_mode = true;
            $edit_id = $target_cat['category_id'];
            $edit_name = $target_cat['category_name'];
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <!-- Admin Menu (Sidebar) -->
    <div class="col-md-3">
        <div class="glass-card p-4">
            <h5 class="fw-bold mb-3 text-warning"><i class="bi bi-shield-lock me-2"></i>Admin Actions</h5>
            <div class="list-group list-group-flush bg-transparent">
                <a href="/expense-tracker/admin/dashboard.php" class="list-group-item list-group-item-action bg-transparent text-secondary hover-bg border-0 rounded-3 mb-1">
                    <i class="bi bi-speedometer me-2"></i>Admin Dashboard
                </a>
                <a href="/expense-tracker/admin/users.php" class="list-group-item list-group-item-action bg-transparent text-secondary hover-bg border-0 rounded-3 mb-1">
                    <i class="bi bi-people me-2"></i>Manage Users
                </a>
                <a href="/expense-tracker/admin/categories.php" class="list-group-item list-group-item-action bg-transparent text-white active border-0 rounded-3">
                    <i class="bi bi-tags me-2"></i>Global Categories
                </a>
            </div>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="col-md-9">
        <div class="row g-4">
            <!-- Form Card -->
            <div class="col-md-5">
                <?php if ($edit_mode): ?>
                    <div class="glass-card p-4 border-start border-info border-4 mb-4">
                        <h5 class="fw-bold mb-3 text-info"><i class="bi bi-pencil-square me-2"></i>Edit Global Category</h5>
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                            <input type="hidden" name="edit_id" value="<?php echo $edit_id; ?>">
                            
                            <div class="mb-3">
                                <label for="edit_name" class="form-label">Category Name</label>
                                <input type="text" class="form-control" id="edit_name" name="edit_name" value="<?php echo sanitize($edit_name); ?>" required autofocus>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="/expense-tracker/admin/categories.php" class="btn btn-outline-light">Cancel</a>
                                <button type="submit" name="edit_category" class="btn btn-primary">Update</button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <div class="glass-card p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Global Category</h5>
                    
                    <?php if (!empty($errors) && !isset($_POST['edit_category'])): ?>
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
                        
                        <div class="mb-4">
                            <label for="category_name" class="form-label">Category Name</label>
                            <input type="text" class="form-control" id="category_name" name="category_name" value="<?php echo sanitize($category_name); ?>" placeholder="e.g. Subscriptions, Travel" required>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" name="add_category" class="btn btn-primary">Add Category</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- List Card -->
            <div class="col-md-7">
                <div class="glass-card p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-list-task me-2 text-primary"></i>Global Categories</h5>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Category Name</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($global_categories as $cat): ?>
                                    <tr>
                                        <td class="align-middle fw-bold"><?php echo sanitize($cat['category_name']); ?></td>
                                        <td class="text-end">
                                            <a href="/expense-tracker/admin/categories.php?action=edit&id=<?php echo $cat['category_id']; ?>" class="btn btn-sm btn-outline-info me-1" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="/expense-tracker/admin/categories.php?action=delete&id=<?php echo $cat['category_id']; ?>&csrf_token=<?php echo get_csrf_token(); ?>" class="btn btn-sm btn-outline-danger confirm-delete" data-confirm-message="Warning: Deleting a global category will delete all user expenses associated with it. Proceed?" title="Delete">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
