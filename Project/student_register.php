<?php
$conn = new mysqli('localhost', 'root', '', 'complaint_db');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("INSERT INTO students (username, password) VALUES (?, ?)");
    $stmt->bind_param("ss", $username, $password);

    if ($stmt->execute()) {
        echo "Student registered successfully! <a href='student_login.php'>Login</a>";
    } else {
        echo "Error: " . $stmt->error;
    }
}
?>

<h2>Student Registration</h2>
<form method="POST">
    Username: <input name="username" required><br>
    Password: <input name="password" type="password" required><br>
    <button type="submit">Register</button>
</form>