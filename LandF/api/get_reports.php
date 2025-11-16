<?php
header('Content-Type: application/json; charset=utf-8');
$path = __DIR__ . '/../reports.json';
if (!file_exists($path)) {
    echo json_encode([]);
    exit;
}
$json = file_get_contents($path);
$data = json_decode($json, true);
if ($data === null) $data = [];
echo json_encode(array_values($data));
exit;
