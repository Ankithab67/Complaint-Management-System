<?php
require_once 'config.php';

// SQL to create notification table
$sql = "CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    reminder_id INT,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (reminder_id) REFERENCES reminder(id)
)";

if ($conn->query($sql) === TRUE) {
    echo "Notifications table created successfully";
} else {
    echo "Error creating table: " . $conn->error;
}

$conn->close();
?> 