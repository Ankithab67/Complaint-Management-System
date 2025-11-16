<?php
require_once "config.php";

// Create committee_departments table
$sql = "CREATE TABLE IF NOT EXISTS committee_departments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    department_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (department_id) REFERENCES departments(id),
    UNIQUE KEY unique_committee_dept (user_id, department_id)
)";

if (mysqli_query($conn, $sql)) {
    echo "Committee departments table created successfully!<br>";
} else {
    echo "Error creating committee departments table: " . mysqli_error($conn) . "<br>";
}

// Get all committee members
$sql = "SELECT id FROM users WHERE role = 'committee'";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) > 0) {
    while ($user = mysqli_fetch_assoc($result)) {
        // Get all departments
        $dept_sql = "SELECT id FROM departments";
        $dept_result = mysqli_query($conn, $dept_sql);
        
        while ($dept = mysqli_fetch_assoc($dept_result)) {
            // Assign each committee member to each department
            $insert_sql = "INSERT IGNORE INTO committee_departments (user_id, department_id) 
                          VALUES (?, ?)";
            $stmt = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($stmt, "ii", $user['id'], $dept['id']);
            mysqli_stmt_execute($stmt);
        }
    }
    echo "Committee members assigned to departments successfully!<br>";
} else {
    // If no committee members exist, create a default committee member
    $password = password_hash("committee123", PASSWORD_DEFAULT);
    $sql = "INSERT INTO users (username, password, role, name, email) 
            VALUES ('committee', ?, 'committee', 'Committee Member', 'committee@college.edu')";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $password);
    
    if (mysqli_stmt_execute($stmt)) {
        $committee_id = mysqli_insert_id($conn);
        
        // Assign the default committee member to all departments
        $dept_sql = "SELECT id FROM departments";
        $dept_result = mysqli_query($conn, $dept_sql);
        
        while ($dept = mysqli_fetch_assoc($dept_result)) {
            $insert_sql = "INSERT INTO committee_departments (user_id, department_id) 
                          VALUES (?, ?)";
            $stmt = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($stmt, "ii", $committee_id, $dept['id']);
            mysqli_stmt_execute($stmt);
        }
        echo "Default committee member created and assigned to departments!<br>";
    }
}

echo "Database update completed. <a href='dashboard.php'>Return to Dashboard</a>";
?> 