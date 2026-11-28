<?php
// student/exams.php
$page_title = "Examination Information";
$breadcrumb_active = "Exams";

require_once 'includes/header.php';

try {
    $stmt = $pdo->query("SELECT * FROM examination_info ORDER BY course_code ASC");
    $exams = $stmt->fetchAll();
} catch (PDOException $e) {
    $exams = [];
}
?>

<div class="row mb-4">
    <div class="col-12">
        <div class="glass-card p-4">
            <h2 class="mb-2"><i class="fas fa-file-signature text-teal me-2" style="color: #0F766E;"></i>Examination Information</h2>
            <p class="text-secondary mb-0">Review rules, timetables, and policies for the upcoming Summer 2026 Finals.</p>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        
        <!-- Exam Rules -->
        <div class="glass-card p-4 mb-4">
            <h4 class="mb-3">Examination Rules & Code of Conduct</h4>
            <div class="row g-3 text-secondary small">
                <div class="col-md-6 d-flex">
                    <i class="fas fa-circle-info text-teal me-2 mt-1" style="color: #0F766E;"></i>
                    <span><strong>Valid Student ID:</strong> You must present your physical student identity card and examination permit slip to enter the hall.</span>
                </div>
                <div class="col-md-6 d-flex">
                    <i class="fas fa-circle-info text-teal me-2 mt-1" style="color: #0F766E;"></i>
                    <span><strong>Lateness Policy:</strong> Students arriving more than 30 minutes after the exam starts will not be allowed entry. No extra time for latecomers.</span>
                </div>
                <div class="col-md-6 d-flex">
                    <i class="fas fa-circle-info text-teal me-2 mt-1" style="color: #0F766E;"></i>
                    <span><strong>Electronic Devices:</strong> Smartwatches, smartphones, and laptops are strictly prohibited. Calculators are allowed only for engineering courses.</span>
                </div>
                <div class="col-md-6 d-flex">
                    <i class="fas fa-circle-info text-teal me-2 mt-1" style="color: #0F766E;"></i>
                    <span><strong>Academic Dishonesty:</strong> Any form of cheating or copying will result in immediate suspension, exam disqualification, and grade of "XF".</span>
                </div>
            </div>
        </div>

        <!-- Timetable -->
        <div class="glass-card p-4">
            <h4 class="mb-3">Summer 2026 Examination Schedule</h4>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Course Code</th>
                            <th>Module Title</th>
                            <th>Exam Date</th>
                            <th>Venue</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($exams)): ?>
                            <tr><td colspan="5" class="text-center text-secondary py-3">No examinations scheduled yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($exams as $ex): ?>
                                <tr>
                                    <td><strong><?php echo sanitize_html($ex['course_code']); ?></strong></td>
                                    <td><?php echo sanitize_html($ex['module_title']); ?></td>
                                    <td><?php echo sanitize_html($ex['exam_date']); ?></td>
                                    <td><?php echo sanitize_html($ex['venue']); ?></td>
                                    <td>
                                        <?php if (strtolower($ex['status']) === 'confirmed'): ?>
                                            <span class="badge bg-success rounded-pill">Confirmed</span>
                                        <?php elseif (strtolower($ex['status']) === 'postponed'): ?>
                                            <span class="badge bg-danger rounded-pill">Postponed</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary rounded-pill"><?php echo sanitize_html($ex['status']); ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- Grading Index -->
    <div class="col-lg-4">
        <div class="glass-card p-4 mb-4">
            <h4 class="mb-3">Grading Scale & CGPA Scheme</h4>
            <div class="table-responsive">
                <table class="table table-sm table-borderless text-secondary small">
                    <thead>
                        <tr class="border-bottom">
                            <th>Grade</th>
                            <th>Mark Range</th>
                            <th>GP Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="text-dark fw-bold">A</td>
                            <td>80 - 100</td>
                            <td>4.00</td>
                        </tr>
                        <tr>
                            <td class="text-dark fw-bold">B+</td>
                            <td>75 - 79</td>
                            <td>3.50</td>
                        </tr>
                        <tr>
                            <td class="text-dark fw-bold">B</td>
                            <td>70 - 74</td>
                            <td>3.00</td>
                        </tr>
                        <tr>
                            <td class="text-dark fw-bold">C+</td>
                            <td>65 - 69</td>
                            <td>2.50</td>
                        </tr>
                        <tr>
                            <td class="text-dark fw-bold">C</td>
                            <td>60 - 64</td>
                            <td>2.00</td>
                        </tr>
                        <tr>
                            <td class="text-dark fw-bold">D</td>
                            <td>50 - 59</td>
                            <td>1.00</td>
                        </tr>
                        <tr>
                            <td class="text-danger fw-bold">F</td>
                            <td>0 - 49</td>
                            <td>0.00</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="widget-card">
            <h4 class="mb-2"><i class="fas fa-microchip text-teal me-2" style="color:#0F766E;"></i>Ask MuseSpark</h4>
            <p class="text-secondary small">Looking for exam venues or grading questions? Ask our AI assistant! Type "Where is Block C Hall A?" or "Explain GPA rules."</p>
            <a href="../assistant/" class="btn btn-primary-custom btn-sm w-100">Consult AI</a>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
