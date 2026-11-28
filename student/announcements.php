<?php
// student/announcements.php
$page_title = "Departmental Announcements";
$breadcrumb_active = "Announcements";

require_once 'includes/header.php';

try {
    $dept_id = $_SESSION['department_id'];
    $stmt = $pdo->prepare("SELECT a.*, d.name AS dept_name 
                           FROM announcements a 
                           LEFT JOIN departments d ON a.department_id = d.id 
                           WHERE a.target_audience = 'all' OR (a.target_audience = 'department' AND a.department_id = ?) 
                           ORDER BY a.created_at DESC");
    $stmt->execute([$dept_id]);
    $announcements = $stmt->fetchAll();
} catch (PDOException $e) {
    $announcements = [];
}
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="glass-card p-4">
            <h2 class="mb-2"><i class="fas fa-bullhorn text-teal me-2" style="color: #0F766E;"></i>University & Departmental Announcements</h2>
            <p class="text-secondary mb-0">Stay informed with targeted updates for all students and your department (<?php echo sanitize_html($_SESSION['department_name']); ?>).</p>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <?php if (empty($announcements)): ?>
            <div class="glass-card p-4 text-center">
                <i class="fas fa-bell-slash text-muted fs-2 mb-3"></i>
                <h5>No announcements posted yet</h5>
                <p class="text-secondary mb-0">Please check back later or contact your department admin.</p>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-4">
                <?php foreach ($announcements as $notice): ?>
                    <div class="glass-card p-4">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                            <div>
                                <h4 class="mb-1 text-dark"><?php echo sanitize_html($notice['title']); ?></h4>
                                <small class="text-muted"><i class="far fa-clock me-1"></i> Posted on <?php echo date("F d, Y - h:i A", strtotime($notice['created_at'])); ?></small>
                            </div>
                            <?php if ($notice['target_audience'] === 'department'): ?>
                                <span class="badge badge-custom badge-teal"><i class="fas fa-building-columns me-1"></i><?php echo sanitize_html($notice['dept_name']); ?></span>
                            <?php else: ?>
                                <span class="badge badge-custom bg-light text-secondary"><i class="fas fa-globe me-1"></i>Global Notice</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-secondary mb-0" style="white-space: pre-line; line-height:1.7;">
                            <?php echo sanitize_html($notice['content']); ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Quick Info Cards -->
    <div class="col-lg-4">
        <div class="glass-card p-4 mb-4">
            <h4 class="mb-3">Filter Criteria</h4>
            <div class="d-flex flex-column gap-2 small">
                <div class="d-flex justify-content-between border-bottom pb-2">
                    <span class="text-secondary">Your Department</span>
                    <strong class="text-dark"><?php echo sanitize_html($_SESSION['department_name']); ?></strong>
                </div>
                <div class="d-flex justify-content-between border-bottom pb-2">
                    <span class="text-secondary">Enrollment Year</span>
                    <strong class="text-dark"><?php echo sanitize_html($_SESSION['enrollment_year']); ?></strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-secondary">Status</span>
                    <strong class="text-success text-capitalize"><?php echo sanitize_html($_SESSION['student_number']); ?> (Active)</strong>
                </div>
            </div>
        </div>

        <div class="widget-card">
            <h4 class="mb-2"><i class="fas fa-robot text-teal me-2" style="color: #0F766E;"></i>Ask AI Bot</h4>
            <p class="text-secondary small">Want to double-check exam structures or registration dates mentioned in any notice? Let MuseSpark scan them for you.</p>
            <a href="../assistant/" class="btn btn-primary-custom btn-sm w-100">Consult MuseSpark</a>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
