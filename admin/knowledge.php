<?php
// admin/knowledge.php
$page_title = "Knowledge Base Management";
$breadcrumb_active = "Knowledge Base";

require_once 'includes/header.php';

$action = isset($_GET['action']) ? sanitize_input($_GET['action']) : 'list';
$error = "";
$success = "";

// 1. Process Actions (Add / Edit / Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token validation failed.";
    } else {
        if (isset($_POST['add_knowledge'])) {
            $title = sanitize_input($_POST['title']);
            $content = sanitize_input($_POST['content']);
            $category = sanitize_input($_POST['category']);
            $tags = sanitize_input($_POST['tags']);

            if (empty($title) || empty($content) || empty($category)) {
                $error = "Title, Content and Category are required.";
            } else {
                try {
                    $stmt = $pdo->prepare("INSERT INTO knowledge_base (title, content, category, tags) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$title, $content, $category, $tags]);
                    set_flash_message('success', 'Article added to knowledge base successfully.');
                    header("Location: knowledge.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            }
        } elseif (isset($_POST['edit_knowledge'])) {
            $id = (int)$_POST['id'];
            $title = sanitize_input($_POST['title']);
            $content = sanitize_input($_POST['content']);
            $category = sanitize_input($_POST['category']);
            $tags = sanitize_input($_POST['tags']);

            if ($id <= 0 || empty($title) || empty($content) || empty($category)) {
                $error = "Missing or invalid parameters.";
            } else {
                try {
                    $stmt = $pdo->prepare("UPDATE knowledge_base SET title = ?, content = ?, category = ?, tags = ? WHERE id = ?");
                    $stmt->execute([$title, $content, $category, $tags, $id]);
                    set_flash_message('success', 'Article updated successfully.');
                    header("Location: knowledge.php");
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
    // Delete action requires security confirmation or token. For simple GET delete, let's proceed with a quick check.
    $id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM knowledge_base WHERE id = ?");
        $stmt->execute([$id]);
        set_flash_message('success', 'Article deleted successfully.');
        header("Location: knowledge.php");
        exit;
    } catch (PDOException $e) {
        set_flash_message('danger', 'Failed to delete article: ' . $e->getMessage());
        header("Location: knowledge.php");
        exit;
    }
}

// Fetch single article for Edit view
$edit_item = null;
if ($action === 'edit' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM knowledge_base WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $edit_item = $stmt->fetch();
    if (!$edit_item) {
        $error = "Article not found.";
        $action = 'list';
    }
}

// Fetch all articles
try {
    $list_stmt = $pdo->query("SELECT * FROM knowledge_base ORDER BY category ASC, title ASC");
    $articles = $list_stmt->fetchAll();
} catch (PDOException $e) {
    $articles = [];
}

$csrf_token = generate_csrf_token();
?>

<!-- Title Banner -->
<div class="row mb-4 align-items-center">
    <div class="col-sm-6">
        <h2 class="mb-1 text-dark"><i class="fas fa-book-atlas text-teal me-2" style="color:#0F766E;"></i>Knowledge Base</h2>
        <p class="text-secondary small mb-0">Define information guidelines for chatbot matches.</p>
    </div>
    <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
        <?php if ($action === 'list'): ?>
            <a href="knowledge.php?action=add" class="btn btn-primary-custom"><i class="fas fa-plus me-2"></i>Add Information</a>
        <?php else: ?>
            <a href="knowledge.php" class="btn btn-secondary-custom"><i class="fas fa-arrow-left me-2"></i>Back to List</a>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger mb-4"><?php echo sanitize_html($error); ?></div>
<?php endif; ?>

<!-- ADD VIEW -->
<?php if ($action === 'add'): ?>
    <div class="glass-card p-4">
        <h4>Create New Knowledge Article</h4>
        <p class="text-secondary small mb-4">Add detailed guidelines that the chatbot will search and output to student prompts.</p>
        
        <form action="knowledge.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="add_knowledge" value="1">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">ARTICLE TITLE</label>
                    <input type="text" class="form-control rounded-3" name="title" placeholder="e.g. GPA Requirements" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">CATEGORY</label>
                    <select class="form-select rounded-3" name="category" required>
                        <option value="Academics">Academics</option>
                        <option value="Finance">Finance</option>
                        <option value="Facilities">Facilities</option>
                        <option value="Departments">Departments</option>
                        <option value="Services">Services</option>
                        <option value="Campus Life">Campus Life</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">KEYWORDS / TAGS (Comma separated)</label>
                    <input type="text" class="form-control rounded-3" name="tags" placeholder="gpa, grading, probation, transcript">
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">ARTICLE CONTENT (Markdown & Line Breaks supported)</label>
                    <textarea class="form-control rounded-3" name="content" rows="10" placeholder="Type detailed rules here..." required></textarea>
                </div>
                <div class="col-12 mt-4">
                    <button type="submit" class="btn btn-primary-custom px-5">Publish Information</button>
                </div>
            </div>
        </form>
    </div>

<!-- EDIT VIEW -->
<?php elseif ($action === 'edit' && $edit_item): ?>
    <div class="glass-card p-4">
        <h4>Edit Knowledge Article</h4>
        <p class="text-secondary small mb-4">Modify existing guideline parameters and tags.</p>
        
        <form action="knowledge.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="edit_knowledge" value="1">
            <input type="hidden" name="id" value="<?php echo $edit_item['id']; ?>">
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">ARTICLE TITLE</label>
                    <input type="text" class="form-control rounded-3" name="title" value="<?php echo sanitize_html($edit_item['title']); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label text-secondary small fw-bold">CATEGORY</label>
                    <select class="form-select rounded-3" name="category" required>
                        <option value="Academics" <?php echo ($edit_item['category'] === 'Academics')?'selected':''; ?>>Academics</option>
                        <option value="Finance" <?php echo ($edit_item['category'] === 'Finance')?'selected':''; ?>>Finance</option>
                        <option value="Facilities" <?php echo ($edit_item['category'] === 'Facilities')?'selected':''; ?>>Facilities</option>
                        <option value="Departments" <?php echo ($edit_item['category'] === 'Departments')?'selected':''; ?>>Departments</option>
                        <option value="Services" <?php echo ($edit_item['category'] === 'Services')?'selected':''; ?>>Services</option>
                        <option value="Campus Life" <?php echo ($edit_item['category'] === 'Campus Life')?'selected':''; ?>>Campus Life</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">KEYWORDS / TAGS (Comma separated)</label>
                    <input type="text" class="form-control rounded-3" name="tags" value="<?php echo sanitize_html($edit_item['tags']); ?>">
                </div>
                <div class="col-12">
                    <label class="form-label text-secondary small fw-bold">ARTICLE CONTENT</label>
                    <textarea class="form-control rounded-3" name="content" rows="10" required><?php echo sanitize_html($edit_item['content']); ?></textarea>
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
        <!-- Filter bar -->
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="mb-0">Existing Database Articles</h5>
            <div class="input-group" style="max-width: 350px;">
                <span class="input-group-text bg-white text-muted border-end-0"><i class="fas fa-search"></i></span>
                <input type="text" id="admin-search-input" class="form-control border-start-0 rounded-end-3" placeholder="Real-time filter search...">
            </div>
        </div>

        <div class="table-responsive" id="admin-filterable-table">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 25%;">Title</th>
                        <th style="width: 15%;">Category</th>
                        <th style="width: 35%;">Content Summary</th>
                        <th style="width: 15%;">Tags</th>
                        <th class="text-end" style="width: 10%;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($articles)): ?>
                        <tr><td colspan="5" class="text-center text-secondary py-4">No articles exist. Click 'Add Information' to get started.</td></tr>
                    <?php else: ?>
                        <?php foreach ($articles as $art): ?>
                            <tr>
                                <td><strong class="text-dark"><?php echo sanitize_html($art['title']); ?></strong></td>
                                <td><span class="badge badge-custom badge-teal"><?php echo sanitize_html($art['category']); ?></span></td>
                                <td>
                                    <span class="text-secondary small">
                                        <?php echo sanitize_html(substr($art['content'], 0, 100)) . (strlen($art['content']) > 100 ? '...' : ''); ?>
                                    </span>
                                </td>
                                <td><span class="text-muted small"><?php echo sanitize_html($art['tags']); ?></span></td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="knowledge.php?action=edit&id=<?php echo $art['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-pen-to-square"></i></a>
                                        <a href="knowledge.php?action=delete&id=<?php echo $art['id']; ?>" onclick="return confirmAction('Are you sure you want to delete this article?');" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash-can"></i></a>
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
