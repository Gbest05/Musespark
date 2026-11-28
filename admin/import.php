<?php
// admin/import.php
$page_title = "Import CSV Center";
$breadcrumb_active = "Import CSV";

require_once 'includes/header.php';

$error = "";
$success_msg = "";
$details = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token validation failed.";
    } else {
        $import_type = sanitize_input($_POST['import_type']);
        
        if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['csv_file']['tmp_name'];
            $file_name = $_FILES['csv_file']['name'];
            $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            if ($ext !== 'csv') {
                $error = "Please upload a valid CSV file (.csv).";
            } else {
                // Open and read CSV
                if (($handle = fopen($file_tmp, "r")) !== false) {
                    // Skip header row
                    $headers = fgetcsv($handle, 1000, ",");
                    
                    $row_count = 0;
                    $skip_count = 0;
                    $line = 1; // Tracks CSV line number

                    $pdo->beginTransaction();

                    try {
                        while (($data = fgetcsv($handle, 1000, ",")) !== false) {
                            $line++;
                            // Skip empty rows
                            if (empty($data) || count($data) < 2) continue;

                            if ($import_type === 'knowledge') {
                                // Expected columns: title, content, category, tags
                                if (count($data) >= 3) {
                                    $title = sanitize_input($data[0]);
                                    $content = sanitize_input($data[1]);
                                    $category = sanitize_input($data[2]);
                                    $tags = isset($data[3]) ? sanitize_input($data[3]) : '';

                                    if (!empty($title) && !empty($content) && !empty($category)) {
                                        $ins = $pdo->prepare("INSERT INTO knowledge_base (title, content, category, tags) VALUES (?, ?, ?, ?)");
                                        $ins->execute([$title, $content, $category, $tags]);
                                        $row_count++;
                                    } else {
                                        $skip_count++;
                                        $details[] = "Row {$line}: Skipping due to empty title/content/category.";
                                    }
                                } else {
                                    $skip_count++;
                                    $details[] = "Row {$line}: Skipping due to missing columns.";
                                }
                            } elseif ($import_type === 'students') {
                                // Expected columns: student_number, full_name, email, password, department_code, enrollment_year
                                if (count($data) >= 6) {
                                    $stu_num = sanitize_input($data[0]);
                                    $name = sanitize_input($data[1]);
                                    $email = filter_var($data[2], FILTER_SANITIZE_EMAIL);
                                    $pwd = $data[3];
                                    $dept_code = sanitize_input($data[4]);
                                    $year = (int)$data[5];

                                    // Check unique student number/email
                                    $chk = $pdo->prepare("SELECT id FROM students WHERE student_number = ? OR email = ? LIMIT 1");
                                    $chk->execute([$stu_num, $email]);
                                    
                                    // Fetch department ID
                                    $dept_stmt = $pdo->prepare("SELECT id FROM departments WHERE code = ? LIMIT 1");
                                    $dept_stmt->execute([$dept_code]);
                                    $dept = $dept_stmt->fetch();

                                    if ($chk->fetch()) {
                                        $skip_count++;
                                        $details[] = "Row {$line}: Skipping. Student ID {$stu_num} or Email {$email} already exists.";
                                    } elseif (!$dept) {
                                        $skip_count++;
                                        $details[] = "Row {$line}: Skipping. Department code '{$dept_code}' not found.";
                                    } else {
                                        $hash = password_hash($pwd, PASSWORD_DEFAULT);
                                        $ins = $pdo->prepare("INSERT INTO students (student_number, full_name, email, password_hash, department_id, enrollment_year, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
                                        $ins->execute([$stu_num, $name, $email, $hash, $dept['id'], $year]);
                                        $row_count++;
                                    }
                                } else {
                                    $skip_count++;
                                    $details[] = "Row {$line}: Skipping due to missing columns (requires 6 columns).";
                                }

                            } elseif ($import_type === 'departments') {
                                // Expected columns: name, code, head_of_department, email
                                if (count($data) >= 4) {
                                    $name = sanitize_input($data[0]);
                                    $code = sanitize_input($data[1]);
                                    $hod = sanitize_input($data[2]);
                                    $email = filter_var($data[3], FILTER_SANITIZE_EMAIL);

                                    // Check unique code
                                    $chk = $pdo->prepare("SELECT id FROM departments WHERE code = ? LIMIT 1");
                                    $chk->execute([$code]);

                                    if ($chk->fetch()) {
                                        $skip_count++;
                                        $details[] = "Row {$line}: Skipping. Department code {$code} already exists.";
                                    } else {
                                        $ins = $pdo->prepare("INSERT INTO departments (name, code, head_of_department, email) VALUES (?, ?, ?, ?)");
                                        $ins->execute([$name, $code, $hod, $email]);
                                        $row_count++;
                                    }
                                } else {
                                    $skip_count++;
                                    $details[] = "Row {$line}: Skipping due to missing columns (requires 4 columns).";
                                }
                            } elseif ($import_type === 'calendar') {
                                // Expected columns: date_range, title, description, color_class
                                if (count($data) >= 3) {
                                    $date_range = sanitize_input($data[0]);
                                    $title = sanitize_input($data[1]);
                                    $description = sanitize_input($data[2]);
                                    $color_class = isset($data[3]) ? sanitize_input($data[3]) : 'bg-teal';

                                    if (!empty($date_range) && !empty($title) && !empty($description)) {
                                        $ins = $pdo->prepare("INSERT INTO academic_calendar (date_range, title, description, color_class) VALUES (?, ?, ?, ?)");
                                        $ins->execute([$date_range, $title, $description, $color_class]);
                                        $row_count++;
                                    } else {
                                        $skip_count++;
                                        $details[] = "Row {$line}: Skipping. Date range, title, and description must not be empty.";
                                    }
                                } else {
                                    $skip_count++;
                                    $details[] = "Row {$line}: Skipping due to missing columns (requires at least 3 columns).";
                                }
                            } elseif ($import_type === 'courses') {
                                // Expected columns: step_number, title, description
                                if (count($data) >= 3) {
                                    $step_number = (int)$data[0];
                                    $title = sanitize_input($data[1]);
                                    $description = sanitize_input($data[2]);

                                    if ($step_number > 0 && !empty($title) && !empty($description)) {
                                        $ins = $pdo->prepare("INSERT INTO course_guide (step_number, title, description) VALUES (?, ?, ?)");
                                        $ins->execute([$step_number, $title, $description]);
                                        $row_count++;
                                    } else {
                                        $skip_count++;
                                        $details[] = "Row {$line}: Skipping. Step number, title, and description must not be empty.";
                                    }
                                } else {
                                    $skip_count++;
                                    $details[] = "Row {$line}: Skipping due to missing columns (requires 3 columns).";
                                }
                            } elseif ($import_type === 'exams') {
                                // Expected columns: course_code, module_title, exam_date, venue, status
                                if (count($data) >= 4) {
                                    $course_code = sanitize_input($data[0]);
                                    $module_title = sanitize_input($data[1]);
                                    $exam_date = sanitize_input($data[2]);
                                    $venue = sanitize_input($data[3]);
                                    $status = isset($data[4]) ? sanitize_input($data[4]) : 'Confirmed';

                                    if (!empty($course_code) && !empty($module_title) && !empty($exam_date) && !empty($venue)) {
                                        $ins = $pdo->prepare("INSERT INTO examination_info (course_code, module_title, exam_date, venue, status) VALUES (?, ?, ?, ?, ?)");
                                        $ins->execute([$course_code, $module_title, $exam_date, $venue, $status]);
                                        $row_count++;
                                    } else {
                                        $skip_count++;
                                        $details[] = "Row {$line}: Skipping. Course code, module title, exam date, and venue must not be empty.";
                                    }
                                } else {
                                    $skip_count++;
                                    $details[] = "Row {$line}: Skipping due to missing columns (requires at least 4 columns).";
                                }
                            } elseif ($import_type === 'announcements') {
                                // Expected columns: title, content, target_audience, department_code
                                if (count($data) >= 2) {
                                    $title = sanitize_input($data[0]);
                                    $content = sanitize_input($data[1]);
                                    $target_audience = isset($data[2]) ? strtolower(sanitize_input($data[2])) : 'all';
                                    $dept_code = isset($data[3]) ? sanitize_input($data[3]) : '';

                                    $dept_id = null;
                                    if ($target_audience === 'department' && !empty($dept_code)) {
                                        $dept_stmt = $pdo->prepare("SELECT id FROM departments WHERE code = ? LIMIT 1");
                                        $dept_stmt->execute([$dept_code]);
                                        $dept = $dept_stmt->fetch();
                                        if ($dept) {
                                            $dept_id = $dept['id'];
                                        } else {
                                            $target_audience = 'all';
                                            $details[] = "Row {$line}: Warning. Department code '{$dept_code}' not found. Defaulted to all audience.";
                                        }
                                    }

                                    if (!empty($title) && !empty($content)) {
                                        $ins = $pdo->prepare("INSERT INTO announcements (title, content, target_audience, department_id) VALUES (?, ?, ?, ?)");
                                        $ins->execute([$title, $content, $target_audience, $dept_id]);
                                        $row_count++;
                                    } else {
                                        $skip_count++;
                                        $details[] = "Row {$line}: Skipping. Title and content must not be empty.";
                                    }
                                } else {
                                    $skip_count++;
                                    $details[] = "Row {$line}: Skipping due to missing columns (requires at least 2 columns).";
                                }
                            } elseif ($import_type === 'faq') {
                                // Expected columns: question, answer, category
                                if (count($data) >= 3) {
                                    $question = sanitize_input($data[0]);
                                    $answer = sanitize_input($data[1]);
                                    $category = sanitize_input($data[2]);

                                    if (!empty($question) && !empty($answer) && !empty($category)) {
                                        $ins = $pdo->prepare("INSERT INTO faq (question, answer, category) VALUES (?, ?, ?)");
                                        $ins->execute([$question, $answer, $category]);
                                        $row_count++;
                                    } else {
                                        $skip_count++;
                                        $details[] = "Row {$line}: Skipping. Question, answer, and category must not be empty.";
                                    }
                                } else {
                                    $skip_count++;
                                    $details[] = "Row {$line}: Skipping due to missing columns (requires 3 columns).";
                                }
                            } elseif ($import_type === 'academic_courses') {
                                // Expected columns: course_code, course_name, department_code, credits
                                if (count($data) >= 4) {
                                    $course_code = sanitize_input($data[0]);
                                    $course_name = sanitize_input($data[1]);
                                    $dept_code = sanitize_input($data[2]);
                                    $credits = (int)$data[3];

                                    // Verify department_code exists
                                    $dept_stmt = $pdo->prepare("SELECT id FROM departments WHERE code = ? LIMIT 1");
                                    $dept_stmt->execute([$dept_code]);
                                    $dept = $dept_stmt->fetch();

                                    // Check unique course_code
                                    $chk = $pdo->prepare("SELECT id FROM courses WHERE course_code = ? LIMIT 1");
                                    $chk->execute([$course_code]);

                                    if ($chk->fetch()) {
                                        $skip_count++;
                                        $details[] = "Row {$line}: Skipping. Course code '{$course_code}' already exists.";
                                    } elseif (!$dept) {
                                        $skip_count++;
                                        $details[] = "Row {$line}: Skipping. Department code '{$dept_code}' not found.";
                                    } elseif ($credits <= 0) {
                                        $skip_count++;
                                        $details[] = "Row {$line}: Skipping. Credits must be a positive integer.";
                                    } else {
                                        $ins = $pdo->prepare("INSERT INTO courses (course_code, course_name, department_id, credits) VALUES (?, ?, ?, ?)");
                                        $ins->execute([$course_code, $course_name, $dept['id'], $credits]);
                                        $row_count++;
                                    }
                                } else {
                                    $skip_count++;
                                    $details[] = "Row {$line}: Skipping due to missing columns (requires 4 columns).";
                                }
                            }
                        }

                        $pdo->commit();
                        $success_msg = "Successfully processed CSV import! Imported: {$row_count} rows. Skipped: {$skip_count} rows.";
                    } catch (PDOException $e) {
                        $pdo->rollBack();
                        $error = "Transaction failed. Database error: " . $e->getMessage();
                    }
                    fclose($handle);
                } else {
                    $error = "Failed to open the uploaded file.";
                }
            }
        } else {
            $error = "Please select a valid CSV file.";
        }
    }
}

$csrf_token = generate_csrf_token();
?>

<!-- Title Banner -->
<div class="row mb-4 align-items-center">
    <div class="col-12">
        <h2 class="mb-1 text-dark"><i class="fas fa-file-import text-teal me-2" style="color:#0F766E;"></i>CSV Import Center</h2>
        <p class="text-secondary small mb-0">Upload bulk CSV files to populate the database tables in seconds.</p>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger mb-4"><?php echo sanitize_html($error); ?></div>
<?php endif; ?>

<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success mb-4">
        <i class="fas fa-circle-check me-2"></i><strong><?php echo sanitize_html($success_msg); ?></strong>
        <?php if (!empty($details)): ?>
            <div class="mt-2 small border-top pt-2" style="max-height: 150px; overflow-y: auto;">
                <?php foreach ($details as $info): ?>
                    <div><i class="fas fa-circle-info me-1 text-warning"></i><?php echo sanitize_html($info); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="glass-card p-4">
            
            <!-- Tabs Controls -->
            <ul class="nav nav-tabs border-bottom mb-4" id="importTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-bold" id="kb-tab" data-bs-toggle="tab" data-bs-target="#kb-pane" type="button" role="tab"><i class="fas fa-book-atlas me-1"></i>Knowledge Base</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold" id="students-tab" data-bs-toggle="tab" data-bs-target="#students-pane" type="button" role="tab"><i class="fas fa-user-graduate me-1"></i>Students</button>
                </li>

                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold" id="depts-tab" data-bs-toggle="tab" data-bs-target="#depts-pane" type="button" role="tab"><i class="fas fa-building-columns me-1"></i>Departments</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold" id="calendar-tab" data-bs-toggle="tab" data-bs-target="#calendar-pane" type="button" role="tab"><i class="fas fa-calendar-days me-1"></i>Calendar</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold" id="courses-tab" data-bs-toggle="tab" data-bs-target="#courses-pane" type="button" role="tab"><i class="fas fa-book-open me-1"></i>Course Guide</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold" id="exams-tab" data-bs-toggle="tab" data-bs-target="#exams-pane" type="button" role="tab"><i class="fas fa-file-signature me-1"></i>Exams</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold" id="announcements-tab" data-bs-toggle="tab" data-bs-target="#announcements-pane" type="button" role="tab"><i class="fas fa-bullhorn me-1"></i>Announcements</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold" id="faq-tab" data-bs-toggle="tab" data-bs-target="#faq-pane" type="button" role="tab"><i class="fas fa-circle-question me-1"></i>FAQs</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link fw-bold" id="academic-courses-tab" data-bs-toggle="tab" data-bs-target="#academic-courses-pane" type="button" role="tab"><i class="fas fa-book me-1"></i>Academic Courses</button>
                </li>
            </ul>

            <!-- Tabs Contents -->
            <div class="tab-content" id="importTabsContent">
                
                <!-- Tab 1: KB -->
                <div class="tab-pane fade show active" id="kb-pane" role="tabpanel">
                    <h5>Bulk Import Knowledge Base</h5>
                    <p class="text-secondary small mb-3">CSV format should contain headers: <strong>title, content, category, tags</strong></p>
                    
                    <form action="import.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="import_type" value="knowledge">
                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-bold">SELECT CSV FILE</label>
                            <input class="form-control rounded-3" type="file" name="csv_file" accept=".csv" required>
                        </div>
                        <button type="submit" class="btn btn-primary-custom">Execute KB Import <i class="fas fa-upload ms-1"></i></button>
                    </form>
                </div>

                <!-- Tab 2: Students -->
                <div class="tab-pane fade" id="students-pane" role="tabpanel">
                    <h5>Bulk Import Students</h5>
                    <p class="text-secondary small mb-3">CSV format should contain headers: <strong>student_number, full_name, email, password, department_code, enrollment_year</strong></p>
                    
                    <form action="import.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="import_type" value="students">
                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-bold">SELECT CSV FILE</label>
                            <input class="form-control rounded-3" type="file" name="csv_file" accept=".csv" required>
                        </div>
                        <button type="submit" class="btn btn-primary-custom">Execute Students Import <i class="fas fa-upload ms-1"></i></button>
                    </form>
                </div>



                <!-- Tab 4: Departments -->
                <div class="tab-pane fade" id="depts-pane" role="tabpanel">
                    <h5>Bulk Import Departments</h5>
                    <p class="text-secondary small mb-3">CSV format should contain headers: <strong>name, code, head_of_department, email</strong></p>
                    
                    <form action="import.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="import_type" value="departments">
                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-bold">SELECT CSV FILE</label>
                            <input class="form-control rounded-3" type="file" name="csv_file" accept=".csv" required>
                        </div>
                        <button type="submit" class="btn btn-primary-custom">Execute Dept Import <i class="fas fa-upload ms-1"></i></button>
                    </form>
                </div>

                <!-- Tab 5: Calendar -->
                <div class="tab-pane fade" id="calendar-pane" role="tabpanel">
                    <h5>Bulk Import Calendar Events</h5>
                    <p class="text-secondary small mb-3">CSV format should contain headers: <strong>date_range, title, description, color_class</strong> (color_class: bg-teal, bg-warning, bg-primary, bg-success)</p>
                    
                    <form action="import.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="import_type" value="calendar">
                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-bold">SELECT CSV FILE</label>
                            <input class="form-control rounded-3" type="file" name="csv_file" accept=".csv" required>
                        </div>
                        <button type="submit" class="btn btn-primary-custom">Execute Calendar Import <i class="fas fa-upload ms-1"></i></button>
                    </form>
                </div>

                <!-- Tab 6: Course Guide -->
                <div class="tab-pane fade" id="courses-pane" role="tabpanel">
                    <h5>Bulk Import Course Guide Steps</h5>
                    <p class="text-secondary small mb-3">CSV format should contain headers: <strong>step_number, title, description</strong></p>
                    
                    <form action="import.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="import_type" value="courses">
                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-bold">SELECT CSV FILE</label>
                            <input class="form-control rounded-3" type="file" name="csv_file" accept=".csv" required>
                        </div>
                        <button type="submit" class="btn btn-primary-custom">Execute Course Guide Import <i class="fas fa-upload ms-1"></i></button>
                    </form>
                </div>

                <!-- Tab 7: Exams -->
                <div class="tab-pane fade" id="exams-pane" role="tabpanel">
                    <h5>Bulk Import Exams Schedule</h5>
                    <p class="text-secondary small mb-3">CSV format should contain headers: <strong>course_code, module_title, exam_date, venue, status</strong></p>
                    
                    <form action="import.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="import_type" value="exams">
                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-bold">SELECT CSV FILE</label>
                            <input class="form-control rounded-3" type="file" name="csv_file" accept=".csv" required>
                        </div>
                        <button type="submit" class="btn btn-primary-custom">Execute Exams Import <i class="fas fa-upload ms-1"></i></button>
                    </form>
                </div>

                <!-- Tab 8: Announcements -->
                <div class="tab-pane fade" id="announcements-pane" role="tabpanel">
                    <h5>Bulk Import Announcements</h5>
                    <p class="text-secondary small mb-3">CSV format should contain headers: <strong>title, content, target_audience, department_code</strong> (target_audience: all, department)</p>
                    
                    <form action="import.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="import_type" value="announcements">
                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-bold">SELECT CSV FILE</label>
                            <input class="form-control rounded-3" type="file" name="csv_file" accept=".csv" required>
                        </div>
                        <button type="submit" class="btn btn-primary-custom">Execute Announcements Import <i class="fas fa-upload ms-1"></i></button>
                    </form>
                </div>

                <!-- Tab: FAQs -->
                <div class="tab-pane fade" id="faq-pane" role="tabpanel">
                    <h5>Bulk Import FAQs</h5>
                    <p class="text-secondary small mb-3">CSV format should contain headers: <strong>question, answer, category</strong> (category options: Academics, Finance, Campus Facilities, Account, General)</p>
                    
                    <form action="import.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="import_type" value="faq">
                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-bold">SELECT CSV FILE</label>
                            <input class="form-control rounded-3" type="file" name="csv_file" accept=".csv" required>
                        </div>
                        <button type="submit" class="btn btn-primary-custom">Execute FAQs Import <i class="fas fa-upload ms-1"></i></button>
                    </form>
                </div>

                <!-- Tab: Academic Courses -->
                <div class="tab-pane fade" id="academic-courses-pane" role="tabpanel">
                    <h5>Bulk Import Academic Courses</h5>
                    <p class="text-secondary small mb-3">CSV format should contain headers: <strong>course_code, course_name, department_code, credits</strong> (e.g. CSC 302, Software Engineering Models, CSE, 3)</p>
                    
                    <form action="import.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="import_type" value="academic_courses">
                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-bold">SELECT CSV FILE</label>
                            <input class="form-control rounded-3" type="file" name="csv_file" accept=".csv" required>
                        </div>
                        <button type="submit" class="btn btn-primary-custom">Execute Courses Import <i class="fas fa-upload ms-1"></i></button>
                    </form>
                </div>

            </div>

        </div>
    </div>

    <!-- Quick instructions helper panel -->
    <div class="col-lg-4">
        <div class="widget-card mb-4">
            <h4 class="mb-3 text-warning"><i class="fas fa-triangle-exclamation me-2"></i>Format Notice</h4>
            <p class="text-secondary small">Ensure CSV fields are separated by commas, values are double-quoted if containing commas, and files are encoded in UTF-8 to prevent character distortions during parsing.</p>
        </div>
        <div class="glass-card p-4">
            <h5 class="mb-3">Quick Checklists</h5>
            <ol class="small text-secondary ps-3 mb-0" style="line-height:1.7;">
                <li>The first row of the CSV is automatically treated as headers and skipped.</li>
                <li>Department codes (like CSE, BA) must exist in the database before student or academic course rows are imported.</li>
                <li>Missing department codes will trigger warnings and skip those rows.</li>
                <li><strong>FAQs</strong> category must match: Academics, Finance, Campus Facilities, Account, or General.</li>
            </ol>
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>
