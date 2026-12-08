<?php
$adminTitle = 'Commissions & Payouts — MAZOOQ Business';
$adminHeading = 'Commissions, Wallets & Withdrawal Payouts';
require_once __DIR__ . '/includes/layout_start.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_payout'])) {
    verify_csrf();
    $wid = (int)$_POST['withdrawal_id'];
    $action = $_POST['process_payout'];
    $utr = trim((string)($_POST['transaction_ref'] ?? ''));
    $note = trim((string)($_POST['admin_note'] ?? ''));

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $wStmt = $pdo->prepare("SELECT * FROM withdrawal_requests WHERE id = ? FOR UPDATE");
        $wStmt->execute([$wid]);
        $w = $wStmt->fetch();
        if ($w && $w['status'] === 'pending') {
            $sid = (int)$w['salesman_id'];
            $amt = (float)$w['amount'];
            if ($action === 'pay') {
                $sBal = (float)$pdo->query("SELECT wallet_balance FROM salesmen WHERE id = $sid FOR UPDATE")->fetchColumn();
                if ($sBal < $amt) {
                    throw new RuntimeException('Insufficient salesman wallet balance.');
                }
                $pdo->prepare("UPDATE salesmen SET wallet_balance = wallet_balance - ?, total_withdrawn = total_withdrawn + ? WHERE id = ?")
                    ->execute([$amt, $amt, $sid]);
                $newBal = $sBal - $amt;
                $pdo->prepare("INSERT INTO wallet_transactions (salesman_id, type, amount, balance_after, reference_type, reference_id, description) VALUES (?, 'withdrawal', ?, ?, 'withdrawal', ?, ?)")
                    ->execute([$sid, $amt, $newBal, $wid, 'Payout Ref: ' . ($utr ?: 'Manual Bank Transfer')]);
                $pdo->prepare("UPDATE withdrawal_requests SET status = 'paid', transaction_ref = ?, admin_note = ?, processed_at = NOW() WHERE id = ?")
                    ->execute([$utr ?: 'UTR-' . time(), $note ?: 'Paid via Bank Transfer', $wid]);
                add_partner_notification($sid, 'Payout Credited: ' . inr($amt), 'Your withdrawal of ' . inr($amt) . ' has been paid (Ref: ' . ($utr ?: 'Bank Transfer') . ').', 'partner/wallet.php', $_SESSION['admin_name'] ?? 'Admin');
                set_flash('success', 'Withdrawal marked as PAID and wallet debited.');
            } elseif ($action === 'reject') {
                $pdo->prepare("UPDATE withdrawal_requests SET status = 'rejected', admin_note = ?, processed_at = NOW() WHERE id = ?")
                    ->execute([$note ?: 'Rejected by Admin', $wid]);
                set_flash('info', 'Withdrawal request rejected.');
            }
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('error', $ex->getMessage());
    }
    redirect(BASE_URL . '/admin/payouts.php');
}

$withdrawals = db()->query("SELECT w.*, s.name AS salesman_name, s.salesman_code FROM withdrawal_requests w JOIN salesmen s ON s.id = w.salesman_id ORDER BY (w.status='pending') DESC, w.id DESC")->fetchAll();
$commissions = db()->query("SELECT c.*, s.name AS salesman_name FROM commissions c JOIN salesmen s ON s.id = c.salesman_id ORDER BY c.id DESC LIMIT 30")->fetchAll();
?>

<div class="card table-wrap" style="margin-bottom:22px;">
  <h3 style="margin:0 0 14px; font-size:20px; color:var(--mz-green);">Withdrawal Requests Queue</h3>
  <table class="mz-table">
    <thead><tr><th>Date</th><th>Salesman</th><th>Amount</th><th>Bank Details</th><th>Status</th><th>Process Payout</th></tr></thead>
    <tbody>
      <?php foreach ($withdrawals as $w): ?>
        <tr>
          <td><?= date('d M Y', strtotime($w['created_at'])) ?></td>
          <td><strong><?= e($w['salesman_name']) ?></strong><br><span style="font-size:11.5px; color:var(--mz-muted);"><?= e($w['salesman_code']) ?></span></td>
          <td><strong style="font-size:15px; color:var(--mz-green);"><?= inr((float)$w['amount']) ?></strong></td>
          <td style="font-size:12.5px;"><?= e($w['bank_name']) ?><br>A/C: <?= e($w['bank_account_no']) ?> • IFSC: <?= e($w['bank_ifsc']) ?></td>
          <td>
            <span class="badge <?= status_badge_class($w['status']) ?>"><?= e($w['status']) ?></span>
            <?php if ($w['transaction_ref']): ?><div style="font-size:11px; color:var(--mz-muted); margin-top:3px;">Ref: <?= e($w['transaction_ref']) ?></div><?php endif; ?>
          </td>
          <td>
            <?php if ($w['status'] === 'pending'): ?>
              <form method="post" style="display:flex; gap:6px; flex-wrap:wrap;">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="withdrawal_id" value="<?= (int)$w['id'] ?>">
                <input type="text" name="transaction_ref" placeholder="UTR / Txn Ref" style="width:125px; padding:5px 8px; border:1px solid var(--mz-border); border-radius:7px; font-size:12px;">
                <button type="submit" name="process_payout" value="pay" class="btn btn-primary btn-sm">Mark Paid</button>
                <button type="submit" name="process_payout" value="reject" class="btn btn-outline btn-sm" style="color:#991B1B;">Reject</button>
              </form>
            <?php else: ?>
              <span style="font-size:12px; color:var(--mz-muted);"><?= e($w['admin_note'] ?: 'Processed') ?></span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="card table-wrap">
  <h3 style="margin:0 0 14px; font-size:20px; color:var(--mz-green);">Order Commission Ledger</h3>
  <table class="mz-table">
    <thead><tr><th>Order #</th><th>Salesman</th><th>Order Value</th><th>Comm %</th><th>Commission</th><th>Status</th><th>Note</th></tr></thead>
    <tbody>
      <?php foreach ($commissions as $c): ?>
        <tr>
          <td><strong>#<?= e($c['order_number']) ?></strong></td>
          <td><?= e($c['salesman_name']) ?></td>
          <td><?= inr((float)$c['order_amount']) ?></td>
          <td><?= (float)$c['commission_pct'] ?>%</td>
          <td><strong><?= inr((float)$c['commission_amount']) ?></strong></td>
          <td><span class="badge <?= status_badge_class($c['status']) ?>"><?= e($c['status']) ?></span></td>
          <td style="font-size:12px; color:var(--mz-muted);"><?= e($c['note']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
