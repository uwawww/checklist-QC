<?php
require 'config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$stmt = $pdo->query(
    "SELECT COUNT(*) AS total_items,
            SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) AS approved_items
     FROM checklist_items"
);
$progress = $stmt->fetch();

$totalItems = (int) ($progress['total_items'] ?? 0);
$approvedItems = (int) ($progress['approved_items'] ?? 0);
$progressPercent = $totalItems > 0 ? round(($approvedItems / $totalItems) * 100, 2) : 0;

echo json_encode([
    'status' => 'success',
    'progress' => $progressPercent,
]);