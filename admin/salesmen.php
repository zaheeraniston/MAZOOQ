<?php
$adminTitle = 'Salesmen & KYC — MAZOOQ Business';
$adminHeading = 'Salesman Management, KYC & Customer Mapping';
require_once __DIR__ . '/includes/layout_start.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['kyc_action'])) {
        $sid = (int)$_POST['salesman_id'];
        $status = $_POST['kyc_action'] === 'approve' ? 'approved' : 'rejected';
        $pct = (float)($_POST['commission_pct'] ?? 5);
        $remarks = trim((string)($_POST['kyc_remarks'] ?? ''));
        db()->prepare("UPDATE salesmen SET kyc_status = ?, commission_pct = ?, kyc_remarks = ? WHERE id = ?")
            ->execute([$status, $pct, $remarks, $sid]);
        add_partner_notification($sid, 'KYC ' . ucfirst($status), $status === 'approved' ? "Congratulations! Your KYC is approved ($pct% commission). Your Referral Link & QR are now unlocked." : "Your KYC was marked as rejected. Please contact Admin.", 'partner/refer.php', $_SESSION['admin_name'] ?? 'Admin');
        log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'kyc_' . $status, "Salesman #$sid KYC $status, comm=$pct%");
        set_flash('success', "Salesman KYC marked as $status.");
        redirect(BASE_URL . '/admin/salesmen.php');
    }
    if (isset($_POST['toggle_suspend'])) {
        $sid = (int)$_POST['salesman_id'];
        db()->prepare("UPDATE salesmen SET is_active = NOT is_active WHERE id = ?")->execute([$sid]);
        log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'salesman_toggle', "Toggled active status for salesman #$sid");
        set_flash('info', 'Salesman account status updated.');
        redirect(BASE_URL . '/admin/salesmen.php');
    }
    if (isset($_POST['reassign_customer'])) {
        $cid = (int)$_POST['customer_id'];
        $newSid = (int)$_POST['new_salesman_id'];
        $sCode = db()->query("SELECT referral_code FROM salesmen WHERE id = $newSid")->fetchColumn();
        db()->prepare("UPDATE customers SET referred_by_salesman_id = ?, referral_code_used = ? WHERE id = ?")
            ->execute([$newSid ?: null, $sCode ?: null, $cid]);
        set_flash('success', 'Customer reassigned to selected salesman.');
        redirect(BASE_URL . '/admin/salesmen.php');
    }
}

$salesmen = db()->query("SELECT * FROM salesmen ORDER BY (kyc_status='pending') DESC, total_sales DESC")->fetchAll();
$customers = db()->query("SELECT c.*, s.name AS salesman_name FROM customers c LEFT JOIN salesmen s ON s.id = c.referred_by_salesman_id ORDER BY c.id DESC")->fetchAll();
?>

<div class="card table-wrap" style="margin-bottom:22px;">
  <h3 style="margin:0 0 14px; font-size:20px; color:var(--mz-green);">Registered Salesmen & KYC Verification</h3>
  <table class="mz-table">
    <thead><tr><th>Partner ID</th><th>Name & Contact</th><th>Referral Code</th><th>KYC Document</th><th>Status</th><th>Comm %</th><th>Wallet / Sales</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($salesmen as $s): ?>
        <tr>
          <td><strong><?= e($s['salesman_code']) ?></strong></td>
          <td><strong><?= e($s['name']) ?></strong><br><span style="font-size:12px; color:var(--mz-muted);"><?= e($s['phone']) ?> • <?= e($s['email']) ?></span></td>
          <td><code style="background:var(--mz-cream); padding:3px 7px; border-radius:6px; font-weight:700;"><?= e($s['referral_code']) ?></code></td>
          <td style="font-size:12px;">
            <?= e($s['kyc_doc_type'] ?: 'N/A') ?>: <?= e($s['kyc_doc_number'] ?: '-') ?>
            <?php if (!empty($s['kyc_doc_file'])): ?>
              <br><a href="<?= BASE_URL ?>/<?= e($s['kyc_doc_file']) ?>" target="_blank" style="color:var(--mz-green); font-weight:700;">View Uploaded Doc ↗</a>
            <?php endif; ?>
          </td>
          <td>
            <span class="badge <?= status_badge_class($s['kyc_status']) ?>"><?= e($s['kyc_status']) ?></span>
            <?php if (!$s['is_active']): ?><br><span class="badge badge-red" style="margin-top:4px;">Suspended</span><?php endif; ?>
          </td>
          <td><?= (float)$s['commission_pct'] ?>%</td>
          <td style="font-size:12.5px;">Wallet: <strong><?= inr((float)$s['wallet_balance']) ?></strong><br>Sales: <?= inr_clean((float)$s['total_sales']) ?></td>
          <td>
            <form method="post" style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
              <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
              <input type="hidden" name="salesman_id" value="<?= (int)$s['id'] ?>">
              <input type="number" step="0.5" name="commission_pct" value="<?= (float)$s['commission_pct'] ?>" style="width:60px; padding:4px 6px; border:1px solid var(--mz-border); border-radius:6px;" title="Commission %">
              <?php if ($s['kyc_status'] === 'pending'): ?>
                <button type="submit" name="kyc_action" value="approve" class="btn btn-primary btn-sm">Approve KYC</button>
                <button type="submit" name="kyc_action" value="reject" class="btn btn-outline btn-sm" style="color:#991B1B;">Reject</button>
              <?php elseif ($s['kyc_status'] === 'approved'): ?>
                <button type="submit" name="kyc_action" value="approve" class="btn btn-outline btn-sm">Save Comm %</button>
              <?php else: ?>
                <button type="submit" name="kyc_action" value="approve" class="btn btn-primary btn-sm">Re-Approve</button>
              <?php endif; ?>
              <button type="submit" name="toggle_suspend" value="1" class="btn btn-outline btn-sm" style="<?= $s['is_active'] ? 'color:#991B1B;' : 'color:#174B30;' ?>"><?= $s['is_active'] ? 'Suspend' : 'Activate' ?></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="card table-wrap">
  <h3 style="margin:0 0 14px; font-size:20px; color:var(--mz-green);">Customer-to-Salesman Mapping & Reassignment</h3>
  <table class="mz-table">
    <thead><tr><th>Customer</th><th>Phone</th><th>Currently Assigned Salesman</th><th>Reassign Salesman</th></tr></thead>
    <tbody>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td><strong><?= e($c['name']) ?></strong></td>
          <td><?= e($c['phone']) ?></td>
          <td><?= e($c['salesman_name'] ?: 'Unassigned') ?> <?= $c['referral_code_used'] ? '(' . e($c['referral_code_used']) . ')' : '' ?></td>
          <td>
            <form method="post" style="display:flex; gap:8px; align-items:center;">
              <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
              <input type="hidden" name="reassign_customer" value="1">
              <input type="hidden" name="customer_id" value="<?= (int)$c['id'] ?>">
              <select name="new_salesman_id" class="form-control" style="max-width:240px; padding:6px 10px;">
                <option value="0">-- Unassigned --</option>
                <?php foreach ($salesmen as $s): if ($s['kyc_status'] !== 'approved') continue; ?>
                  <option value="<?= (int)$s['id'] ?>" <?= (int)$c['referred_by_salesman_id'] === (int)$s['id'] ? 'selected' : '' ?>>
                    <?= e($s['name']) ?> (<?= e($s['referral_code']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
              <button type="submit" class="btn btn-outline btn-sm">Reassign</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
