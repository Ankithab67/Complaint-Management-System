<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database credentials
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'complaint_system');

// Attempt to connect to MySQL database
$conn = mysqli_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if($conn === false){
    die("ERROR: Could not connect. " . mysqli_connect_error());
}

// Set charset to ensure proper storage of special characters
mysqli_set_charset($conn, "utf8mb4");

// Create responses table if not exists
$sql = "CREATE TABLE IF NOT EXISTS responses (
    id INT NOT NULL PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT NOT NULL,
    user_id INT NOT NULL,
    response_text TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
)";

if(!mysqli_query($conn, $sql)){
    die("Error creating responses table: " . mysqli_error($conn));
}

// Check if created_at column exists, if not add it
$sql = "SHOW COLUMNS FROM responses LIKE 'created_at'";
$result = mysqli_query($conn, $sql);
if(mysqli_num_rows($result) == 0) {
    $sql = "ALTER TABLE responses ADD COLUMN created_at DATETIME DEFAULT CURRENT_TIMESTAMP";
    if(!mysqli_query($conn, $sql)){
        die("Error adding created_at column: " . mysqli_error($conn));
    }
}
?> 
