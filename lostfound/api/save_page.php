<?php
header('Content-Type: application/json; charset=utf-8');

// DB config — change if needed
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = ''; // set if you have a password
$dbName = 'lostfound';

$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'DB connect error']);
    exit;
}

// accept both snake_case and camelCase field names for compatibility
$itemName = trim($_POST['item_name'] ?? $_POST['itemName'] ?? '');
$category = trim($_POST['category'] ?? '');
$description = trim($_POST['description'] ?? '');
$datetime = !empty($_POST['event_time']) ? $_POST['event_time'] : (!empty($_POST['datetime']) ? $_POST['datetime'] : null);
// normalize date-only values (YYYY-MM-DD) to a full datetime
if (!empty($datetime) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $datetime)) {
    $datetime = $datetime . ' 00:00:00';
}
$location = trim($_POST['location'] ?? '');
$status = trim($_POST['status'] ?? '');
$contact = trim($_POST['contact'] ?? '');
$pageName = trim($_POST['page_name'] ?? $_POST['page'] ?? '');

// handle upload
$imagePath = null;
if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $uploadsDir = __DIR__ . '/../uploads';
    if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0755, true);
    $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $filename = 'img_' . time() . '_' . bin2hex(random_bytes(6)) . ($ext ? '.' . $ext : '');
    $dest = $uploadsDir . '/' . $filename;
    if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
        $imagePath = 'uploads/' . $filename;
    }
}

// prepared insert — include page_name column
// Try multiple INSERT variants to support different schema versions.
$tried = [];

// 1) newest schema: user_id + page_name
$query1 = "INSERT INTO reports (user_id, page_name, item_name, category, description, event_time, location, `status`, contact, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
try { $stmt = $conn->prepare($query1); } catch (mysqli_sql_exception $e) { $stmt = false; }
if ($stmt) {
    $userId = 0;
    $stmt->bind_param('isssssssss', $userId, $pageName, $itemName, $category, $description, $datetime, $location, $status, $contact, $imagePath);
} else {
    $tried[] = 'query1';
    // 2) without user_id, with page_name
    $query2 = "INSERT INTO reports (page_name, item_name, category, description, event_time, location, `status`, contact, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    try { $stmt = $conn->prepare($query2); } catch (mysqli_sql_exception $e) { $stmt = false; }
    if ($stmt) {
        $stmt->bind_param('sssssssss', $pageName, $itemName, $category, $description, $datetime, $location, $status, $contact, $imagePath);
    } else {
        $tried[] = 'query2';
        // 3) older schema: no page_name, column `datetime` name
        $query3 = "INSERT INTO reports (item_name, category, description, `datetime`, location, `status`, contact, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        try { $stmt = $conn->prepare($query3); } catch (mysqli_sql_exception $e) { $stmt = false; }
        if ($stmt) {
            $stmt->bind_param('ssssssss', $itemName, $category, $description, $datetime, $location, $status, $contact, $imagePath);
        } else {
            $tried[] = 'query3';
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => $conn->error, 'attempts' => $tried]);
            exit;
        }
    }
}

if ($stmt->execute()) {
    echo json_encode(['ok' => true, 'id' => $stmt->insert_id]);
} else {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $stmt->error]);
}
$stmt->close();
$conn->close();

?>
