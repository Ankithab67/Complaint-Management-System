<?php
// Set session timeout to 2 hours
ini_set('session.gc_maxlifetime', 7200);
session_set_cookie_params(7200);

// Set secure session parameters
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', isset($_SERVER["HTTPS"]));

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session security functions
function regenerateSession() {
    if (isset($_SESSION['last_regeneration'])) {
        // Regenerate session ID every 30 minutes
        if (time() - $_SESSION['last_regeneration'] > 1800) {
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        }
    } else {
        $_SESSION['last_regeneration'] = time();
    }
}

// Check for session hijacking
function checkSessionSecurity() {
    if (isset($_SESSION['user_agent'])) {
        if ($_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
            session_destroy();
            header("location: login.php");
            exit;
        }
    } else {
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
    }
}

// Validate user session
function validateSession() {
    if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
        header("location: login.php");
        exit;
    }
    regenerateSession();
    checkSessionSecurity();
}

// Initialize session security
regenerateSession();
checkSessionSecurity();

// Function to check if user has specific role
function hasRole($role) {
    return isset($_SESSION["role"]) && $_SESSION["role"] === $role;
}

// Function to check if user has permission to access a resource
function hasPermission($resource_user_id) {
    // Admin and committee members can access all resources
    if (isset($_SESSION["role"]) && ($_SESSION["role"] === "admin" || $_SESSION["role"] === "committee")) {
        return true;
    }
    
    // Users can only access their own resources
    return isset($_SESSION["id"]) && $resource_user_id === $_SESSION["id"];
}

// Function to get current user ID
function getCurrentUserId() {
    return $_SESSION["id"] ?? null;
}

// Function to get current user role
function getCurrentUserRole() {
    return $_SESSION["role"] ?? null;
}

// Function to get current username
function getCurrentUsername() {
    return $_SESSION["username"] ?? null;
}
?> 