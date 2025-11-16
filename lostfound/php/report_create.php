<?php
require __DIR__ . '/bootstrap.php';

if (!is_post()) { redirect('../report.html'); }
if (!isset($_SESSION['user_id'])) { redirect('../login.html?err=auth'); }

$userId = (int)$_SESSION['user_id'];
$itemName = post('item_name');
$category = post('category');
$description = post('description');
$eventTime = post('event_time');
$location = post('location');
$status = post('status');
$contact = post('contact');

if (!$itemName || !$category || !$status) { redirect('../report.html?err=missing'); }
if (!in_array($status, ['lost','found'], true)) { redirect('../report.html?err=status'); }

// Handle image upload
$imagePath = null;
if (!empty($_FILES['image']['name'])) {
	$uploadsDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
	if (!is_dir($uploadsDir)) { mkdir($uploadsDir, 0777, true); }

	$ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
	$basename = 'rep_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . strtolower($ext);
	$target = $uploadsDir . DIRECTORY_SEPARATOR . $basename;

	$allowed = ['jpg','jpeg','png','gif','webp'];
	if (!in_array(strtolower($ext), $allowed, true)) { redirect('../report.html?err=imgtype'); }
	if (!move_uploaded_file($_FILES['image']['tmp_name'], $target)) { redirect('../report.html?err=upload'); }

	$imagePath = 'uploads/' . $basename; // relative path for web
}

$pdo = db();
$stmt = $pdo->prepare('INSERT INTO reports (user_id, item_name, category, description, event_time, location, status, contact, image_path) VALUES (?,?,?,?,?,?,?,?,?)');
$stmt->execute([
	$userId,
	$itemName,
	$category,
	$description,
	$eventTime ?: null,
	$location,
	$status,
	$contact,
	$imagePath
]);

redirect('../report.html?msg=created');
?>


