<?php
// admin/includes/header.php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin_login();

$website_name = get_setting('website_name', 'MuseSpark');
$website_logo = get_setting('website_logo', '');

// Helper to determine active class
function is_admin_active($page_name) {
    $current_page = basename($_SERVER['PHP_SELF']);
    return ($current_page === $page_name) ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? sanitize_html($page_title) : 'Admin Panel'; ?> | <?php echo sanitize_html($website_name); ?></title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@600;700;800&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Global CSS -->
    <link href="../assets/css/style.css?v=1.7" rel="stylesheet">
    <!-- Dashboard specific CSS -->
    <link href="../assets/css/dashboard.css?v=1.7" rel="stylesheet">
    <?php render_custom_colors_css(); ?>
</head>
<body>

    <!-- Loading Screen -->
    <div id="loader-wrapper">
        <div class="text-center">
            <div class="loader-spinner mb-3"></div>
            <h5 class="logo-glow text-warning"><?php echo sanitize_html($website_name); ?> Admin</h5>
            <p class="text-muted small">Loading Administrative Console...</p>
        </div>
    </div>

    <div class="wrapper">
        <!-- Sidebar Navigation -->
        <nav id="sidebar" style="background:#0F172A;">
            <div class="sidebar-header d-flex align-items-center">
                <?php if (!empty($website_logo) && file_exists(__DIR__ . '/../../assets/uploads/' . $website_logo)): ?>
                    <img src="../assets/uploads/<?php echo $website_logo; ?>" alt="Logo" class="me-2" style="height: 32px; max-width: 100px; object-fit: contain;">
                <?php else: ?>
                    <i class="fas fa-microchip text-warning me-2 fs-4" style="color: var(--accent);"></i>
                <?php endif; ?>
                <span class="logo-glow fs-4"><?php echo sanitize_html($website_name); ?></span>
            </div>

            <!-- Profile Summary -->
            <div class="p-3 text-center border-bottom border-secondary border-opacity-10">
                <div class="avatar-container d-inline-block position-relative mb-2">
                    <?php if (!empty($_SESSION['admin_profile_pic'])): ?>
                        <img src="../assets/uploads/<?php echo $_SESSION['admin_profile_pic']; ?>" class="rounded-circle shadow-sm" width="56" height="56" alt="Profile pic">
                    <?php else: ?>
                        <div class="bg-warning text-dark rounded-circle shadow-sm d-flex align-items-center justify-content-center mx-auto mb-2" style="width:56px; height:56px; font-size:1.5rem; font-weight:bold;">
                            <?php echo strtoupper(substr($_SESSION['admin_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <h6 class="mb-0 text-white"><?php echo sanitize_html($_SESSION['admin_name']); ?></h6>
                <small class="text-warning small"><?php echo sanitize_html(strtoupper($_SESSION['admin_role'])); ?></small>
            </div>

            <!-- Navigation Links -->
            <ul class="list-unstyled components">
                <li class="<?php echo is_admin_active('dashboard.php'); ?>">
                    <a href="dashboard.php"><i class="fas fa-chart-pie text-warning"></i> Dashboard Analytics</a>
                </li>
                <li class="<?php echo is_admin_active('tickets.php'); ?>">
                    <a href="tickets.php"><i class="fas fa-ticket text-warning"></i> Support Tickets</a>
                </li>
                <li class="<?php echo is_admin_active('students.php'); ?>">
                    <a href="students.php"><i class="fas fa-user-graduate"></i> Manage Students</a>
                </li>
                <li class="<?php echo is_admin_active('departments.php'); ?>">
                    <a href="departments.php"><i class="fas fa-building-columns"></i> Manage Departments</a>
                </li>
                <li class="<?php echo is_admin_active('calendar.php'); ?>">
                    <a href="calendar.php"><i class="fas fa-calendar-days text-warning"></i> Manage Calendar</a>
                </li>
                <li class="<?php echo is_admin_active('courses.php'); ?>">
                    <a href="courses.php"><i class="fas fa-book-open"></i> Manage Course Guide</a>
                </li>
                <li class="<?php echo is_admin_active('manage_courses.php'); ?>">
                    <a href="manage_courses.php"><i class="fas fa-book text-warning"></i> Manage Courses</a>
                </li>
                <li class="<?php echo is_admin_active('exams.php'); ?>">
                    <a href="exams.php"><i class="fas fa-file-signature"></i> Manage Exams</a>
                </li>
                <li class="<?php echo is_admin_active('announcements.php'); ?>">
                    <a href="announcements.php"><i class="fas fa-bullhorn"></i> Announcements</a>
                </li>
                <li class="<?php echo is_admin_active('knowledge.php'); ?>">
                    <a href="knowledge.php"><i class="fas fa-book-atlas"></i> Knowledge Base</a>
                </li>
                <li class="<?php echo is_admin_active('faq.php'); ?>">
                    <a href="faq.php"><i class="fas fa-circle-question"></i> Manage FAQs</a>
                </li>
                <li class="<?php echo is_admin_active('testimonials.php'); ?>">
                    <a href="testimonials.php"><i class="fas fa-star text-warning"></i> Testimonials</a>
                </li>
                <li class="<?php echo is_admin_active('assistant_logs.php'); ?>">
                    <a href="assistant_logs.php"><i class="fas fa-receipt"></i> View Chat Logs</a>
                </li>
                <li class="<?php echo is_admin_active('admins.php'); ?>">
                    <a href="admins.php"><i class="fas fa-user-shield text-warning" style="color:var(--accent);"></i> Manage Admins</a>
                </li>
                <li class="<?php echo is_admin_active('import.php'); ?>">
                    <a href="import.php"><i class="fas fa-file-import text-warning" style="color:var(--accent);"></i> CSV Import Center</a>
                </li>
                <li class="<?php echo is_admin_active('settings.php'); ?>">
                    <a href="settings.php"><i class="fas fa-sliders"></i> System Settings</a>
                </li>
            </ul>

            <div class="sidebar-footer">
                <a href="logout.php" class="btn btn-outline-danger btn-sm w-100 py-2"><i class="fas fa-arrow-right-from-bracket me-2"></i>Log Out</a>
            </div>
        </nav>

        <!-- Main Content Area -->
        <div id="content">
            <!-- Top Nav -->
            <nav class="navbar navbar-expand-lg navbar-light dashboard-navbar sticky-top px-4 py-3">
                <div class="container-fluid">
                    <button type="button" class="sidebarCollapseBtn me-3">
                        <i class="fas fa-bars"></i>
                    </button>

                    <!-- Breadcrumbs -->
                    <nav aria-label="breadcrumb" class="d-none d-md-inline-block">
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="dashboard.php">Admin</a></li>
                            <li class="breadcrumb-item active" aria-current="page"><?php echo isset($breadcrumb_active) ? sanitize_html($breadcrumb_active) : 'Dashboard'; ?></li>
                        </ol>
                    </nav>

                    <div class="ms-auto d-flex align-items-center">
                        <span class="badge badge-custom badge-orange me-3">
                            <i class="fas fa-user-shield me-1"></i> Control System Active
                        </span>
                    </div>
                </div>
            </nav>

            <div class="content-body">
                <?php display_flash_messages(); ?>
