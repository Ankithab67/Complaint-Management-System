<?php
require_once 'config.php';

// Function to create notification
function createNotification($user_id, $reminder_id, $message) {
    global $conn;
    $sql = "INSERT INTO notifications (user_id, reminder_id, message) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iis", $user_id, $reminder_id, $message);
    return $stmt->execute();
}

// Function to send notification (you can modify this to use your preferred notification method)
function sendNotification($committee_member_id, $complaint_id, $reminder_id) {
    global $conn;
    
    // Get committee member's email
    $sql = "SELECT email, name FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $committee_member_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    // Get complaint details
    $sql = "SELECT subject, submission_date FROM complaints WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $complaint_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $complaint = $result->fetch_assoc();
    
    // Email content
    $to = $user['email'];
    $subject = "Reminder: Pending Complaint Requires Attention";
    $message = "Dear " . $user['name'] . ",\n\n";
    $message .= "This is a reminder that there is a pending complaint that requires your attention.\n";
    $message .= "Complaint Subject: " . $complaint['subject'] . "\n";
    $message .= "Please login to the system to review and address this complaint.\n\n";
    $message .= "Best regards,\nComplaint Management System";
    
    $headers = "From: noreply@complaintsystem.com";
    
    // Create in-app notification
    $notif_message = "Reminder for complaint: " . $complaint['subject'];
    createNotification($committee_member_id, $reminder_id, $notif_message);
    
    // Send email
    if(mail($to, $subject, $message, $headers)) {
        // Update reminder status
        $sql = "UPDATE reminder SET 
                status = 'sent',
                last_notification_date = NOW(),
                notification_count = notification_count + 1
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $reminder_id);
        $stmt->execute();
        return true;
    }
    return false;
}

// Check for pending reminders
$sql = "SELECT r.*, c.status as complaint_status 
        FROM reminder r 
        JOIN complaints c ON r.complaint_id = c.id 
        WHERE r.status = 'pending' 
        AND c.status != 'resolved' 
        AND r.reminder_date <= NOW()";

$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        sendNotification($row['committee_member_id'], $row['complaint_id'], $row['id']);
    }
}

// Create new reminders for complaints that are pending for more than 2 days
$sql = "INSERT INTO reminder (complaint_id, committee_member_id, reminder_date)
        SELECT 
            c.id as complaint_id,
            c.assigned_to as committee_member_id,
            DATE_ADD(NOW(), INTERVAL 1 DAY) as reminder_date
        FROM complaints c
        LEFT JOIN reminder r ON c.id = r.complaint_id
        WHERE c.status = 'pending' 
        AND c.created_at <= DATE_SUB(NOW(), INTERVAL 2 DAY)
        AND r.id IS NULL";

$conn->query($sql);

$conn->close();
?> 