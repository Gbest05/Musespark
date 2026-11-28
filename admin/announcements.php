<?php
// admin/announcements.php
$page_title = "Manage Announcements";
$breadcrumb_active = "Announcements";

require_once 'includes/header.php';

$action = isset($_GET['action']) ? sanitize_input($_GET['action']) : 'list';
$error = "";

// Fetch departments for target selector dropdown
try {
    $dept_stmt = $pdo->query("SELECT id, name, code FROM departments ORDER BY name ASC");
    $departments = $dept_stmt->fetchAll();
} catch (PDOException $e) {
    $departments = [];
}

// Process Actions (Add / Edit / Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token validation failed.";
    } else {
        if (isset($_POST['add_notice'])) {
            $title = sanitize_input($_POST['title']);
            $content = sanitize_input($_POST['content']);
            $target = sanitize_input($_POST['target_audience']);
            $dept_id = ($target === 'department') ? (int)$_POST['department_id'] : null;

            if (empty($title) || empty($content)) {
                $error = "Title and Content are required.";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO announcements (title, content, target_audience, department_id) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$title, $content, $target, $dept_id]);
                    set_flash_message('success', 'Announcement published successfully.');
                    header("Location: announcements.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        } elseif (isset($_POST['edit_notice'])) {
            $id = (int)$_POST['id'];
            $title = sanitize_input($_POST['title']);
            $content = sanitize_input($_POST['content']);
            $target = sanitize_input($_POST['target_audience']);
            $dept_id = ($target === 'department') ? (int)$_POST['department_id'] : null;

            if ($id <= 0 || empty($title) || empty($content)) {
                $error = "Title and Content are required.";
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE announcements SET title = ?, content = ?, target_audience = ?, department_id = ? WHERE id = ?");
                    $stmt->execute([$title, $content, $target, $dept_id, $id]);
                    set_flash_message('success', 'Announcement updated successfully.');
                    header("Location: announcements.php");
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
        $stmt = $pdo->prepare("DELETE FROM announcements WHERE id = ?");
        $stmt->execute([$id]);
        set_flash_message('success', 'Announcement deleted successfully.');
        header("Location: announcements.php");
        exit;
    } catch (PDOException $e) {
        set_flash_message('danger', 'Failed to delete announcement: ' . $e->getMessage());
        header("Location: announcements.php");
        exit;
    }
}

// Fetch single Announcement for Edit view
$edit_item = null;
if ($action === 'edit' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM announcements WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $edit_item = $stmt->fetch();
    if (!$edit_item) {
        $error = "Announcement not found.";
        $action = 'list';
    }
}

// Fetch all announcements
try {
    $list_stmt = $pdo->query("SELECT a.*, d.name AS dept_name 
                              FROM announcements a 
                              LEFT JOIN departments d ON a.department_id = d.id 
                              ORDER BY a.created_at DESC");
    $announcements = $list_stmt->fetchAll();
} catch (PDOException $e) {
    $announcements = [];
}

$csrf_token = generate_csrf_token();
?>

<!-- Title Banner -->
<div class="row mb-4 align-items-center">
    <div class="col-sm-6">
        <h2 class="mb-1 text-dark"><i class="fas fa-bullhorn text-teal me-2" style="color:#0F766E;"></i>Manage Announcements</h2>
        <p class="text-secondary small mb-0">Publish notices to all campus classes or specific student departments.</p>
    </div>
    <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
        <?php if ($action === 'list'): ?>
            <a href="announcements.php?action=add" class="btn btn-primary-custom"><i class="fas fa-plus me-2"></i>Post Announcement</a>
        <?php else: ?>
            <a href="announcements.php" class="btn btn-secondary-custom"><i class="fas fa-arrow-left me-2"></i>Back to List</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger mb-4"><?php echo sanitize_html($error); ?></div>
<?php endif; ?>

<!-- ADD VIEW -->
<?php if ($action === 'add'): ?>
    <div class="glass-card p-4">
        <h4>Publish New Announcement</h4>
        <form action="announcements.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="add_notice" value="1">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">TARGET AUDIENCE</label>
                    <select class="form-select rounded-3" name="target_audience" id="target_audience_select" onchange="toggleDeptSelector(this.value)" required>
                        <option value="all">All Students (Global Notice)</option>
                        <option value="department">Specific Department</option>
                    </select>
                </div>
                <div class="col-md-6" id="dept_selector_container" style="display: none;">
                    <label class="form-label text-secondary small fw-bold">TARGET DEPARTMENT</label>
                    <select class="form-select rounded-3" name="department_id">
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo sanitize_html($dept['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">NOTICE TITLE</label>
                    <input type="text" class="form-control rounded-3" name="title" placeholder="e.g. End of Semester Examinations" required>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">CONTENT DETAILS</label>
                    <textarea class="form-control rounded-3" name="content" rows="8" placeholder="Type notice content details here..." required></textarea>
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary-custom px-5">Publish Notice</button>
                </div>
            </div>
        </form>
    </div>

<!-- EDIT VIEW -->
<?php elseif ($action === 'edit' && $edit_item): ?>
    <div class="glass-card p-4">
        <h4>Modify Announcement Notice</h4>
        <form action="announcements.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="edit_notice" value="1">
            <input type="hidden" name="id" value="<?php echo $edit_item['id']; ?>">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">TARGET AUDIENCE</label>
                    <select class="form-select rounded-3" name="target_audience" id="target_audience_select" onchange="toggleDeptSelector(this.value)" required>
                        <option value="all" <?php echo ($edit_item['target_audience'] === 'all')?'selected':''; ?>>All Students (Global Notice)</option>
                        <option value="department" <?php echo ($edit_item['target_audience'] === 'department')?'selected':''; ?>>Specific Department</option>
                    </select>
                </div>
                <div class="col-md-6" id="dept_selector_container" style="<?php echo ($edit_item['target_audience'] === 'department')?'':'display:none;'; ?>">
                    <label class="form-label text-secondary small fw-bold">TARGET DEPARTMENT</label>
                    <select class="form-select rounded-3" name="department_id">
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>" <?php echo ($edit_item['department_id'] == $dept['id'])?'selected':''; ?>><?php echo sanitize_html($dept['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">NOTICE TITLE</label>
                    <input type="text" class="form-control rounded-3" name="title" value="<?php echo sanitize_html($edit_item['title']); ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">CONTENT DETAILS</label>
                    <textarea class="form-control rounded-3" name="content" rows="8" required><?php echo sanitize_html($edit_item['content']); ?></textarea>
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
            <h5 class="mb-0">Published Notices</h5>
            <div class="input-group" style="max-width: 350px;">
                <span class="input-group-text bg-white text-muted border-end-0"><i class="fas fa-search"></i></span>
                <input type="text" id="admin-search-input" class="form-control border-start-0 rounded-end-3" placeholder="Real-time filter search...">
            </div>
        </div>

        <div class="table-responsive" id="admin-filterable-table">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 25%;">Notice Title</th>
                        <th style="width: 15%;">Audience</th>
                        <th style="width: 35%;">Notice Content</th>
                        <th style="width: 15%;">Date Published</th>
                        <th class="text-end" style="width: 10%;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($announcements)): ?>
                        <tr><td colspan="5" class="text-center text-secondary py-4">No announcements published. Click 'Post Announcement' to start.</td></tr>
                    <?php else: ?>
                        <?php foreach ($announcements as $notice): ?>
                            <tr>
                                <td><strong class="text-dark"><?php echo sanitize_html($notice['title']); ?></strong></td>
                                <td>
                                    <?php if ($notice['target_audience'] === 'department'): ?>
                                        <span class="badge badge-custom badge-teal"><i class="fas fa-building-columns me-1"></i><?php echo sanitize_html($notice['dept_name']); ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-custom bg-light text-secondary"><i class="fas fa-globe me-1"></i>Global Notice</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="text-secondary small">
                                        <?php echo sanitize_html(substr($notice['content'], 0, 100)) . (strlen($notice['content']) > 100 ? '...' : ''); ?>
                                    </span>
                                </td>
                                <td><span class="text-muted small"><?php echo date("M d, Y - H:i", strtotime($notice['created_at'])); ?></span></td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="announcements.php?action=edit&id=<?php echo $notice['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen-to-square"></i></a>
                                        <a href="announcements.php?action=delete&id=<?php echo $notice['id']; ?>" onclick="return confirmAction('Are you sure you want to delete this notice?');" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-can"></i></a>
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

<!-- Script to toggle target selector input -->
<script>
function toggleDeptSelector(val) {
    const container = document.getElementById("dept_selector_container");
    if (val === 'department') {
        container.style.display = 'block';
    } else {
        container.style.display = 'none';
    }
}
</script>

<?php
require_once 'includes/footer.php';
?>
