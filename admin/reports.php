<?php
$adminTitle = 'Reports & BI Analytics — MAZOOQ Business';
$adminHeading = 'Business Intelligence & Financial Reports';
require_once __DIR__ . '/includes/layout_start.php';

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$tab = $_GET['tab'] ?? 'sales';

$stmt = db()->prepare("SELECT * FROM orders WHERE DATE(created_at) BETWEEN ? AND ? AND order_status NOT IN ('cancelled','returned') ORDER BY id DESC");
$stmt->execute([$from, $to]);
$orders = $stmt->fetchAll();

$totTaxable = 0; $totCgst = 0; $totSgst = 0; $totIgst = 0; $totGrand = 0;
foreach ($orders as $o) {
    $totTaxable += (float)$o['taxable_amount'];
    $totCgst += (float)$o['cgst_amount'];
    $totSgst += (float)$o['sgst_amount'];
    $totIgst += (float)$o['igst_amount'];
    $totGrand += (float)$o['total_amount'];
}

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="mazooq_gst_report_' . $from . '_to_' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Order #', 'Invoice #', 'Date', 'Customer', 'State', 'Taxable', 'CGST', 'SGST', 'IGST', 'Total GST', 'Grand Total']);
    foreach ($orders as $o) fputcsv($out, [$o['order_number'], $o['invoice_number'], $o['created_at'], $o['customer_name'], $o['shipping_state'], $o['taxable_amount'], $o['cgst_amount'], $o['sgst_amount'], $o['igst_amount'], $o['total_gst'], $o['total_amount']]);
    fclose($out); exit;
}

$catSales = db()->query("SELECT c.name, COALESCE(SUM(oi.line_total),0) AS rev FROM categories c LEFT JOIN products p ON p.category_id=c.id LEFT JOIN order_items oi ON oi.product_id=p.id GROUP BY c.id ORDER BY rev DESC")->fetchAll();
$prodPerf = db()->query("SELECT oi.product_name, SUM(oi.qty) AS qty, SUM(oi.line_total) AS rev FROM order_items oi GROUP BY oi.product_name ORDER BY rev DESC LIMIT 8")->fetchAll();
$salesmenPerf = db()->query("SELECT name, total_sales, wallet_balance, pending_balance FROM salesmen WHERE kyc_status='approved' ORDER BY total_sales DESC")->fetchAll();
?>

<div class="card" style="margin-bottom:18px; padding:16px;">
  <div style="display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:12px;">
    <div style="display:flex; gap:6px; flex-wrap:wrap;">
      <?php foreach (['sales'=>'Sales & GST','products'=>'Product Analytics','salesmen'=>'Salesman Analytics'] as $tk => $tl): ?>
        <a href="?tab=<?= $tk ?>&from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>" class="btn btn-sm <?= $tab === $tk ? 'btn-primary' : 'btn-outline' ?>"><?= $tl ?></a>
      <?php endforeach; ?>
    </div>
    <form method="get" style="display:flex; gap:8px; align-items:flex-end; flex-wrap:wrap;">
      <input type="hidden" name="tab" value="<?= e($tab) ?>">
      <div><label class="form-label" style="font-size:11px;">From</label><input type="date" name="from" value="<?= e($from) ?>" class="form-control" style="padding:6px 10px;"></div>
      <div><label class="form-label" style="font-size:11px;">To</label><input type="date" name="to" value="<?= e($to) ?>" class="form-control" style="padding:6px 10px;"></div>
      <button type="submit" class="btn btn-primary btn-sm">Apply</button>
      <a href="?tab=<?= e($tab) ?>&from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>&export=csv" class="btn btn-gold btn-sm"><?= mz_icon('download', 14) ?> CSV</a>
    </form>
  </div>
</div>

<?php if ($tab === 'sales'): ?>
  <div class="kpi-grid" style="grid-template-columns:repeat(5,1fr);">
    <div class="kpi-card"><div><div class="kpi-label">Taxable Value</div><div class="kpi-val"><?= inr($totTaxable) ?></div></div></div>
    <div class="kpi-card"><div><div class="kpi-label">CGST</div><div class="kpi-val"><?= inr($totCgst) ?></div></div></div>
    <div class="kpi-card"><div><div class="kpi-label">SGST</div><div class="kpi-val"><?= inr($totSgst) ?></div></div></div>
    <div class="kpi-card"><div><div class="kpi-label">IGST</div><div class="kpi-val"><?= inr($totIgst) ?></div></div></div>
    <div class="kpi-card"><div><div class="kpi-label">Gross Revenue</div><div class="kpi-val"><?= inr($totGrand) ?></div></div></div>
  </div>
  <div class="card" style="margin-bottom:20px;">
    <h3 style="margin:0 0 12px; font-size:19px;">Revenue by Tea Category</h3>
    <div style="height:220px;"><canvas id="catBarChart"></canvas></div>
  </div>
  <div class="card table-wrap">
    <h3 style="margin:0 0 14px; font-size:19px;">GST Invoice Register (<?= count($orders) ?> orders)</h3>
    <table class="mz-table">
      <thead><tr><th>Invoice #</th><th>Order #</th><th>Customer & State</th><th>Taxable</th><th>CGST</th><th>SGST</th><th>IGST</th><th>Total</th></tr></thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><a href="<?= BASE_URL ?>/invoice.php?order=<?= e($o['order_number']) ?>" target="_blank" style="color:var(--mz-green); font-weight:700;"><?= e($o['invoice_number']) ?></a></td>
            <td>#<?= e($o['order_number']) ?></td>
            <td><?= e($o['customer_name']) ?> (<?= e($o['shipping_state']) ?>)</td>
            <td class="tabular-nums"><?= inr((float)$o['taxable_amount']) ?></td>
            <td class="tabular-nums"><?= inr((float)$o['cgst_amount']) ?></td>
            <td class="tabular-nums"><?= inr((float)$o['sgst_amount']) ?></td>
            <td class="tabular-nums"><?= inr((float)$o['igst_amount']) ?></td>
            <td class="tabular-nums"><strong><?= inr((float)$o['total_amount']) ?></strong></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
  <script>
  new Chart(document.getElementById('catBarChart'), {
    type: 'bar',
    data: { labels: <?= json_encode(array_column($catSales, 'name')) ?>, datasets: [{ label: 'Revenue (₹)', data: <?= json_encode(array_map('floatval', array_column($catSales, 'rev'))) ?>, backgroundColor: '#174B30', borderRadius: 8 }] },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
  });
  </script>

<?php elseif ($tab === 'products'): ?>
  <div class="card table-wrap">
    <h3 style="margin:0 0 14px; font-size:20px;">Product Revenue & Units Sold</h3>
    <table class="mz-table">
      <thead><tr><th>Product Name</th><th>Units Sold</th><th>Revenue</th></tr></thead>
      <tbody>
        <?php foreach ($prodPerf as $pp): ?>
          <tr><td><strong><?= e($pp['product_name']) ?></strong></td><td><?= (int)$pp['qty'] ?></td><td class="tabular-nums"><strong><?= inr((float)$pp['rev']) ?></strong></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php elseif ($tab === 'salesmen'): ?>
  <div class="card table-wrap">
    <h3 style="margin:0 0 14px; font-size:20px;">Salesman Revenue & Wallet Liability</h3>
    <table class="mz-table">
      <thead><tr><th>Salesman</th><th>Total Attributed Sales</th><th>Available Wallet</th><th>Pending Release</th></tr></thead>
      <tbody>
        <?php foreach ($salesmenPerf as $sp): ?>
          <tr>
            <td><strong><?= e($sp['name']) ?></strong></td>
            <td class="tabular-nums"><strong><?= inr((float)$sp['total_sales']) ?></strong></td>
            <td class="tabular-nums"><?= inr((float)$sp['wallet_balance']) ?></td>
            <td class="tabular-nums"><?= inr((float)$sp['pending_balance']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
