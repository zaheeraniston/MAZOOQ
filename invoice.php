<?php
require_once __DIR__ . '/includes/functions.php';
$ordNum = trim((string)($_GET['order'] ?? ''));
$stmt = db()->prepare("SELECT * FROM orders WHERE order_number = ? LIMIT 1");
$stmt->execute([$ordNum]);
$order = $stmt->fetch();
if (!$order) {
    die('Invoice not found.');
}
if ($order['payment_status'] !== 'paid' && empty($_SESSION['admin_id'])) {
    http_response_code(403);
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Invoice Pending</title><link rel="stylesheet" href="' . BASE_URL . '/assets/css/style.css?v=10"></head><body style="display:grid;place-items:center;min-height:100vh;padding:20px;"><div class="card" style="max-width:460px;text-align:center;padding:32px;"><h2 style="margin-top:0;">GST Invoice Pending Verification</h2><p style="color:var(--mz-muted);font-size:14px;">Payment for Order <strong>#' . e($order['order_number']) . '</strong> is not confirmed yet. Once verified by our team, you will receive a notification and your GST Invoice will be unlocked here.</p><a href="' . BASE_URL . '/track-order.php?order=' . e($order['order_number']) . '" class="btn btn-primary btn-sm">Back to Order Tracking</a></div></body></html>';
    exit;
}

$items = db()->prepare("SELECT * FROM order_items WHERE order_id = ?");
$items->execute([$order['id']]);
$orderItems = $items->fetchAll();

function inr_to_words(float $amount): string {
    $num = (int)round($amount);
    if ($num === 0) return 'Rupees Zero Only';
    $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    $conv = function($n) use (&$conv, $ones, $tens) {
        if ($n < 20) return $ones[$n];
        if ($n < 100) return $tens[(int)($n / 10)] . ($n % 10 ? ' ' . $ones[$n % 10] : '');
        if ($n < 1000) return $ones[(int)($n / 100)] . ' Hundred' . ($n % 100 ? ' ' . $conv($n % 100) : '');
        if ($n < 100000) return $conv((int)($n / 1000)) . ' Thousand' . ($n % 1000 ? ' ' . $conv($n % 1000) : '');
        return $conv((int)($n / 100000)) . ' Lakh' . ($n % 100000 ? ' ' . $conv($n % 100000) : '');
    };
    return 'Rupees ' . trim($conv($num)) . ' Only';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>GST Tax Invoice <?= e($order['invoice_number']) ?> — MAZOOQ Tea</title>
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/brand/logo-mark-192.png">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=10">
  <style>
    @page { size: A4 portrait; margin: 8mm; }
    body {
      background: #E9E4D8;
      padding: 20px 12px;
      margin: 0;
      -webkit-print-color-adjust: exact !important;
      print-color-adjust: exact !important;
    }
    .inv-toolbar {
      max-width: 210mm;
      margin: 0 auto 14px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
    }
    .inv-sheet {
      width: 210mm;
      max-width: 100%;
      min-height: 277mm;
      margin: 0 auto;
      background: #FFFFFF;
      border-radius: 14px;
      box-shadow: 0 18px 50px rgba(16, 60, 39, 0.14);
      overflow: hidden;
      position: relative;
      display: flex;
      flex-direction: column;
      border: 1px solid #DDD4C0;
    }
    .inv-watermark {
      position: absolute;
      inset: 0;
      display: grid;
      place-items: center;
      pointer-events: none;
      opacity: 0.045;
      z-index: 0;
    }
    .inv-header {
      background: linear-gradient(135deg, #0B2A1B 0%, #103C27 65%, #174B30 100%);
      color: #fff;
      padding: 20px 26px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      position: relative;
      overflow: hidden;
      border-bottom: 4px solid #D9A92E;
      z-index: 1;
    }
    .inv-header-leaves {
      position: absolute;
      right: -20px;
      top: -15px;
      opacity: 0.12;
      pointer-events: none;
    }
    .inv-body {
      padding: 20px 26px;
      flex: 1;
      display: flex;
      flex-direction: column;
      position: relative;
      z-index: 1;
    }
    .inv-meta-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 14px;
      margin-bottom: 18px;
    }
    .inv-box {
      background: #F7F2E7;
      border: 1px solid #EAE2D1;
      border-radius: 10px;
      padding: 12px 15px;
      font-size: 12.5px;
      line-height: 1.55;
    }
    .inv-box-title {
      font-size: 10.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.1em;
      color: #103C27;
      margin-bottom: 5px;
      display: flex;
      align-items: center;
      gap: 5px;
    }
    table.inv-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 12.5px;
      margin-bottom: 16px;
    }
    table.inv-table th {
      background: #103C27;
      color: #F7F2E7;
      text-align: left;
      padding: 9px 10px;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }
    table.inv-table th:first-child { border-radius: 7px 0 0 7px; }
    table.inv-table th:last-child { border-radius: 0 7px 7px 0; text-align: right; }
    table.inv-table td {
      padding: 9px 10px;
      border-bottom: 1px solid #EAE2D1;
      vertical-align: middle;
    }
    table.inv-table td:last-child { text-align: right; }
    .inv-bottom-grid {
      display: grid;
      grid-template-columns: 1.15fr 0.85fr;
      gap: 18px;
      margin-top: auto;
      padding-top: 10px;
      align-items: end;
    }
    .inv-totals {
      background: #F7F2E7;
      border: 1px solid #EAE2D1;
      border-radius: 10px;
      padding: 12px 15px;
      font-size: 12.5px;
    }
    .inv-total-row {
      display: flex;
      justify-content: space-between;
      padding: 4px 0;
    }
    .inv-grand-row {
      display: flex;
      justify-content: space-between;
      padding: 9px 0 2px;
      margin-top: 6px;
      border-top: 2px solid #103C27;
      font-size: 16px;
      font-weight: 800;
      color: #103C27;
    }
    .inv-footer {
      background: #F7F2E7;
      border-top: 1px solid #EAE2D1;
      padding: 11px 26px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 11.5px;
      color: #5B6E62;
      z-index: 1;
    }
    @media print {
      body { background: #fff !important; padding: 0 !important; }
      .inv-toolbar { display: none !important; }
      .inv-sheet {
        width: 100% !important;
        min-height: 278mm !important;
        max-height: 280mm !important;
        border: none !important;
        border-radius: 0 !important;
        box-shadow: none !important;
      }
    }
    @media (max-width: 700px) {
      .inv-meta-grid, .inv-bottom-grid { grid-template-columns: 1fr; }
      .inv-header { flex-direction: column; align-items: flex-start; gap: 12px; }
    }
  </style>
</head>
<body>

<div class="inv-toolbar no-print">
  <a href="<?= BASE_URL ?>/track-order.php?order=<?= e($order['order_number']) ?>" class="btn btn-outline btn-sm" style="background:#fff;">← Back to Order</a>
  <button onclick="window.print()" class="btn btn-primary btn-sm"><?= mz_icon('print', 15) ?> Print / Save A4 Invoice</button>
</div>

<div class="inv-sheet">
  <!-- Subtle Tea Leaf Watermark -->
  <div class="inv-watermark">
    <svg width="340" height="340" viewBox="0 0 24 24" fill="none" stroke="#103C27" stroke-width="0.9">
      <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
      <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
    </svg>
  </div>

  <!-- Deep Forest Green & Tea Leaves Header -->
  <header class="inv-header">
    <svg class="inv-header-leaves" width="240" height="170" viewBox="0 0 24 24" fill="none" stroke="#D9A92E" stroke-width="1">
      <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
      <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
    </svg>
    <div>
      <div style="display:flex; align-items:center; gap:10px; margin-bottom:8px;">
        <img src="<?= BASE_URL ?>/assets/images/brand/logo-mark.png" alt="MAZOOQ" style="height:40px; width:auto;">
        <div>
          <img src="<?= BASE_URL ?>/assets/images/brand/logo-wordmark.png" alt="MAZOOQ" style="height:20px; width:auto;">
          <div style="font-size:9px; letter-spacing:0.16em; color:#D5E2DA; margin-top:2px;">TASTE THE SMILE</div>
        </div>
      </div>
      <div style="font-size:11.5px; color:#D5E2DA; line-height:1.45;">
        <?= e(get_setting('store_address')) ?><br>
        GSTIN: <strong style="color:#D9A92E;"><?= e(get_setting('store_gstin')) ?></strong> • <?= e(get_setting('store_phone')) ?>
      </div>
    </div>
    <div style="text-align:right;">
      <div style="display:inline-block; background:#D9A92E; color:#0B2A1B; font-size:11px; font-weight:800; letter-spacing:0.12em; padding:4px 12px; border-radius:999px; margin-bottom:6px;">
        TAX INVOICE
      </div>
      <div style="font-size:12.5px; line-height:1.55; color:#F7F2E7;">
        Invoice No: <strong><?= e($order['invoice_number']) ?></strong><br>
        Order ID: <strong>#<?= e($order['order_number']) ?></strong><br>
        Date: <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?>
      </div>
    </div>
  </header>

  <div class="inv-body">
    <!-- Customer & Dispatch Grid -->
    <div class="inv-meta-grid">
      <div class="inv-box">
        <div class="inv-box-title"><?= mz_icon('map-pin', 13) ?> Billed & Shipped To</div>
        <strong style="font-size:14px; color:#103C27;"><?= e($order['customer_name']) ?></strong><br>
        <?= e($order['shipping_address']) ?><br>
        <?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> - <?= e($order['shipping_pincode']) ?><br>
        Phone: <strong><?= e($order['customer_phone']) ?></strong>
        <?= $order['customer_email'] ? ' • ' . e($order['customer_email']) : '' ?>
      </div>
      <div class="inv-box">
        <div class="inv-box-title"><?= mz_icon('truck', 13) ?> Payment & Dispatch Details</div>
        Payment Method: <strong><?= strtoupper(str_replace('_', ' ', e($order['payment_method']))) ?></strong>
        (<strong style="color:#174B30;"><?= strtoupper(e($order['payment_status'])) ?></strong>)<br>
        <?php if (!empty($order['payment_utr'])): ?>UTR / Ref: <code><?= e($order['payment_utr']) ?></code><br><?php endif; ?>
        Place of Supply: <strong><?= e($order['shipping_state']) ?></strong><br>
        Courier: <strong><?= e($order['courier_name'] ?: 'Assigned') ?></strong>
        <?= !empty($order['tracking_number']) ? ' • AWB: <code>' . e($order['tracking_number']) . '</code>' : '' ?>
      </div>
    </div>

    <!-- Itemized Table -->
    <table class="inv-table">
      <thead>
        <tr>
          <th style="width:28px;">#</th>
          <th>Tea Blend Description</th>
          <th>HSN</th>
          <th>Qty</th>
          <th>Rate</th>
          <th>GST %</th>
          <th>GST Amt</th>
          <th>Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orderItems as $idx => $it): ?>
          <tr>
            <td><?= $idx + 1 ?></td>
            <td><strong style="color:#103C27;"><?= e($it['product_name']) ?></strong> <span style="color:#777D75;">(<?= e($it['weight_label']) ?>)</span></td>
            <td><?= e($it['hsn_code']) ?></td>
            <td class="tabular-nums"><?= (int)$it['qty'] ?></td>
            <td class="tabular-nums"><?= inr((float)$it['unit_price']) ?></td>
            <td class="tabular-nums"><?= (float)$it['gst_pct'] ?>%</td>
            <td class="tabular-nums"><?= inr((float)$it['gst_amount']) ?></td>
            <td class="tabular-nums"><strong><?= inr((float)$it['line_total']) ?></strong></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <!-- Bottom Summary & Signatory -->
    <div class="inv-bottom-grid">
      <div style="display:grid; gap:10px;">
        <div class="inv-box" style="padding:10px 14px;">
          <div class="inv-box-title" style="margin-bottom:2px;">Amount in Words</div>
          <strong style="color:#103C27;"><?= e(inr_to_words((float)$order['total_amount'])) ?></strong>
        </div>
        <div style="font-size:11.5px; color:#5B6E62; line-height:1.5; padding:0 2px;">
          <strong>Assam Tea Care:</strong> Store in an airtight container in a cool, dry place away from direct sunlight.<br>
          <strong>Declaration:</strong> We declare that this invoice shows the actual price of the goods described and that all particulars are true and correct.
        </div>
        <div style="margin-top:8px; padding-top:8px; display:flex; align-items:flex-end; justify-content:space-between;">
          <div>
            <div style="font-size:11px; color:#777D75;">For <strong>MAZOOQ Tea</strong></div>
            <div style="font-family:'Playfair Display',serif; font-style:italic; font-size:16px; color:#103C27; margin-top:6px;">Authorized Signatory</div>
          </div>
        </div>
      </div>

      <div class="inv-totals">
        <div class="inv-total-row"><span>Taxable Value</span><span class="tabular-nums"><?= inr((float)$order['taxable_amount']) ?></span></div>
        <?php if ((float)$order['igst_amount'] > 0): ?>
          <div class="inv-total-row"><span>IGST</span><span class="tabular-nums"><?= inr((float)$order['igst_amount']) ?></span></div>
        <?php else: ?>
          <div class="inv-total-row"><span>CGST</span><span class="tabular-nums"><?= inr((float)$order['cgst_amount']) ?></span></div>
          <div class="inv-total-row"><span>SGST</span><span class="tabular-nums"><?= inr((float)$order['sgst_amount']) ?></span></div>
        <?php endif; ?>
        <div class="inv-total-row"><span>Shipping Charges</span><span class="tabular-nums"><?= (float)$order['shipping_charge'] > 0 ? inr((float)$order['shipping_charge']) : 'FREE' ?></span></div>
        <?php if ((float)$order['discount_amount'] > 0): ?>
          <div class="inv-total-row" style="color:#174B30;"><span>Promo Discount</span><span class="tabular-nums">-<?= inr((float)$order['discount_amount']) ?></span></div>
        <?php endif; ?>
        <div class="inv-grand-row">
          <span>Grand Total</span>
          <span class="tabular-nums"><?= inr((float)$order['total_amount']) ?></span>
        </div>
      </div>
    </div>
  </div>

  <footer class="inv-footer">
    <span style="display:inline-flex; align-items:center; gap:5px; color:#103C27; font-weight:600;"><?= mz_icon('leaf', 13) ?> Thank you for brewing MAZOOQ Tea — A taste of Assam. A smile in every cup.</span>
    <span>Computer-generated GST Tax Invoice</span>
  </footer>
</div>

</body>
</html>
