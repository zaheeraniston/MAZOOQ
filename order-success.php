<?php
$pageTitle = 'Order Confirmed — MAZOOQ Tea';
require_once __DIR__ . '/includes/header.php';

$ordNum = trim((string)($_GET['order'] ?? ''));
$stmt = db()->prepare("SELECT * FROM orders WHERE order_number = ? LIMIT 1");
$stmt->execute([$ordNum]);
$order = $stmt->fetch();
if (!$order) {
    redirect(BASE_URL . '/');
}
?>

<section class="section">
  <div class="container" style="max-width:680px;">
    <div class="card" style="text-align:center; padding:42px 28px;">
      <div style="width:68px; height:68px; border-radius:50%; background:var(--mz-green-soft); color:var(--mz-green); font-size:32px; display:grid; place-items:center; margin:0 auto 16px;">✓</div>
      <div class="section-eyebrow">Thank You For Choosing MAZOOQ</div>
      <h1 class="section-title" style="font-size:36px; margin-bottom:8px;">Order <span class="serif-italic">Confirmed!</span></h1>
      <p style="color:var(--mz-muted); font-size:14.5px; margin-bottom:22px;">
        Your order <strong>#<?= e($order['order_number']) ?></strong> has been received and is currently <strong>pending payment verification</strong>. You will receive an instant notification once Admin confirms your payment!
      </p>

      <div style="background:var(--mz-cream); border:1px solid var(--mz-border); border-radius:14px; padding:18px; text-align:left; font-size:13.5px; margin-bottom:24px; display:grid; grid-template-columns:1fr 1fr; gap:12px;">
        <div><strong>Order ID:</strong> #<?= e($order['order_number']) ?></div>
        <div><strong>Invoice No:</strong> <?= e($order['invoice_number']) ?></div>
        <div><strong>Amount Paid:</strong> <?= inr((float)$order['total_amount']) ?></div>
        <div><strong>Payment:</strong> <?= strtoupper(e($order['payment_method'])) ?> (<?= e($order['payment_status']) ?>)</div>
        <?php if (!empty($order['referral_code_used'])): ?>
          <div style="grid-column:1/-1; color:var(--mz-green);"><strong>Partner Referral Applied:</strong> <?= e($order['referral_code_used']) ?></div>
        <?php endif; ?>
      </div>

      <div style="display:flex; gap:12px; justify-content:center; flex-wrap:wrap;">
        <?php if ($order['payment_status'] === 'paid'): ?>
          <a href="<?= BASE_URL ?>/invoice.php?order=<?= e($order['order_number']) ?>" target="_blank" class="btn btn-primary"><?= mz_icon('receipt', 16) ?> Download GST Invoice</a>
        <?php else: ?>
          <span class="btn btn-outline" style="cursor:default; color:var(--mz-muted);"><?= mz_icon('clock', 15) ?> Invoice Unlocks After Payment Verification</span>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/track-order.php?order=<?= e($order['order_number']) ?>" class="btn btn-gold"><?= mz_icon('truck', 16) ?> Track Order</a>
        <a href="<?= BASE_URL ?>/shop.php" class="btn btn-outline">Continue Shopping</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
