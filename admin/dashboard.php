<?php
// admin/dashboard.php
$page_title = "Admin Dashboard";
$breadcrumb_active = "Dashboard Analytics";

require_once 'includes/header.php';

// Fetch stats counts
try {
    $count_depts = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
    $count_students = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $count_kb = $pdo->query("SELECT COUNT(*) FROM knowledge_base")->fetchColumn();
    $count_queries = $pdo->query("SELECT COUNT(*) FROM chatbot_responses WHERE sender = 'student'")->fetchColumn();

    // Fetch latest feedback ratings
    $feedback_stmt = $pdo->query("SELECT f.*, s.full_name AS student_name, s.student_number 
                                  FROM feedback f 
                                  LEFT JOIN students s ON f.student_id = s.id 
                                  ORDER BY f.created_at DESC LIMIT 3");
    $feedbacks = $feedback_stmt->fetchAll();

    // Fetch departments and HODs
    $dept_stmt = $pdo->query("SELECT * FROM departments ORDER BY name ASC");
    $departments = $dept_stmt->fetchAll();
} catch (PDOException $e) {
    $count_depts = 0;
    $count_students = 0;
    $count_kb = 0;
    $count_queries = 0;
    $feedbacks = [];
    $departments = [];
}
?>

<!-- Admin Metrics Widgets -->
<div class="row g-4 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="widget-card">
            <div class="widget-icon widget-icon-teal">
                <i class="fas fa-users-viewfinder"></i>
            </div>
            <h6 class="text-secondary small fw-bold uppercase">TOTAL STUDENTS</h6>
            <h2 class="mb-1"><?php echo $count_students; ?></h2>
            <span class="text-secondary small">Registered Accounts</span>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="widget-card">
            <div class="widget-icon widget-icon-orange">
                <i class="fas fa-building-columns"></i>
            </div>
            <h6 class="text-secondary small fw-bold uppercase">DEPARTMENTS</h6>
            <h2 class="mb-1"><?php echo $count_depts; ?></h2>
            <span class="text-secondary small">Academic Units</span>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="widget-card">
            <div class="widget-icon widget-icon-blue">
                <i class="fas fa-database"></i>
            </div>
            <h6 class="text-secondary small fw-bold uppercase">KNOWLEDGE BASE</h6>
            <h2 class="mb-1"><?php echo $count_kb; ?> Articles</h2>
            <span class="text-teal small" style="color: #14B8A6;">Search Matching Core</span>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="widget-card">
            <div class="widget-icon bg-light text-dark" style="width:50px; height:50px; border-radius:12px; display:flex; justify-content:center; align-items:center; font-size:1.5rem; margin-bottom:15px;">
                <i class="fas fa-comments"></i>
            </div>
            <h6 class="text-secondary small fw-bold uppercase">BOT QUERIES</h6>
            <h2 class="mb-1"><?php echo $count_queries; ?></h2>
            <span class="text-success small">Real-Time Inquiries</span>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="glass-card p-4">
            <h4 class="mb-3">Queries Category Breakdown</h4>
            <div style="position: relative; height: 300px;">
                <canvas id="analyticsChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="glass-card p-4">
            <h4 class="mb-3">Chatbot Rating Performance</h4>
            <div style="position: relative; height: 300px;">
                <canvas id="feedbackChart"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Student Feedbacks -->
    <div class="col-lg-6">
        <div class="glass-card p-4 h-100">
            <h4 class="mb-3"><i class="far fa-star text-warning me-2"></i>Recent Student Feedback Reviews</h4>
            <?php if (empty($feedbacks)): ?>
                <p class="text-secondary mb-0">No feedback submitted yet.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($feedbacks as $fb): ?>
                        <div class="border-bottom pb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <h6 class="mb-0 fw-bold"><?php echo sanitize_html($fb['student_name']); ?> <span class="text-muted small fw-normal">(<?php echo sanitize_html($fb['student_number']); ?>)</span></h6>
                                <span class="text-warning">
                                    <?php for($i=1;$i<=5;$i++) {
                                        echo ($i <= $fb['rating']) ? '★' : '☆';
                                    } ?>
                                </span>
                            </div>
                            <p class="text-secondary small mb-1 italic">"<?php echo sanitize_html($fb['comments']); ?>"</p>
                            <small class="text-muted text-secondary" style="font-size:0.75rem;"><i class="far fa-clock me-1"></i><?php echo date("F d, Y", strtotime($fb['created_at'])); ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column: Departments & Heads -->
    <div class="col-lg-6">
        <div class="glass-card p-4 h-100">
            <h4 class="mb-3"><i class="fas fa-building-columns text-teal me-2" style="color:#0F766E;"></i>Departments & Directors</h4>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead>
                        <tr class="border-bottom">
                            <th>Code</th>
                            <th>Name</th>
                            <th>Head of Department</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($departments as $dept): ?>
                            <tr>
                                <td><span class="badge badge-custom badge-teal"><?php echo sanitize_html($dept['code']); ?></span></td>
                                <td class="small fw-semibold"><?php echo sanitize_html($dept['name']); ?></td>
                                <td class="small text-secondary"><?php echo sanitize_html($dept['head_of_department']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
