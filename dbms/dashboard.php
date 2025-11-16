<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

echo "<h2>Welcome, " . htmlspecialchars($_SESSION['fullname']) . "</h2>";

if ($_SESSION['role'] == 'admin') {
    echo "<p>You are logged in as <strong>Admin</strong>.</p>";
    // Show admin tools
} else {
    echo "<p>You are logged in as <strong>Student</strong>.</p>";
    // Show student tools
}
?>
