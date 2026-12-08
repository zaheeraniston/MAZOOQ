<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$action = $_GET['action'] ?? $input['action'] ?? 'get';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($action === 'add') {
    $vid = (int)($input['variant_id'] ?? 0);
    $qty = max(1, (int)($input['qty'] ?? 1));
    $stmt = db()->prepare("SELECT id, stock_qty FROM product_variants WHERE id = ?");
    $stmt->execute([$vid]);
    $v = $stmt->fetch();
    if (!$v) {
        echo json_encode(['ok' => false, 'error' => 'Product variant not found']);
        exit;
    }
    if ((int)$v['stock_qty'] <= 0) {
        echo json_encode(['ok' => false, 'error' => 'This pack is currently out of stock']);
        exit;
    }
    $newQty = min((int)$v['stock_qty'], ($_SESSION['cart'][$vid] ?? 0) + $qty);
    $_SESSION['cart'][$vid] = $newQty;
    echo json_encode(['ok' => true, 'cart' => get_cart_details()]);
    exit;
}

if ($action === 'update') {
    $vid = (int)($input['variant_id'] ?? 0);
    $qty = (int)($input['qty'] ?? 1);
    if ($qty <= 0) {
        unset($_SESSION['cart'][$vid]);
    } else {
        $stmt = db()->prepare("SELECT stock_qty FROM product_variants WHERE id = ?");
        $stmt->execute([$vid]);
        $stock = (int)$stmt->fetchColumn();
        $_SESSION['cart'][$vid] = min(max(1, $stock), $qty);
    }
    echo json_encode(['ok' => true, 'cart' => get_cart_details()]);
    exit;
}

if ($action === 'remove') {
    $vid = (int)($input['variant_id'] ?? 0);
    unset($_SESSION['cart'][$vid]);
    echo json_encode(['ok' => true, 'cart' => get_cart_details()]);
    exit;
}

if ($action === 'dismiss_popup') {
    $_SESSION['top_popup_dismissed'] = 1;
    echo json_encode(['ok' => true]);
    exit;
}

if ($action === 'dismiss_welcome') {
    $_SESSION['welcome_prompt_dismissed'] = 1;
    echo json_encode(['ok' => true]);
    exit;
}

if ($action === 'apply_ref') {
    $code = strtoupper(trim((string)($input['code'] ?? '')));
    $s = resolve_salesman_by_code($code);
    if ($s) {
        $_SESSION['referral_code'] = $s['referral_code'];
        $_SESSION['referral_salesman_id'] = (int)$s['id'];
        setcookie('mazooq_ref', $s['referral_code'], time() + (30 * 86400), '/');
        echo json_encode(['ok' => true, 'salesman' => $s['name'], 'code' => $s['referral_code']]);
    } else {
        echo json_encode(['ok' => false, 'error' => 'Invalid or inactive referral code']);
    }
    exit;
}

echo json_encode(['ok' => true, 'cart' => get_cart_details()]);
