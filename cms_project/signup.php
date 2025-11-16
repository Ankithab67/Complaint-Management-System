<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "cms_project";

// Create connection
$conn = new mysqli($servername, $username, $password, $cms);

// Check
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get form data
$full_name = $_POST['full_name'];
$usn = $_POST['usn'];
$department = $_POST['department'];
$email = $_POST['email'];
$contact = $_POST['contact'];
$password = $_POST['password']; // Hash this for security

// Insert into DB
$sql = "INSERT INTO students (full_name, usn, department, email, contact, password)
VALUES ('$full_name', '$usn', '$department', '$email', '$contact', '$password')";

if ($conn->query($sql) === TRUE) {
    header("Location: complaint.html"); // Redirect after signup
    exit();
} else {
    echo "Error: " . $conn->error;
}

$conn->close();
?>