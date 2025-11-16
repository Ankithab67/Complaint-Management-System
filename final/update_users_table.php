<?php
require_once "config.php";

// Add name column to users table if it doesn't exist
$check_name = "SHOW COLUMNS FROM users LIKE 'name'";
$result = mysqli_query($conn, $check_name);

if (mysqli_num_rows($result) == 0) {
    $alter_table = "ALTER TABLE users 
                    ADD COLUMN name VARCHAR(100) AFTER username";
    
    if (mysqli_query($conn, $alter_table)) {
        echo "Users table updated successfully with name column!<br>";
        
        // Update existing users with name from username
        $update_sql = "UPDATE users SET name = username WHERE name IS NULL";
        if (mysqli_query($conn, $update_sql)) {
            echo "Existing users updated with default names!<br>";
        } else {
            echo "Error updating existing users: " . mysqli_error($conn) . "<br>";
        }
    } else {
        echo "Error updating users table: " . mysqli_error($conn) . "<br>";
    }
} else {
    echo "Name column already exists in users table.<br>";
}

// Check if users table exists and has basic structure
$check_users = "SHOW TABLES LIKE 'users'";
$result = mysqli_query($conn, $check_users);

if (mysqli_num_rows($result) == 0) {
    // Create users table if it doesn't exist
    $sql = "CREATE TABLE users (
        id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        name VARCHAR(100),
        email VARCHAR(100),
        role ENUM('student', 'committee', 'admin') NOT NULL DEFAULT 'student',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )";
    
    if (mysqli_query($conn, $sql)) {
        echo "Users table created successfully!<br>";
        
        // Create default admin user
        $admin_password = password_hash("admin123", PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (username, password, name, email, role) 
                VALUES ('admin', ?, 'Administrator', 'admin@college.edu', 'admin')";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $admin_password);
        
        if (mysqli_stmt_execute($stmt)) {
            echo "Default admin user created!<br>";
        }
        
        // Create default committee member
        $committee_password = password_hash("committee123", PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (username, password, name, email, role) 
                VALUES ('committee', ?, 'Committee Member', 'committee@college.edu', 'committee')";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $committee_password);
        
        if (mysqli_stmt_execute($stmt)) {
            echo "Default committee member created!<br>";
        }
        
        // Create default student user
        $student_password = password_hash("student123", PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (username, password, name, email, role) 
                VALUES ('student', ?, 'Student User', 'student@college.edu', 'student')";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $student_password);
        
        if (mysqli_stmt_execute($stmt)) {
            echo "Default student user created!<br>";
        }
    } else {
        echo "Error creating users table: " . mysqli_error($conn) . "<br>";
    }
}

echo "Database update completed. <a href='dashboard.php'>Return to Dashboard</a>";
?> 