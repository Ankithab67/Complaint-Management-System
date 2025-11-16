<?php
require_once "config.php";

// List complaints containing exact subject 'svvcuysgy'
$sql = "SELECT id, subject, description FROM complaints WHERE subject = 'svvcuysgy'";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) > 0) {
    echo "Found the following complaints:<br><br>";
    while ($row = mysqli_fetch_assoc($result)) {
        echo "ID: " . $row['id'] . "<br>";
        echo "Subject: " . htmlspecialchars($row['subject']) . "<br>";
        echo "Description: " . htmlspecialchars($row['description']) . "<br>";
        echo "<hr>";
        
        // Delete the complaint and its responses
        mysqli_begin_transaction($conn);
        
        try {
            // Delete responses first (due to foreign key constraint)
            $delete_responses = "DELETE FROM responses WHERE complaint_id = ?";
            $stmt = mysqli_prepare($conn, $delete_responses);
            mysqli_stmt_bind_param($stmt, "i", $row['id']);
            mysqli_stmt_execute($stmt);
            
            // Delete reminders if they exist
            $delete_reminders = "DELETE FROM reminder WHERE complaint_id = ?";
            $stmt = mysqli_prepare($conn, $delete_reminders);
            mysqli_stmt_bind_param($stmt, "i", $row['id']);
            mysqli_stmt_execute($stmt);
            
            // Delete the complaint
            $delete_complaint = "DELETE FROM complaints WHERE id = ?";
            $stmt = mysqli_prepare($conn, $delete_complaint);
            mysqli_stmt_bind_param($stmt, "i", $row['id']);
            mysqli_stmt_execute($stmt);
            
            mysqli_commit($conn);
            echo "Successfully deleted complaint with ID: " . $row['id'] . "<br>";
        } catch (Exception $e) {
            mysqli_rollback($conn);
            echo "Error deleting complaint: " . $e->getMessage() . "<br>";
        }
    }
} else {
    echo "No complaint found with subject 'svvcuysgy'.";
}

echo "<br><br><a href='dashboard.php'>Return to Dashboard</a>";
?> 