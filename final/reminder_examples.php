<?php
require_once 'config.php';

// Create different types of complaints first
$complaints_data = [
    [
        'subject' => 'Laboratory Equipment Maintenance',
        'description' => 'Several microscopes in Biology lab need maintenance',
        'reminder_text' => 'Schedule inspection of Biology lab equipment with lab assistant',
        'days_until' => 2
    ],
    [
        'subject' => 'Library Noise Levels',
        'description' => 'Students complaining about noise in study area',
        'reminder_text' => 'Meet with librarian to discuss noise control measures. Check noise levels during peak hours.',
        'days_until' => 1
    ],
    [
        'subject' => 'Sports Equipment Request',
        'description' => 'Basketball team requesting new equipment',
        'reminder_text' => [
            'Initial check: Meet with sports coach to assess current equipment condition',
            'Budget review: Check available funds for new equipment',
            'Final decision: Make decision on equipment purchase'
        ],
        'reminder_days' => [1, 3, 7]  // Multiple reminders at different days
    ]
];

// Insert complaints and create different types of reminders
foreach ($complaints_data as $complaint) {
    // Insert complaint
    $sql = "INSERT INTO complaints (user_id, subject, description, status) 
            VALUES (1, ?, ?, 'pending')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $complaint['subject'], $complaint['description']);
    $stmt->execute();
    $complaint_id = $conn->insert_id;

    // For complaints with multiple reminder steps
    if (is_array($complaint['reminder_text'])) {
        foreach ($complaint['reminder_text'] as $index => $reminder_text) {
            $reminder_date = date('Y-m-d H:i:s', strtotime('+' . $complaint['reminder_days'][$index] . ' days'));
            
            $sql = "INSERT INTO reminder (complaint_id, committee_member_id, reminder_date, reminder_text, status) 
                    VALUES (?, 1, ?, ?, 'pending')";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iss", $complaint_id, $reminder_date, $reminder_text);
            $stmt->execute();
        }
    } else {
        // Single reminder
        $reminder_date = date('Y-m-d H:i:s', strtotime('+' . $complaint['days_until'] . ' days'));
        
        $sql = "INSERT INTO reminder (complaint_id, committee_member_id, reminder_date, reminder_text, status) 
                VALUES (?, 1, ?, ?, 'pending')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iss", $complaint_id, $reminder_date, $complaint['reminder_text']);
        $stmt->execute();
    }
}

echo "Example reminders created! Here's what was set up:\n\n";
echo "1. Lab Equipment Inspection Reminder - Due in 2 days\n";
echo "2. Library Noise Check Reminder - Due tomorrow\n";
echo "3. Sports Equipment Request - Multiple reminders:\n";
echo "   - Initial check: Tomorrow\n";
echo "   - Budget review: In 3 days\n";
echo "   - Final decision: In 1 week\n";
?> 