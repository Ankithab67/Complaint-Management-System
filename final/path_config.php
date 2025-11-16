<?php
// Base URL configuration
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'];
$baseURL = $protocol . $host . '/final';

// Define constants for paths
define('BASE_URL', $baseURL);
define('LOGIN_URL', BASE_URL . '/login.php');
define('REGISTER_URL', BASE_URL . '/register.php');
define('DASHBOARD_URL', BASE_URL . '/dashboard.php');
define('LOGOUT_URL', BASE_URL . '/logout.php');
define('VIEW_COMPLAINTS_URL', BASE_URL . '/view_complaints.php');
define('UPCOMING_REMINDERS_URL', BASE_URL . '/upcoming_reminders.php');

// Function to get absolute URL
function getAbsoluteURL($path) {
    return BASE_URL . '/' . ltrim($path, '/');
}
?> 