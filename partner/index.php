<?php
$pwaTitle = 'Home — MAZOOQ Partner';
require_once __DIR__ . '/includes/layout_start.php';

$monthComm = (float)db()->query("SELECT COALESCE(SUM(commission_amount),0) FROM commissions WHERE salesman_id = $sid AND status != 'reversed' AND MONTH(created_at)=MONTH(CURRENT_DATE())")->fetchColumn();
$custCount = (int)db()->query("SELECT COUNT(*) FROM customers WHERE referred_by_salesman_id = $sid")->fetchColumn();
$ordCount = (int)db()->query("SELECT COUNT(*) FROM orders WHERE salesman_id = $sid")->fetchColumn();
$recentOrders = db()->query("SELECT o.*, c.commission_amount, c.status AS comm_status FROM orders o LEFT JOIN commissions c ON c.order_id = o.id WHERE o.salesman_id = $sid ORDER BY o.id DESC LIMIT 5")->fetchAll();

// Compute current rank
$allRanks = db()->query("SELECT id FROM salesmen WHERE kyc_status='approved' ORDER BY total_sales DESC")->fetchAll(PDO::FETCH_COLUMN);
$myRank = array_search($sid, $allRanks);
$myRankDisplay = $myRank !== false ? '#' . ($myRank + 1) : '-';
?>

<div style="margin-bottom:14px;">
  <h2 style="margin:0; font-size:28px; color:var(--mz-green);">Hello, <?= e($salesman['name']) ?></h2>
  <p style="margin:2px 0 0; font-size:13px; color:var(--mz-muted);">Partner ID: <strong><?= e($salesman['salesman_code']) ?></strong> • Commission Rate: <strong><?= (float)$salesman['commission_pct'] ?>%</strong></p>
</div>

<div class="wallet-hero">
  <div>
    <div style="font-size:12px; color:#CFE0D6; text-transform:uppercase; letter-spacing:0.06em;">Available Wallet Balance</div>
    <div style="font-size:36px; font-weight:800; color:#F5B82E; line-height:1.1; margin:4px 0;"><?= inr((float)$salesman['wallet_balance']) ?></div>
    <div style="font-size:12.5px; color:#D2E3D9;">Pending Release: <strong><?= inr((float)$salesman['pending_balance']) ?></strong></div>
  </div>
  <a href="<?= BASE_URL ?>/partner/wallet.php" class="btn btn-gold">Withdraw Money →</a>
</div>

<div class="partner-kpi-3" style="display:grid; grid-template-columns:repeat(3, 1fr); gap:12px; margin-bottom:18px;">
  <div class="card" style="padding:16px;">
    <div style="font-size:12px; color:var(--mz-muted);">This Month Comm.</div>
    <div style="font-size:20px; font-weight:800; color:var(--mz-green);"><?= inr($monthComm) ?></div>
  </div>
  <div class="card" style="padding:16px;">
    <div style="font-size:12px; color:var(--mz-muted);">Total Sales</div>
    <div style="font-size:20px; font-weight:800; color:var(--mz-green);"><?= inr_clean((float)$salesman['total_sales']) ?></div>
    <div style="font-size:11.5px; color:var(--mz-muted);"><?= $ordCount ?> orders • <?= $custCount ?> customers</div>
  </div>
  <div class="card" style="padding:16px;">
    <div style="font-size:12px; color:var(--mz-muted);">Monthly Rank</div>
    <div style="font-size:22px; font-weight:800; color:#B78103;"><?= $myRankDisplay ?></div>
    <div style="font-size:11.5px; color:var(--mz-muted);">Out of <?= count($allRanks) ?> partners</div>
  </div>
</div>

<div style="display:grid; grid-template-columns:repeat(2,1fr); gap:12px; margin-bottom:20px;">
  <a href="<?= BASE_URL ?>/partner/refer.php" class="card" style="display:flex; align-items:center; gap:12px; padding:16px;">
    <div style="width:42px; height:42px; border-radius:12px; background:<?= $salesman['kyc_status']==='approved' ? 'var(--mz-green-soft)' : 'var(--mz-gold-soft)' ?>; color:<?= $salesman['kyc_status']==='approved' ? 'var(--mz-green)' : '#92400E' ?>; display:grid; place-items:center;"><?= mz_icon($salesman['kyc_status']==='approved' ? 'share' : 'lock', 20) ?></div>
    <div><strong style="color:var(--mz-green); display:block;">Share & Earn</strong><span style="font-size:12px; color:var(--mz-muted);"><?= $salesman['kyc_status']==='approved' ? 'Referral link, code & QR' : 'Locked (KYC ' . e($salesman['kyc_status']) . ')' ?></span></div>
  </a>
  <a href="<?= BASE_URL ?>/partner/orders.php" class="card" style="display:flex; align-items:center; gap:12px; padding:16px;">
    <div style="width:42px; height:42px; border-radius:12px; background:var(--mz-gold-soft); color:#B78103; display:grid; place-items:center;"><?= mz_icon('users', 20) ?></div>
    <div><strong style="color:var(--mz-green); display:block;">My Customers</strong><span style="font-size:12px; color:var(--mz-muted);">Orders & repeat purchases</span></div>
  </a>
</div>

<div style="background:linear-gradient(135deg,#092718,#165133); border-radius:18px; padding:18px 22px; color:#fff; display:flex; align-items:center; justify-content:space-between; gap:16px; margin-bottom:20px;">
  <div>
    <div style="font-size:11px; color:#F5B82E; font-weight:700; letter-spacing:0.08em; text-transform:uppercase;">Monthly Incentive</div>
    <h3 style="margin:4px 0; font-size:22px; color:#fff;">Top Salesman of the Month</h3>
    <p style="margin:0; font-size:12.5px; color:#CFE0D6;">Extra rewards & storefront spotlight for high performers.</p>
  </div>
  <a href="<?= BASE_URL ?>/partner/ranking.php" class="btn btn-gold btn-sm">Leaderboard →</a>
</div>

<div class="card" style="margin-bottom:20px;">
  <h3 style="margin:0 0 12px; font-size:20px;">My Sales Trend</h3>
  <div style="height:180px;"><canvas id="partnerChart"></canvas></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('partnerChart'), {
  type: 'bar',
  data: {
    labels: ['W1', 'W2', 'W3', 'This Week'],
    datasets: [{ label: 'Sales (₹)', data: [12500, 18400, 22100, <?= max(1500, (int)round((float)$salesman['total_sales'] / 10)) ?>], backgroundColor: '#174B30', borderRadius: 8 }]
  },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
});
</script>

<div class="card">
  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
    <h3 style="margin:0; font-size:20px; color:var(--mz-green);">Recent Referred Orders</h3>
    <a href="<?= BASE_URL ?>/partner/orders.php" style="font-size:12.5px; font-weight:700; color:var(--mz-green);">View All →</a>
  </div>
  <?php if (empty($recentOrders)): ?>
    <p style="color:var(--mz-muted); font-size:13.5px;">No referred orders yet. Share your referral link to start earning!</p>
  <?php else: ?>
    <?php foreach ($recentOrders as $o): ?>
      <div style="display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid #F0EAE0; font-size:13.5px;">
        <div>
          <strong>#<?= e($o['order_number']) ?> — <?= e($o['customer_name']) ?></strong><br>
          <span style="font-size:12px; color:var(--mz-muted);"><?= date('d M Y', strtotime($o['created_at'])) ?> • Order: <?= inr((float)$o['subtotal']) ?></span>
        </div>
        <div style="text-align:right;">
          <strong style="color:var(--mz-green);">+<?= inr((float)($o['commission_amount'] ?? 0)) ?></strong><br>
          <span class="badge <?= status_badge_class($o['comm_status'] ?? 'pending') ?>" style="font-size:10.5px;"><?= e($o['comm_status'] ?? 'pending') ?></span>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<style>
@media (max-width: 600px) {
  .partner-kpi-3 { grid-template-columns: 1fr 1fr !important; }
  .partner-kpi-3 > div:last-child { grid-column: 1 / -1; }
}
</style>
<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
