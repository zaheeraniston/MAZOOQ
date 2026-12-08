<?php
$pwaTitle = 'Commission Wallet — MAZOOQ Partner';
require_once __DIR__ . '/includes/layout_start.php';

$minWithdraw = (float)get_setting('min_withdrawal_amount', '500');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_withdraw'])) {
    verify_csrf();
    $amt = (float)($_POST['amount'] ?? 0);
    if ($salesman['kyc_status'] !== 'approved') {
        set_flash('error', 'KYC must be approved before requesting withdrawals.');
    } elseif ($amt < $minWithdraw) {
        set_flash('error', 'Minimum withdrawal amount is ' . inr($minWithdraw));
    } elseif ($amt > (float)$salesman['wallet_balance']) {
        set_flash('error', 'Insufficient available wallet balance.');
    } else {
        db()->prepare("INSERT INTO withdrawal_requests (salesman_id, amount, bank_name, bank_account_no, bank_ifsc, status) VALUES (?, ?, ?, ?, ?, 'pending')")
            ->execute([$sid, $amt, $salesman['bank_name'] ?: 'Bank Account', $salesman['bank_account_no'] ?: 'N/A', $salesman['bank_ifsc'] ?: 'N/A']);
        add_notification('payout', "New Withdrawal Request", "{$salesman['name']} requested a payout of " . inr($amt), 'admin/payouts.php');
        set_flash('success', 'Withdrawal request for ' . inr($amt) . ' submitted!');
        redirect(BASE_URL . '/partner/wallet.php');
    }
}

$withdrawals = db()->query("SELECT * FROM withdrawal_requests WHERE salesman_id = $sid ORDER BY id DESC")->fetchAll();
$txns = db()->query("SELECT * FROM wallet_transactions WHERE salesman_id = $sid ORDER BY id DESC LIMIT 20")->fetchAll();
?>

<div class="wallet-hero">
  <div>
    <div style="font-size:12px; color:#CFE0D6;">Available Balance</div>
    <div style="font-size:34px; font-weight:800; color:#F5B82E;"><?= inr((float)$salesman['wallet_balance']) ?></div>
  </div>
  <div style="display:flex; gap:20px; font-size:13px;">
    <div><span style="color:#CFE0D6;">Pending</span><br><strong><?= inr((float)$salesman['pending_balance']) ?></strong></div>
    <div><span style="color:#CFE0D6;">Withdrawn</span><br><strong><?= inr((float)$salesman['total_withdrawn']) ?></strong></div>
  </div>
</div>

<div style="display:grid; grid-template-columns:0.9fr 1.1fr; gap:18px; align-items:start;">
  <div class="card">
    <h3 style="margin:0 0 12px; font-size:20px; color:var(--mz-green);">Withdraw Money</h3>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="request_withdraw" value="1">
      <div class="form-group">
        <label class="form-label">Amount (Min <?= inr_clean($minWithdraw) ?>)</label>
        <input type="number" step="1" name="amount" id="withdrawAmt" required class="form-control" placeholder="e.g. 1000">
        <div style="display:flex; gap:8px; margin-top:8px;">
          <?php foreach ([1000, 2000, 5000] as $chip): ?>
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('withdrawAmt').value=<?= $chip ?>">₹<?= number_format($chip) ?></button>
          <?php endforeach; ?>
        </div>
      </div>
      <div style="background:var(--mz-cream); padding:12px; border-radius:10px; font-size:12.5px; margin-bottom:14px;">
        <strong>Bank Account:</strong> <?= e($salesman['bank_name'] ?: 'Not set') ?><br>
        A/C: <?= e($salesman['bank_account_no'] ?: '-') ?> • IFSC: <?= e($salesman['bank_ifsc'] ?: '-') ?>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Request Withdrawal</button>
    </form>
  </div>

  <div style="display:flex; flex-direction:column; gap:16px;">
    <div class="card">
      <h3 style="margin:0 0 12px; font-size:19px; color:var(--mz-green);">Withdrawal Requests</h3>
      <?php if (empty($withdrawals)): ?>
        <p style="font-size:13px; color:var(--mz-muted);">No withdrawal requests yet.</p>
      <?php else: ?>
        <?php foreach ($withdrawals as $w): ?>
          <div style="display:flex; justify-content:space-between; align-items:center; padding:9px 0; border-bottom:1px solid #F0EAE0; font-size:13px;">
            <div>
              <strong><?= inr((float)$w['amount']) ?></strong><br>
              <span style="font-size:11.5px; color:var(--mz-muted);"><?= date('d M Y', strtotime($w['created_at'])) ?><?= $w['transaction_ref'] ? ' • Ref: ' . e($w['transaction_ref']) : '' ?></span>
            </div>
            <span class="badge <?= status_badge_class($w['status']) ?>"><?= e($w['status']) ?></span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="card">
      <h3 style="margin:0 0 12px; font-size:19px; color:var(--mz-green);">Wallet Transaction History</h3>
      <?php if (empty($txns)): ?>
        <p style="font-size:13px; color:var(--mz-muted);">No transactions yet.</p>
      <?php else: ?>
        <?php foreach ($txns as $t): ?>
          <div style="display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid #F0EAE0; font-size:13px;">
            <div><strong><?= e($t['description']) ?></strong><br><span style="font-size:11px; color:var(--mz-muted);"><?= date('d M Y, h:i A', strtotime($t['created_at'])) ?></span></div>
            <div style="text-align:right; font-weight:700; color:<?= $t['type'] === 'credit' ? '#166534' : '#991B1B' ?>;">
              <?= $t['type'] === 'credit' ? '+' : '-' ?><?= inr((float)$t['amount']) ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<style>
@media (max-width: 760px) {
  .pwa-container > div[style*="grid-template-columns:0.9fr 1.1fr"] { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
