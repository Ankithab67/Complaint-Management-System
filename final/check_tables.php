<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "config.php";

echo "<h2>Database Structure Check</h2>";

// Check if users table exists and its structure
$sql = "SHOW TABLES LIKE 'users'";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) > 0) {
    echo "✅ Users table exists<br>";
    
    // Check users table structure
    $sql = "DESCRIBE users";
    $result = mysqli_query($conn, $sql);
    echo "<h3>Users Table Structure:</h3>";
    echo "<pre>";
    while ($row = mysqli_fetch_assoc($result)) {
        print_r($row);
        echo "\n";
    }
    echo "</pre>";
    
    // Check if any users exist
    $sql = "SELECT * FROM users";
    $result = mysqli_query($conn, $sql);
    echo "Number of users: " . mysqli_num_rows($result) . "<br>";
} else {
    echo "❌ Users table does not exist!<br>";
    
    // Create users table
    $sql = "CREATE TABLE users (
        id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100),
        role ENUM('student', 'committee') NOT NULL DEFAULT 'student',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )";
    
    if (mysqli_query($conn, $sql)) {
        echo "✅ Users table created successfully<br>";
    } else {
        echo "❌ Error creating users table: " . mysqli_error($conn) . "<br>";
    }
}

// Test session functionality
session_start();
echo "<h3>Session Test:</h3>";
$_SESSION['test'] = 'test_value';
if (isset($_SESSION['test']) && $_SESSION['test'] === 'test_value') {
    echo "✅ Session is working<br>";
    echo "Session save path: " . session_save_path() . "<br>";
} else {
    echo "❌ Session is not working<br>";
}

// Check PHP configuration
echo "<h3>PHP Configuration:</h3>";
echo "display_errors: " . ini_get('display_errors') . "<br>";
echo "error_reporting: " . ini_get('error_reporting') . "<br>";
echo "session.save_handler: " . ini_get('session.save_handler') . "<br>";
echo "session.save_path: " . ini_get('session.save_path') . "<br>";
echo "session.gc_maxlifetime: " . ini_get('session.gc_maxlifetime') . "<br>";

// Check if headers are already sent
if (headers_sent($filename, $linenum)) {
    echo "❌ Headers already sent in $filename on line $linenum<br>";
} else {
    echo "✅ Headers not sent yet<br>";
}
?> 