<?php
// admin/tickets.php
$page_title = "Support Tickets Inbox";
$breadcrumb_active = "Support Tickets";

require_once 'includes/header.php';

$error = "";
$success = "";

// Handle Actions (Resolve / Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token validation failed.";
    } else {
        if (isset($_POST['resolve_ticket'])) {
            $id = (int)$_POST['id'];
            try {
                $stmt = $pdo->prepare("UPDATE support_tickets SET status = 'resolved' WHERE id = ?");
                $stmt->execute([$id]);
                set_flash_message('success', 'Support ticket marked as resolved.');
                header("Location: tickets.php");
                exit;
            } catch (PDOException $e) {
                $error = "Failed to update ticket: " . $e->getMessage();
            }
        } elseif (isset($_POST['delete_ticket'])) {
            $id = (int)$_POST['id'];
            try {
                $stmt = $pdo->prepare("DELETE FROM support_tickets WHERE id = ?");
                $stmt->execute([$id]);
                set_flash_message('success', 'Support ticket deleted successfully.');
                header("Location: tickets.php");
                exit;
            } catch (PDOException $e) {
                $error = "Failed to delete ticket: " . $e->getMessage();
            }
        }
    }
}

// Fetch all support tickets
try {
    $stmt = $pdo->query("SELECT * FROM support_tickets ORDER BY created_at DESC");
    $tickets = $stmt->fetchAll();
} catch (PDOException $e) {
    $tickets = [];
}

$csrf_token = generate_csrf_token();
?>

<!-- Title Banner -->
<div class="row mb-4 align-items-center">
    <div class="col-sm-6">
        <h2 class="mb-1 text-dark"><i class="fas fa-ticket text-teal me-2" style="color:#0F766E;"></i>Support Tickets Inbox</h2>
        <p class="text-secondary small mb-0">Review and manage queries sent through the contact form.</p>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger mb-4"><?php echo sanitize_html($error); ?></div>
<?php endif; ?>

<div class="glass-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h5 class="mb-0">Support Tickets</h5>
        <div class="input-group" style="max-width: 350px;">
            <span class="input-group-text bg-white text-muted border-end-0"><i class="fas fa-search"></i></span>
            <input type="text" id="admin-search-input" class="form-control border-start-0 rounded-end-3" placeholder="Real-time filter search...">
        </div>
    </div>

    <div class="table-responsive" id="admin-filterable-table">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th style="width: 15%;">Date</th>
                    <th style="width: 20%;">Sender</th>
                    <th style="width: 25%;">Subject</th>
                    <th style="width: 25%;">Message</th>
                    <th style="width: 10%;">Status</th>
                    <th class="text-end" style="width: 5%;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tickets)): ?>
                    <tr><td colspan="6" class="text-center text-secondary py-4">No support tickets have been submitted yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($tickets as $t): ?>
                        <tr>
                            <td><span class="text-secondary small"><?php echo date("M d, Y h:i A", strtotime($t['created_at'])); ?></span></td>
                            <td>
                                <strong class="text-dark d-block"><?php echo sanitize_html($t['full_name']); ?></strong>
                                <small class="text-secondary"><?php echo sanitize_html($t['email']); ?></small>
                            </td>
                            <td><span class="fw-semibold text-dark"><?php echo sanitize_html($t['subject']); ?></span></td>
                            <td><span class="text-secondary small" style="white-space: pre-wrap; display: block; max-width: 300px; max-height: 80px; overflow-y: auto;"><?php echo sanitize_html($t['message']); ?></span></td>
                            <td>
                                <?php if ($t['status'] === 'resolved'): ?>
                                    <span class="badge bg-success rounded-pill px-2">Resolved</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark rounded-pill px-2">Open</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-2">
                                    <?php if ($t['status'] !== 'resolved'): ?>
                                        <form action="tickets.php" method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                            <input type="hidden" name="resolve_ticket" value="1">
                                            <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Mark as Resolved"><i class="fas fa-circle-check"></i></button>
                                        </form>
                                    <?php endif; ?>
                                    <form action="tickets.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this ticket?');">
                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                        <input type="hidden" name="delete_ticket" value="1">
                                        <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Ticket"><i class="fas fa-trash-can"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>