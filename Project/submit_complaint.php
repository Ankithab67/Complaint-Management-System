<?php
include 'db.php';

$cusn = $_POST['cusn'];
$subject = $_POST['subject'];
$desc = $_POST['description'];
$date = date("Y-m-d");

$sql = "INSERT INTO Complaint (CUSN, Subject, Descp, Date_of_sub, CDept_ID, C_ID) 
        VALUES ('$cusn', '$subject', '$desc', '$date', 1, 1)";

if ($conn->query($sql) === TRUE) {
    echo "Complaint submitted successfully.";
} else {
    echo "Error: " . $conn->error;
}
?>