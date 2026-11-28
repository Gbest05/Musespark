<?php
// admin/testimonials.php
$page_title = "Manage Testimonials";
$breadcrumb_active = "Testimonials";

require_once 'includes/header.php';

$action = isset($_GET['action']) ? sanitize_input($_GET['action']) : 'list';
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token validation failed.";
    } else {
        if (isset($_POST['add_testimonial'])) {
            $name = sanitize_input($_POST['name']);
            $quote = sanitize_input($_POST['quote']);
            $role_designation = sanitize_input($_POST['role_designation']);
            $icon_class = sanitize_input($_POST['icon_class']);
            $bg_color_class = sanitize_input($_POST['bg_color_class']);
            $image_path = null;

            if (isset($_FILES['testimonial_image']) && $_FILES['testimonial_image']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['testimonial_image']['tmp_name'];
                $file_name = $_FILES['testimonial_image']['name'];
                $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png'];
                
                if (in_array($ext, $allowed)) {
                    $image_path = 'testi_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                    move_uploaded_file($file_tmp, '../assets/uploads/' . $image_path);
                } else {
                    $error = "Invalid image format. Only PNG, JPG, and JPEG are allowed.";
                }
            }

            if (empty($name) || empty($quote) || empty($role_designation)) {
                $error = "Name, Quote, and Designation are required.";
            } elseif (empty($error)) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO testimonials (name, quote, role_designation, icon_class, bg_color_class, image_path) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $quote, $role_designation, $icon_class, $bg_color_class, $image_path]);
                    set_flash_message('success', 'Testimonial added successfully.');
                    header("Location: testimonials.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        } elseif (isset($_POST['edit_testimonial'])) {
            $id = (int)$_POST['id'];
            $name = sanitize_input($_POST['name']);
            $quote = sanitize_input($_POST['quote']);
            $role_designation = sanitize_input($_POST['role_designation']);
            $icon_class = sanitize_input($_POST['icon_class']);
            $bg_color_class = sanitize_input($_POST['bg_color_class']);

            // Get current image path
            $img_stmt = $pdo->prepare("SELECT image_path FROM testimonials WHERE id = ? LIMIT 1");
            $img_stmt->execute([$id]);
            $image_path = $img_stmt->fetchColumn();

            if (isset($_FILES['testimonial_image']) && $_FILES['testimonial_image']['error'] === UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['testimonial_image']['tmp_name'];
                $file_name = $_FILES['testimonial_image']['name'];
                $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png'];
                
                if (in_array($ext, $allowed)) {
                    $new_image = 'testi_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
                    if (move_uploaded_file($file_tmp, '../assets/uploads/' . $new_image)) {
                        // Delete old file
                        if (!empty($image_path) && file_exists('../assets/uploads/' . $image_path)) {
                            unlink('../assets/uploads/' . $image_path);
                        }
                        $image_path = $new_image;
                    }
                } else {
                    $error = "Invalid image format. Only PNG, JPG, and JPEG are allowed.";
                }
            }

            if ($id <= 0 || empty($name) || empty($quote) || empty($role_designation)) {
                $error = "All fields are required.";
            } elseif (empty($error)) {
                try {
                    $stmt = $pdo->prepare("UPDATE testimonials SET name = ?, quote = ?, role_designation = ?, icon_class = ?, bg_color_class = ?, image_path = ? WHERE id = ?");
                    $stmt->execute([$name, $quote, $role_designation, $icon_class, $bg_color_class, $image_path, $id]);
                    set_flash_message('success', 'Testimonial updated successfully.');
                    header("Location: testimonials.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        }
    }
}

if ($action === 'delete' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        // Fetch current image path to delete file from disk
        $img_stmt = $pdo->prepare("SELECT image_path FROM testimonials WHERE id = ? LIMIT 1");
        $img_stmt->execute([$id]);
        $image_path = $img_stmt->fetchColumn();
        if (!empty($image_path) && file_exists('../assets/uploads/' . $image_path)) {
            unlink('../assets/uploads/' . $image_path);
        }

        $stmt = $pdo->prepare("DELETE FROM testimonials WHERE id = ?");
        $stmt->execute([$id]);
        set_flash_message('success', 'Testimonial deleted successfully.');
        header("Location: testimonials.php");
        exit;
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

$edit_item = null;
if ($action === 'edit' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM testimonials WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $edit_item = $stmt->fetch();
    if (!$edit_item) {
        $error = "Testimonial not found.";
        $action = 'list';
    }
}

try {
    $stmt = $pdo->query("SELECT * FROM testimonials ORDER BY id ASC");
    $testimonials = $stmt->fetchAll();
} catch (PDOException $e) {
    $testimonials = [];
}

$csrf_token = generate_csrf_token();
?>

<!-- Title Banner -->
<div class="row mb-4 align-items-center">
    <div class="col-sm-6">
        <h2 class="mb-1 text-dark"><i class="fas fa-star text-teal me-2" style="color:#0F766E;"></i>Manage Testimonials</h2>
        <p class="text-secondary small mb-0">Configure quotes, designations, and icons displayed on the home page.</p>
    </div>
    <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
        <?php if ($action === 'list'): ?>
            <a href="testimonials.php?action=add" class="btn btn-primary-custom"><i class="fas fa-plus me-2"></i>Add Testimonial</a>
        <?php else: ?>
            <a href="testimonials.php" class="btn btn-secondary-custom"><i class="fas fa-arrow-left me-2"></i>Back to List</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger mb-4"><?php echo sanitize_html($error); ?></div>
<?php endif; ?>

<!-- ADD VIEW -->
<?php if ($action === 'add'): ?>
    <div class="glass-card p-4">
        <h4>Create Testimonial Card</h4>
        <form action="testimonials.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="add_testimonial" value="1">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">FULL NAME</label>
                    <input type="text" class="form-control rounded-3" name="name" placeholder="e.g. John Watson" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">ROLE / DESIGNATION</label>
                    <input type="text" class="form-control rounded-3" name="role_designation" placeholder="e.g. Sophomore, Computer Science" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">FONT AWESOME ICON CLASS (Used as fallback)</label>
                    <input type="text" class="form-control rounded-3" name="icon_class" value="fas fa-user-graduate" placeholder="e.g. fas fa-user-graduate" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">AVATAR BG COLOR CLASS (Used as fallback)</label>
                    <select class="form-select rounded-3" name="bg_color_class">
                        <option value="bg-teal">Teal (Deep)</option>
                        <option value="bg-orange">Orange (Gold)</option>
                        <option value="bg-primary">Blue (Premium)</option>
                        <option value="bg-success">Green (Soft)</option>
                        <option value="bg-danger">Red (Alert)</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">CUSTOM TESTIMONIAL IMAGE (PNG or JPG - Optional)</label>
                    <input type="file" class="form-control rounded-3" name="testimonial_image" accept="image/png, image/jpeg, image/jpg">
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">TESTIMONIAL QUOTE CONTENT</label>
                    <textarea class="form-control rounded-3" name="quote" rows="4" placeholder="Type quote..." required></textarea>
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary-custom px-5">Add Testimonial</button>
                </div>
            </div>
        </form>
    </div>

<!-- EDIT VIEW -->
<?php elseif ($action === 'edit' && $edit_item): ?>
    <div class="glass-card p-4">
        <h4>Edit Testimonial Details</h4>
        <form action="testimonials.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="edit_testimonial" value="1">
            <input type="hidden" name="id" value="<?php echo $edit_item['id']; ?>">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">FULL NAME</label>
                    <input type="text" class="form-control rounded-3" name="name" value="<?php echo sanitize_html($edit_item['name']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">ROLE / DESIGNATION</label>
                    <input type="text" class="form-control rounded-3" name="role_designation" value="<?php echo sanitize_html($edit_item['role_designation']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">FONT AWESOME ICON CLASS (Used as fallback)</label>
                    <input type="text" class="form-control rounded-3" name="icon_class" value="<?php echo sanitize_html($edit_item['icon_class']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">AVATAR BG COLOR CLASS (Used as fallback)</label>
                    <select class="form-select rounded-3" name="bg_color_class">
                        <option value="bg-teal" <?php echo ($edit_item['bg_color_class'] === 'bg-teal') ? 'selected' : ''; ?>>Teal (Deep)</option>
                        <option value="bg-orange" <?php echo ($edit_item['bg_color_class'] === 'bg-orange') ? 'selected' : ''; ?>>Orange (Gold)</option>
                        <option value="bg-primary" <?php echo ($edit_item['bg_color_class'] === 'bg-primary') ? 'selected' : ''; ?>>Blue (Premium)</option>
                        <option value="bg-success" <?php echo ($edit_item['bg_color_class'] === 'bg-success') ? 'selected' : ''; ?>>Green (Soft)</option>
                        <option value="bg-danger" <?php echo ($edit_item['bg_color_class'] === 'bg-danger') ? 'selected' : ''; ?>>Red (Alert)</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">CUSTOM TESTIMONIAL IMAGE (PNG or JPG - Optional)</label>
                    <input type="file" class="form-control rounded-3" name="testimonial_image" accept="image/png, image/jpeg, image/jpg">
                    <?php if (!empty($edit_item['image_path'])): ?>
                        <small class="text-secondary d-block mt-1">Current: <a href="../assets/uploads/<?php echo $edit_item['image_path']; ?>" target="_blank"><?php echo sanitize_html($edit_item['image_path']); ?></a></small>
                    <?php endif; ?>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">TESTIMONIAL QUOTE CONTENT</label>
                    <textarea class="form-control rounded-3" name="quote" rows="4" required><?php echo sanitize_html($edit_item['quote']); ?></textarea>
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary-custom px-5">Save Testimonial</button>
                </div>
            </div>
        </form>
    </div>

<!-- LIST VIEW -->
<?php else: ?>
    <div class="glass-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="mb-0">Existing Testimonial Cards</h5>
            <div class="input-group" style="max-width: 350px;">
                <span class="input-group-text bg-white text-muted border-end-0"><i class="fas fa-search"></i></span>
                <input type="text" id="admin-search-input" class="form-control border-start-0 rounded-end-3" placeholder="Real-time filter search...">
            </div>
        </div>

        <div class="table-responsive" id="admin-filterable-table">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 10%;">Icon</th>
                        <th style="width: 25%;">User Details</th>
                        <th style="width: 50%;">Quote</th>
                        <th class="text-end" style="width: 15%;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($testimonials)): ?>
                        <tr><td colspan="4" class="text-center text-secondary py-4">No testimonials. Click 'Add Testimonial' to define one.</td></tr>
                    <?php else: ?>
                        <?php foreach ($testimonials as $t): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($t['image_path']) && file_exists('../assets/uploads/' . $t['image_path'])): ?>
                                        <img src="../assets/uploads/<?php echo $t['image_path']; ?>" class="rounded-circle border" width="40" height="40" style="object-fit: cover;" alt="user image">
                                    <?php else: ?>
                                        <div class="avatar-circle <?php echo sanitize_html($t['bg_color_class']); ?> text-white p-2 rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                            <i class="<?php echo sanitize_html($t['icon_class']); ?>"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong class="text-dark d-block"><?php echo sanitize_html($t['name']); ?></strong>
                                    <small class="text-secondary"><?php echo sanitize_html($t['role_designation']); ?></small>
                                </td>
                                <td><span class="text-secondary small italic">"<?php echo sanitize_html($t['quote']); ?>"</span></td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="testimonials.php?action=edit&id=<?php echo $t['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen-to-square"></i></a>
                                        <a href="testimonials.php?action=delete&id=<?php echo $t['id']; ?>" onclick="return confirm('Are you sure you want to delete this testimonial?');" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-can"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php
require_once 'includes/footer.php';
?>