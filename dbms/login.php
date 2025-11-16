<?php
session_start(); // start session to store login data

// 1. Connect to database
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "user_db";

$conn = new mysqli($servername, $username, $password, $dbname);

// 2. Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 3. Get login form data
$email = $_POST['email'];
$password_input = $_POST['password'];
// After password_verify
$_SESSION['user_id'] = $row['id'];
$_SESSION['fullname'] = $row['fullname'];
$_SESSION['role'] = $row['role']; // Store the role


// 4. Check user in database
$sql = "SELECT * FROM users WHERE email = '$email'";
$result = $conn->query($sql);

if ($result->num_rows === 1) {
    $row = $result->fetch_assoc();

    // 5. Verify password
    if (password_verify($password_input, $row['password'])) {
        // Login success
        $_SESSION['user_id'] = $row['id'];
        $_SESSION['fullname'] = $row['fullname'];
        echo "Login successful!<br>";
        echo "Welcome, " . htmlspecialchars($row['fullname']) . "!<br>";
        echo "<a href='dashboard.php'>Go to Dashboard</a>";
    } else {
        echo "Invalid password.";
    }
} else {
    echo "No user found with that email.";
}
if ($row['role'] == 'admin') {
    header("Location: admin_dashboard.php");
} else {
    header("Location: dashboard.php"); // for student
}
exit();


$conn->close();
?>
