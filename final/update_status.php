<?php
session_start();
require_once "config.php";

// Check if user is logged in and is a committee member
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["role"] !== "committee") {
    echo json_encode(["success" => false, "message" => "Unauthorized access"]);
    exit;
}

// Check if required parameters are present
if(!isset($_POST["complaint_id"]) || !isset($_POST["new_status"])) {
    echo json_encode(["success" => false, "message" => "Missing parameters"]);
    exit;
}

$complaint_id = $_POST["complaint_id"];
$new_status = $_POST["new_status"];

// Validate status value
$valid_statuses = ["pending", "in_progress", "resolved", "rejected"];
if(!in_array($new_status, $valid_statuses)) {
    echo json_encode(["success" => false, "message" => "Invalid status"]);
    exit;
}

// Update the status in database
$sql = "UPDATE complaints SET 
        status = ?, 
        updated_at = CURRENT_TIMESTAMP,
        resolved_at = CASE WHEN ? = 'resolved' THEN CURRENT_TIMESTAMP ELSE resolved_at END 
        WHERE id = ?";

if($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "ssi", $new_status, $new_status, $complaint_id);
    
    if(mysqli_stmt_execute($stmt)) {
        // If status is resolved, update any related reminders
        if($new_status == "resolved") {
            $reminder_sql = "UPDATE reminders SET status = 'completed' WHERE complaint_id = ?";
            $reminder_stmt = mysqli_prepare($conn, $reminder_sql);
            mysqli_stmt_bind_param($reminder_stmt, "i", $complaint_id);
            mysqli_stmt_execute($reminder_stmt);
        }
        
        // Log the status change
        $log_sql = "INSERT INTO complaint_history (complaint_id, user_id, action, details) 
                    VALUES (?, ?, 'status_update', ?)";
        $log_stmt = mysqli_prepare($conn, $log_sql);
        $details = "Status updated to " . $new_status;
        mysqli_stmt_bind_param($log_stmt, "iis", $complaint_id, $_SESSION["id"], $details);
        mysqli_stmt_execute($log_stmt);
        
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "message" => "Error updating status"]);
    }
    mysqli_stmt_close($stmt);
} else {
    echo json_encode(["success" => false, "message" => "Database error"]);
}

mysqli_close($conn); 