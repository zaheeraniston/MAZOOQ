<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

if (empty($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'unread' => 0, 'items' => []]);
    exit;
}

$items = db()->query("SELECT * FROM notifications ORDER BY id DESC LIMIT 12")->fetchAll();
$unread = (int)db()->query("SELECT COUNT(*) FROM notifications WHERE is_read = 0")->fetchColumn();

echo json_encode(['ok' => true, 'unread' => $unread, 'items' => $items]);
