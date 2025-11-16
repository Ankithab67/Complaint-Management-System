<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'complaint_db');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user = $_POST['username'];
    $pass = $_POST['password'];
    $stmt = $conn->prepare("SELECT * FROM students WHERE username = ? AND password = ?");
    $stmt->bind_param("ss", $user, $pass);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows) {
        $_SESSION['student_id'] = $result->fetch_assoc()['id'];
        header("Location: student_home.php");
        exit;
    } else {
        echo "Invalid login.";
    }
}
?>

<form method="POST">
    <h3>Student Login</h3>
    Username: <input name="username"><br>
    Password: <input name="password" type="password"><br>
    <button type="submit">Login</button>
</form>
