<?php
$pwaTitle = 'Profile — MAZOOQ Partner';
require_once __DIR__ . '/includes/layout_start.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['update_bank'])) {
        db()->prepare("UPDATE salesmen SET bank_name = ?, bank_account_no = ?, bank_ifsc = ?, address = ? WHERE id = ?")
            ->execute([trim((string)$_POST['bank_name']), trim((string)$_POST['bank_account_no']), strtoupper(trim((string)$_POST['bank_ifsc'])), trim((string)$_POST['address']), $sid]);
        set_flash('success', 'Bank & address details updated.');
        redirect(BASE_URL . '/partner/profile.php');
    }
    if (isset($_POST['change_password'])) {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        if (!password_verify($cur, $salesman['password_hash'])) {
            set_flash('error', 'Current password is incorrect.');
        } elseif (strlen($new) < 6) {
            set_flash('error', 'New password must be at least 6 characters.');
        } else {
            db()->prepare("UPDATE salesmen SET password_hash = ? WHERE id = ?")->execute([password_hash($new, PASSWORD_DEFAULT), $sid]);
            set_flash('success', 'Password updated successfully.');
        }
        redirect(BASE_URL . '/partner/profile.php');
    }
}
?>

<div class="card" style="margin-bottom:18px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
  <div>
    <h2 style="margin:0; font-size:26px;"><?= e($salesman['name']) ?></h2>
    <p style="margin:4px 0 0; font-size:13px; color:var(--mz-muted);">
      Partner ID: <strong><?= e($salesman['salesman_code']) ?></strong> • Referral Code: <strong><?= e($salesman['referral_code']) ?></strong>
    </p>
  </div>
  <div style="display:flex; gap:8px;">
    <a href="<?= BASE_URL ?>/partner/ranking.php" class="btn btn-gold btn-sm"><?= mz_icon('award', 14) ?> Leaderboard</a>
    <a href="<?= BASE_URL ?>/partner/login.php?logout=1" class="btn btn-outline btn-sm" style="color:#991B1B;">Logout</a>
  </div>
</div>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:18px; align-items:start;">
  <div class="card">
    <h3 style="margin:0 0 14px; font-size:20px;">Bank & Address Details</h3>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="update_bank" value="1">
      <div class="form-group"><label class="form-label">Address</label><input type="text" name="address" class="form-control" value="<?= e($salesman['address'] ?? '') ?>" placeholder="City, District, State"></div>
      <div class="form-group"><label class="form-label">Bank Name</label><input type="text" name="bank_name" required class="form-control" value="<?= e($salesman['bank_name']) ?>"></div>
      <div class="form-group"><label class="form-label">Account Number</label><input type="text" name="bank_account_no" required class="form-control" value="<?= e($salesman['bank_account_no']) ?>"></div>
      <div class="form-group"><label class="form-label">IFSC Code</label><input type="text" name="bank_ifsc" required class="form-control" value="<?= e($salesman['bank_ifsc']) ?>"></div>
      <button type="submit" class="btn btn-primary btn-sm">Save Bank Details</button>
    </form>
  </div>

  <div class="card">
    <h3 style="margin:0 0 14px; font-size:20px;">KYC & Password Security</h3>
    <div style="background:var(--mz-cream); padding:12px; border-radius:10px; font-size:13px; margin-bottom:16px;">
      <strong>KYC Status:</strong> <span class="badge <?= status_badge_class($salesman['kyc_status']) ?>"><?= e($salesman['kyc_status']) ?></span><br>
      Document: <?= e($salesman['kyc_doc_type'] ?: 'N/A') ?> (<?= e($salesman['kyc_doc_number'] ?: '-') ?>)
    </div>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="change_password" value="1">
      <div class="form-group"><label class="form-label">Current Password</label><input type="password" name="current_password" required class="form-control"></div>
      <div class="form-group"><label class="form-label">New Password</label><input type="password" name="new_password" required class="form-control"></div>
      <button type="submit" class="btn btn-outline btn-sm">Update Password</button>
    </form>
  </div>
</div>

<?php $bioCount = (int)db()->query("SELECT COUNT(*) FROM partner_biometrics WHERE salesman_id = $sid")->fetchColumn(); ?>
<div class="card" style="margin-top:18px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:14px;">
  <div style="display:flex; align-items:center; gap:12px;">
    <div class="trust-icon"><?= mz_icon('shield', 20) ?></div>
    <div>
      <strong style="font-size:16px; color:var(--mz-green);">Biometric Login (Fingerprint / Face ID)</strong>
      <div style="font-size:12.5px; color:var(--mz-muted);">
        <?= $bioCount > 0 ? 'Biometric is enabled on your Partner ID for 1-tap sign in.' : 'Enable Fingerprint or Face ID on this device for instant 1-tap login.' ?>
      </div>
    </div>
  </div>
  <div style="display:flex; gap:8px;">
    <button type="button" class="btn btn-primary btn-sm" onclick="registerPartnerBiometric(<?= json_encode(BASE_URL) ?>, <?= json_encode($salesman['name']) ?>)">
      <?= $bioCount > 0 ? 'Re-Register This Device' : 'Enable Biometric Login' ?>
    </button>
    <?php if ($bioCount > 0): ?>
      <button type="button" class="btn btn-outline btn-sm" style="color:#991B1B;" onclick="disablePartnerBiometric(<?= json_encode(BASE_URL) ?>)">Remove</button>
    <?php endif; ?>
  </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/biometric.js"></script>
<style>@media(max-width:760px){ .pwa-container > div[style*="grid-template-columns:1fr 1fr"] { grid-template-columns:1fr !important; } }</style>
<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
