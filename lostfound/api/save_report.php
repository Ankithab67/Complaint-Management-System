<?php
header('Content-Type: application/json; charset=utf-8');

// bootstrap provides session and db() (PDO).
require_once __DIR__ . '/../php/bootstrap.php';

// Use PDO from bootstrap for DB operations.
try {
    $pdo = db();
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'DB connect error']);
    exit;
}

// get POST values (basic sanitizing)
$itemName = trim($_POST['itemName'] ?? '');
$category = trim($_POST['category'] ?? '');
$description = trim($_POST['description'] ?? '');
$datetime = !empty($_POST['datetime']) ? $_POST['datetime'] : null;
$location = trim($_POST['location'] ?? '');
$status = trim($_POST['status'] ?? '');
$contact = trim($_POST['contact'] ?? '');

// handle upload
$imagePath = null;
$uploadsDir = __DIR__ . '/../uploads';
if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0755, true);
if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $filename = 'img_' . time() . '_' . bin2hex(random_bytes(6)) . ($ext ? '.' . $ext : '');
    $dest = $uploadsDir . '/' . $filename;
    if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
        $imagePath = 'uploads/' . $filename;
    }
}

// Ensure reports table exists and has user_id column. Run safe migrations if needed.
try {
    $pdo->query("CREATE TABLE IF NOT EXISTS reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        item_name VARCHAR(255),
        category VARCHAR(100),
        description TEXT,
        datetime DATETIME NULL,
        location VARCHAR(255),
        status VARCHAR(20),
        contact VARCHAR(255),
        image_path VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
} catch (Throwable $e) {
    // ignore - if table exists and user lacks permission, we'll show an error later
}

// add user_id if missing
try {
    $res = $pdo->query("SHOW COLUMNS FROM reports LIKE 'user_id'");
    $hasUserId = ($res && $res->rowCount() > 0);
    if (!$hasUserId) {
        $pdo->exec("ALTER TABLE reports ADD COLUMN user_id INT NULL AFTER image_path");
        $hasUserId = true;
    }
} catch (Throwable $e) {
    // silently continue; schema change might fail on permissions
    $hasUserId = false;
}

$userId = $_SESSION['user_id'] ?? null;

try {
    if ($hasUserId && $userId) {
        $sql = "INSERT INTO reports (item_name, category, description, `datetime`, location, `status`, contact, image_path, user_id) VALUES (:item, :cat, :desc, :dt, :loc, :st, :contact, :img, :uid)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':item' => $itemName,
            ':cat' => $category,
            ':desc' => $description,
            ':dt' => $datetime,
            ':loc' => $location,
            ':st' => $status,
            ':contact' => $contact,
            ':img' => $imagePath,
            ':uid' => $userId,
        ]);
    } else {
        $sql = "INSERT INTO reports (item_name, category, description, `datetime`, location, `status`, contact, image_path) VALUES (:item, :cat, :desc, :dt, :loc, :st, :contact, :img)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':item' => $itemName,
            ':cat' => $category,
            ':desc' => $description,
            ':dt' => $datetime,
            ':loc' => $location,
            ':st' => $status,
            ':contact' => $contact,
            ':img' => $imagePath,
        ]);
    }
    $newId = (int)$pdo->lastInsertId();
    // ensure placeholder image exists (optional)
    $placeholder = __DIR__ . '/../uploads/charger.jpg';
    if (!file_exists($placeholder)) {
        // small 1x1 white JPEG base64
        $data = base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wCEAAkGBxAQEhIQEBAQEA8PDw8PDw8PDw8PDw8PFREWFhURExUYHSggGBolGxUVITEhJSkrLi4uFx8zODMsNygtLisBCgoKDg0OGxAQGy0lICYtLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLf/AABEIAKAAoAMBIgACEQEDEQH/xAAcAAEAAgIDAQAAAAAAAAAAAAAABQYCAwQBBwj/xABAEAACAQIDBgQDBQQGBwAAAAABAgADEQQSIQUGMUFREyJhcYGRFDKhsfAHQmLwFCNicuHwM0Ni8RUzQ1OissL/xAAaAQEAAwEBAQAAAAAAAAAAAAAAAQIDBQEG/8QALhEAAgIBAwIDCQEAAAAAAAAAAQIAEQMSITFBUWEUInGBkaGxwdEUMkL/2gAMAwEAAhEDEQA/APqGKKKAP/Z');
        @file_put_contents($placeholder, $data);
    }

    echo json_encode(['ok' => true, 'id' => $newId]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
/*
 SQL to create the `reports` table (run this in your MySQL client, not in the PHP file):

 -- Create table (run in your lostfound DB)
 CREATE TABLE reports (
     id INT AUTO_INCREMENT PRIMARY KEY,
     item_name VARCHAR(255),
     category VARCHAR(100),
     description TEXT,
     datetime DATETIME NULL,
     location VARCHAR(255),
     status VARCHAR(20),
     contact VARCHAR(255),
     image_path VARCHAR(255),
     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

*/