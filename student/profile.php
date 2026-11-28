<?php
// student/profile.php
$page_title = "Student Profile";
$breadcrumb_active = "Profile";

require_once 'includes/header.php';

$success_msg = "";
$error_msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error_msg = "CSRF Token validation failed.";
    } else {
        $student_id = $_SESSION['student_id'];
        
        if (isset($_POST['upload_photo'])) {
            // Upload photo logic
            if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['profile_pic']['tmp_name'];
                $file_name = $_FILES['profile_pic']['name'];
                $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];

                if (in_array($ext, $allowed)) {
                    $new_name = 'student_' . $student_id . '_' . time() . '.' . $ext;
                    $dest = '../assets/uploads/' . $new_name;

                    if (move_uploaded_file($file_tmp, $dest)) {
                        try {
                            $stmt = $pdo->prepare("UPDATE students SET profile_pic = ? WHERE id = ?");
                            $stmt->execute([$new_name, $student_id]);
                            
                            // Update session
                            $_SESSION['profile_pic'] = $new_name;
                            $success_msg = "Profile photo updated successfully!";
                        } catch (PDOException $e) {
                            $error_msg = "Database update failed: " . $e->getMessage();
                        }
                    } else {
                        $error_msg = "Failed to save file on server.";
                    }
                } else {
                    $error_msg = "Unsupported file format. Allowed: JPG, PNG, GIF.";
                }
            } else {
                $error_msg = "Please choose a valid photo file to upload.";
            }
        } elseif (isset($_POST['change_password'])) {
            // Change password logic
            $current_password = $_POST['current_password'];
            $new_password = $_POST['new_password'];
            $confirm_password = $_POST['confirm_password'];

            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                $error_msg = "All password fields are required.";
            } elseif ($new_password !== $confirm_password) {
                $error_msg = "New passwords do not match.";
            } elseif (strlen($new_password) < 6) {
                $error_msg = "New password must be at least 6 characters long.";
            } else {
                // Verify current password first
                $stmt = $pdo->prepare("SELECT password_hash FROM students WHERE id = ? LIMIT 1");
                $stmt->execute([$student_id]);
                $student = $stmt->fetch();

                if ($student && password_verify($current_password, $student['password_hash'])) {
                    // Update password
                    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    try {
                        $update_stmt = $pdo->prepare("UPDATE students SET password_hash = ? WHERE id = ?");
                        $update_stmt->execute([$new_hash, $student_id]);
                        $success_msg = "Password updated successfully!";
                    } catch (PDOException $e) {
                        $error_msg = "Failed to update password. Please try again.";
                    }
                } else {
                    $error_msg = "Incorrect current password.";
                }
            }
        }
    }
}
$csrf_token = generate_csrf_token();
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="glass-card p-4">
            <h2 class="mb-2"><i class="fas fa-user-gear text-teal me-2" style="color: #0F766E;"></i>Student Profile Settings</h2>
            <p class="text-secondary mb-0">View your academic registrations and manage your portal security credentials.</p>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Profile Info Card -->
    <div class="col-lg-6">
        <div class="glass-card p-4 h-100">
            <h4 class="mb-4">Academic Details</h4>
            
            <div class="text-center mb-4 pb-3 border-bottom">
                <div class="avatar-container d-inline-block position-relative mb-2">
                    <?php if (!empty($_SESSION['profile_pic'])): ?>
                        <img src="../assets/uploads/<?php echo $_SESSION['profile_pic']; ?>" class="rounded-circle shadow-sm" width="80" height="80" alt="Profile pic">
                    <?php else: ?>
                        <div class="bg-teal text-white rounded-circle shadow-sm d-flex align-items-center justify-content-center mx-auto" style="width:80px; height:80px; font-size:2rem; background-color:#0F766E;">
                            <?php echo strtoupper(substr($_SESSION['student_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <h5><?php echo sanitize_html($_SESSION['student_name']); ?></h5>
                <span class="badge badge-custom badge-teal mb-3"><?php echo sanitize_html($_SESSION['student_number']); ?></span>
                
                <!-- Photo upload form -->
                <form action="profile.php" method="POST" enctype="multipart/form-data" class="d-flex justify-content-center gap-2 mt-2 align-items-center max-width-300 mx-auto">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="upload_photo" value="1">
                    <input class="form-control form-control-sm rounded-3" type="file" name="profile_pic" accept="image/*" required style="max-width: 180px;">
                    <button type="submit" class="btn btn-primary-custom btn-sm py-1 px-2" style="font-size:0.75rem;"><i class="fas fa-upload"></i></button>
                </form>
            </div>

            <div class="d-flex flex-column gap-3">
                <div class="d-flex justify-content-between">
                    <span class="text-secondary small fw-bold">UNIVERSITY EMAIL</span>
                    <span class="text-dark fw-semibold"><?php echo sanitize_html($_SESSION['student_email']); ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-secondary small fw-bold">DEPARTMENT</span>
                    <span class="text-dark fw-semibold"><?php echo sanitize_html($_SESSION['department_name']); ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-secondary small fw-bold">ENROLLMENT YEAR</span>
                    <span class="text-dark fw-semibold"><?php echo sanitize_html($_SESSION['enrollment_year']); ?></span>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-secondary small fw-bold">PORTAL STATUS</span>
                    <span class="text-success fw-bold"><i class="fas fa-circle-check me-1"></i>Active</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Password Change Card -->
    <div class="col-lg-6">
        <div class="glass-card p-4 h-100">
            <h4 class="mb-3">Security & Password Update</h4>
            <p class="text-secondary small mb-4">Ensure your student account remains protected by keeping your password updated regularly.</p>
            
            <?php if (!empty($success_msg)): ?>
                <div class="alert alert-success" role="alert">
                    <i class="fas fa-circle-check me-2"></i><?php echo sanitize_html($success_msg); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($error_msg)): ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-triangle-exclamation me-2"></i><?php echo sanitize_html($error_msg); ?>
                </div>
            <?php endif; ?>

            <form action="profile.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="change_password" value="1">
                
                <div class="mb-3">
                    <label class="form-label text-secondary small fw-bold">CURRENT PASSWORD</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control border-start-0 border-end-0" name="current_password" required>
                        <button class="btn btn-outline-secondary bg-white border-start-0 text-muted rounded-end-3 password-toggle-btn" type="button" style="border-color: #dee2e6;">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-secondary small fw-bold">NEW PASSWORD</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control border-start-0 border-end-0" name="new_password" placeholder="Min 6 characters" required>
                        <button class="btn btn-outline-secondary bg-white border-start-0 text-muted rounded-end-3 password-toggle-btn" type="button" style="border-color: #dee2e6;">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label text-secondary small fw-bold">CONFIRM NEW PASSWORD</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control border-start-0 border-end-0" name="confirm_password" placeholder="Repeat new password" required>
                        <button class="btn btn-outline-secondary bg-white border-start-0 text-muted rounded-end-3 password-toggle-btn" type="button" style="border-color: #dee2e6;">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary-custom w-100 py-3">
                    Update Password <i class="fas fa-shield-halved ms-1"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
