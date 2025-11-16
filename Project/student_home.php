<?php
session_start();
if (!isset($_SESSION['student_id'])) {
    header("Location: student_login.php");
    exit;
}
?>

<h3>Submit Complaint</h3>
<form method="POST" action="submit_complaint.php">
    Subject: <input name="subject"><br>
    Message: <textarea name="message"></textarea><br>
    <button type="submit">Submit</button>
</form>
<a href="logout.php">Logout</a>
