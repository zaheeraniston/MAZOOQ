<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

if (empty($_SESSION['customer_id'])) {
    echo json_encode([
        'ok' => false,
        'require_login' => true,
        'login_url' => BASE_URL . '/login.php',
        'error' => 'Please sign in or create an account to save items to your wishlist.'
    ]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$pid = (int)($input['product_id'] ?? 0);
if ($pid <= 0) {
    echo json_encode(['ok' => false, 'error' => 'Invalid product']);
    exit;
}

$cid = (int)$_SESSION['customer_id'];
$chk = db()->prepare("SELECT id FROM wishlists WHERE customer_id = ? AND product_id = ?");
$chk->execute([$cid, $pid]);
$row = $chk->fetch();
if ($row) {
    db()->prepare("DELETE FROM wishlists WHERE id = ?")->execute([$row['id']]);
    $added = false;
} else {
    db()->prepare("INSERT INTO wishlists (customer_id, product_id) VALUES (?, ?)")->execute([$cid, $pid]);
    $added = true;
}

echo json_encode(['ok' => true, 'added' => $added, 'count' => count(get_wishlist_ids())]);
