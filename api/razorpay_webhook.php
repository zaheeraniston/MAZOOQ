<?php
/**
 * Razorpay Webhook Handler (Idempotent & Signature-Verified)
 */
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

$payload = file_get_contents('php://input');
$sig = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? '';
$secret = get_setting('razorpay_key_secret', '');

if ($secret === '' || $sig === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Missing signature or webhook secret']);
    exit;
}

$expected = hash_hmac('sha256', $payload, $secret);
if (!hash_equals($expected, $sig)) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Invalid webhook signature']);
    exit;
}

$data = json_decode($payload, true);
$event = $data['event'] ?? '';
$payEntity = $data['payload']['payment']['entity'] ?? [];
$rzpOrderId = $payEntity['order_id'] ?? '';
$rzpPayId = $payEntity['id'] ?? '';

if ($event === 'payment.captured' && $rzpOrderId !== '') {
    $stmt = db()->prepare("SELECT id, payment_status FROM orders WHERE razorpay_order_id = ? LIMIT 1");
    $stmt->execute([$rzpOrderId]);
    $ord = $stmt->fetch();
    if ($ord && $ord['payment_status'] !== 'paid') {
        db()->prepare("UPDATE orders SET payment_status = 'paid', razorpay_payment_id = ?, order_status = IF(order_status='pending','processing',order_status) WHERE id = ?")
            ->execute([$rzpPayId, $ord['id']]);
        db()->prepare("INSERT INTO order_status_history (order_id, status, note, created_by) VALUES (?, 'processing', 'Payment verified via Razorpay webhook', 'Razorpay')")
            ->execute([$ord['id']]);
    }
}

echo json_encode(['ok' => true]);
