<?php
// student/logout.php
require_once '../includes/functions.php';

// Unset student session variables
unset($_SESSION['student_logged_in']);
unset($_SESSION['student_id']);
unset($_SESSION['student_number']);
unset($_SESSION['student_name']);
unset($_SESSION['student_email']);
unset($_SESSION['department_id']);
unset($_SESSION['department_name']);
unset($_SESSION['enrollment_year']);
unset($_SESSION['profile_pic']);

set_flash_message('success', 'You have been logged out securely.');
header("Location: login.php");
exit;
?>
