<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

$state = trim((string)($_GET['state'] ?? 'Assam'));
$refCode = strtoupper(trim((string)($_GET['ref'] ?? '')));
$couponCode = strtoupper(trim((string)($_GET['coupon'] ?? '')));
$phone = trim((string)($_GET['phone'] ?? ''));
$email = trim((string)($_GET['email'] ?? ''));

$cart = get_cart_details($state);
$refInfo = null;
$refError = null;
if ($refCode !== '') {
    $s = resolve_salesman_by_code($refCode, $phone, $email);
    if ($s) {
        $refInfo = ['name' => $s['name'], 'code' => $s['referral_code'], 'salesman_code' => $s['salesman_code']];
    } else {
        $refError = 'Invalid referral code or self-referral not allowed.';
    }
}

$couponDiscount = 0.0;
$couponMsg = '';
$couponError = '';
if ($couponCode !== '') {
    $cRes = validate_coupon($couponCode, $cart['subtotal']);
    if ($cRes['valid']) {
        $couponDiscount = $cRes['discount'];
        $couponMsg = "Coupon $couponCode applied (-" . inr($couponDiscount) . ")";
    } else {
        $couponError = $cRes['error'];
    }
}

$cart['discount_amount'] = $couponDiscount;
$cart['total_amount'] = max(0, round($cart['subtotal'] - $couponDiscount + $cart['shipping_charge'], 2));

echo json_encode([
    'ok' => true,
    'cart' => $cart,
    'referral' => $refInfo,
    'referral_error' => $refError,
    'coupon_msg' => $couponMsg,
    'coupon_error' => $couponError,
]);
