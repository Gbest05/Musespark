<?php
// student/register.php
require_once '../config/db.php';
require_once '../includes/functions.php';

if (is_student_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

// Fetch departments for registration dropdown
try {
    $dept_stmt = $pdo->query("SELECT id, name, code FROM departments ORDER BY name ASC");
    $departments = $dept_stmt->fetchAll();
} catch (PDOException $e) {
    $departments = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token validation failed. Please reload the page.";
    } else {
        $student_num = sanitize_input($_POST['student_number']);
        $full_name = sanitize_input($_POST['full_name']);
        $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
        $department_id = (int)$_POST['department_id'];
        $enrollment_year = (int)$_POST['enrollment_year'];
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($student_num) || empty($full_name) || empty($email) || empty($department_id) || empty($enrollment_year) || empty($password)) {
            $error = "All fields are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters long.";
        } else {
            // Check if student number or email already exists
            $check_stmt = $pdo->prepare("SELECT id FROM students WHERE student_number = ? OR email = ? LIMIT 1");
            $check_stmt->execute([$student_num, $email]);
            if ($check_stmt->fetch()) {
                $error = "Student Number or Email already registered.";
            } else {
                // Hash Password
                $password_hash = password_hash($password, PASSWORD_DEFAULT);

                try {
                    $insert_stmt = $pdo->prepare("INSERT INTO students (student_number, full_name, email, password_hash, department_id, enrollment_year, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
                    $insert_stmt->execute([$student_num, $full_name, $email, $password_hash, $department_id, $enrollment_year]);
                    
                    // Fetch created student details to start session
                    $new_id = $pdo->lastInsertId();
                    $student_stmt = $pdo->prepare("SELECT s.*, d.name AS department_name FROM students s JOIN departments d ON s.department_id = d.id WHERE s.id = ?");
                    $student_stmt->execute([$new_id]);
                    $student = $student_stmt->fetch();

                    $_SESSION['student_logged_in'] = true;
                    $_SESSION['student_id'] = $student['id'];
                    $_SESSION['student_number'] = $student['student_number'];
                    $_SESSION['student_name'] = $student['full_name'];
                    $_SESSION['student_email'] = $student['email'];
                    $_SESSION['department_id'] = $student['department_id'];
                    $_SESSION['department_name'] = $student['department_name'];
                    $_SESSION['enrollment_year'] = $student['enrollment_year'];
                    $_SESSION['profile_pic'] = $student['profile_pic'];

                    set_flash_message('success', 'Registration completed successfully! Welcome to your dashboard.');
                    header("Location: dashboard.php");
                    exit;
                } catch (PDOException $e) {
                    $error = "Database error occurred. Please try again. Error details: " . $e->getMessage();
                }
            }
        }
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal Registration | MuseSpark</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css?v=1.5" rel="stylesheet">
    <?php render_custom_colors_css(); ?>
    <style>
        body {
            background: radial-gradient(circle at 10% 20%, rgba(20, 184, 166, 0.04) 0%, rgba(255, 255, 255, 0) 90%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
    </style>
</head>
<body>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-6 col-md-8">
                
                <div class="text-center mb-4">
                    <a href="../index.php" class="d-inline-flex align-items-center text-decoration-none">
                        <i class="fas fa-microchip text-teal me-2 fs-3" style="color:var(--primary);"></i>
                        <span class="logo-glow fs-3">MuseSpark</span>
                    </a>
                    <h5 class="text-muted mt-2">Campus Information Services</h5>
                </div>

                <div class="glass-card p-4 shadow-lg border-0">
                    <h3 class="mb-3 text-center">Student Registration</h3>
                    <p class="text-secondary text-center small mb-4">Create your student portal account to unlock AI assistant history and announcements.</p>
                    
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-triangle-exclamation me-2"></i><?php echo sanitize_html($error); ?>
                        </div>
                    <?php endif; ?>

                    <form action="register.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-bold">STUDENT NUMBER</label>
                                <input type="text" class="form-control rounded-3" name="student_number" placeholder="STU1004" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-bold">FULL NAME</label>
                                <input type="text" class="form-control rounded-3" name="full_name" placeholder="John Doe" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label text-secondary small fw-bold">UNIVERSITY EMAIL</label>
                                <input type="email" class="form-control rounded-3" name="email" placeholder="john.doe@student.edu" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-bold">DEPARTMENT</label>
                                <select class="form-select rounded-3" name="department_id" required>
                                    <option value="" disabled selected>Select Department</option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?php echo $dept['id']; ?>"><?php echo sanitize_html($dept['name']) . " (" . sanitize_html($dept['code']) . ")"; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-bold">ENROLLMENT YEAR</label>
                                <input type="number" class="form-control rounded-3" name="enrollment_year" value="2026" min="2020" max="2030" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-bold">PASSWORD</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control border-start-0 border-end-0" name="password" placeholder="Min 6 characters" required>
                                    <button class="btn btn-outline-secondary bg-white border-start-0 text-muted rounded-end-3 password-toggle-btn" type="button" style="border-color: #dee2e6;">
                                        <i class="far fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-secondary small fw-bold">CONFIRM PASSWORD</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-lock"></i></span>
                                    <input type="password" class="form-control border-start-0 border-end-0" name="confirm_password" placeholder="Confirm password" required>
                                    <button class="btn btn-outline-secondary bg-white border-start-0 text-muted rounded-end-3 password-toggle-btn" type="button" style="border-color: #dee2e6;">
                                        <i class="far fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary-custom w-100 py-3 rounded-3 mt-4 mb-3">
                            Create Account <i class="fas fa-user-plus ms-2"></i>
                        </button>

                        <div class="text-center">
                            <span class="text-secondary small">Already have an account?</span>
                            <a href="login.php" class="small text-teal fw-bold">Log In</a>
                        </div>
                    </form>
                </div>

                <div class="text-center mt-4">
                    <a href="../index.php" class="text-secondary small"><i class="fas fa-arrow-left me-1"></i> Back to Landing Page</a>
                </div>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/js/main.js?v=1.5"></script>
</body>
</html>
