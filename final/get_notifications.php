<?php
require_once 'config.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION["id"])) {
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

// Get unread notifications
$sql = "SELECT n.*, r.reminder_text, c.subject as complaint_subject 
        FROM notifications n
        LEFT JOIN reminder r ON n.reminder_id = r.id
        LEFT JOIN complaints c ON r.complaint_id = c.id
        WHERE n.user_id = ? AND n.is_read = 0
        ORDER BY n.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION["id"]);
$stmt->execute();
$result = $stmt->get_result();

$notifications = [];
while ($row = $result->fetch_assoc()) {
    $notifications[] = [
        'id' => $row['id'],
        'message' => $row['message'],
        'reminder_text' => $row['reminder_text'],
        'complaint_subject' => $row['complaint_subject'],
        'created_at' => $row['created_at']
    ];
}

echo json_encode(['notifications' => $notifications]);
?> 