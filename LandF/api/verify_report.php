<?php
header('Content-Type: application/json; charset=utf-8');
$input = json_decode(file_get_contents('php://input'), true);
$id = $input['id'] ?? null;
if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'missing id']);
    exit;
}
$path = __DIR__ . '/../reports.json';
if (!file_exists($path)) {
    http_response_code(500);
    echo json_encode(['error' => 'reports file not found']);
    exit;
}
$json = file_get_contents($path);
$data = json_decode($json, true) ?: [];
$found = false;
foreach ($data as &$r) {
    if (($r['id'] ?? '') === $id) {
        $r['verified'] = true;
        $r['status'] = 'Verified';
        $r['verified_at'] = date('c');
        $found = true;
        break;
    }
}
if (!$found) {
    http_response_code(404);
    echo json_encode(['error' => 'report not found']);
    exit;
}
// write back
file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT));
echo json_encode(['ok' => true]);
exit;
