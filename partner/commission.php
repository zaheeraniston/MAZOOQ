<?php
$pwaTitle = 'Commission — MAZOOQ Partner';
require_once __DIR__ . '/includes/layout_start.php';

$totals = db()->query("SELECT
    COALESCE(SUM(CASE WHEN status!='reversed' THEN commission_amount ELSE 0 END),0) AS total_comm,
    COALESCE(SUM(CASE WHEN status='approved' THEN commission_amount ELSE 0 END),0) AS approved_comm,
    COALESCE(SUM(CASE WHEN status='pending' THEN commission_amount ELSE 0 END),0) AS pending_comm,
    COALESCE(SUM(CASE WHEN status='reversed' THEN commission_amount ELSE 0 END),0) AS reversed_comm
    FROM commissions WHERE salesman_id = $sid")->fetch();

$history = db()->query("SELECT * FROM commissions WHERE salesman_id = $sid ORDER BY id DESC LIMIT 40")->fetchAll();
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
  <div>
    <h2 style="margin:0; font-size:26px;">My Commissions</h2>
    <span style="font-size:12.5px; color:var(--mz-muted);">Your current rate: <strong><?= (float)$salesman['commission_pct'] ?>%</strong> per eligible order</span>
  </div>
  <a href="<?= BASE_URL ?>/partner/refer.php" class="btn btn-gold btn-sm"><?= mz_icon('share', 14) ?> Refer & Earn</a>
</div>

<div style="display:grid; grid-template-columns:repeat(2,1fr); gap:12px; margin-bottom:18px;">
  <div class="card" style="padding:16px;"><div style="font-size:12px; color:var(--mz-muted);">Approved Earned</div><div class="tabular-nums" style="font-size:22px; font-weight:700; color:var(--mz-green);"><?= inr((float)$totals['approved_comm']) ?></div></div>
  <div class="card" style="padding:16px;"><div style="font-size:12px; color:var(--mz-muted);">Pending Delivery</div><div class="tabular-nums" style="font-size:22px; font-weight:700; color:#92400E;"><?= inr((float)$totals['pending_comm']) ?></div></div>
  <div class="card" style="padding:16px;"><div style="font-size:12px; color:var(--mz-muted);">Total Generated</div><div class="tabular-nums" style="font-size:20px; font-weight:700; color:var(--mz-text);"><?= inr((float)$totals['total_comm']) ?></div></div>
  <div class="card" style="padding:16px;"><div style="font-size:12px; color:var(--mz-muted);">Reversed (Cancelled)</div><div class="tabular-nums" style="font-size:20px; font-weight:700; color:#991B1B;"><?= inr((float)$totals['reversed_comm']) ?></div></div>
</div>

<div class="card table-wrap">
  <h3 style="margin:0 0 12px; font-size:20px;">Commission History</h3>
  <?php if (empty($history)): ?>
    <p style="color:var(--mz-muted); font-size:13.5px;">No commissions recorded yet. Share your referral link to start earning.</p>
  <?php else: ?>
    <table class="mz-table">
      <thead><tr><th>Order #</th><th>Order Value</th><th>Rate</th><th>Commission</th><th>Status</th><th>Date</th></tr></thead>
      <tbody>
        <?php foreach ($history as $h): ?>
          <tr>
            <td><strong>#<?= e($h['order_number']) ?></strong></td>
            <td class="tabular-nums"><?= inr((float)$h['order_amount']) ?></td>
            <td><?= (float)$h['commission_pct'] ?>%</td>
            <td class="tabular-nums"><strong><?= inr((float)$h['commission_amount']) ?></strong></td>
            <td><span class="badge <?= status_badge_class($h['status']) ?>"><?= e($h['status']) ?></span></td>
            <td style="font-size:12px; color:var(--mz-muted);"><?= date('d M Y', strtotime($h['created_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
