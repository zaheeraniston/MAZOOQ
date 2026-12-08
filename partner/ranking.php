<?php
$pwaTitle = 'Monthly Rankings — MAZOOQ Partner';
require_once __DIR__ . '/includes/layout_start.php';

$leaders = db()->query("SELECT id, salesman_code, name, total_sales, referral_code FROM salesmen WHERE kyc_status='approved' AND is_active=1 ORDER BY total_sales DESC LIMIT 15")->fetchAll();
?>

<div class="card" style="margin-bottom:18px;">
  <div class="section-eyebrow">Monthly Performance Leaderboard</div>
  <h2 style="margin:4px 0 14px; font-size:28px; color:var(--mz-green);">Top <span class="serif-italic">MAZOOQ Partners</span></h2>

  <?php foreach ($leaders as $idx => $l):
    $isMe = ((int)$l['id'] === $sid);
    $rankBg = $idx === 0 ? '#F5B82E' : ($idx === 1 ? '#CBD5E1' : ($idx === 2 ? '#D97706' : '#E5DEC9'));
    $rankColor = $idx === 2 ? '#fff' : '#0E3A24';
  ?>
    <div style="display:flex; justify-content:space-between; align-items:center; padding:12px 14px; border-radius:12px; margin-bottom:8px; background:<?= $isMe ? 'var(--mz-green-soft)' : 'var(--mz-cream)' ?>; border:1px solid <?= $isMe ? 'var(--mz-green)' : 'var(--mz-border)' ?>;">
      <div style="display:flex; align-items:center; gap:12px;">
        <span style="width:32px; height:32px; border-radius:50%; background:<?= $rankBg ?>; color:<?= $rankColor ?>; display:grid; place-items:center; font-size:13px; font-weight:800;">#<?= $idx + 1 ?></span>
        <div>
          <strong style="color:var(--mz-green);"><?= e($l['name']) ?> <?= $isMe ? '(You)' : '' ?></strong><br>
          <span style="font-size:12px; color:var(--mz-muted);"><?= e($l['salesman_code']) ?></span>
        </div>
      </div>
      <strong style="font-size:16px; color:var(--mz-green);"><?= inr_clean((float)$l['total_sales']) ?></strong>
    </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <h3 style="margin:0 0 12px; font-size:20px; color:var(--mz-green);">My Partner Profile & Bank Details</h3>
  <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; font-size:13.5px;">
    <div><strong>Name:</strong> <?= e($salesman['name']) ?></div>
    <div><strong>Partner ID:</strong> <?= e($salesman['salesman_code']) ?></div>
    <div><strong>Mobile:</strong> <?= e($salesman['phone']) ?></div>
    <div><strong>Referral Code:</strong> <?= e($salesman['referral_code']) ?></div>
    <div><strong>KYC Status:</strong> <span class="badge <?= status_badge_class($salesman['kyc_status']) ?>"><?= e($salesman['kyc_status']) ?></span></div>
    <div><strong>Bank:</strong> <?= e($salesman['bank_name']) ?> (<?= e($salesman['bank_account_no']) ?>)</div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
