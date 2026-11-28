<?php
// admin/exams.php
$page_title = "Manage Exams";
$breadcrumb_active = "Examinations";

require_once 'includes/header.php';

$action = isset($_GET['action']) ? sanitize_input($_GET['action']) : 'list';
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token validation failed.";
    } else {
        if (isset($_POST['add_exam'])) {
            $course_code = sanitize_input($_POST['course_code']);
            $module_title = sanitize_input($_POST['module_title']);
            $exam_date = sanitize_input($_POST['exam_date']);
            $venue = sanitize_input($_POST['venue']);
            $status = sanitize_input($_POST['status']);

            if (empty($course_code) || empty($module_title) || empty($exam_date) || empty($venue)) {
                $error = "Course Code, Module Title, Date, and Venue are required.";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO examination_info (course_code, module_title, exam_date, venue, status) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$course_code, $module_title, $exam_date, $venue, $status]);
                    set_flash_message('success', 'Exam schedule created successfully.');
                    header("Location: exams.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        } elseif (isset($_POST['edit_exam'])) {
            $id = (int)$_POST['id'];
            $course_code = sanitize_input($_POST['course_code']);
            $module_title = sanitize_input($_POST['module_title']);
            $exam_date = sanitize_input($_POST['exam_date']);
            $venue = sanitize_input($_POST['venue']);
            $status = sanitize_input($_POST['status']);

            if ($id <= 0 || empty($course_code) || empty($module_title) || empty($exam_date) || empty($venue)) {
                $error = "All fields are required.";
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE examination_info SET course_code = ?, module_title = ?, exam_date = ?, venue = ?, status = ? WHERE id = ?");
                    $stmt->execute([$course_code, $module_title, $exam_date, $venue, $status, $id]);
                    set_flash_message('success', 'Exam schedule updated successfully.');
                    header("Location: exams.php");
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
        $stmt = $pdo->prepare("DELETE FROM examination_info WHERE id = ?");
        $stmt->execute([$id]);
        set_flash_message('success', 'Exam schedule deleted successfully.');
        header("Location: exams.php");
        exit;
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

$edit_item = null;
if ($action === 'edit' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM examination_info WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $edit_item = $stmt->fetch();
    if (!$edit_item) {
        $error = "Exam not found.";
        $action = 'list';
    }
}

try {
    $stmt = $pdo->query("SELECT * FROM examination_info ORDER BY course_code ASC");
    $exams = $stmt->fetchAll();
} catch (PDOException $e) {
    $exams = [];
}

$csrf_token = generate_csrf_token();
?>

<!-- Title Banner -->
<div class="row mb-4 align-items-center">
    <div class="col-sm-6">
        <h2 class="mb-1 text-dark"><i class="fas fa-file-signature text-teal me-2" style="color:#0F766E;"></i>Manage Exams</h2>
        <p class="text-secondary small mb-0">Review and schedule semesters examinations, halls assignment, and times slots.</p>
    </div>
    <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
        <?php if ($action === 'list'): ?>
            <a href="exams.php?action=add" class="btn btn-primary-custom"><i class="fas fa-plus me-2"></i>Add Exam</a>
        <?php else: ?>
            <a href="exams.php" class="btn btn-secondary-custom"><i class="fas fa-arrow-left me-2"></i>Back to List</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger mb-4"><?php echo sanitize_html($error); ?></div>
<?php endif; ?>

<!-- ADD VIEW -->
<?php if ($action === 'add'): ?>
    <div class="glass-card p-4">
        <h4>Create Exam Entry</h4>
        <form action="exams.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="add_exam" value="1">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">COURSE CODE</label>
                    <input type="text" class="form-control rounded-3" name="course_code" placeholder="e.g. CSC 302" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">MODULE TITLE</label>
                    <input type="text" class="form-control rounded-3" name="module_title" placeholder="e.g. Software Engineering Models" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">EXAM DATE & TIME</label>
                    <input type="text" class="form-control rounded-3" name="exam_date" placeholder="e.g. July 14, 2026 (9:00 AM)" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">VENUE / HALL</label>
                    <input type="text" class="form-control rounded-3" name="venue" placeholder="e.g. Hall A, Block C" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">STATUS</label>
                    <select class="form-select rounded-3" name="status">
                        <option value="Confirmed">Confirmed</option>
                        <option value="Postponed">Postponed</option>
                        <option value="Pending">Pending</option>
                    </select>
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary-custom px-5">Add Exam Schedule</button>
                </div>
            </div>
        </form>
    </div>

<!-- EDIT VIEW -->
<?php elseif ($action === 'edit' && $edit_item): ?>
    <div class="glass-card p-4">
        <h4>Edit Exam Schedule Details</h4>
        <form action="exams.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="edit_exam" value="1">
            <input type="hidden" name="id" value="<?php echo $edit_item['id']; ?>">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">COURSE CODE</label>
                    <input type="text" class="form-control rounded-3" name="course_code" value="<?php echo sanitize_html($edit_item['course_code']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">MODULE TITLE</label>
                    <input type="text" class="form-control rounded-3" name="module_title" value="<?php echo sanitize_html($edit_item['module_title']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">EXAM DATE & TIME</label>
                    <input type="text" class="form-control rounded-3" name="exam_date" value="<?php echo sanitize_html($edit_item['exam_date']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">VENUE / HALL</label>
                    <input type="text" class="form-control rounded-3" name="venue" value="<?php echo sanitize_html($edit_item['venue']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">STATUS</label>
                    <select class="form-select rounded-3" name="status">
                        <option value="Confirmed" <?php echo ($edit_item['status'] === 'Confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="Postponed" <?php echo ($edit_item['status'] === 'Postponed') ? 'selected' : ''; ?>>Postponed</option>
                        <option value="Pending" <?php echo ($edit_item['status'] === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                    </select>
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
            <h5 class="mb-0">Examination Schedule Timetable</h5>
            <div class="input-group" style="max-width: 350px;">
                <span class="input-group-text bg-white text-muted border-end-0"><i class="fas fa-search"></i></span>
                <input type="text" id="admin-search-input" class="form-control border-start-0 rounded-end-3" placeholder="Real-time filter search...">
            </div>
        </div>

        <div class="table-responsive" id="admin-filterable-table">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 15%;">Course Code</th>
                        <th style="width: 30%;">Module Title</th>
                        <th style="width: 25%;">Exam Date</th>
                        <th style="width: 15%;">Venue</th>
                        <th style="width: 10%;">Status</th>
                        <th class="text-end" style="width: 5%;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($exams)): ?>
                        <tr><td colspan="6" class="text-center text-secondary py-4">No exams scheduled. Click 'Add Exam' to create one.</td></tr>
                    <?php else: ?>
                        <?php foreach ($exams as $ex): ?>
                            <tr>
                                <td><span class="badge badge-custom badge-teal"><?php echo sanitize_html($ex['course_code']); ?></span></td>
                                <td><strong class="text-dark"><?php echo sanitize_html($ex['module_title']); ?></strong></td>
                                <td><span class="text-secondary small fw-semibold"><?php echo sanitize_html($ex['exam_date']); ?></span></td>
                                <td><span class="text-secondary small"><?php echo sanitize_html($ex['venue']); ?></span></td>
                                <td>
                                    <?php if ($ex['status'] === 'Confirmed'): ?>
                                        <span class="badge bg-success rounded-pill">Confirmed</span>
                                    <?php elseif ($ex['status'] === 'Postponed'): ?>
                                        <span class="badge bg-danger rounded-pill">Postponed</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary rounded-pill"><?php echo sanitize_html($ex['status']); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="exams.php?action=edit&id=<?php echo $ex['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen-to-square"></i></a>
                                        <a href="exams.php?action=delete&id=<?php echo $ex['id']; ?>" onclick="return confirm('Are you sure you want to delete this exam schedule?');" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-can"></i></a>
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