<?php
// admin/manage_courses.php
$page_title = "Manage Courses";
$breadcrumb_active = "Courses";

require_once 'includes/header.php';

$action = isset($_GET['action']) ? sanitize_input($_GET['action']) : 'list';
$error = "";

// Fetch departments for dropdown select options
try {
    $dept_stmt = $pdo->query("SELECT id, name, code FROM departments ORDER BY name ASC");
    $departments = $dept_stmt->fetchAll();
} catch (PDOException $e) {
    $departments = [];
}

// Process POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token validation failed.";
    } else {
        if (isset($_POST['add_course'])) {
            $course_code = sanitize_input($_POST['course_code']);
            $course_name = sanitize_input($_POST['course_name']);
            $department_id = (int)$_POST['department_id'];
            $credits = (int)$_POST['credits'];

            if (empty($course_code) || empty($course_name) || $department_id <= 0 || $credits <= 0) {
                $error = "All fields are required and must be valid.";
            } else {
                // Check if course code is already registered
                try {
                    $chk_stmt = $pdo->prepare("SELECT id FROM courses WHERE course_code = ? LIMIT 1");
                    $chk_stmt->execute([$course_code]);
                    if ($chk_stmt->fetch()) {
                        $error = "Course Code '{$course_code}' is already registered.";
                    } else {
                        // Insert course
                        $ins_stmt = $pdo->prepare("INSERT INTO courses (course_code, course_name, department_id, credits) VALUES (?, ?, ?, ?)");
                        $ins_stmt->execute([$course_code, $course_name, $department_id, $credits]);
                        set_flash_message('success', 'Course added successfully.');
                        header("Location: manage_courses.php");
                        exit;
                    }
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        } elseif (isset($_POST['edit_course'])) {
            $id = (int)$_POST['id'];
            $course_code = sanitize_input($_POST['course_code']);
            $course_name = sanitize_input($_POST['course_name']);
            $department_id = (int)$_POST['department_id'];
            $credits = (int)$_POST['credits'];

            if ($id <= 0 || empty($course_code) || empty($course_name) || $department_id <= 0 || $credits <= 0) {
                $error = "All fields are required and must be valid.";
            } else {
                // Check unique course code for other IDs
                try {
                    $chk_stmt = $pdo->prepare("SELECT id FROM courses WHERE course_code = ? AND id != ? LIMIT 1");
                    $chk_stmt->execute([$course_code, $id]);
                    if ($chk_stmt->fetch()) {
                        $error = "Course Code '{$course_code}' is already registered to another course.";
                    } else {
                        // Update course
                        $upd_stmt = $pdo->prepare("UPDATE courses SET course_code = ?, course_name = ?, department_id = ?, credits = ? WHERE id = ?");
                        $upd_stmt->execute([$course_code, $course_name, $department_id, $credits, $id]);
                        set_flash_message('success', 'Course updated successfully.');
                        header("Location: manage_courses.php");
                        exit;
                    }
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        }
    }
}

// Process GET requests (Delete Action)
if ($action === 'delete' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $del_stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
        $del_stmt->execute([$id]);
        set_flash_message('success', 'Course deleted successfully.');
        header("Location: manage_courses.php");
        exit;
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Fetch single course details for Edit view
$edit_item = null;
if ($action === 'edit' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $item_stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ? LIMIT 1");
        $item_stmt->execute([$id]);
        $edit_item = $item_stmt->fetch();
        if (!$edit_item) {
            $error = "Course not found.";
            $action = 'list';
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Fetch all courses joined with department details
try {
    $list_stmt = $pdo->query("SELECT c.*, d.name AS dept_name, d.code AS dept_code FROM courses c JOIN departments d ON c.department_id = d.id ORDER BY c.course_code ASC");
    $courses = $list_stmt->fetchAll();
} catch (PDOException $e) {
    $courses = [];
}

$csrf_token = generate_csrf_token();
?>

<!-- Title Banner -->
<div class="row mb-4 align-items-center">
    <div class="col-sm-6">
        <h2 class="mb-1 text-dark"><i class="fas fa-book text-teal me-2" style="color:#0F766E;"></i>Manage Courses</h2>
        <p class="text-secondary small mb-0">Define, edit, and list subjects offered across academic departments.</p>
    </div>
    <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
        <?php if ($action === 'list'): ?>
            <a href="manage_courses.php?action=add" class="btn btn-primary-custom"><i class="fas fa-plus me-2"></i>Add Course</a>
        <?php else: ?>
            <a href="manage_courses.php" class="btn btn-secondary-custom"><i class="fas fa-arrow-left me-2"></i>Back to List</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger mb-4"><?php echo sanitize_html($error); ?></div>
<?php endif; ?>

<!-- ADD VIEW -->
<?php if ($action === 'add'): ?>
    <div class="glass-card p-4">
        <h4>Create Academic Course</h4>
        <form action="manage_courses.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="add_course" value="1">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">COURSE CODE</label>
                    <input type="text" class="form-control rounded-3" name="course_code" placeholder="e.g. CSC 302" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">COURSE TITLE</label>
                    <input type="text" class="form-control rounded-3" name="course_name" placeholder="e.g. Software Engineering Models" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">ACADEMIC DEPARTMENT</label>
                    <select class="form-select rounded-3" name="department_id" required>
                        <option value="" disabled selected>Select Department</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo sanitize_html($dept['name']) . " (" . sanitize_html($dept['code']) . ")"; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">CREDIT VALUE</label>
                    <input type="number" class="form-control rounded-3" name="credits" min="1" max="6" value="3" required>
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary-custom px-5">Add Course</button>
                </div>
            </div>
        </form>
    </div>

<!-- EDIT VIEW -->
<?php elseif ($action === 'edit' && $edit_item): ?>
    <div class="glass-card p-4">
        <h4>Edit Course Details</h4>
        <form action="manage_courses.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="edit_course" value="1">
            <input type="hidden" name="id" value="<?php echo $edit_item['id']; ?>">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">COURSE CODE</label>
                    <input type="text" class="form-control rounded-3" name="course_code" value="<?php echo sanitize_html($edit_item['course_code']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">COURSE TITLE</label>
                    <input type="text" class="form-control rounded-3" name="course_name" value="<?php echo sanitize_html($edit_item['course_name']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">ACADEMIC DEPARTMENT</label>
                    <select class="form-select rounded-3" name="department_id" required>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>" <?php echo ($edit_item['department_id'] === $dept['id']) ? 'selected' : ''; ?>><?php echo sanitize_html($dept['name']) . " (" . sanitize_html($dept['code']) . ")"; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">CREDIT VALUE</label>
                    <input type="number" class="form-control rounded-3" name="credits" min="1" max="6" value="<?php echo sanitize_html($edit_item['credits']); ?>" required>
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
            <h5 class="mb-0">Academic Courses Offered</h5>
            <div class="input-group" style="max-width: 350px;">
                <span class="input-group-text bg-white text-muted border-end-0"><i class="fas fa-search"></i></span>
                <input type="text" id="admin-search-input" class="form-control border-start-0 rounded-end-3" placeholder="Real-time filter search...">
            </div>
        </div>

        <div class="table-responsive" id="admin-filterable-table">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 20%;">Code</th>
                        <th style="width: 40%;">Course Title</th>
                        <th style="width: 20%;">Department</th>
                        <th style="width: 10%;">Credits</th>
                        <th class="text-end" style="width: 10%;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($courses)): ?>
                        <tr><td colspan="5" class="text-center text-secondary py-4">No academic courses registered. Click 'Add Course' to define one.</td></tr>
                    <?php else: ?>
                        <?php foreach ($courses as $c): ?>
                            <tr>
                                <td><span class="badge badge-custom badge-teal"><?php echo sanitize_html($c['course_code']); ?></span></td>
                                <td><strong class="text-dark"><?php echo sanitize_html($c['course_name']); ?></strong></td>
                                <td><span class="text-secondary small fw-bold"><?php echo sanitize_html($c['dept_name']) . " (" . sanitize_html($c['dept_code']) . ")"; ?></span></td>
                                <td><?php echo sanitize_html($c['credits']); ?> Credits</td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="manage_courses.php?action=edit&id=<?php echo $c['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-pen-to-square"></i></a>
                                        <a href="manage_courses.php?action=delete&id=<?php echo $c['id']; ?>" onclick="return confirmAction('Are you sure you want to delete this course?');" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash-can"></i></a>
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
