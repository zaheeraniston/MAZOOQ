<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

$q = trim((string)($_GET['q'] ?? ''));
if (strlen($q) < 2) {
    echo json_encode(['items' => []]);
    exit;
}

$like = '%' . $q . '%';
$stmt = db()->prepare("SELECT p.id, p.name, p.slug, p.image, c.name AS cat_name,
    (SELECT MIN(pv.price) FROM product_variants pv WHERE pv.product_id = p.id) AS min_price
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE p.is_active = 1 AND p.status = 'published' AND (p.name LIKE ? OR p.short_desc LIKE ? OR c.name LIKE ?)
    ORDER BY p.is_bestseller DESC, p.id ASC LIMIT 6");
$stmt->execute([$like, $like, $like]);
echo json_encode(['items' => $stmt->fetchAll()]);
