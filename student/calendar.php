<?php
// student/calendar.php
$page_title = "Academic Calendar";
$breadcrumb_active = "Academic Calendar";

require_once 'includes/header.php';

try {
    $stmt = $pdo->query("SELECT * FROM academic_calendar ORDER BY id ASC");
    $events = $stmt->fetchAll();
} catch (PDOException $e) {
    $events = [];
}
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="glass-card p-4">
            <h2 class="mb-2"><i class="fas fa-calendar-days text-teal me-2" style="color: #0F766E;"></i>Academic Calendar</h2>
            <p class="text-secondary mb-0">Official academic calendar schedule for the Summer 2026 Semester.</p>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Timeline Column -->
    <div class="col-lg-8">
        <div class="glass-card p-4">
            <h4 class="mb-4">Summer Semester 2026 Schedule</h4>
            
            <div class="timeline-container position-relative ps-4" style="border-left: 2px solid var(--border-color);">
                <?php if (empty($events)): ?>
                    <p class="text-secondary small">No academic events scheduled yet.</p>
                <?php else: ?>
                    <?php foreach ($events as $ev): ?>
                        <?php 
                        $text_color = 'text-teal';
                        $color_val = '#0F766E';
                        if ($ev['color_class'] === 'bg-warning') {
                            $text_color = 'text-warning';
                            $color_val = '#F59E0B';
                        } elseif ($ev['color_class'] === 'bg-primary') {
                            $text_color = 'text-primary';
                            $color_val = '#3B82F6';
                        } elseif ($ev['color_class'] === 'bg-success') {
                            $text_color = 'text-success';
                            $color_val = '#10B981';
                        }
                        ?>
                        <div class="timeline-item position-relative mb-4">
                            <span class="position-absolute rounded-circle <?php echo sanitize_html($ev['color_class']); ?>" style="width: 14px; height: 14px; left: -28px; top: 6px; border: 2px solid #fff; background-color: <?php echo $color_val; ?>;"></span>
                            <h5 class="mb-1 <?php echo $text_color; ?>" style="color: <?php echo $color_val; ?>;"><?php echo sanitize_html($ev['date_range']); ?></h5>
                            <h6><?php echo sanitize_html($ev['title']); ?></h6>
                            <p class="text-secondary small"><?php echo sanitize_html($ev['description']); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Info Column -->
    <div class="col-lg-4">
        <div class="glass-card p-4 mb-4">
            <h4 class="mb-3">Quick Contacts</h4>
            <ul class="list-unstyled mb-0">
                <li class="mb-3">
                    <strong>Academic Registry Office</strong><br>
                    <small class="text-secondary"><i class="fas fa-envelope me-1"></i> registry@musespark.edu</small><br>
                    <small class="text-secondary"><i class="fas fa-phone me-1"></i> Ext. 102</small>
                </li>
                <li class="mb-3">
                    <strong>Bursary Department</strong><br>
                    <small class="text-secondary"><i class="fas fa-envelope me-1"></i> bursary@musespark.edu</small><br>
                    <small class="text-secondary"><i class="fas fa-phone me-1"></i> Ext. 105</small>
                </li>
                <li>
                    <strong>Student Advisory</strong><br>
                    <small class="text-secondary"><i class="fas fa-envelope me-1"></i> advising@musespark.edu</small><br>
                    <small class="text-secondary"><i class="fas fa-phone me-1"></i> Ext. 108</small>
                </li>
            </ul>
        </div>

        <div class="widget-card">
            <h4 class="mb-3">Did You Know?</h4>
            <p class="text-secondary small mb-0">You can ask the MuseSpark chatbot about key dates! Just type "When does late registration end?" or "When do examinations start?" to get instant reminders.</p>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
