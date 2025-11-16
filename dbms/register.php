<?php
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "project";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$fullname = $_POST['fullname'];
$email = $_POST['email'];
$role = $_POST['role']; // NEW
$password_raw = $_POST['password'];
$password_hashed = password_hash($password_raw, PASSWORD_DEFAULT);

$sql = "INSERT INTO users (fullname, email, password, role) 
        VALUES ('$fullname', '$email', '$password_hashed', '$role')";

if ($conn->query($sql) === TRUE) {
    $user_id = $conn->insert_id;

    $_SESSION['user_id'] = $user_id;
    $_SESSION['fullname'] = $fullname;
    $_SESSION['role'] = $role;

    header("Location: dashboard.php");
    exit();
} else {
    echo "Error: " . $conn->error;
}

$conn->close();
?>
