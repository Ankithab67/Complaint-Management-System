<?php
require_once "config.php";

if ($conn) {
    echo "Database connection successful!<br>";
    
    // Check if table exists
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
    if (mysqli_num_rows($table_check) > 0) {
        echo "Users table exists!<br>";
        
        // Check if test user exists
        $result = mysqli_query($conn, "SELECT * FROM users WHERE username = 'admin'");
        if ($result && mysqli_num_rows($result) > 0) {
            echo "Test user 'admin' exists in the database!<br>";
        } else {
            echo "Test user 'admin' not found in the database.<br>";
        }
    } else {
        echo "Users table does not exist!<br>";
    }
} else {
    echo "Database connection failed!<br>";
}
?> 