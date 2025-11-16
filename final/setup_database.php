<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database credentials
$host = 'localhost';
$username = 'root';
$password = '';

try {
    // Create connection
    $conn = new mysqli($host, $username, $password);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    echo "Connected successfully<br>";
    
    // Read and execute the SQL file
    $sql = file_get_contents('setup_database.sql');
    
    if ($sql === false) {
        throw new Exception("Error reading SQL file");
    }
    
    // Split SQL file into individual queries
    $queries = array_filter(array_map('trim', explode(';', $sql)));
    
    // Execute each query
    foreach ($queries as $query) {
        if (!empty($query)) {
            if ($conn->query($query) === false) {
                throw new Exception("Error executing query: " . $conn->error . "\nQuery: " . $query);
            }
            echo "Executed query successfully<br>";
        }
    }
    
    echo "Database setup completed successfully!";
    
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}
?> 