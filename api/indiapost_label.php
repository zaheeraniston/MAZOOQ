<?php
/**
 * India Post Address Label Download Endpoint (Approach Doc Section 1.5)
 */
require_once __DIR__ . '/../includes/indiapost.php';

if (empty($_SESSION['admin_id'])) {
    http_response_code(403);
    die('Admin authentication required.');
}

$orderId = (int)($_GET['order_id'] ?? 0);
$size = strtoupper(trim((string)($_GET['size'] ?? 'A6')));
if (!in_array($size, ['A6', 'A7'], true)) $size = 'A6';

$ordStmt = db()->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
$ordStmt->execute([$orderId]);
$order = $ordStmt->fetch();
if (!$order) {
    http_response_code(404);
    die('Order not found.');
}

$shipStmt = db()->prepare("SELECT * FROM indiapost_shipments WHERE order_id = ? ORDER BY id DESC LIMIT 1");
$shipStmt->execute([$orderId]);
$shipment = $shipStmt->fetch();
if (!$shipment) {
    http_response_code(404);
    die('No India Post booking found for this order.');
}

$client = new IndiaPostClient();
$res = $client->generateLabel($order, $shipment, $size);

if (!empty($res['ok']) && !empty($res['pdf'])) {
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="IndiaPost_Label_' . preg_replace('/[^A-Z0-9]/i', '', $shipment['barcode_no']) . '.pdf"');
    echo $res['pdf'];
    exit;
}

// Fallback printable A6 label if India Post API returned an error or is offline
$err = $res['error'] ?? 'Could not fetch live PDF from India Post API.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>India Post Label — <?= e($shipment['barcode_no']) ?></title>
  <style>
    body { font-family: Arial, sans-serif; background: #f3f4f6; padding: 20px; }
    .warn { max-width: 420px; margin: 0 auto 12px; background: #FEF3C7; border: 1px solid #F59E0B; color: #92400E; padding: 10px 12px; border-radius: 8px; font-size: 12px; }
    .label { width: 105mm; min-height: 148mm; margin: 0 auto; background: #fff; border: 2px solid #111; padding: 12px; box-sizing: border-box; font-size: 12px; }
    .top { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #111; padding-bottom: 8px; margin-bottom: 10px; }
    .awb { text-align: center; font-family: monospace; font-size: 18px; font-weight: 800; letter-spacing: 2px; padding: 8px; border: 1px dashed #111; margin-bottom: 10px; }
    .box { border: 1px solid #111; padding: 8px; margin-bottom: 8px; }
    @media print { body { background: #fff; padding: 0; } .warn, .no-print { display: none; } }
  </style>
</head>
<body>
  <div class="warn"><strong>API Note:</strong> <?= e($err) ?> (Showing local A6 fallback label)</div>
  <div class="label">
    <div class="top">
      <div><strong style="font-size:18px;">INDIA POST</strong><br><?= e($shipment['article_type']) ?></div>
      <div style="text-align:right;"><strong>PIN: <?= e($order['shipping_pincode']) ?></strong><br><?= e($order['shipping_city']) ?></div>
    </div>
    <div class="awb"><?= e($shipment['barcode_no']) ?></div>
    <div class="box">
      <strong>TO (RECEIVER):</strong><br>
      <?= e($order['customer_name']) ?> (<?= e($order['customer_phone']) ?>)<br>
      <?= e($order['shipping_address']) ?><br>
      <?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> - <strong><?= e($order['shipping_pincode']) ?></strong>
    </div>
    <div class="box">
      <strong>FROM (SENDER):</strong><br>
      <?= e($client->setting('store_name', 'MAZOOQ Tea')) ?><br>
      <?= e($client->setting('store_address', 'Dibrugarh, Assam')) ?><br>
      PIN: <?= e($client->setting('indiapost_sender_pincode', '786001')) ?> | Ph: <?= e($client->setting('store_phone', '')) ?>
    </div>
    <div style="font-size:11px; display:flex; justify-content:space-between;">
      <span>Order: <strong>#<?= e($order['order_number']) ?></strong></span>
      <span>Weight: <strong><?= (int)$order['total_weight_grams'] ?>g</strong></span>
      <span>Payment: <strong><?= strtoupper(e($order['payment_method'])) ?></strong></span>
    </div>
  </div>
  <div class="no-print" style="text-align:center; margin-top:12px;">
    <button onclick="window.print()" style="padding:8px 16px; cursor:pointer;">Print A6 Label</button>
  </div>
</body>
</html>
