<?php
require_once 'config.php';

// Create a test complaint
$sql = "INSERT INTO complaints (user_id, subject, description, status) 
        VALUES (1, 'Test Complaint', 'This is a test complaint', 'pending')";
$conn->query($sql);
$complaint_id = $conn->insert_id;

// Create three reminders:
// 1. One for now (to test immediate notification)
// 2. One for tomorrow
// 3. One for 3 days later

$now = date('Y-m-d H:i:s');
$tomorrow = date('Y-m-d H:i:s', strtotime('+1 day'));
$three_days = date('Y-m-d H:i:s', strtotime('+3 days'));

// Reminder for now
$sql = "INSERT INTO reminder (complaint_id, committee_member_id, reminder_date, reminder_text, status) 
        VALUES (?, 1, ?, 'Immediate reminder test', 'pending')";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $complaint_id, $now);
$stmt->execute();

// Reminder for tomorrow
$sql = "INSERT INTO reminder (complaint_id, committee_member_id, reminder_date, reminder_text, status) 
        VALUES (?, 1, ?, 'Tomorrow reminder test', 'pending')";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $complaint_id, $tomorrow);
$stmt->execute();

// Reminder for 3 days later
$sql = "INSERT INTO reminder (complaint_id, committee_member_id, reminder_date, reminder_text, status) 
        VALUES (?, 1, ?, '3-day reminder test', 'pending')";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $complaint_id, $three_days);
$stmt->execute();

// Create immediate notification
$sql = "INSERT INTO notifications (user_id, reminder_id, message) 
        VALUES (1, LAST_INSERT_ID(), 'New reminder has been set for complaint')";
$conn->query($sql);

echo "Test reminders created! Check your dashboard now.";
?> 