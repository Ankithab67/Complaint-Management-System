<?php
header('Content-Type: application/json; charset=utf-8');
// This is a stub for sending mail. In production replace with proper mailer.
$input = json_decode(file_get_contents('php://input'), true);
$id = $input['id'] ?? null;
if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'missing id']);
    exit;
}
// find report to get contact/email (best-effort)
$path = __DIR__ . '/../reports.json';
$report = null;
if (file_exists($path)) {
    $data = json_decode(file_get_contents($path), true) ?: [];
    foreach ($data as $r) if (($r['id'] ?? '') === $id) { $report = $r; break; }
}

// In this stub we won't actually send email. Return success and echo contact.
http_response_code(200);
echo json_encode(['ok' => true, 'report' => $report]);
exit;
