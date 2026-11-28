<?php
// admin/logout.php
require_once '../includes/functions.php';

unset($_SESSION['admin_logged_in']);
unset($_SESSION['admin_id']);
unset($_SESSION['admin_username']);
unset($_SESSION['admin_name']);
unset($_SESSION['admin_role']);

set_flash_message('success', 'You have been logged out of the administrative panel.');
header("Location: ../student/login.php");
exit;
?>
