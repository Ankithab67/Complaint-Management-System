<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../php/bootstrap.php';

$pdo = db();

// params
$q = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$status = trim($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(5, min(100, (int)($_GET['per_page'] ?? 10)));
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(item_name LIKE :q OR description LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}
if ($category !== '' && $category !== 'All') {
    $where[] = 'category = :category';
    $params[':category'] = $category;
}
if ($status !== '' && $status !== 'All') {
    $where[] = 'status = :status';
    $params[':status'] = $status;
}

$whereSql = '';
if (!empty($where)) $whereSql = 'WHERE ' . implode(' AND ', $where);

// total count
try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM reports $whereSql");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => 'Failed to count reports']);
    exit;
}

// fetch
try {
    $sql = "SELECT * FROM reports $whereSql ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) $stmt->bindValue($k, $v);
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['ok' => true, 'data' => $rows, 'total' => $total, 'page' => $page, 'per_page' => $perPage]);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
