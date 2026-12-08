<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

if (empty($_SESSION['customer_id'])) {
    echo json_encode(['ok' => true, 'unread' => 0, 'items' => []]);
    exit;
}

$cid = (int)$_SESSION['customer_id'];
if (($_GET['action'] ?? '') === 'mark_read') {
    db()->prepare("UPDATE customer_notifications SET is_read = 1 WHERE customer_id = ?")->execute([$cid]);
}

$stmt = db()->prepare("SELECT * FROM customer_notifications WHERE customer_id = ? ORDER BY id DESC LIMIT 12");
$stmt->execute([$cid]);
$items = $stmt->fetchAll();
$unread = 0;
foreach ($items as $it) if (!$it['is_read']) $unread++;

echo json_encode(['ok' => true, 'unread' => $unread, 'items' => $items]);
