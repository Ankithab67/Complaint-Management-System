<?php
include "db.php";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $complaint_id = $_POST['complaint_id'];
    $usn = $_POST['usn'];
    $subject = $_POST['subject'];
    $department = $_POST['department'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("INSERT INTO complaints (complaint_id, usn, subject, department, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $complaint_id, $usn, $subject, $department, $status);

    if ($stmt->execute()) {
        echo "Complaint submitted successfully.";
    } else {
        echo "Submission failed.";
    }

    $stmt->close();
}
?>