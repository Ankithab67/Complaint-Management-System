<?php
require_once 'config.php';

// SQL to create reminder table
$sql = "CREATE TABLE IF NOT EXISTS reminder (
    id INT PRIMARY KEY AUTO_INCREMENT,
    complaint_id INT NOT NULL,
    committee_member_id INT NOT NULL,
    status ENUM('pending', 'sent', 'acknowledged') DEFAULT 'pending',
    reminder_date DATETIME NOT NULL,
    reminder_text TEXT,
    last_notification_date DATETIME,
    notification_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (complaint_id) REFERENCES complaints(id),
    FOREIGN KEY (committee_member_id) REFERENCES users(id)
)";

if ($conn->query($sql) === TRUE) {
    echo "Reminder table created successfully";
} else {
    echo "Error creating table: " . $conn->error;
}

$conn->close();
?> 