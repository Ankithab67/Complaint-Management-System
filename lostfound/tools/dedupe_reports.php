<?php
/**
 * Admin dedupe script.
 * Usage (dry run): http://localhost/lostfound/tools/dedupe_reports.php
 * To perform deletion: http://localhost/lostfound/tools/dedupe_reports.php?run=1
 * This script groups reports by normalized fields and deletes duplicates keeping the highest id (most recent).
 * It also backs up deleted rows into `reports_backup` table before deletion.
 */
require_once __DIR__ . '/../php/bootstrap.php';
$pdo = db();
$doRun = isset($_GET['run']) && $_GET['run']=='1';

header('Content-Type: text/html; charset=utf-8');

echo "<h2>Reports Dedupe Tool</h2>";
echo "<p>Mode: <strong>" . ($doRun ? 'DELETE' : 'DRY RUN') . "</strong></p>";

// Ensure backup table exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS reports_backup LIKE reports");
} catch (Throwable $e) {
    echo "<p style='color:red;'>Failed to ensure backup table: " . htmlspecialchars($e->getMessage()) . "</p>";
}

// Find duplicates by normalized key
$sql = "SELECT
    LOWER(TRIM(item_name)) as n_item,
    LOWER(TRIM(IFNULL(category,''))) as n_cat,
    LOWER(TRIM(IFNULL(description,''))) as n_desc,
    IFNULL(datetime,'') as n_dt,
    LOWER(TRIM(IFNULL(location,''))) as n_loc,
    LOWER(TRIM(IFNULL(contact,''))) as n_contact,
    GROUP_CONCAT(id ORDER BY id DESC) as ids,
    COUNT(*) as cnt
FROM reports
GROUP BY n_item, n_cat, n_desc, n_dt, n_loc, n_contact
HAVING cnt > 1";

try {
    $stmt = $pdo->query($sql);
    $groups = $stmt->fetchAll();
} catch (Throwable $e) {
    echo "<p style='color:red;'>Failed to query reports: " . htmlspecialchars($e->getMessage()) . "</p>";
    exit;
}

if (empty($groups)) {
    echo "<p>No duplicate groups found.</p>";
    exit;
}

echo "<p>Found <strong>" . count($groups) . "</strong> duplicate groups.</p>";

echo "<table border=1 cellpadding=6 cellspacing=0>
<tr><th>Keep ID</th><th>Delete IDs</th><th>Count</th><th>Sample item_name</th></tr>";

$deletedCount = 0;
foreach ($groups as $g) {
    $ids = array_map('intval', explode(',', $g['ids'])); // ordered desc by id
    $keep = array_shift($ids); // highest id
    $toDelete = $ids; // remaining
    // fetch sample row for display
    $sampleStmt = $pdo->prepare('SELECT item_name FROM reports WHERE id = :id');
    $sampleStmt->execute([':id' => $keep]);
    $sample = $sampleStmt->fetchColumn();

    echo "<tr><td>" . $keep . "</td><td>" . implode(', ', $toDelete) . "</td><td>" . $g['cnt'] . "</td><td>" . htmlspecialchars($sample) . "</td></tr>";

    if ($doRun && !empty($toDelete)) {
        try {
            $pdo->beginTransaction();
            // backup rows
            $in = implode(',', array_fill(0, count($toDelete), '?'));
            $backupSql = "INSERT INTO reports_backup SELECT * FROM reports WHERE id IN ($in)";
            $backupStmt = $pdo->prepare($backupSql);
            $backupStmt->execute($toDelete);
            // delete
            $delSql = "DELETE FROM reports WHERE id IN ($in)";
            $delStmt = $pdo->prepare($delSql);
            $delStmt->execute($toDelete);
            $pdo->commit();
            $deletedCount += count($toDelete);
        } catch (Throwable $e) {
            $pdo->rollBack();
            echo "<tr><td colspan=4 style='color:red;'>Failed to delete group (kept $keep): " . htmlspecialchars($e->getMessage()) . "</td></tr>";
        }
    }
}

echo "</table>";

if ($doRun) {
    echo "<p style='color:green;'>Deleted $deletedCount duplicate rows. Backups stored in `reports_backup`.</p>";
} else {
    echo "<p>Dry run only. To delete duplicates, re-run with <code>?run=1</code>.</p>";
}

?>