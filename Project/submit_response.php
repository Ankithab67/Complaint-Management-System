<?php
include 'db.php';

$cid = $_POST['complaint_id'];
$response = $_POST['response_txt'];
$date = date("Y-m-d");

$sql1 = "INSERT INTO Response (RComplaint_ID, RCommitteID, Response_date, Response_txt) 
         VALUES ($cid, 1, '$date', '$response')";

$sql2 = "UPDATE Complaint SET Resolved = 1, Pending = 0, InProgress = 0 WHERE Complaint_ID = $cid";

if ($conn->query($sql1) && $conn->query($sql2)) {
    echo "Response submitted and complaint marked as resolved.";
} else {
    echo "Error: " . $conn->error;
}
?>