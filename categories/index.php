<?php
require_once __DIR__ . '/../includes/functions.php';
check_auth();

$user_id = $_SESSION['user_id'];
$db = get_db();

$errors = [];
$category_name = '';
$edit_id = 0;
$edit_name = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "CSRF security token mismatch. Please try again.";
    } else {
        // ADD CATEGORY
        if (isset($_POST['add_category'])) {
            $category_name = trim($_POST['category_name'] ?? '');
            if (empty($category_name)) {
                $errors[] = "Category name is required.";
            } else {
                // Check duplicate (global or specific to this user)
                $stmt = $db->prepare("
                    SELECT category_id FROM categories 
                    WHERE LOWER(category_name) = LOWER(:name) AND (user_id IS NULL OR user_id = :user_id)
                ");
                $stmt->execute(['name' => $category_name, 'user_id' => $user_id]);
                if ($stmt->fetch()) {
                    $errors[] = "This category already exists.";
                } else {
                    $stmt = $db->prepare("INSERT INTO categories (category_name, user_id) VALUES (:name, :user_id)");
                    try {
                        $stmt->execute(['name' => $category_name, 'user_id' => $user_id]);
                        set_flash_message('success', "Category '{$category_name}' added successfully.");
                        header("Location: /expense-tracker/categories/index.php");
                        exit();
                    } catch (PDOException $e) {
                        $errors[] = "Error adding category: " . $e->getMessage();
                    }
                }
            }
        }
        
        // EDIT CATEGORY
        elseif (isset($_POST['edit_category'])) {
            $edit_id = intval($_POST['edit_id'] ?? 0);
            $edit_name = trim($_POST['edit_name'] ?? '');

            if ($edit_id <= 0 || empty($edit_name)) {
                $errors[] = "Category name cannot be empty.";
            } else {
                // Verify user created this category
                $stmt = $db->prepare("SELECT category_id FROM categories WHERE category_id = :id AND user_id = :user_id");
                $stmt->execute(['id' => $edit_id, 'user_id' => $user_id]);
                if (!$stmt->fetch()) {
                    $errors[] = "You do not have permission to edit this category.";
                } else {
                    // Check duplicate
                    $stmt = $db->prepare("
                        SELECT category_id FROM categories 
                        WHERE LOWER(category_name) = LOWER(:name) AND (user_id IS NULL OR user_id = :user_id) AND category_id != :id
                    ");
                    $stmt->execute(['name' => $edit_name, 'user_id' => $user_id, 'id' => $edit_id]);
                    if ($stmt->fetch()) {
                        $errors[] = "A category with that name already exists.";
                    } else {
                        $stmt = $db->prepare("UPDATE categories SET category_name = :name WHERE category_id = :id AND user_id = :user_id");
                        try {
                            $stmt->execute(['name' => $edit_name, 'id' => $edit_id, 'user_id' => $user_id]);
                            set_flash_message('success', "Category updated successfully.");
                            header("Location: /expense-tracker/categories/index.php");
                            exit();
                        } catch (PDOException $e) {
                            $errors[] = "Error updating category: " . $e->getMessage();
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
        // Verify user ownership
        $stmt = $db->prepare("SELECT category_id, category_name FROM categories WHERE category_id = :id AND user_id = :user_id");
        $stmt->execute(['id' => $del_id, 'user_id' => $user_id]);
        $cat = $stmt->fetch();
        
        if ($cat) {
            // Delete custom category
            $stmt = $db->prepare("DELETE FROM categories WHERE category_id = :id AND user_id = :user_id");
            try {
                $stmt->execute(['id' => $del_id, 'user_id' => $user_id]);
                set_flash_message('success', "Category '{$cat['category_name']}' and its related expenses deleted successfully.");
            } catch (PDOException $e) {
                set_flash_message('danger', "Error deleting category: " . $e->getMessage());
            }
        } else {
            set_flash_message('danger', 'Category not found or you do not have permission to delete it.');
        }
    }
    header("Location: /expense-tracker/categories/index.php");
    exit();
}

// Fetch default/global categories
$stmt = $db->prepare("SELECT * FROM categories WHERE user_id IS NULL ORDER BY category_name ASC");
$stmt->execute();
$global_categories = $stmt->fetchAll();

// Fetch custom user categories
$stmt = $db->prepare("SELECT * FROM categories WHERE user_id = :user_id ORDER BY category_name ASC");
$stmt->execute(['user_id' => $user_id]);
$custom_categories = $stmt->fetchAll();

// Check if we are editing via GET parameter (triggers modal/form autofill)
$edit_mode = false;
if (isset($_GET['action']) && $_GET['action'] === 'edit') {
    $target_id = intval($_GET['id'] ?? 0);
    if ($target_id > 0) {
        $stmt = $db->prepare("SELECT * FROM categories WHERE category_id = :id AND user_id = :user_id");
        $stmt->execute(['id' => $target_id, 'user_id' => $user_id]);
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
    <!-- Category Creation Form -->
    <div class="col-md-5">
        <?php if ($edit_mode): ?>
            <div class="glass-card p-4 border-start border-info border-4 mb-4">
                <h5 class="fw-bold mb-3 text-info"><i class="bi bi-pencil-square me-2"></i>Edit Category</h5>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                    <input type="hidden" name="edit_id" value="<?php echo $edit_id; ?>">
                    
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Category Name</label>
                        <input type="text" class="form-control" id="edit_name" name="edit_name" value="<?php echo sanitize($edit_name); ?>" required autofocus>
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="/expense-tracker/categories/index.php" class="btn btn-outline-light">Cancel</a>
                        <button type="submit" name="edit_category" class="btn btn-primary">Update Category</button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <div class="glass-card p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-tag me-2 text-primary"></i>Create Custom Category</h5>
            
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
                    <input type="text" class="form-control" id="category_name" name="category_name" value="<?php echo sanitize($category_name); ?>" placeholder="e.g. Subscriptions, Gym, Pet Care" required>
                </div>
                
                <div class="d-grid">
                    <button type="submit" name="add_category" class="btn btn-primary">Add Category</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Categories List -->
    <div class="col-md-7">
        <div class="glass-card p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-list-task me-2 text-primary"></i>Category Management</h5>
            
            <ul class="nav nav-tabs mb-3" id="categoryTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active py-2 border-0" id="custom-tab" data-bs-toggle="tab" data-bs-target="#custom-tab-pane" type="button" role="tab" aria-controls="custom-tab-pane" aria-selected="true">
                        Custom Categories (<?php echo count($custom_categories); ?>)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link py-2 border-0" id="default-tab" data-bs-toggle="tab" data-bs-target="#default-tab-pane" type="button" role="tab" aria-controls="default-tab-pane" aria-selected="false">
                        Default Categories (<?php echo count($global_categories); ?>)
                    </button>
                </li>
            </ul>
            
            <div class="tab-content" id="categoryTabsContent">
                <!-- Custom Categories -->
                <div class="tab-pane fade show active" id="custom-tab-pane" role="tabpanel" aria-labelledby="custom-tab" tabindex="0">
                    <?php if (empty($custom_categories)): ?>
                        <p class="text-secondary small my-4 text-center">You haven't created any custom categories yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($custom_categories as $cat): ?>
                                        <tr>
                                            <td class="align-middle fw-bold"><?php echo sanitize($cat['category_name']); ?></td>
                                            <td class="text-end">
                                                <a href="/expense-tracker/categories/index.php?action=edit&id=<?php echo $cat['category_id']; ?>" class="btn btn-sm btn-outline-info me-1" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="/expense-tracker/categories/index.php?action=delete&id=<?php echo $cat['category_id']; ?>&csrf_token=<?php echo get_csrf_token(); ?>" class="btn btn-sm btn-outline-danger confirm-delete" data-confirm-message="Warning: Deleting this category will delete all expenses associated with it. Continue?" title="Delete">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Default Categories -->
                <div class="tab-pane fade" id="default-tab-pane" role="tabpanel" aria-labelledby="default-tab" tabindex="0">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th class="text-end">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($global_categories as $cat): ?>
                                    <tr>
                                        <td class="align-middle"><?php echo sanitize($cat['category_name']); ?></td>
                                        <td class="text-end text-muted small"><span class="badge bg-secondary rounded-pill px-2">Read-only System Category</span></td>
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
