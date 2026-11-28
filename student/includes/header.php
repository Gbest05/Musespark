<?php
// student/includes/header.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

require_student_login();

$website_name = get_setting('website_name', 'MuseSpark');
$website_logo = get_setting('website_logo', '');

// Helper to determine active class
function is_active($page_name) {
    $current_page = basename($_SERVER['PHP_SELF']);
    return ($current_page === $page_name) ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? sanitize_html($page_title) : 'Student Portal'; ?> | <?php echo sanitize_html($website_name); ?></title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Global CSS -->
    <link href="../assets/css/style.css?v=1.7" rel="stylesheet">
    <!-- Dashboard specific CSS -->
    <link href="../assets/css/dashboard.css?v=1.7" rel="stylesheet">
    <?php render_custom_colors_css(); ?>
</head>
<body>

    <!-- Page Loading Screen -->
    <div id="loader-wrapper">
        <div class="text-center">
            <div class="loader-spinner mb-3"></div>
            <h5 class="logo-glow"><?php echo sanitize_html($website_name); ?> Portal</h5>
            <p class="text-muted small">Accessing Secure Student Core...</p>
        </div>
    </div>

    <div class="wrapper">
        <!-- Sidebar Navigation -->
        <nav id="sidebar">
            <div class="sidebar-header d-flex align-items-center">
                <?php if (!empty($website_logo) && file_exists(__DIR__ . '/../../assets/uploads/' . $website_logo)): ?>
                    <img src="../assets/uploads/<?php echo $website_logo; ?>" alt="Logo" class="me-2" style="height: 32px; max-width: 100px; object-fit: contain;">
                <?php else: ?>
                    <i class="fas fa-microchip text-teal me-2 fs-4" style="color: var(--secondary);"></i>
                <?php endif; ?>
                <span class="logo-glow fs-4"><?php echo sanitize_html($website_name); ?></span>
            </div>

            <!-- Student Profile Summary -->
            <div class="p-3 text-center border-bottom border-secondary border-opacity-10">
                <div class="avatar-container d-inline-block position-relative mb-2">
                    <?php if (!empty($_SESSION['profile_pic'])): ?>
                        <img src="../assets/uploads/<?php echo $_SESSION['profile_pic']; ?>" class="rounded-circle shadow-sm" width="64" height="64" alt="Profile pic">
                    <?php else: ?>
                        <div class="bg-teal text-white rounded-circle shadow-sm d-flex align-items-center justify-content-center mx-auto" style="width:64px; height:64px; font-size:1.5rem; background-color: var(--primary);">
                            <?php echo strtoupper(substr($_SESSION['student_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <h6 class="mb-0 text-white"><?php echo sanitize_html($_SESSION['student_name']); ?></h6>
                <small class="text-secondary small"><?php echo sanitize_html($_SESSION['student_number']); ?></small>
            </div>

            <!-- Navigation Lists -->
            <ul class="list-unstyled components">
                <li class="<?php echo is_active('dashboard.php'); ?>">
                    <a href="dashboard.php"><i class="fas fa-table-columns"></i> Dashboard</a>
                </li>
                <li>
                    <a href="../assistant/"><i class="fas fa-robot text-teal"></i> Chat with AI Assistant</a>
                </li>
                <li class="<?php echo is_active('calendar.php'); ?>">
                    <a href="calendar.php"><i class="fas fa-calendar-days"></i> Academic Calendar</a>
                </li>
                <li class="<?php echo is_active('courses.php'); ?>">
                    <a href="courses.php"><i class="fas fa-book-open"></i> Course Guide</a>
                </li>
                <li class="<?php echo is_active('exams.php'); ?>">
                    <a href="exams.php"><i class="fas fa-file-signature"></i> Examination Info</a>
                </li>
                <li class="<?php echo is_active('announcements.php'); ?>">
                    <a href="announcements.php"><i class="fas fa-bullhorn"></i> Announcements</a>
                </li>
                <li class="<?php echo is_active('faq.php'); ?>">
                    <a href="faq.php"><i class="fas fa-circle-question"></i> FAQ Center</a>
                </li>
                <li class="<?php echo is_active('profile.php'); ?>">
                    <a href="profile.php"><i class="fas fa-user-gear"></i> Student Profile</a>
                </li>
            </ul>

            <div class="sidebar-footer">
                <a href="logout.php" class="btn btn-outline-danger btn-sm w-100 py-2"><i class="fas fa-arrow-right-from-bracket me-2"></i>Logout</a>
            </div>
        </nav>

        <!-- Main Content Area -->
        <div id="content">
            <!-- Top Nav Header -->
            <nav class="navbar navbar-expand-lg navbar-light dashboard-navbar sticky-top px-4 py-3">
                <div class="container-fluid">
                    <button type="button" class="sidebarCollapseBtn me-3">
                        <i class="fas fa-bars"></i>
                    </button>

                    <!-- Breadcrumbs -->
                    <nav aria-label="breadcrumb" class="d-none d-md-inline-block">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="dashboard.php">Portal</a></li>
                            <li class="breadcrumb-item active" aria-current="page"><?php echo isset($breadcrumb_active) ? sanitize_html($breadcrumb_active) : 'Dashboard'; ?></li>
                        </ol>
                    </nav>

                    <div class="ms-auto d-flex align-items-center">
                        <span class="badge badge-custom badge-teal me-3 d-none d-sm-inline-block">
                            <i class="fas fa-graduation-cap me-1"></i> <?php echo sanitize_html($_SESSION['department_name']); ?>
                        </span>
                        
                        <a href="../assistant/" class="btn btn-light btn-sm py-2 px-3 fw-bold shadow-sm" style="color: var(--primary); border-radius: 8px;">
                            <i class="fas fa-comment-dots me-1"></i> Chat AI
                        </a>
                    </div>
                </div>
            </nav>

            <div class="content-body">
                <!-- Flash alerts render -->
                <?php display_flash_messages(); ?>
