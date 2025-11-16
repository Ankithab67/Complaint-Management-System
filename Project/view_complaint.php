<?php
include 'db.php';

$result = $conn->query("SELECT * FROM Complaint");

echo "<h2>All Complaints</h2><table border='1'>";
echo "<tr><th>ID</th><th>USN</th><th>Subject</th><th>Status</th></tr>";
while($row = $result->fetch_assoc()) {
    $status = $row['Resolved'] ? "Resolved" : ($row['InProgress'] ? "In Progress" : "Pending");
    echo "<tr>
            <td>{$row['Complaint_ID']}</td>
            <td>{$row['CUSN']}</td>
            <td>{$row['Subject']}</td>
            <td>$status</td>
          </tr>";
}
echo "</table>";
?>