<?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "dbms";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $usn = isset($_POST['usn']) ? $conn->real_escape_string($_POST['usn']) : '';
    $subject = $conn->real_escape_string($_POST['subject']);
    $description = $conn->real_escape_string($_POST['description']);

    // Prepare and execute SQL query
    $sql = "INSERT INTO complaints (usn, subject, description) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sss", $usn, $subject, $description);

    if ($stmt->execute()) {
        echo "<script>
                alert('Complaint submitted successfully!');
                window.location.href = 'submit_complaint.html';
              </script>";
    } else {
        echo "<script>
                alert('Error submitting complaint. Please try again.');
                window.location.href = 'submit_complaint.html';
              </script>";
    }

    $stmt->close();
    $conn->close();
} else {
    // Redirect if accessed directly without form submission
    header("Location: submit_complaint.html");
    exit();
}
?> 