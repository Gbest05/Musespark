<?php
// admin/admins.php
$page_title = "Manage Admins";
$breadcrumb_active = "Administrators";

require_once 'includes/header.php';

$error = "";
$success_msg = "";

$current_admin_id = $_SESSION['admin_id'];

// 1. Process Actions (Create Admin / Change Own Password)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token validation failed.";
    } else {
        if (isset($_POST['create_admin'])) {
            $username = sanitize_input($_POST['username']);
            $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
            $full_name = sanitize_input($_POST['full_name']);
            $role = sanitize_input($_POST['role']);
            $pwd = $_POST['password'];
            $confirm_pwd = $_POST['confirm_password'];

            if (empty($username) || empty($email) || empty($full_name) || empty($pwd)) {
                $error = "All fields are required.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Please enter a valid email address.";
            } elseif ($pwd !== $confirm_pwd) {
                $error = "Passwords do not match.";
            } elseif (strlen($pwd) < 6) {
                $error = "Password must be at least 6 characters long.";
            } else {
                // Check unique username or email
                try {
                    $chk = $pdo->prepare("SELECT id FROM admin WHERE username = ? OR email = ? LIMIT 1");
                    $chk->execute([$username, $email]);
                    
                    if ($chk->fetch()) {
                        $error = "Username or Email already registered.";
                    } else {
                        // Insert new admin
                        $hash = password_hash($pwd, PASSWORD_DEFAULT);
                        $ins = $pdo->prepare("INSERT INTO admin (username, email, password_hash, full_name, role) VALUES (?, ?, ?, ?, ?)");
                        $ins->execute([$username, $email, $hash, $full_name, $role]);
                        set_flash_message('success', "Administrator account '{$username}' created successfully.");
                        header("Location: admins.php");
                        exit;
                    }
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        } elseif (isset($_POST['change_password'])) {
            $curr_pwd = $_POST['current_password'];
            $new_pwd = $_POST['new_password'];
            $confirm_new_pwd = $_POST['confirm_new_password'];

            if (empty($curr_pwd) || empty($new_pwd) || empty($confirm_new_pwd)) {
                $error = "All password fields are required.";
            } elseif ($new_pwd !== $confirm_new_pwd) {
                $error = "New passwords do not match.";
            } elseif (strlen($new_pwd) < 6) {
                $error = "New password must be at least 6 characters long.";
            } else {
                // Verify current password
                try {
                    $stmt = $pdo->prepare("SELECT password_hash FROM admin WHERE id = ? LIMIT 1");
                    $stmt->execute([$current_admin_id]);
                    $adm = $stmt->fetch();

                    if ($adm && password_verify($curr_pwd, $adm['password_hash'])) {
                        // Update password
                        $new_hash = password_hash($new_pwd, PASSWORD_DEFAULT);
                        $upd = $pdo->prepare("UPDATE admin SET password_hash = ? WHERE id = ?");
                        $upd->execute([$new_hash, $current_admin_id]);
                        set_flash_message('success', 'Your password has been changed successfully.');
                        header("Location: admins.php");
                        exit;
                    } else {
                        $error = "Incorrect current password.";
                    }
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        }
    }
}

// Fetch all administrators
try {
    $list_stmt = $pdo->query("SELECT id, username, email, full_name, role, created_at, profile_pic FROM admin ORDER BY username ASC");
    $admins = $list_stmt->fetchAll();
} catch (PDOException $e) {
    $admins = [];
}

$csrf_token = generate_csrf_token();
?>

<!-- Title Banner -->
<div class="row mb-4 align-items-center">
    <div class="col-12">
        <h2 class="mb-1 text-dark"><i class="fas fa-user-shield text-teal me-2" style="color:#0F766E;"></i>Manage Administrators</h2>
        <p class="text-secondary small mb-0">Create new administrator profiles and manage security parameters.</p>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger mb-4"><?php echo sanitize_html($error); ?></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Left Panel: Change Password and Create Admin Form -->
    <div class="col-lg-6">
        
        <!-- Create Admin Account -->
        <div class="glass-card p-4 mb-4">
            <h4 class="mb-3">Create Administrator Account</h4>
            <form action="admins.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <input type="hidden" name="create_admin" value="1">
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">USERNAME</label>
                        <input type="text" class="form-control rounded-3" name="username" placeholder="e.g. director2" required autocomplete="off">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">FULL NAME</label>
                        <input type="text" class="form-control rounded-3" name="full_name" placeholder="e.g. Jane Watson" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label text-secondary small fw-bold">EMAIL ADDRESS</label>
                        <input type="email" class="form-control rounded-3" name="email" placeholder="e.g. jane@musespark.edu" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">ROLE</label>
                        <select class="form-select rounded-3" name="role" required>
                            <option value="administrator">System Administrator</option>
                            <option value="moderator">Content Moderator</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label text-secondary small fw-bold">TEMPORARY PASSWORD</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control border-start-0 border-end-0" name="password" placeholder="Min 6 characters" required>
                            <button class="btn btn-outline-secondary bg-white border-start-0 text-muted rounded-end-3 password-toggle-btn" type="button" style="border-color: #dee2e6;">
                                <i class="far fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6 ms-auto">
                        <label class="form-label text-secondary small fw-bold">CONFIRM PASSWORD</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control border-start-0 border-end-0" name="confirm_password" placeholder="Repeat password" required>
                            <button class="btn btn-outline-secondary bg-white border-start-0 text-muted rounded-end-3 password-toggle-btn" type="button" style="border-color: #dee2e6;">
                                <i class="far fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" class="btn btn-primary-custom w-100 py-2">Create Account</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Change Own Password -->
        <div class="glass-card p-4">
            <h4 class="mb-3">Update Your Password</h4>
            <form action="admins.php" method="POST">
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
                <div class="mb-3">
                    <label class="form-label text-secondary small fw-bold">CONFIRM NEW PASSWORD</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control border-start-0 border-end-0" name="confirm_new_password" placeholder="Repeat new password" required>
                        <button class="btn btn-outline-secondary bg-white border-start-0 text-muted rounded-end-3 password-toggle-btn" type="button" style="border-color: #dee2e6;">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn-warning w-100 py-2 fw-bold text-dark border-0">Save Password</button>
            </form>
        </div>

    </div>

    <!-- Right Panel: Administrators List -->
    <div class="col-lg-6">
        <div class="glass-card p-4">
            <h4 class="mb-3">Active System Administrators</h4>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr class="border-bottom">
                            <th>Avatar</th>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Role</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admins as $adm): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($adm['profile_pic']) && file_exists('../assets/uploads/' . $adm['profile_pic'])): ?>
                                        <img src="../assets/uploads/<?php echo $adm['profile_pic']; ?>" class="rounded-circle shadow-sm border" width="36" height="36" alt="Avatar">
                                    <?php else: ?>
                                        <div class="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center border" style="width:36px; height:36px; font-weight:bold; font-size:0.85rem;">
                                            <?php echo strtoupper(substr($adm['full_name'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><strong class="text-dark"><?php echo sanitize_html($adm['username']); ?></strong></td>
                                <td class="small"><?php echo sanitize_html($adm['full_name']); ?></td>
                                <td><span class="badge badge-custom badge-orange text-capitalize"><?php echo sanitize_html($adm['role']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
