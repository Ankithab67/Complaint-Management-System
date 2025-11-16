<?php
require_once 'config.php';
session_start();

header('Content-Type: application/json');

// Check if user is logged in and is a committee member
if (!isset($_SESSION["id"]) || $_SESSION["role"] != "committee") {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reminder_id'])) {
    $reminder_id = $_POST['reminder_id'];
    
    // First, verify that this reminder belongs to the logged-in committee member
    $sql = "SELECT id FROM reminder 
            WHERE id = ? AND committee_member_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $reminder_id, $_SESSION["id"]);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Update reminder status
        $sql = "UPDATE reminder 
                SET status = 'acknowledged', 
                    last_notification_date = NOW() 
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $reminder_id);
        
        if ($stmt->execute()) {
            // Also mark any related notifications as read
            $sql = "UPDATE notifications 
                    SET is_read = TRUE 
                    WHERE reminder_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $reminder_id);
            $stmt->execute();
            
            echo json_encode(['success' => true]);
        } else {
            echo json_encode([
                'success' => false, 
                'message' => 'Database error while updating reminder'
            ]);
        }
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Reminder not found or not authorized'
        ]);
    }
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Invalid request'
    ]);
}

$conn->close();
?> 