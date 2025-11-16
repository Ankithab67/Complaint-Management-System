<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "config.php";

echo "<h2>Registration Process Test</h2>";

// Test database connection
echo "<h3>1. Database Connection:</h3>";
if($conn) {
    echo "✅ Database connection successful<br>";
} else {
    echo "❌ Database connection failed: " . mysqli_connect_error() . "<br>";
    exit;
}

// Test users table
echo "<h3>2. Users Table Check:</h3>";
$sql = "SHOW TABLES LIKE 'users'";
$result = mysqli_query($conn, $sql);
if(mysqli_num_rows($result) > 0) {
    echo "✅ Users table exists<br>";
} else {
    echo "❌ Users table missing<br>";
    exit;
}

// Test user creation
echo "<h3>3. Test User Creation:</h3>";
$test_username = "testuser_" . time();
$test_password = password_hash("test123", PASSWORD_DEFAULT);
$test_email = "test" . time() . "@example.com";
$test_role = "student";

$sql = "INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)";
if($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "ssss", $test_username, $test_password, $test_email, $test_role);
    if(mysqli_stmt_execute($stmt)) {
        $user_id = mysqli_insert_id($conn);
        echo "✅ Test user created successfully (ID: $user_id)<br>";
        
        // Test session creation
        echo "<h3>4. Session Test:</h3>";
        session_start();
        $_SESSION["loggedin"] = true;
        $_SESSION["id"] = $user_id;
        $_SESSION["username"] = $test_username;
        $_SESSION["role"] = $test_role;
        
        if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
            echo "✅ Session variables set successfully<br>";
            echo "Session data:<br>";
            echo "<pre>";
            print_r($_SESSION);
            echo "</pre>";
        } else {
            echo "❌ Failed to set session variables<br>";
        }
        
        // Test header redirect
        echo "<h3>5. Header Redirect Test:</h3>";
        if(headers_sent($filename, $linenum)) {
            echo "❌ Headers already sent in $filename on line $linenum<br>";
            echo "This would prevent the redirect from working<br>";
        } else {
            echo "✅ Headers not sent yet, redirect would work<br>";
        }
        
        // Clean up test user
        $sql = "DELETE FROM users WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        if(mysqli_stmt_execute($stmt)) {
            echo "<br>✅ Test user cleaned up successfully<br>";
        }
    } else {
        echo "❌ Failed to create test user: " . mysqli_error($conn) . "<br>";
    }
    mysqli_stmt_close($stmt);
} else {
    echo "❌ Failed to prepare statement: " . mysqli_error($conn) . "<br>";
}

// Check PHP configuration
echo "<h3>6. PHP Configuration:</h3>";
echo "PHP version: " . phpversion() . "<br>";
echo "display_errors: " . ini_get('display_errors') . "<br>";
echo "error_reporting: " . ini_get('error_reporting') . "<br>";
echo "session.save_handler: " . ini_get('session.save_handler') . "<br>";
echo "session.save_path: " . ini_get('session.save_path') . "<br>";
echo "output_buffering: " . ini_get('output_buffering') . "<br>";

mysqli_close($conn);
?> 