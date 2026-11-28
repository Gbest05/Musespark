<?php
// student/dashboard.php
$page_title = "Student Dashboard";
$breadcrumb_active = "Dashboard";

require_once 'includes/header.php';

// Fetch departmental announcements (and global ones)
try {
    $dept_id = $_SESSION['department_id'];
    $stmt = $pdo->prepare("SELECT * FROM announcements WHERE target_audience = 'all' OR (target_audience = 'department' AND department_id = ?) ORDER BY created_at DESC LIMIT 3");
    $stmt->execute([$dept_id]);
    $announcements = $stmt->fetchAll();
} catch (PDOException $e) {
    $announcements = [];
}

// Handle general portal feedback form submission
$feedback_success = "";
$feedback_error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_feedback'])) {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $feedback_error = "CSRF Token validation failed.";
    } else {
        $rating = (int)$_POST['rating'];
        $comments = sanitize_input($_POST['comments']);
        $student_id = $_SESSION['student_id'];

        if ($rating < 1 || $rating > 5) {
            $feedback_error = "Please select a valid rating between 1 and 5.";
        } else {
            try {
                $f_stmt = $pdo->prepare("INSERT INTO feedback (student_id, rating, comments) VALUES (?, ?, ?)");
                $f_stmt->execute([$student_id, $rating, $comments]);
                $feedback_success = "Thank you! Your feedback has been submitted successfully.";
            } catch (PDOException $e) {
                $feedback_error = "Failed to save feedback: " . $e->getMessage();
            }
        }
    }
}
$csrf_token = generate_csrf_token();
?>

<!-- Dashboard Welcome Header -->
<div class="row align-items-center mb-4 g-3">
    <div class="col-md-8">
        <h2 class="mb-1">Hello, <?php echo sanitize_html($_SESSION['student_name']); ?>!</h2>
        <p class="text-secondary mb-0">Welcome back. Here is your overview for the 2026 Academic Year.</p>
    </div>
    <div class="col-md-4 text-md-end">
        <span class="text-secondary small fw-bold">Current Date:</span>
        <div class="h6 text-teal mb-0" style="color: #0F766E;"><i class="far fa-calendar-check me-1"></i> June 16, 2026</div>
    </div>
</div>

<!-- Widgets Row -->
<div class="row g-4 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="widget-card">
            <div class="widget-icon widget-icon-teal">
                <i class="fas fa-chart-line"></i>
            </div>
            <h6 class="text-secondary small fw-bold uppercase">CUMULATIVE GPA</h6>
            <h2 class="mb-1">3.68</h2>
            <span class="text-success small"><i class="fas fa-caret-up me-1"></i>Top 10% of Class</span>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="widget-card">
            <div class="widget-icon widget-icon-orange">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <h6 class="text-secondary small fw-bold uppercase">COMPLETED CREDITS</h6>
            <h2 class="mb-1">68 / 120</h2>
            <span class="text-secondary small">Degree Progress: 56%</span>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="widget-card">
            <div class="widget-icon widget-icon-blue">
                <i class="fas fa-book-bookmark"></i>
            </div>
            <h6 class="text-secondary small fw-bold uppercase">REGISTERED COURSES</h6>
            <h2 class="mb-1">6 Modules</h2>
            <span class="text-teal small" style="color: #14B8A6;">Semester: Summer 2026</span>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="widget-card">
            <div class="widget-icon bg-light text-dark" style="width: 50px; height: 50px; border-radius: 12px; display: flex; justify-content: center; align-items: center; font-size: 1.5rem; margin-bottom: 15px;">
                <i class="fas fa-clock-rotate-left"></i>
            </div>
            <h6 class="text-secondary small fw-bold uppercase">ATTENDANCE RATIO</h6>
            <h2 class="mb-1">94.2%</h2>
            <span class="text-success small">Excellent Status</span>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Left Column: Announcements and Shortcuts -->
    <div class="col-lg-8">
        
        <!-- Announcements Panel -->
        <div class="glass-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0"><i class="fas fa-bullhorn text-teal me-2" style="color: #0F766E;"></i>Recent Announcements</h4>
                <a href="announcements.php" class="small text-teal fw-bold">View All</a>
            </div>
            
            <?php if (empty($announcements)): ?>
                <p class="text-secondary mb-0">No active announcements available.</p>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($announcements as $notice): ?>
                        <div class="list-group-item py-3 px-0 border-bottom border-light">
                            <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                                <h6 class="mb-0 fw-bold"><?php echo sanitize_html($notice['title']); ?></h6>
                                <small class="text-secondary small"><?php echo date("M d, Y", strtotime($notice['created_at'])); ?></small>
                            </div>
                            <p class="text-secondary small mb-2"><?php echo nl2br(sanitize_html(substr($notice['content'], 0, 180))) . (strlen($notice['content']) > 180 ? '...' : ''); ?></p>
                            <?php if ($notice['target_audience'] === 'department'): ?>
                                <span class="badge badge-custom badge-teal"><i class="fas fa-building-columns me-1"></i>CSE Department Only</span>
                            <?php else: ?>
                                <span class="badge badge-custom bg-light text-secondary"><i class="fas fa-users me-1"></i>All Students</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick AI Assistant Banner -->
        <div class="p-4 rounded-4 shadow-sm border text-white d-flex align-items-center justify-content-between flex-wrap gap-3" style="background: linear-gradient(135deg, var(--primary), var(--secondary));">
            <div>
                <h4 class="mb-1"><i class="fas fa-robot me-2"></i>Need Help with Registration or Rules?</h4>
                <p class="mb-0 text-white-50 small">MuseSpark Chatbot handles your campus guidelines instantly.</p>
            </div>
            <a href="../assistant/" class="btn btn-warning py-2 px-4 fw-bold text-dark border-0 rounded-3" style="background-color: var(--accent);"><i class="fas fa-comments me-2"></i>Start AI Chat</a>
        </div>

    </div>

    <!-- Right Column: Quick Calendar and Portal Feedback -->
    <div class="col-lg-4">
        
        <!-- Calendar Quick View -->
        <div class="glass-card p-4 mb-4">
            <h4 class="mb-3"><i class="far fa-calendar-days text-teal me-2" style="color: #0F766E;"></i>Key Dates</h4>
            <div class="d-flex align-items-start mb-3">
                <div class="bg-light text-center p-2 rounded-3 me-3" style="min-width: 50px;">
                    <div class="small text-muted uppercase">JUN</div>
                    <div class="h5 mb-0 fw-bold">19</div>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">CSE Guest Lecture</h6>
                    <small class="text-secondary">Block C, Seminar Hall @ 10:00 AM</small>
                </div>
            </div>
            <div class="d-flex align-items-start mb-3">
                <div class="bg-light text-center p-2 rounded-3 me-3" style="min-width: 50px;">
                    <div class="small text-muted uppercase">JUN</div>
                    <div class="h5 mb-0 fw-bold">30</div>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">Course Registration Deadline</h6>
                    <small class="text-secondary">Registration portal closes @ 11:59 PM</small>
                </div>
            </div>
            <div class="d-flex align-items-start">
                <div class="bg-light text-center p-2 rounded-3 me-3" style="min-width: 50px;">
                    <div class="small text-muted uppercase">JUL</div>
                    <div class="h5 mb-0 fw-bold">14</div>
                </div>
                <div>
                    <h6 class="mb-0 fw-bold">Final Semester Examinations</h6>
                    <small class="text-secondary">All departments. Timetable posted.</small>
                </div>
            </div>
        </div>

        <!-- Portal Feedback Card -->
        <div class="glass-card p-4">
            <h4 class="mb-2"><i class="far fa-star text-teal me-2" style="color: #0F766E;"></i>Rate Portal</h4>
            <p class="text-secondary small mb-3">Tell us how we can make your student experience better.</p>
            
            <?php if (!empty($feedback_success)): ?>
                <div class="alert alert-success py-2 small" role="alert">
                    <?php echo sanitize_html($feedback_success); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($feedback_error)): ?>
                <div class="alert alert-danger py-2 small" role="alert">
                    <?php echo sanitize_html($feedback_error); ?>
                </div>
            <?php endif; ?>

            <form action="dashboard.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div class="mb-3">
                    <label class="form-label text-secondary small fw-bold">RATING</label>
                    <select class="form-select rounded-3 text-warning" name="rating" required>
                        <option value="5">⭐⭐⭐⭐⭐ Excellent (5)</option>
                        <option value="4">⭐⭐⭐⭐ Very Good (4)</option>
                        <option value="3">⭐⭐⭐ Good (3)</option>
                        <option value="2">⭐⭐ Fair (2)</option>
                        <option value="1">⭐ Poor (1)</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label text-secondary small fw-bold">COMMENTS</label>
                    <textarea class="form-control rounded-3" name="comments" rows="3" placeholder="I love the AI chatbot matching..." required></textarea>
                </div>

                <button type="submit" name="submit_feedback" class="btn btn-primary-custom w-100 py-2">
                    Submit Review <i class="fas fa-paper-plane ms-1"></i>
                </button>
            </form>
        </div>

    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
