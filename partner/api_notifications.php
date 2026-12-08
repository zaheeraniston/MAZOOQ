<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

if (empty($_SESSION['salesman_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'unread' => 0, 'items' => []]);
    exit;
}

$sid = (int)$_SESSION['salesman_id'];
if (($_GET['action'] ?? '') === 'mark_read') {
    db()->prepare("UPDATE partner_notifications SET is_read = 1 WHERE salesman_id = ?")->execute([$sid]);
}

$stmt = db()->prepare("SELECT * FROM partner_notifications WHERE salesman_id = ? ORDER BY id DESC LIMIT 15");
$stmt->execute([$sid]);
$items = $stmt->fetchAll();
$unread = 0;
foreach ($items as $it) if (!$it['is_read']) $unread++;

echo json_encode(['ok' => true, 'unread' => $unread, 'items' => $items]);
