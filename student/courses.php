<?php
// student/courses.php
$page_title = "Course Registration Guide";
$breadcrumb_active = "Course Guide";

require_once 'includes/header.php';

try {
    $stmt = $pdo->query("SELECT * FROM course_guide ORDER BY step_number ASC");
    $steps = $stmt->fetchAll();
} catch (PDOException $e) {
    $steps = [];
}

$dept_courses = [];
try {
    $dept_id = $_SESSION['department_id'];
    $c_stmt = $pdo->prepare("SELECT * FROM courses WHERE department_id = ? ORDER BY course_code ASC");
    $c_stmt->execute([$dept_id]);
    $dept_courses = $c_stmt->fetchAll();
} catch (PDOException $e) {
    $dept_courses = [];
}
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="glass-card p-4">
            <h2 class="mb-2"><i class="fas fa-book-open text-teal me-2" style="color: #0F766E;"></i>Course Registration Guide</h2>
            <p class="text-secondary mb-0">Step-by-step manual and policies for selecting and submitting courses.</p>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        
        <!-- Steps to register -->
        <div class="glass-card p-4 mb-4">
            <h4 class="mb-3">Registration Procedure</h4>
            <ol class="list-group list-group-numbered list-group-flush mb-0">
                <?php if (empty($steps)): ?>
                    <li class="list-group-item px-0 py-3 text-secondary">No registration steps defined.</li>
                <?php else: ?>
                    <?php foreach ($steps as $st): ?>
                        <li class="list-group-item px-0 py-3 text-secondary">
                            <strong class="text-dark"><?php echo sanitize_html($st['title']); ?>:</strong> <?php echo sanitize_html($st['description']); ?>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ol>
        </div>

        <!-- Offered Department Courses -->
        <div class="glass-card p-4 mb-4 mt-4">
            <h4 class="mb-3">Offered Courses - <?php echo sanitize_html($_SESSION['department_name']); ?></h4>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 25%;">Course Code</th>
                            <th style="width: 55%;">Course Title</th>
                            <th style="width: 20%;">Credit Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dept_courses)): ?>
                            <tr><td colspan="3" class="text-center text-secondary py-3">No courses registered for your department yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($dept_courses as $c): ?>
                                <tr>
                                    <td><span class="badge badge-custom badge-teal"><?php echo sanitize_html($c['course_code']); ?></span></td>
                                    <td><strong class="text-dark"><?php echo sanitize_html($c['course_name']); ?></strong></td>
                                    <td><?php echo sanitize_html($c['credits']); ?> Credits</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Academic Load Policy -->
        <div class="glass-card p-4">
            <h4 class="mb-3">Credit Load Requirements</h4>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Student Category</th>
                            <th>Min Credits</th>
                            <th>Max Credits</th>
                            <th>GPA Threshold</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><strong>Full-Time Undergraduate</strong></td>
                            <td>12 Credits</td>
                            <td>18 Credits</td>
                            <td>No restriction</td>
                        </tr>
                        <tr>
                            <td><strong>Honor Roll Students</strong></td>
                            <td>12 Credits</td>
                            <td>21 Credits</td>
                            <td>GPA &ge; 3.50</td>
                        </tr>
                        <tr>
                            <td><strong>Part-Time Students</strong></td>
                            <td>6 Credits</td>
                            <td>11 Credits</td>
                            <td>No restriction</td>
                        </tr>
                        <tr>
                            <td><strong>Academic Probation</strong></td>
                            <td>9 Credits</td>
                            <td>12 Credits</td>
                            <td>GPA &lt; 2.00</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="alert bg-light text-secondary small mb-0 mt-3">
                <i class="fas fa-triangle-exclamation text-warning me-2"></i><strong>Important Notice:</strong> Dropping a core course after week 2 without administrative approval results in a grade of "WF" (Withdrawn Fail).
            </div>
        </div>

    </div>

    <!-- Sidebar Info -->
    <div class="col-lg-4">
        <div class="glass-card p-4 mb-4" style="border-left: 4px solid var(--accent);">
            <h4 class="mb-3 text-warning" style="color: var(--accent);"><i class="fas fa-hand-holding-dollar me-2"></i>Fees & Fines</h4>
            <ul class="list-unstyled mb-0">
                <li class="mb-3">
                    <strong>Standard Registration:</strong><br>
                    <span class="text-secondary small">Included in regular tuition fee structures.</span>
                </li>
                <li class="mb-3">
                    <strong>Late Registration Fee:</strong><br>
                    <span class="text-secondary small">A fine of <strong class="text-dark">$50.00</strong> will be charged for any registrations submitted after June 15th.</span>
                </li>
                <li>
                    <strong>Add / Drop Fees:</strong><br>
                    <span class="text-secondary small">Course edits are free during week 1, but cost $10 per module thereafter.</span>
                </li>
            </ul>
        </div>

        <div class="widget-card">
            <h4 class="mb-2"><i class="fas fa-circle-question text-teal me-2" style="color:#0F766E;"></i>Need Help?</h4>
            <p class="text-secondary small">Not sure if you cleared your course prerequisites? Spark up a conversation with the AI chatbot to inspect! E.g. "What are the prerequisites for cloud computing?"</p>
            <a href="../assistant/" class="btn btn-primary-custom btn-sm w-100 mt-2">Chat Assistant</a>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
