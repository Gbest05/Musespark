<?php
// admin/faq.php
$page_title = "Manage FAQs";
$breadcrumb_active = "FAQs";

require_once 'includes/header.php';

$action = isset($_GET['action']) ? sanitize_input($_GET['action']) : 'list';
$error = "";

// Process Actions (Add / Edit / Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token validation failed.";
    } else {
        if (isset($_POST['add_faq'])) {
            $question = sanitize_input($_POST['question']);
            $answer = sanitize_input($_POST['answer']);
            $category = sanitize_input($_POST['category']);

            if (empty($question) || empty($answer) || empty($category)) {
                $error = "Question, Answer and Category are required.";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO faq (question, answer, category) VALUES (?, ?, ?)");
                    $stmt->execute([$question, $answer, $category]);
                    set_flash_message('success', 'FAQ added successfully.');
                    header("Location: faq.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        } elseif (isset($_POST['edit_faq'])) {
            $id = (int)$_POST['id'];
            $question = sanitize_input($_POST['question']);
            $answer = sanitize_input($_POST['answer']);
            $category = sanitize_input($_POST['category']);

            if ($id <= 0 || empty($question) || empty($answer) || empty($category)) {
                $error = "All fields are required.";
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE faq SET question = ?, answer = ?, category = ? WHERE id = ?");
                    $stmt->execute([$question, $answer, $category, $id]);
                    set_flash_message('success', 'FAQ updated successfully.');
                    header("Location: faq.php");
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
        $stmt = $pdo->prepare("DELETE FROM faq WHERE id = ?");
        $stmt->execute([$id]);
        set_flash_message('success', 'FAQ deleted successfully.');
        header("Location: faq.php");
        exit;
    } catch (PDOException $e) {
        set_flash_message('danger', 'Failed to delete FAQ: ' . $e->getMessage());
        header("Location: faq.php");
        exit;
    }
}

// Fetch single FAQ for Edit view
$edit_item = null;
if ($action === 'edit' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM faq WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $edit_item = $stmt->fetch();
    if (!$edit_item) {
        $error = "FAQ not found.";
        $action = 'list';
    }
}

// Fetch all FAQs
try {
    $list_stmt = $pdo->query("SELECT * FROM faq ORDER BY category ASC, id ASC");
    $faqs = $list_stmt->fetchAll();
} catch (PDOException $e) {
    $faqs = [];
}

$csrf_token = generate_csrf_token();
?>

<!-- Title Banner -->
<div class="row mb-4 align-items-center">
    <div class="col-sm-6">
        <h2 class="mb-1 text-dark"><i class="fas fa-circle-question text-teal me-2" style="color:#0F766E;"></i>Manage FAQs</h2>
        <p class="text-secondary small mb-0">Define simple Q&A matching structures for fast resolving.</p>
    </div>
    <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
        <?php if ($action === 'list'): ?>
            <a href="faq.php?action=add" class="btn btn-primary-custom"><i class="fas fa-plus me-2"></i>Add FAQ</a>
        <?php else: ?>
            <a href="faq.php" class="btn btn-secondary-custom"><i class="fas fa-arrow-left me-2"></i>Back to List</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger mb-4"><?php echo sanitize_html($error); ?></div>
<?php endif; ?>

<!-- ADD VIEW -->
<?php if ($action === 'add'): ?>
    <div class="glass-card p-4">
        <h4>Create New FAQ</h4>
        <form action="faq.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="add_faq" value="1">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">FAQ CATEGORY</label>
                    <select class="form-select rounded-3" name="category" required>
                        <option value="Academics">Academics</option>
                        <option value="Finance">Finance</option>
                        <option value="Campus Facilities">Campus Facilities</option>
                        <option value="Account">Account</option>
                        <option value="General">General</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">QUESTION</label>
                    <input type="text" class="form-control rounded-3" name="question" placeholder="e.g. How do I pay tuition fees?" required>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">ANSWER DETAILS</label>
                    <textarea class="form-control rounded-3" name="answer" rows="6" placeholder="Type answer details..." required></textarea>
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary-custom px-5">Publish FAQ</button>
                </div>
            </div>
        </form>
    </div>

<!-- EDIT VIEW -->
<?php elseif ($action === 'edit' && $edit_item): ?>
    <div class="glass-card p-4">
        <h4>Modify FAQ</h4>
        <form action="faq.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="edit_faq" value="1">
            <input type="hidden" name="id" value="<?php echo $edit_item['id']; ?>">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">FAQ CATEGORY</label>
                    <select class="form-select rounded-3" name="category" required>
                        <option value="Academics" <?php echo ($edit_item['category'] === 'Academics')?'selected':''; ?>>Academics</option>
                        <option value="Finance" <?php echo ($edit_item['category'] === 'Finance')?'selected':''; ?>>Finance</option>
                        <option value="Campus Facilities" <?php echo ($edit_item['category'] === 'Campus Facilities')?'selected':''; ?>>Campus Facilities</option>
                        <option value="Account" <?php echo ($edit_item['category'] === 'Account')?'selected':''; ?>>Account</option>
                        <option value="General" <?php echo ($edit_item['category'] === 'General')?'selected':''; ?>>General</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">QUESTION</label>
                    <input type="text" class="form-control rounded-3" name="question" value="<?php echo sanitize_html($edit_item['question']); ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">ANSWER DETAILS</label>
                    <textarea class="form-control rounded-3" name="answer" rows="6" required><?php echo sanitize_html($edit_item['answer']); ?></textarea>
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
            <h5 class="mb-0">Existing Q&A Structures</h5>
            <div class="input-group" style="max-width: 350px;">
                <span class="input-group-text bg-white text-muted border-end-0"><i class="fas fa-search"></i></span>
                <input type="text" id="admin-search-input" class="form-control border-start-0 rounded-end-3" placeholder="Real-time filter search...">
            </div>
        </div>

        <div class="table-responsive" id="admin-filterable-table">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 25%;">Question</th>
                        <th style="width: 15%;">Category</th>
                        <th style="width: 50%;">Answer Details</th>
                        <th class="text-end" style="width: 10%;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($faqs)): ?>
                        <tr><td colspan="4" class="text-center text-secondary py-4">No FAQs defined. Click 'Add FAQ' to start.</td></tr>
                    <?php else: ?>
                        <?php foreach ($faqs as $faq): ?>
                            <tr>
                                <td><strong class="text-dark"><?php echo sanitize_html($faq['question']); ?></strong></td>
                                <td><span class="badge badge-custom badge-teal"><?php echo sanitize_html($faq['category']); ?></span></td>
                                <td>
                                    <span class="text-secondary small">
                                        <?php echo sanitize_html(substr($faq['answer'], 0, 120)) . (strlen($faq['answer']) > 120 ? '...' : ''); ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="faq.php?action=edit&id=<?php echo $faq['id']; ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen-to-square"></i></a>
                                        <a href="faq.php?action=delete&id=<?php echo $faq['id']; ?>" onclick="return confirmAction('Are you sure you want to delete this FAQ?');" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-can"></i></a>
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
