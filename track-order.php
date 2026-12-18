<?php
$pageTitle = 'Track Your Order — MAZOOQ Tea';
require_once __DIR__ . '/includes/header.php';

$qOrder = trim((string)($_GET['order'] ?? ''));
$qPhone = trim((string)($_GET['phone'] ?? ''));
$order = null;
$orderItems = [];

if ($qOrder !== '') {
    $stmt = db()->prepare("SELECT o.*, s.name AS salesman_name FROM orders o LEFT JOIN salesmen s ON s.id = o.salesman_id WHERE o.order_number = ? LIMIT 1");
    $stmt->execute([strtoupper($qOrder)]);
    $found = $stmt->fetch();
    if ($found && ($qPhone === '' || substr(preg_replace('/\D/', '', $found['customer_phone']), -4) === substr(preg_replace('/\D/', '', $qPhone), -4) || !empty($_SESSION['customer_id']))) {
        $order = $found;
        $itStmt = db()->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $itStmt->execute([$order['id']]);
        $orderItems = $itStmt->fetchAll();
    }
}

$steps = [
    ['key' => 'pending', 'label' => 'Order Placed'],
    ['key' => 'processing', 'label' => 'Packed & Ready'],
    ['key' => 'shipped', 'label' => 'In Transit'],
    ['key' => 'delivered', 'label' => 'Delivered'],
];
$statusRank = ['pending' => 1, 'processing' => 2, 'ready_to_ship' => 2, 'shipped' => 3, 'delivered' => 4, 'cancelled' => 0, 'returned' => 0];
?>

<section class="section" style="padding-top:36px;">
  <div class="container" style="max-width:840px;">
    <div class="card" style="margin-bottom:24px;">
      <div style="text-align:center; margin-bottom:20px;">
        <div class="section-eyebrow">Live Shipment & Delivery Tracking</div>
        <h1 class="section-title" style="font-size:34px;">Track Your <span class="serif-italic">Tea Order</span></h1>
        <p style="font-size:13.5px; color:var(--mz-muted); margin:6px 0 0;">Enter your Order ID (try <strong>MZ1001</strong>, <strong>MZ1002</strong>, or <strong>MZ1003</strong>) to view live courier & GST invoice details.</p>
      </div>
      <form method="get" style="display:flex; gap:10px; flex-wrap:wrap;">
        <input type="text" name="order" value="<?= e($qOrder) ?>" required class="form-control" style="flex:1; min-width:200px;" placeholder="Order ID (e.g. MZ1002)">
        <input type="text" name="phone" value="<?= e($qPhone) ?>" class="form-control" style="width:200px;" placeholder="Phone (optional)">
        <button type="submit" class="btn btn-primary">Track Order</button>
      </form>
    </div>

    <?php if ($qOrder !== '' && !$order): ?>
      <div class="alert alert-error">No order found matching <strong><?= e($qOrder) ?></strong>. Please verify the Order ID.</div>
    <?php elseif ($order):
      $curRank = $statusRank[$order['order_status']] ?? 1;
    ?>
      <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; padding-bottom:16px; border-bottom:1px solid var(--mz-border);">
          <div>
            <div style="font-size:12px; color:var(--mz-muted);">Order #<?= e($order['order_number']) ?> • Placed <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></div>
            <h3 style="margin:2px 0 0; font-size:24px; color:var(--mz-green);">Status: <span class="badge <?= status_badge_class($order['order_status']) ?>"><?= e(str_replace('_', ' ', $order['order_status'])) ?></span></h3>
          </div>
          <?php if ($order['payment_status'] === 'paid'): ?>
            <a href="<?= BASE_URL ?>/invoice.php?order=<?= e($order['order_number']) ?>" target="_blank" class="btn btn-outline btn-sm"><?= mz_icon('receipt', 15) ?> Download GST Invoice</a>
          <?php else: ?>
            <span class="badge badge-amber">Invoice Pending Payment Confirmation</span>
          <?php endif; ?>
        </div>

        <?php if ($curRank > 0): ?>
          <div style="display:grid; grid-template-columns:repeat(4, 1fr); gap:10px; margin:24px 0;">
            <?php foreach ($steps as $idx => $st):
              $active = ($idx + 1) <= $curRank;
            ?>
              <div style="text-align:center; padding:12px 8px; border-radius:12px; background:<?= $active ? 'var(--mz-green-soft)' : 'var(--mz-cream)' ?>; border:1px solid <?= $active ? 'var(--mz-green)' : 'var(--mz-border)' ?>;">
                <div style="width:28px; height:28px; border-radius:50%; margin:0 auto 6px; display:grid; place-items:center; font-size:13px; font-weight:800; background:<?= $active ? 'var(--mz-green)' : '#CBD5E1' ?>; color:#fff;">
                  <?= $active ? '✓' : ($idx + 1) ?>
                </div>
                <div style="font-size:12.5px; font-weight:700; color:<?= $active ? 'var(--mz-green)' : 'var(--mz-muted)' ?>;"><?= e($st['label']) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:18px; background:var(--mz-cream); padding:16px; border-radius:14px; font-size:13.5px; margin-bottom:20px;">
          <div>
            <strong>Delivery Address</strong><br>
            <?= e($order['customer_name']) ?> (<?= e($order['customer_phone']) ?>)<br>
            <?= e($order['shipping_address']) ?>, <?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> - <?= e($order['shipping_pincode']) ?>
          </div>
          <div>
            <strong>Courier & Payment</strong><br>
            Courier: <strong><?= e($order['courier_name'] ?: 'Awaiting Dispatch') ?></strong><br>
            Tracking / AWB: <strong><?= e($order['tracking_number'] ?: 'Pending') ?></strong><br>
            Payment: <?= strtoupper(e($order['payment_method'])) ?> (<span class="badge <?= status_badge_class($order['payment_status']) ?>"><?= e($order['payment_status']) ?></span>)
          </div>
        </div>

        <div class="table-wrap">
          <table class="mz-table">
            <thead>
              <tr><th>Tea Product</th><th>Pack</th><th>Qty</th><th>Unit Price</th><th>GST</th><th>Total</th></tr>
            </thead>
            <tbody>
              <?php foreach ($orderItems as $it): ?>
                <tr>
                  <td><strong><?= e($it['product_name']) ?></strong></td>
                  <td><?= e($it['weight_label']) ?></td>
                  <td><?= (int)$it['qty'] ?></td>
                  <td><?= inr((float)$it['unit_price']) ?></td>
                  <td><?= inr((float)$it['gst_amount']) ?> (<?= (float)$it['gst_pct'] ?>%)</td>
                  <td><strong><?= inr((float)$it['line_total']) ?></strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div style="text-align:right; margin-top:14px; font-size:14px;">
          Shipping: <strong><?= (float)$order['shipping_charge'] > 0 ? inr((float)$order['shipping_charge']) : 'FREE' ?></strong> &nbsp;|&nbsp;
          Grand Total: <strong style="font-size:18px; color:var(--mz-green);"><?= inr((float)$order['total_amount']) ?></strong>
        </div>

        <?php
        $ipTrackEvents = [];
        try {
            $ipStmt = db()->prepare("SELECT barcode_no, article_type, last_event_desc, last_event_office, del_status, tracking_history_json FROM indiapost_shipments WHERE order_id = ? ORDER BY id DESC LIMIT 1");
            $ipStmt->execute([(int)$order['id']]);
            $ipRow = $ipStmt->fetch();
            if ($ipRow && !empty($ipRow['tracking_history_json'])) {
                $decodedHist = json_decode((string)$ipRow['tracking_history_json'], true);
                if (!empty($decodedHist['tracking_details']) && is_array($decodedHist['tracking_details'])) {
                    $ipTrackEvents = $decodedHist['tracking_details'];
                }
            }
        } catch (Throwable $e) {
            $ipTrackEvents = [];
        }
        if (!empty($ipTrackEvents)):
        ?>
          <div style="margin-top:20px; border-top:1px solid var(--mz-border); padding-top:16px;">
            <strong style="font-size:14px; color:var(--mz-green);">India Post Live Transit Updates (<?= e($ipRow['barcode_no']) ?>)</strong>
            <div style="margin-top:10px; display:grid; gap:8px;">
              <?php foreach ($ipTrackEvents as $ev): ?>
                <div style="background:var(--mz-cream); border:1px solid var(--mz-border); border-radius:10px; padding:8px 12px; font-size:12.5px; display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                  <div>
                    <strong><?= e((string)($ev['event'] ?? '')) ?></strong>
                    <?php if (!empty($ev['office'])): ?> — <?= e((string)$ev['office']) ?><?php endif; ?>
                    <?php if (!empty($ev['remarks'])): ?> <span style="color:var(--mz-muted);">(<?= e((string)$ev['remarks']) ?>)</span><?php endif; ?>
                  </div>
                  <span style="color:var(--mz-muted);"><?= !empty($ev['date']) ? date('d M Y, h:i A', strtotime((string)$ev['date'])) : '' ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<style>
@media (max-width: 640px) {
  .card > div[style*="repeat(4, 1fr)"] { grid-template-columns: repeat(2, 1fr) !important; }
  .card > div[style*="grid-template-columns:1fr 1fr"] { grid-template-columns: 1fr !important; }
}
</style>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
