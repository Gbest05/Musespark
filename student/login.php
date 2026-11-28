<?php
// student/login.php
require_once '../config/db.php';
require_once '../includes/functions.php';

// Redirect if already logged in
if (is_student_logged_in()) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Check
    if (!isset($_POST['csrf_token']) || !validate_csrf_token($_POST['csrf_token'])) {
        $error = "CSRF Token validation failed. Please reload the page.";
    } else {
        $student_num = sanitize_input($_POST['student_number']);
        $password = $_POST['password'];

        if (empty($student_num) || empty($password)) {
            $error = "Please fill in all fields.";
        } else {
            // 1. Verify student in database (by student number or email)
            $stmt = $pdo->prepare("SELECT s.*, d.name AS department_name FROM students s JOIN departments d ON s.department_id = d.id WHERE s.student_number = ? OR s.email = ? LIMIT 1");
            $stmt->execute([$student_num, $student_num]);
            $student = $stmt->fetch();

            if ($student && password_verify($password, $student['password_hash'])) {
                if ($student['status'] !== 'active') {
                    $error = "Your account is " . $student['status'] . ". Please contact administration.";
                } else {
                    // Start Session
                    $_SESSION['student_logged_in'] = true;
                    $_SESSION['student_id'] = $student['id'];
                    $_SESSION['student_number'] = $student['student_number'];
                    $_SESSION['student_name'] = $student['full_name'];
                    $_SESSION['student_email'] = $student['email'];
                    $_SESSION['department_id'] = $student['department_id'];
                    $_SESSION['department_name'] = $student['department_name'];
                    $_SESSION['enrollment_year'] = $student['enrollment_year'];
                    $_SESSION['profile_pic'] = $student['profile_pic'];

                    set_flash_message('success', 'Logged in successfully! Welcome to your student portal.');
                    header("Location: dashboard.php");
                    exit;
                }
            } else {
                // 2. Fallback check for admin in database (by username or email)
                $admin_stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ? OR email = ? LIMIT 1");
                $admin_stmt->execute([$student_num, $student_num]);
                $admin = $admin_stmt->fetch();

                if ($admin && password_verify($password, $admin['password_hash'])) {
                    // Start Admin Session
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['admin_name'] = $admin['full_name'];
                    $_SESSION['admin_role'] = $admin['role'];
                    $_SESSION['admin_profile_pic'] = $admin['profile_pic'];

                    set_flash_message('success', 'Logged in as Admin successfully! Redirecting to admin panel...');
                    header("Location: ../admin/dashboard.php");
                    exit;
                } else {
                    $error = "Invalid credentials. Please enter a valid student number, admin username, or email.";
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
    <title>Student Portal Login | MuseSpark</title>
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
            <div class="col-md-6 col-lg-5">
                
                <div class="text-center mb-4">
                    <a href="../index.php" class="d-inline-flex align-items-center text-decoration-none">
                        <i class="fas fa-microchip text-teal me-2 fs-3" style="color:var(--primary);"></i>
                        <span class="logo-glow fs-3">MuseSpark</span>
                    </a>
                    <h5 class="text-muted mt-2">Campus Information Services</h5>
                </div>

                <div class="glass-card p-4 shadow-lg border-0">
                    <h3 class="mb-3 text-center">MuseSpark Portal Login</h3>
                    <p class="text-secondary text-center small mb-4">Access announcements, academic tools, administrative actions, and chatbot logs.</p>
                    
                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="fas fa-triangle-exclamation me-2"></i><?php echo sanitize_html($error); ?>
                        </div>
                    <?php endif; ?>

                    <?php display_flash_messages(); ?>

                    <form action="login.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-bold">STUDENT NUMBER OR ADMIN USERNAME</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-id-card"></i></span>
                                <input type="text" class="form-control border-start-0 rounded-end-3" name="student_number" placeholder="STU1001 or admin" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label text-secondary small fw-bold">PASSWORD</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="fas fa-lock"></i></span>
                                <input type="password" class="form-control border-start-0 border-end-0" name="password" placeholder="••••••••" required>
                                <button class="btn btn-outline-secondary bg-white border-start-0 text-muted rounded-end-3 password-toggle-btn" type="button" style="border-color: #dee2e6;">
                                    <i class="far fa-eye"></i>
                                </button>
                            </div>
                            <div class="text-end mt-2">
                                <a href="#" onclick="alert('Password reset helper: Please contact IT helpdesk support@musespark.edu or check schema.sql for default seed passwords (STU1001 uses StudentPass123!)');" class="small text-teal">Forgot Password?</a>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary-custom w-100 py-3 rounded-3 mb-3">
                            Log In <i class="fas fa-arrow-right-to-bracket ms-2"></i>
                        </button>

                        <div class="text-center">
                            <span class="text-secondary small">New student?</span>
                            <a href="register.php" class="small text-teal fw-bold">Register Account</a>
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
