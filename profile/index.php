<?php
require_once __DIR__ . '/../includes/functions.php';
check_auth();

$user_id = $_SESSION['user_id'];
$db = get_db();

$errors = [];
$success_msg = '';

// Fetch fresh user details
$stmt = $db->prepare("SELECT * FROM users WHERE user_id = :id");
$stmt->execute(['id' => $user_id]);
$user = $stmt->fetch();

if (!$user) {
    set_flash_message('danger', 'User session invalid.');
    header("Location: /expense-tracker/auth/logout.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $errors[] = "CSRF security token mismatch. Please try again.";
    } else {
        
        // 1. UPDATE GENERAL PROFILE DETAILS
        if (isset($_POST['update_profile'])) {
            $fullname = trim($_POST['fullname'] ?? '');
            $email = trim($_POST['email'] ?? '');

            if (empty($fullname)) {
                $errors[] = "Full Name is required.";
            }
            if (empty($email)) {
                $errors[] = "Email is required.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Please enter a valid email address.";
            }

            if (empty($errors)) {
                // Check if email already taken
                $stmt_email = $db->prepare("SELECT user_id FROM users WHERE email = :email AND user_id != :id");
                $stmt_email->execute(['email' => $email, 'id' => $user_id]);
                if ($stmt_email->fetch()) {
                    $errors[] = "A user with this email address already exists.";
                } else {
                    $stmt_upd = $db->prepare("UPDATE users SET fullname = :fullname, email = :email WHERE user_id = :id");
                    try {
                        $stmt_upd->execute([
                            'fullname' => $fullname,
                            'email' => $email,
                            'id' => $user_id
                        ]);
                        $_SESSION['fullname'] = $fullname;
                        $_SESSION['email'] = $email;
                        set_flash_message('success', 'Profile details updated successfully.');
                        header("Location: /expense-tracker/profile/index.php");
                        exit();
                    } catch (PDOException $e) {
                        $errors[] = "Database error: " . $e->getMessage();
                    }
                }
            }
        }

        // 2. CHANGE PASSWORD
        elseif (isset($_POST['change_password'])) {
            $old_password = $_POST['old_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
                $errors[] = "All password fields are required.";
            }
            if (strlen($new_password) < 8) {
                $errors[] = "New password must be at least 8 characters long.";
            }
            if ($new_password !== $confirm_password) {
                $errors[] = "Confirm password does not match new password.";
            }

            if (empty($errors)) {
                // Verify old password
                if (!password_verify($old_password, $user['password'])) {
                    $errors[] = "Incorrect current password.";
                } else {
                    $hashed_pwd = password_hash($new_password, PASSWORD_BCRYPT);
                    $stmt_pwd = $db->prepare("UPDATE users SET password = :password WHERE user_id = :id");
                    try {
                        $stmt_pwd->execute(['password' => $hashed_pwd, 'id' => $user_id]);
                        set_flash_message('success', 'Password changed successfully.');
                        header("Location: /expense-tracker/profile/index.php");
                        exit();
                    } catch (PDOException $e) {
                        $errors[] = "Database error: " . $e->getMessage();
                    }
                }
            }
        }

        // 3. UPLOAD PROFILE PICTURE
        elseif (isset($_POST['upload_pic'])) {
            if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['profile_pic']['tmp_name'];
                $file_name = $_FILES['profile_pic']['name'];
                $file_size = $_FILES['profile_pic']['size'];
                $file_type = $_FILES['profile_pic']['type'];
                
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (!in_array($file_ext, $allowed_exts)) {
                    $errors[] = "Only JPG, JPEG, PNG, and GIF image files are allowed.";
                }
                
                // Max file size: 2MB
                if ($file_size > 2 * 1024 * 1024) {
                    $errors[] = "Maximum file size allowed is 2MB.";
                }
                
                if (empty($errors)) {
                    $upload_dir = __DIR__ . '/../uploads/profile_pics/';
                    
                    // Create directory if it doesn't exist
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    // Generate unique filename
                    $new_file_name = "user_" . $user_id . "_" . time() . "." . $file_ext;
                    $dest_path = $upload_dir . $new_file_name;
                    
                    if (move_uploaded_file($file_tmp, $dest_path)) {
                        // Delete previous profile pic if it exists
                        if (!empty($user['profile_pic'])) {
                            $prev_file = $upload_dir . $user['profile_pic'];
                            if (file_exists($prev_file)) {
                                @unlink($prev_file);
                            }
                        }
                        
                        // Update in database
                        $stmt_pic = $db->prepare("UPDATE users SET profile_pic = :pic WHERE user_id = :id");
                        $stmt_pic->execute(['pic' => $new_file_name, 'id' => $user_id]);
                        
                        $_SESSION['profile_pic'] = $new_file_name;
                        set_flash_message('success', 'Profile picture updated successfully.');
                        header("Location: /expense-tracker/profile/index.php");
                        exit();
                    } else {
                        $errors[] = "Error uploading file. Please check folder permissions.";
                    }
                }
            } else {
                $errors[] = "Please select a valid image file to upload.";
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="row g-4">
    <!-- Left Column: Pic upload & summary -->
    <div class="col-md-4">
        <div class="glass-card p-4 text-center">
            <h5 class="fw-bold mb-4 text-start"><i class="bi bi-person-circle me-2 text-primary"></i>Profile Photo</h5>
            
            <div class="mb-4 text-center">
                <?php if (!empty($user['profile_pic']) && file_exists(__DIR__ . '/../uploads/profile_pics/' . $user['profile_pic'])): ?>
                    <img id="profile_pic_preview" src="/expense-tracker/uploads/profile_pics/<?php echo $user['profile_pic']; ?>" class="profile-pic-lg mb-3" alt="Profile">
                <?php else: ?>
                    <div class="profile-pic-lg bg-primary d-inline-flex justify-content-center align-items-center mb-3 text-white font-weight-bold" style="font-size:3rem; width:120px; height:120px; border-radius:50%;">
                        <?php echo strtoupper(substr($user['fullname'], 0, 1)); ?>
                    </div>
                <?php endif; ?>
                <h6 class="fw-bold mb-0"><?php echo sanitize($user['fullname']); ?></h6>
                <small class="text-secondary"><?php echo sanitize($user['email']); ?></small>
                <div class="mt-2">
                    <span class="badge rounded-pill <?php echo $user['role'] === 'admin' ? 'bg-warning text-dark' : 'bg-primary'; ?> px-3">
                        <?php echo ucfirst($user['role']); ?>
                    </span>
                </div>
            </div>

            <!-- Upload form -->
            <form method="POST" action="" enctype="multipart/form-data" class="border-top border-secondary border-opacity-10 pt-4">
                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                
                <div class="mb-3">
                    <input class="form-control form-control-sm" type="file" id="profile_pic_input" name="profile_pic" accept="image/*" required>
                    <div class="form-text text-secondary small text-start">Max size: 2MB. Format: JPG, PNG, GIF</div>
                </div>
                
                <div class="d-grid">
                    <button type="submit" name="upload_pic" class="btn btn-sm btn-primary">Upload Photo</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Right Column: Settings Forms -->
    <div class="col-md-8">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger mb-4" role="alert">
                <ul class="mb-0 small">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo sanitize($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Edit Profile Form -->
        <div class="glass-card p-4 mb-4">
            <h5 class="fw-bold mb-4"><i class="bi bi-person-gear me-2 text-primary"></i>Profile Settings</h5>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="fullname" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="fullname" name="fullname" value="<?php echo sanitize($user['fullname']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo sanitize($user['email']); ?>" required>
                    </div>
                </div>
                
                <div class="mt-4 text-end">
                    <button type="submit" name="update_profile" class="btn btn-primary px-4">Save Details</button>
                </div>
            </form>
        </div>

        <!-- Change Password Form -->
        <div class="glass-card p-4">
            <h5 class="fw-bold mb-4"><i class="bi bi-key me-2 text-primary"></i>Change Password</h5>
            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo get_csrf_token(); ?>">
                
                <div class="mb-3">
                    <label for="old_password" class="form-label">Current Password</label>
                    <input type="password" class="form-control" id="old_password" name="old_password" required>
                </div>
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="new_password" class="form-label">New Password (Min. 8 characters)</label>
                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                    </div>
                    <div class="col-md-6">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                    </div>
                </div>
                
                <div class="mt-4 text-end">
                    <button type="submit" name="change_password" class="btn btn-outline-primary px-4">Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . '/../includes/footer.php';
?>
