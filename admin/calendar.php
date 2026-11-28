<?php
// admin/calendar.php
$page_title = "Manage Calendar";
$breadcrumb_active = "Academic Calendar";

require_once 'includes/header.php';

$action = isset($_GET['action']) ? sanitize_input($_GET['action']) : 'list';
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token validation failed.";
    } else {
        if (isset($_POST['add_event'])) {
            $date_range = sanitize_input($_POST['date_range']);
            $title = sanitize_input($_POST['title']);
            $description = sanitize_input($_POST['description']);
            $color_class = sanitize_input($_POST['color_class']);

            if (empty($date_range) || empty($title) || empty($description)) {
                $error = "Date Range, Title, and Description are required.";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO academic_calendar (date_range, title, description, color_class) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$date_range, $title, $description, $color_class]);
                    set_flash_message('success', 'Calendar event created.');
                    header("Location: calendar.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        } elseif (isset($_POST['edit_event'])) {
            $id = (int)$_POST['id'];
            $date_range = sanitize_input($_POST['date_range']);
            $title = sanitize_input($_POST['title']);
            $description = sanitize_input($_POST['description']);
            $color_class = sanitize_input($_POST['color_class']);

            if ($id <= 0 || empty($date_range) || empty($title) || empty($description)) {
                $error = "All fields are required.";
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE academic_calendar SET date_range = ?, title = ?, description = ?, color_class = ? WHERE id = ?");
                    $stmt->execute([$date_range, $title, $description, $color_class, $id]);
                    set_flash_message('success', 'Calendar event updated.');
                    header("Location: calendar.php");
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
        $stmt = $pdo->prepare("DELETE FROM academic_calendar WHERE id = ?");
        $stmt->execute([$id]);
        set_flash_message('success', 'Calendar event deleted.');
        header("Location: calendar.php");
        exit;
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

$edit_item = null;
if ($action === 'edit' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM academic_calendar WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $edit_item = $stmt->fetch();
    if (!$edit_item) {
        $error = "Event not found.";
        $action = 'list';
    }
}

try {
    $stmt = $pdo->query("SELECT * FROM academic_calendar ORDER BY id ASC");
    $events = $stmt->fetchAll();
} catch (PDOException $e) {
    $events = [];
}

$csrf_token = generate_csrf_token();
?>

<!-- Title Banner -->
<div class="row mb-4 align-items-center">
    <div class="col-sm-6">
        <h2 class="mb-1 text-dark"><i class="fas fa-calendar-days text-teal me-2" style="color:#0F766E;"></i>Manage Calendar</h2>
        <p class="text-secondary small mb-0">Define terms, schedules, and important dates for student reference.</p>
    </div>
    <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
        <?php if ($action === 'list'): ?>
            <a href="calendar.php?action=add" class="btn btn-primary-custom"><i class="fas fa-plus me-2"></i>Add Event</a>
        <?php else: ?>
            <a href="calendar.php" class="btn btn-secondary-custom"><i class="fas fa-arrow-left me-2"></i>Back to List</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger mb-4"><?php echo sanitize_html($error); ?></div>
<?php endif; ?>

<!-- ADD VIEW -->
<?php if ($action === 'add'): ?>
    <div class="glass-card p-4">
        <h4>Create Calendar Event</h4>
        <form action="calendar.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="add_event" value="1">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">DATE RANGE / DEADLINE</label>
                    <input type="text" class="form-control rounded-3" name="date_range" placeholder="e.g. June 15 - June 30, 2026" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">EVENT TITLE</label>
                    <input type="text" class="form-control rounded-3" name="title" placeholder="e.g. Commencement of Lectures" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">THEME COLOR STYLE</label>
                    <select class="form-select rounded-3" name="color_class">
                        <option value="bg-teal">Teal (Standard)</option>
                        <option value="bg-warning">Orange (Late/Warning)</option>
                        <option value="bg-primary">Blue (Exams)</option>
                        <option value="bg-success">Green (Results/Grades)</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">DESCRIPTION / INSTRUCTIONS</label>
                    <textarea class="form-control rounded-3" name="description" rows="4" placeholder="Brief event description..." required></textarea>
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary-custom px-5">Add Event</button>
                </div>
            </div>
        </form>
    </div>

<!-- EDIT VIEW -->
<?php elseif ($action === 'edit' && $edit_item): ?>
    <div class="glass-card p-4">
        <h4>Edit Calendar Event</h4>
        <form action="calendar.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="edit_event" value="1">
            <input type="hidden" name="id" value="<?php echo $edit_item['id']; ?>">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">DATE RANGE / DEADLINE</label>
                    <input type="text" class="form-control rounded-3" name="date_range" value="<?php echo sanitize_html($edit_item['date_range']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">EVENT TITLE</label>
                    <input type="text" class="form-control rounded-3" name="title" value="<?php echo sanitize_html($edit_item['title']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">THEME COLOR STYLE</label>
                    <select class="form-select rounded-3" name="color_class">
                        <option value="bg-teal" <?php echo ($edit_item['color_class'] === 'bg-teal') ? 'selected' : ''; ?>>Teal (Standard)</option>
                        <option value="bg-warning" <?php echo ($edit_item['color_class'] === 'bg-warning') ? 'selected' : ''; ?>>Orange (Late/Warning)</option>
                        <option value="bg-primary" <?php echo ($edit_item['color_class'] === 'bg-primary') ? 'selected' : ''; ?>>Blue (Exams)</option>
                        <option value="bg-success" <?php echo ($edit_item['color_class'] === 'bg-success') ? 'selected' : ''; ?>>Green (Results/Grades)</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">DESCRIPTION / INSTRUCTIONS</label>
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
            <h5 class="mb-0">Academic Event List</h5>
            <div class="input-group" style="max-width: 350px;">
                <span class="input-group-text bg-white text-muted border-end-0"><i class="fas fa-search"></i></span>
                <input type="text" id="admin-search-input" class="form-control border-start-0 rounded-end-3" placeholder="Real-time filter search...">
            </div>
        </div>

        <div class="table-responsive" id="admin-filterable-table">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 25%;">Date Range</th>
                        <th style="width: 25%;">Title</th>
                        <th style="width: 35%;">Description</th>
                        <th style="width: 5%;">Color</th>
                        <th class="text-end" style="width: 10%;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($events)): ?>
                        <tr><td colspan="5" class="text-center text-secondary py-4">No events found. Click 'Add Event' to create one.</td></tr>
                    <?php else: ?>
                        <?php foreach ($events as $ev): ?>
                            <tr>
                                <td><strong class="text-dark"><?php echo sanitize_html($ev['date_range']); ?></strong></td>
                                <td><span class="fw-semibold"><?php echo sanitize_html($ev['title']); ?></span></td>
                                <td><span class="text-secondary small"><?php echo sanitize_html($ev['description']); ?></span></td>
                                <td>
                                    <span class="badge <?php echo sanitize_html($ev['color_class']); ?> rounded-circle p-2" title="<?php echo sanitize_html($ev['color_class']); ?>">&nbsp;</span>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="calendar.php?action=edit&id=<?php echo $ev['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen-to-square"></i></a>
                                        <a href="calendar.php?action=delete&id=<?php echo $ev['id']; ?>" onclick="return confirm('Are you sure you want to delete this event?');" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-can"></i></a>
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