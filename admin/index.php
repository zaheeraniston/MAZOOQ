<?php
$adminTitle = 'Dashboard — MAZOOQ Business';
$adminHeading = 'Business Intelligence Dashboard';
require_once __DIR__ . '/includes/layout_start.php';

$range = $_GET['range'] ?? 'all';
$dateWhere = "1=1";
if ($range === 'today') $dateWhere = "DATE(created_at) = CURDATE()";
elseif ($range === '7d') $dateWhere = "created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
elseif ($range === '30d') $dateWhere = "created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
elseif ($range === 'month') $dateWhere = "MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE())";

$totalSales = (float)db()->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE order_status NOT IN ('cancelled','returned') AND $dateWhere")->fetchColumn();
$totalOrders = (int)db()->query("SELECT COUNT(*) FROM orders WHERE $dateWhere")->fetchColumn();
$pendingOrdCount = (int)db()->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('pending','processing')")->fetchColumn();
$totalCustomers = (int)db()->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$activeSalesmen = (int)db()->query("SELECT COUNT(*) FROM salesmen WHERE kyc_status='approved' AND is_active=1")->fetchColumn();
$totalProducts = (int)db()->query("SELECT COUNT(*) FROM products WHERE is_active=1")->fetchColumn();
$inventoryVal = (float)db()->query("SELECT COALESCE(SUM(price * stock_qty),0) FROM product_variants")->fetchColumn();
$gstCollected = (float)db()->query("SELECT COALESCE(SUM(total_gst),0) FROM orders WHERE order_status NOT IN ('cancelled','returned') AND $dateWhere")->fetchColumn();

// Real DB Revenue & Orders by Date for Chart
$chartRows = db()->query("SELECT DATE_FORMAT(created_at, '%d %b') AS lbl, COALESCE(SUM(total_amount),0) AS rev, COUNT(*) AS cnt FROM orders WHERE order_status NOT IN ('cancelled','returned') GROUP BY DATE(created_at) ORDER BY DATE(created_at) ASC LIMIT 12")->fetchAll();
$chartLabels = array_column($chartRows, 'lbl') ?: [date('d M')];
$chartRev = array_map('floatval', array_column($chartRows, 'rev')) ?: [0];
$chartCnt = array_map('intval', array_column($chartRows, 'cnt')) ?: [0];

// Order Status Breakdown
$statusCounts = db()->query("SELECT order_status, COUNT(*) AS c FROM orders GROUP BY order_status")->fetchAll(PDO::FETCH_KEY_PAIR);

$recentOrders = db()->query("SELECT o.*, s.name AS salesman_name FROM orders o LEFT JOIN salesmen s ON s.id = o.salesman_id ORDER BY o.id DESC LIMIT 6")->fetchAll();
$topProducts = db()->query("SELECT oi.product_name, SUM(oi.qty) AS units, SUM(oi.line_total) AS rev FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.order_status NOT IN ('cancelled','returned') GROUP BY oi.product_name ORDER BY rev DESC LIMIT 5")->fetchAll();
$lowStock = db()->query("SELECT pv.*, p.name AS product_name FROM product_variants pv JOIN products p ON p.id = pv.product_id ORDER BY pv.stock_qty ASC LIMIT 5")->fetchAll();
$topSalesmen = db()->query("SELECT * FROM salesmen WHERE kyc_status='approved' ORDER BY total_sales DESC LIMIT 5")->fetchAll();
$kycList = db()->query("SELECT * FROM salesmen WHERE kyc_status='pending' ORDER BY id DESC LIMIT 4")->fetchAll();
?>

<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:18px;">
  <div style="display:flex; gap:6px; flex-wrap:wrap;">
    <?php foreach (['all'=>'All Time','today'=>'Today','7d'=>'Last 7 Days','30d'=>'Last 30 Days','month'=>'This Month'] as $rk => $rl): ?>
      <a href="?range=<?= $rk ?>" class="btn btn-sm <?= $range === $rk ? 'btn-primary' : 'btn-outline' ?>"><?= $rl ?></a>
    <?php endforeach; ?>
  </div>
  <div style="display:flex; gap:8px;">
    <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-outline btn-sm">+ Add Product</a>
    <a href="<?= BASE_URL ?>/admin/coupons.php" class="btn btn-outline btn-sm">+ Coupon</a>
    <a href="<?= BASE_URL ?>/admin/payouts.php" class="btn btn-gold btn-sm">Process Payouts</a>
  </div>
</div>

<!-- 8 Real-DB KPI Cards -->
<div class="kpi-grid">
  <div class="kpi-card"><div><div class="kpi-label">Total Revenue</div><div class="kpi-val"><?= inr_clean($totalSales) ?></div></div><div class="trust-icon"><?= mz_icon('wallet', 18) ?></div></div>
  <div class="kpi-card"><div><div class="kpi-label">Total Orders</div><div class="kpi-val"><?= $totalOrders ?></div></div><div class="trust-icon"><?= mz_icon('package', 18) ?></div></div>
  <div class="kpi-card"><div><div class="kpi-label">Pending Fulfilment</div><div class="kpi-val"><?= $pendingOrdCount ?></div></div><div class="trust-icon"><?= mz_icon('clock', 18) ?></div></div>
  <div class="kpi-card"><div><div class="kpi-label">Total Customers</div><div class="kpi-val"><?= $totalCustomers ?></div></div><div class="trust-icon"><?= mz_icon('user', 18) ?></div></div>
  <div class="kpi-card"><div><div class="kpi-label">Active Salesmen</div><div class="kpi-val"><?= $activeSalesmen ?></div></div><div class="trust-icon"><?= mz_icon('users', 18) ?></div></div>
  <div class="kpi-card"><div><div class="kpi-label">Active Tea Products</div><div class="kpi-val"><?= $totalProducts ?></div></div><div class="trust-icon"><?= mz_icon('leaf', 18) ?></div></div>
  <div class="kpi-card"><div><div class="kpi-label">Inventory Value</div><div class="kpi-val"><?= inr_clean($inventoryVal) ?></div></div><div class="trust-icon"><?= mz_icon('clipboard', 18) ?></div></div>
  <div class="kpi-card"><div><div class="kpi-label">GST Collected</div><div class="kpi-val"><?= inr_clean($gstCollected) ?></div></div><div class="trust-icon"><?= mz_icon('receipt', 18) ?></div></div>
</div>

<!-- Main Analytics Row -->
<div style="display:grid; grid-template-columns:1.5fr 0.75fr; gap:20px; margin-bottom:20px;">
  <div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
      <h3 style="margin:0; font-size:20px;">Sales Revenue Overview</h3>
      <div style="display:flex; gap:6px;">
        <button type="button" class="btn btn-sm btn-primary" onclick="switchSalesMetric('rev', this)">Revenue</button>
        <button type="button" class="btn btn-sm btn-outline" onclick="switchSalesMetric('cnt', this)">Orders</button>
      </div>
    </div>
    <div style="height:230px;"><canvas id="salesChart"></canvas></div>
  </div>
  <div class="card">
    <h3 style="margin:0 0 12px; font-size:20px;">Order Performance</h3>
    <div style="height:230px;"><canvas id="orderDonut"></canvas></div>
  </div>
</div>

<div style="display:grid; grid-template-columns:1.25fr 0.75fr; gap:20px; margin-bottom:20px;">
  <div class="card table-wrap">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
      <h3 style="margin:0; font-size:19px;">Recent Orders</h3>
      <a href="<?= BASE_URL ?>/admin/orders.php" class="btn btn-outline btn-sm">View All →</a>
    </div>
    <table class="mz-table">
      <thead><tr><th>Order ID</th><th>Customer</th><th>Amount</th><th>Salesman</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($recentOrders as $o): ?>
          <tr>
            <td><a href="<?= BASE_URL ?>/admin/orders.php?view=<?= (int)$o['id'] ?>" style="font-weight:700; color:var(--mz-green);">#<?= e($o['order_number']) ?></a></td>
            <td><?= e($o['customer_name']) ?></td>
            <td class="tabular-nums"><strong><?= inr((float)$o['total_amount']) ?></strong></td>
            <td><?= e($o['salesman_name'] ?: 'Direct') ?></td>
            <td><span class="badge <?= status_badge_class($o['order_status']) ?>"><?= e(str_replace('_',' ',$o['order_status'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h3 style="margin:0 0 12px; font-size:19px;">Top Selling Products</h3>
    <?php foreach ($topProducts as $tp): ?>
      <div style="display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid var(--mz-border); font-size:13px;">
        <div><strong><?= e($tp['product_name']) ?></strong><br><span style="font-size:11.5px; color:var(--mz-muted);"><?= (int)$tp['units'] ?> units sold</span></div>
        <strong class="tabular-nums" style="color:var(--mz-green);"><?= inr_clean((float)$tp['rev']) ?></strong>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px;">
  <div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
      <h3 style="margin:0; font-size:18px;">Inventory Alerts</h3>
      <a href="<?= BASE_URL ?>/admin/inventory.php" style="font-size:12px; color:var(--mz-green); font-weight:700;">Manage →</a>
    </div>
    <?php foreach ($lowStock as $ls):
      $st = (int)$ls['stock_qty'];
      $cls = $st <= 0 ? 'badge-red' : ($st <= (int)$ls['low_stock_threshold'] ? 'badge-amber' : 'badge-green');
    ?>
      <div style="display:flex; justify-content:space-between; padding:7px 0; border-bottom:1px solid var(--mz-border); font-size:13px;">
        <div><strong><?= e($ls['product_name']) ?></strong> (<?= e($ls['weight_label']) ?>)</div>
        <span class="badge <?= $cls ?>"><?= $st ?> left</span>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
      <h3 style="margin:0; font-size:18px;">Top Salesmen</h3>
      <a href="<?= BASE_URL ?>/admin/salesmen.php" style="font-size:12px; color:var(--mz-green); font-weight:700;">View All →</a>
    </div>
    <?php foreach ($topSalesmen as $idx => $ts): ?>
      <div style="display:flex; justify-content:space-between; padding:7px 0; border-bottom:1px solid var(--mz-border); font-size:13px;">
        <div><strong>#<?= $idx + 1 ?> <?= e($ts['name']) ?></strong></div>
        <strong class="tabular-nums" style="color:var(--mz-green);"><?= inr_clean((float)$ts['total_sales']) ?></strong>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
      <h3 style="margin:0; font-size:18px;">KYC Approval Queue</h3>
      <a href="<?= BASE_URL ?>/admin/salesmen.php" style="font-size:12px; color:var(--mz-green); font-weight:700;">Review →</a>
    </div>
    <?php if (empty($kycList)): ?>
      <p style="font-size:13px; color:var(--mz-muted);">All salesman KYC applications are reviewed.</p>
    <?php else: ?>
      <?php foreach ($kycList as $k): ?>
        <div style="display:flex; justify-content:space-between; align-items:center; padding:8px 0; border-bottom:1px solid var(--mz-border); font-size:13px;">
          <div><strong><?= e($k['name']) ?></strong><br><span style="font-size:11.5px; color:var(--mz-muted);"><?= e($k['kyc_doc_type']) ?></span></div>
          <a href="<?= BASE_URL ?>/admin/salesmen.php" class="btn btn-primary btn-sm">Verify</a>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
const revData = <?= json_encode($chartRev) ?>;
const cntData = <?= json_encode($chartCnt) ?>;
const salesChart = new Chart(document.getElementById('salesChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($chartLabels) ?>,
    datasets: [{ label: 'Revenue (₹)', data: revData, borderColor: '#103C27', backgroundColor: 'rgba(16,60,39,0.12)', borderWidth: 2.5, fill: true, tension: 0.35, pointBackgroundColor: '#D9A92E' }]
  },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});

function switchSalesMetric(type, btn) {
  btn.parentElement.querySelectorAll('button').forEach(b => { b.classList.remove('btn-primary'); b.classList.add('btn-outline'); });
  btn.classList.remove('btn-outline'); btn.classList.add('btn-primary');
  salesChart.data.datasets[0].data = (type === 'rev') ? revData : cntData;
  salesChart.data.datasets[0].label = (type === 'rev') ? 'Revenue (₹)' : 'Orders';
  salesChart.update();
}

new Chart(document.getElementById('orderDonut'), {
  type: 'doughnut',
  data: {
    labels: ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'],
    datasets: [{
      data: [<?= (int)($statusCounts['pending'] ?? 0) ?>, <?= (int)($statusCounts['processing'] ?? 0) ?>, <?= (int)($statusCounts['shipped'] ?? 0) ?>, <?= (int)($statusCounts['delivered'] ?? 0) ?>, <?= (int)($statusCounts['cancelled'] ?? 0) ?>],
      backgroundColor: ['#D9A92E', '#0369A1', '#7C3AED', '#174B30', '#991B1B']
    }]
  },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
});
</script>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
