<?php
// admin/courses.php
$page_title = "Manage Course Guide";
$breadcrumb_active = "Course Guide";

require_once 'includes/header.php';

$action = isset($_GET['action']) ? sanitize_input($_GET['action']) : 'list';
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token validation failed.";
    } else {
        if (isset($_POST['add_step'])) {
            $step_number = (int)$_POST['step_number'];
            $title = sanitize_input($_POST['title']);
            $description = sanitize_input($_POST['description']);

            if ($step_number <= 0 || empty($title) || empty($description)) {
                $error = "Step Number, Title, and Description are required.";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO course_guide (step_number, title, description) VALUES (?, ?, ?)");
                    $stmt->execute([$step_number, $title, $description]);
                    set_flash_message('success', 'Registration step created.');
                    header("Location: courses.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        } elseif (isset($_POST['edit_step'])) {
            $id = (int)$_POST['id'];
            $step_number = (int)$_POST['step_number'];
            $title = sanitize_input($_POST['title']);
            $description = sanitize_input($_POST['description']);

            if ($id <= 0 || $step_number <= 0 || empty($title) || empty($description)) {
                $error = "All fields are required.";
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE course_guide SET step_number = ?, title = ?, description = ? WHERE id = ?");
                    $stmt->execute([$step_number, $title, $description, $id]);
                    set_flash_message('success', 'Registration step updated.');
                    header("Location: courses.php");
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
        $stmt = $pdo->prepare("DELETE FROM course_guide WHERE id = ?");
        $stmt->execute([$id]);
        set_flash_message('success', 'Registration step deleted.');
        header("Location: courses.php");
        exit;
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

$edit_item = null;
if ($action === 'edit' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM course_guide WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $edit_item = $stmt->fetch();
    if (!$edit_item) {
        $error = "Step not found.";
        $action = 'list';
    }
}

try {
    $stmt = $pdo->query("SELECT * FROM course_guide ORDER BY step_number ASC");
    $steps = $stmt->fetchAll();
} catch (PDOException $e) {
    $steps = [];
}

$csrf_token = generate_csrf_token();
?>

<!-- Title Banner -->
<div class="row mb-4 align-items-center">
    <div class="col-sm-6">
        <h2 class="mb-1 text-dark"><i class="fas fa-book-open text-teal me-2" style="color:#0F766E;"></i>Manage Course Guide</h2>
        <p class="text-secondary small mb-0">Define registration instructions and credit requirements for students.</p>
    </div>
    <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
        <?php if ($action === 'list'): ?>
            <a href="courses.php?action=add" class="btn btn-primary-custom"><i class="fas fa-plus me-2"></i>Add Step</a>
        <?php else: ?>
            <a href="courses.php" class="btn btn-secondary-custom"><i class="fas fa-arrow-left me-2"></i>Back to List</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger mb-4"><?php echo sanitize_html($error); ?></div>
<?php endif; ?>

<!-- ADD VIEW -->
<?php if ($action === 'add'): ?>
    <div class="glass-card p-4">
        <h4>Create Registration Step</h4>
        <form action="courses.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="add_step" value="1">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">STEP NUMBER (Order)</label>
                    <input type="number" class="form-control rounded-3" name="step_number" min="1" value="<?php echo count($steps) + 1; ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">STEP TITLE</label>
                    <input type="text" class="form-control rounded-3" name="title" placeholder="e.g. Consult Academic Advisor" required>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">STEP DESCRIPTION</label>
                    <textarea class="form-control rounded-3" name="description" rows="4" placeholder="Brief instruction description..." required></textarea>
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary-custom px-5">Add Step</button>
                </div>
            </div>
        </form>
    </div>

<!-- EDIT VIEW -->
<?php elseif ($action === 'edit' && $edit_item): ?>
    <div class="glass-card p-4">
        <h4>Edit Registration Step</h4>
        <form action="courses.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="edit_step" value="1">
            <input type="hidden" name="id" value="<?php echo $edit_item['id']; ?>">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">STEP NUMBER (Order)</label>
                    <input type="number" class="form-control rounded-3" name="step_number" min="1" value="<?php echo sanitize_html($edit_item['step_number']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">STEP TITLE</label>
                    <input type="text" class="form-control rounded-3" name="title" value="<?php echo sanitize_html($edit_item['title']); ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">STEP DESCRIPTION</label>
                    <textarea class="form-control rounded-3" name="description" rows="4" required><?php echo sanitize_html($edit_item['description']); ?></textarea>
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary-custom px-5">Save Changes</button>
                </div>
            </div>
        </form>
    </div>

<!-- LIST VIEW -->
<?php else: ?>
    <div class="glass-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="mb-0">Registration Guide Steps</h5>
            <div class="input-group" style="max-width: 350px;">
                <span class="input-group-text bg-white text-muted border-end-0"><i class="fas fa-search"></i></span>
                <input type="text" id="admin-search-input" class="form-control border-start-0 rounded-end-3" placeholder="Real-time filter search...">
            </div>
        </div>

        <div class="table-responsive" id="admin-filterable-table">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 15%;">Step #</th>
                        <th style="width: 30%;">Title</th>
                        <th style="width: 45%;">Description</th>
                        <th class="text-end" style="width: 10%;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($steps)): ?>
                        <tr><td colspan="4" class="text-center text-secondary py-4">No steps found. Click 'Add Step' to create one.</td></tr>
                    <?php else: ?>
                        <?php foreach ($steps as $st): ?>
                            <tr>
                                <td><span class="badge badge-custom badge-teal"><?php echo sanitize_html($st['step_number']); ?></span></td>
                                <td><strong class="text-dark"><?php echo sanitize_html($st['title']); ?></strong></td>
                                <td><span class="text-secondary small"><?php echo sanitize_html($st['description']); ?></span></td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="courses.php?action=edit&id=<?php echo $st['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen-to-square"></i></a>
                                        <a href="courses.php?action=delete&id=<?php echo $st['id']; ?>" onclick="return confirm('Are you sure you want to delete this step?');" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-can"></i></a>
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