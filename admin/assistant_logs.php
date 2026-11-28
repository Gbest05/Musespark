<?php
// admin/chat_history.php
$page_title = "Student Chat Logs Audit";
$breadcrumb_active = "Chat History Logs";

require_once 'includes/header.php';

$active_conv_id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$messages = [];
$selected_conv = null;

// Fetch all conversations with student details
try {
    $conv_stmt = $pdo->query("SELECT c.*, s.full_name AS student_name, s.student_number, d.code AS dept_code 
                              FROM conversations c 
                              JOIN students s ON c.student_id = s.id 
                              JOIN departments d ON s.department_id = d.id 
                              ORDER BY c.created_at DESC");
    $conversations = $conv_stmt->fetchAll();
} catch (PDOException $e) {
    $conversations = [];
}

// If conversation selected, load details and messages
if ($active_conv_id !== null) {
    try {
        // Fetch conversation details
        $sel_stmt = $pdo->prepare("SELECT c.*, s.full_name AS student_name, s.student_number 
                                   FROM conversations c 
                                   JOIN students s ON c.student_id = s.id 
                                   WHERE c.id = ? LIMIT 1");
        $sel_stmt->execute([$active_conv_id]);
        $selected_conv = $sel_stmt->fetch();

        if ($selected_conv) {
            // Fetch messages
            $msg_stmt = $pdo->prepare("SELECT * FROM chatbot_responses WHERE conversation_id = ? ORDER BY created_at ASC");
            $msg_stmt->execute([$active_conv_id]);
            $messages = $msg_stmt->fetchAll();
        }
    } catch (PDOException $e) {
        $messages = [];
    }
}
?>

<!-- Title Banner -->
<div class="row mb-4 align-items-center">
    <div class="col-12">
        <h2 class="mb-1 text-dark"><i class="fas fa-receipt text-teal me-2" style="color:#0F766E;"></i>Student Chat Audit logs</h2>
        <p class="text-secondary small mb-0">Audit AI assistant logs to evaluate rating performance and identify gaps in the Knowledge Base.</p>
    </div>
</div>

<div class="row g-4">
    <!-- Left Pane: Conversations List -->
    <div class="col-lg-5">
        <div class="glass-card p-4" style="max-height: 650px; overflow-y: auto;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Active Chat Sessions</h5>
                <span class="badge bg-secondary rounded-pill"><?php echo count($conversations); ?> Sessions</span>
            </div>
            
            <?php if (empty($conversations)): ?>
                <p class="text-secondary small text-center py-4">No student conversations found in database.</p>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($conversations as $conv): ?>
                        <a href="assistant_logs.php?id=<?php echo $conv['id']; ?>" class="list-group-item list-group-item-action py-3 px-2 border-bottom border-light rounded-3 mb-2 <?php echo ($active_conv_id === (int)$conv['id']) ? 'bg-light border-teal' : ''; ?>">
                            <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                                <h6 class="mb-0 fw-bold text-dark"><?php echo sanitize_html($conv['student_name']); ?> <span class="small text-muted" style="font-size:0.75rem;">(<?php echo sanitize_html($conv['dept_code']); ?>)</span></h6>
                                <small class="text-secondary" style="font-size:0.75rem;"><?php echo date("M d, Y", strtotime($conv['created_at'])); ?></small>
                            </div>
                            <p class="text-secondary small mb-1"><i class="far fa-message me-1 text-teal"></i> <?php echo sanitize_html($conv['title']); ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Pane: Message Log Viewer -->
    <div class="col-lg-7">
        <?php if ($selected_conv === null): ?>
            <div class="glass-card p-5 text-center h-100 d-flex flex-column justify-content-center align-items-center">
                <i class="fas fa-folder-open text-muted fs-1 mb-3"></i>
                <h5>No Session Selected</h5>
                <p class="text-secondary small">Select an active student session on the left to audit chat responses, ratings, and feedback submissions.</p>
            </div>
        <?php else: ?>
            <div class="glass-card p-4">
                <div class="border-bottom pb-3 mb-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-1 text-dark"><?php echo sanitize_html($selected_conv['title']); ?></h4>
                        <small class="text-muted">User: <strong><?php echo sanitize_html($selected_conv['student_name']); ?> (<?php echo sanitize_html($selected_conv['student_number']); ?>)</strong></small>
                    </div>
                    <span class="badge badge-custom badge-teal">ID #<?php echo $selected_conv['id']; ?></span>
                </div>

                <div class="chat-history-log mb-4" style="max-height: 400px; overflow-y: auto; padding:15px; background-color:#F8FAFC; border-radius:12px;">
                    <?php if (empty($messages)): ?>
                        <p class="text-secondary small text-center">Empty chat transcripts.</p>
                    <?php else: ?>
                        <?php foreach ($messages as $msg): ?>
                            <div class="mb-3 pb-3 border-bottom border-light">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="small fw-bold <?php echo ($msg['sender'] === 'student') ? 'text-primary' : 'text-success'; ?>">
                                        <i class="fas <?php echo ($msg['sender'] === 'student') ? 'fa-user' : 'fa-robot'; ?> me-1"></i>
                                        <?php echo ($msg['sender'] === 'student') ? 'STUDENT' : 'AI BOT'; ?>
                                    </span>
                                    <small class="text-muted" style="font-size:0.7rem;"><?php echo date("H:i", strtotime($msg['created_at'])); ?></small>
                                </div>
                                <p class="text-dark small mb-2" style="white-space: pre-line; line-height: 1.5;"><?php echo sanitize_html($msg['message']); ?></p>
                                
                                <?php if ($msg['sender'] === 'bot' && $msg['rating'] !== null): ?>
                                    <div class="p-2 rounded bg-white border border-light small d-inline-flex align-items-center gap-2">
                                        <strong>Auditor Rating:</strong>
                                        <?php if ($msg['rating'] == 1): ?>
                                            <span class="text-success"><i class="fas fa-thumbs-up me-1"></i>Helpful</span>
                                        <?php else: ?>
                                            <span class="text-danger"><i class="fas fa-thumbs-down me-1"></i>Needs Work</span>
                                        <?php endif; ?>
                                        <?php if (!empty($msg['rating_feedback'])): ?>
                                            <span class="text-secondary text-truncate">| Comments: "<?php echo sanitize_html($msg['rating_feedback']); ?>"</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="alert bg-light text-secondary small mb-0 border-0">
                    <i class="fas fa-circle-info text-teal me-2" style="color:#0F766E;"></i><strong>Audit Policy:</strong> Check logs marked with <span class="text-danger">Needs Work</span>. These indicate that the chatbot could not find a match or had an incorrect reply, which should be added to the Knowledge Base.
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
