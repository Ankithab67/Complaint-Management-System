<?php
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$reportId = $input['reportId'] ?? '';
$subject = $input['subject'] ?? '';
$message = $input['message'] ?? '';

if(!$reportId || !$subject || !$message) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing required fields']);
    exit;
}

// Get report details
$reportsFile = __DIR__ . '/../reports.json';
if(!file_exists($reportsFile)) {
    http_response_code(404);
    echo json_encode(['error' => 'Report not found']);
    exit;
}

$reports = json_decode(file_get_contents($reportsFile), true) ?: [];
$report = null;
foreach($reports as $r) {
    if($r['id'] === $reportId) {
        $report = $r;
        break;
    }
}

if(!$report) {
    http_response_code(404);
    echo json_encode(['error' => 'Report not found']);
    exit;
}

// Get user email if available
$contactInfo = $report['contact'] ?? '';
if(!$contactInfo) {
    http_response_code(400);
    echo json_encode(['error' => 'No contact information available']);
    exit;
}

// Send email (you can replace this with your preferred email sending method)
$to = $contactInfo;
$headers = "From: back2u@example.com\r\n";
$headers .= "Content-Type: text/html; charset=UTF-8\r\n";

$emailBody = "<html><body>";
$emailBody .= "<h2>Back2U Lost & Found Update</h2>";
$emailBody .= "<p>" . htmlspecialchars($message) . "</p>";
$emailBody .= "<hr>";
$emailBody .= "<p><small>This is an automated message from Back2U Lost & Found System</small></p>";
$emailBody .= "</body></html>";

$mailSent = mail($to, $subject, $emailBody, $headers);

if($mailSent) {
    echo json_encode(['success' => true]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to send email']);
}