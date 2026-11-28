<?php
// includes/functions.php
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    // Configure secure session cookies
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    // If running under HTTPS (directly or behind a reverse proxy like Render), enable secure cookie
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
    if ($is_https) {
        ini_set('session.cookie_secure', 1);
    }
    session_start();
}

/**
 * Generate a CSRF token and store it in session.
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate standard CSRF token.
 */
function validate_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitize user text inputs for rendering (prevents XSS).
 */
function sanitize_html($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize strings for general storage and validation.
 */
function sanitize_input($data) {
    return trim(filter_var($data, FILTER_DEFAULT));
}

/**
 * Check if admin is logged in.
 */
function is_admin_logged_in() {
    return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Require admin access, redirect otherwise.
 */
function require_admin_login() {
    if (!is_admin_logged_in()) {
        header("Location: ../student/login.php");
        exit;
    }
}

/**
 * Check if student is logged in.
 */
function is_student_logged_in() {
    return isset($_SESSION['student_logged_in']) && $_SESSION['student_logged_in'] === true;
}

/**
 * Require student access, redirect otherwise.
 */
function require_student_login() {
    if (!is_student_logged_in()) {
        header("Location: ../student/login.php");
        exit;
    }
}

/**
 * Set flash message helper.
 */
function set_flash_message($type, $message) {
    $_SESSION['flash_messages'][$type] = $message;
}

/**
 * Display and clear flash message alerts.
 */
function display_flash_messages() {
    if (isset($_SESSION['flash_messages']) && !empty($_SESSION['flash_messages'])) {
        foreach ($_SESSION['flash_messages'] as $type => $message) {
            $alert_class = $type === 'success' ? 'alert-success' : 'alert-danger';
            echo '<div class="alert ' . $alert_class . ' alert-dismissible fade show" role="alert">';
            echo sanitize_html($message);
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
            echo '</div>';
        }
        unset($_SESSION['flash_messages']);
    }
}

/**
 * Get dynamic configuration values.
 */
function get_setting($key, $default = '') {
    global $pdo;
    if (!isset($pdo)) return $default;
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return $val !== false ? $val : $default;
    } catch (PDOException $e) {
        return $default;
    }
}

/**
 * Set dynamic configuration values.
 */
function set_setting($key, $value) {
    global $pdo;
    if (!isset($pdo)) return false;
    try {
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->execute([$key, $value, $value]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Output dynamic styling to override default colors with user-configured colors.
 */
function render_custom_colors_css() {
    $primary = get_setting('primary_color', '#0F766E');
    $secondary = get_setting('secondary_color', '#14B8A6');
    $accent = get_setting('accent_color', '#F59E0B');

    $hex2rgb = function($hex) {
        $hex = str_replace("#", "", $hex);
        if(strlen($hex) == 3) {
            $r = hexdec(substr($hex,0,1).substr($hex,0,1));
            $g = hexdec(substr($hex,1,1).substr($hex,1,1));
            $b = hexdec(substr($hex,2,1).substr($hex,2,1));
        } else {
            $r = hexdec(substr($hex,0,2));
            $g = hexdec(substr($hex,2,2));
            $b = hexdec(substr($hex,4,2));
        }
        return "$r, $g, $b";
    };

    $primary_rgb = $hex2rgb($primary);
    $secondary_rgb = $hex2rgb($secondary);

    echo '<style>
    :root {
        --primary: ' . sanitize_html($primary) . ';
        --primary-rgb: ' . $primary_rgb . ';
        --secondary: ' . sanitize_html($secondary) . ';
        --secondary-rgb: ' . $secondary_rgb . ';
        --accent: ' . sanitize_html($accent) . ';
    }
    </style>' . "\n";
}
?>
