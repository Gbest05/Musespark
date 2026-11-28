<?php
// admin/departments.php
$page_title = "Manage Departments";
$breadcrumb_active = "Departments";

require_once 'includes/header.php';

$action = isset($_GET['action']) ? sanitize_input($_GET['action']) : 'list';
$error = "";

// Process Actions (Add / Edit / Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token validation failed.";
    } else {
        if (isset($_POST['add_dept'])) {
            $name = sanitize_input($_POST['name']);
            $code = sanitize_input($_POST['code']);
            $hod = sanitize_input($_POST['head_of_department']);
            $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);

            if (empty($name) || empty($code) || empty($hod)) {
                $error = "Department Name, Code and HOD are required.";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO departments (name, code, head_of_department, email) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$name, $code, $hod, $email]);
                    set_flash_message('success', 'Department added successfully.');
                    header("Location: departments.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        } elseif (isset($_POST['edit_dept'])) {
            $id = (int)$_POST['id'];
            $name = sanitize_input($_POST['name']);
            $code = sanitize_input($_POST['code']);
            $hod = sanitize_input($_POST['head_of_department']);
            $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);

            if ($id <= 0 || empty($name) || empty($code) || empty($hod)) {
                $error = "All fields are required.";
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE departments SET name = ?, code = ?, head_of_department = ?, email = ? WHERE id = ?");
                    $stmt->execute([$name, $code, $hod, $email, $id]);
                    set_flash_message('success', 'Department updated successfully.');
                    header("Location: departments.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        }
    }
}

// Handle GET Delete Action
if ($action === 'delete' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
        $stmt->execute([$id]);
        set_flash_message('success', 'Department deleted successfully.');
        header("Location: departments.php");
        exit;
    } catch (PDOException $e) {
        set_flash_message('danger', 'Cannot delete department. Make sure no students are enrolled in this department.');
        header("Location: departments.php");
        exit;
    }
}

// Fetch single Department for Edit view
$edit_item = null;
if ($action === 'edit' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $edit_item = $stmt->fetch();
    if (!$edit_item) {
        $error = "Department not found.";
        $action = 'list';
    }
}

// Fetch all departments
try {
    $list_stmt = $pdo->query("SELECT * FROM departments ORDER BY name ASC");
    $depts = $list_stmt->fetchAll();
} catch (PDOException $e) {
    $depts = [];
}

$csrf_token = generate_csrf_token();
?>

<!-- Title Banner -->
<div class="row mb-4 align-items-center">
    <div class="col-sm-6">
        <h2 class="mb-1 text-dark"><i class="fas fa-building-columns text-teal me-2" style="color:#0F766E;"></i>Manage Departments</h2>
        <p class="text-secondary small mb-0">Define academic divisions and HOD coordinators.</p>
    </div>
    <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
        <?php if ($action === 'list'): ?>
            <a href="departments.php?action=add" class="btn btn-primary-custom"><i class="fas fa-plus me-2"></i>Add Department</a>
        <?php else: ?>
            <a href="departments.php" class="btn btn-secondary-custom"><i class="fas fa-arrow-left me-2"></i>Back to List</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger mb-4"><?php echo sanitize_html($error); ?></div>
<?php endif; ?>

<!-- ADD VIEW -->
<?php if ($action === 'add'): ?>
    <div class="glass-card p-4">
        <h4>Create New Department</h4>
        <form action="departments.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="add_dept" value="1">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">DEPARTMENT NAME</label>
                    <input type="text" class="form-control rounded-3" name="name" placeholder="e.g. Mechanical Engineering" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">DEPARTMENT CODE (Unique)</label>
                    <input type="text" class="form-control rounded-3" name="code" placeholder="e.g. ME" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">HEAD OF DEPARTMENT (HOD)</label>
                    <input type="text" class="form-control rounded-3" name="head_of_department" placeholder="Dr. John Watson" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">CONTACT EMAIL</label>
                    <input type="email" class="form-control rounded-3" name="email" placeholder="me.hod@university.edu" required>
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary-custom px-5">Create Department</button>
                </div>
            </div>
        </form>
    </div>

<!-- EDIT VIEW -->
<?php elseif ($action === 'edit' && $edit_item): ?>
    <div class="glass-card p-4">
        <h4>Modify Department Details</h4>
        <form action="departments.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="edit_dept" value="1">
            <input type="hidden" name="id" value="<?php echo $edit_item['id']; ?>">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">DEPARTMENT NAME</label>
                    <input type="text" class="form-control rounded-3" name="name" value="<?php echo sanitize_html($edit_item['name']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">DEPARTMENT CODE</label>
                    <input type="text" class="form-control rounded-3" name="code" value="<?php echo sanitize_html($edit_item['code']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">HEAD OF DEPARTMENT</label>
                    <input type="text" class="form-control rounded-3" name="head_of_department" value="<?php echo sanitize_html($edit_item['head_of_department']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">CONTACT EMAIL</label>
                    <input type="email" class="form-control rounded-3" name="email" value="<?php echo sanitize_html($edit_item['email']); ?>" required>
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary-custom px-5">Save Modifications</button>
                </div>
            </div>
        </form>
    </div>

<!-- LIST VIEW -->
<?php else: ?>
    <div class="glass-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="mb-0">Existing Divisions</h5>
            <div class="input-group" style="max-width: 350px;">
                <span class="input-group-text bg-white text-muted border-end-0"><i class="fas fa-search"></i></span>
                <input type="text" id="admin-search-input" class="form-control border-start-0 rounded-end-3" placeholder="Real-time filter search...">
            </div>
        </div>

        <div class="table-responsive" id="admin-filterable-table">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 15%;">Code</th>
                        <th style="width: 35%;">Department Name</th>
                        <th style="width: 25%;">HOD / Coordinator</th>
                        <th style="width: 15%;">Contact Email</th>
                        <th class="text-end" style="width: 10%;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($depts)): ?>
                        <tr><td colspan="5" class="text-center text-secondary py-4">No departments exist. Click 'Add Department' to start.</td></tr>
                    <?php else: ?>
                        <?php foreach ($depts as $d): ?>
                            <tr>
                                <td><span class="badge badge-custom badge-teal"><?php echo sanitize_html($d['code']); ?></span></td>
                                <td><strong class="text-dark"><?php echo sanitize_html($d['name']); ?></strong></td>
                                <td><span class="text-secondary small fw-semibold"><?php echo sanitize_html($d['head_of_department']); ?></span></td>
                                <td><span class="text-secondary small"><?php echo sanitize_html($d['email']); ?></span></td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="departments.php?action=edit&id=<?php echo $d['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen-to-square"></i></a>
                                        <a href="departments.php?action=delete&id=<?php echo $d['id']; ?>" onclick="return confirmAction('Are you sure you want to delete this department?');" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-can"></i></a>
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
