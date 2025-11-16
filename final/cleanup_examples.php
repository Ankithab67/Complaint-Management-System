<?php
require_once 'config.php';

// Delete notifications first (due to foreign key constraints)
$sql = "DELETE FROM notifications 
        WHERE reminder_id IN (
            SELECT id FROM reminder 
            WHERE complaint_id IN (
                SELECT id FROM complaints 
                WHERE subject IN ('Laboratory Equipment Maintenance', 'Library Noise Levels', 'Sports Equipment Request', 'Test Complaint')
            )
        )";
$conn->query($sql);

// Delete reminders
$sql = "DELETE FROM reminder 
        WHERE complaint_id IN (
            SELECT id FROM complaints 
            WHERE subject IN ('Laboratory Equipment Maintenance', 'Library Noise Levels', 'Sports Equipment Request', 'Test Complaint')
        )";
$conn->query($sql);

// Delete complaints
$sql = "DELETE FROM complaints 
        WHERE subject IN ('Laboratory Equipment Maintenance', 'Library Noise Levels', 'Sports Equipment Request', 'Test Complaint')";
$conn->query($sql);

echo "All example data has been cleaned up successfully!";
?> 