<?php
$adminTitle = 'Settings & Audit Logs — MAZOOQ Business';
$adminHeading = 'System Settings, Backup & Audit Logs';
require_once __DIR__ . '/includes/layout_start.php';

if (isset($_GET['backup_db'])) {
    log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'db_backup', 'Downloaded SQL backup');
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="mazooq_backup_' . date('Ymd_His') . '.sql"');
    $tables = db()->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "-- MAZOOQ Tea Database Backup (" . date('Y-m-d H:i:s') . ")\n\n";
    foreach ($tables as $t) {
        $create = db()->query("SHOW CREATE TABLE `$t`")->fetch();
        echo "DROP TABLE IF EXISTS `$t`;\n" . ($create['Create Table'] ?? '') . ";\n\n";
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    verify_csrf();
    $keys = ['store_name','store_phone','store_email','store_address','store_gstin','default_commission_pct','min_withdrawal_amount','free_shipping_above','payment_upi_id','payment_instructions','courier_provider','show_top_salesman_popup','smtp_host','smtp_port','smtp_user','smtp_pass','smtp_from_email'];
    $upd = db()->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    foreach ($keys as $k) {
        $upd->execute([$k, trim((string)($_POST[$k] ?? ''))]);
    }
    if (!empty($_FILES['payment_qr_file']['name']) && $_FILES['payment_qr_file']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['payment_qr_file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','webp'], true)) {
            $fname = 'qr_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['payment_qr_file']['tmp_name'], __DIR__ . '/../assets/uploads/qr/' . $fname);
            $upd->execute(['payment_qr_image', 'assets/uploads/qr/' . $fname]);
        }
    }
    log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'settings_update', 'Updated system & QR payment settings');
    set_flash('success', 'Settings & Payment QR saved successfully!');
    redirect(BASE_URL . '/admin/settings.php');
}
$logs = db()->query("SELECT * FROM audit_logs ORDER BY id DESC LIMIT 25")->fetchAll();
?>

<div style="display:grid; grid-template-columns:1.1fr 0.9fr; gap:20px; align-items:start;">
  <div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
      <h3 style="margin:0; font-size:21px;">Platform Configuration</h3>
      <a href="?backup_db=1" class="btn btn-outline btn-sm"><?= mz_icon('download', 14) ?> Backup DB (.sql)</a>
    </div>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="save_settings" value="1">
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
        <div class="form-group"><label class="form-label">Store Name</label><input type="text" name="store_name" class="form-control" value="<?= e(get_setting('store_name')) ?>"></div>
        <div class="form-group"><label class="form-label">Support Phone</label><input type="text" name="store_phone" class="form-control" value="<?= e(get_setting('store_phone')) ?>"></div>
        <div class="form-group"><label class="form-label">Support Email</label><input type="email" name="store_email" class="form-control" value="<?= e(get_setting('store_email')) ?>"></div>
        <div class="form-group"><label class="form-label">Store GSTIN</label><input type="text" name="store_gstin" class="form-control" value="<?= e(get_setting('store_gstin')) ?>"></div>
        <div class="form-group"><label class="form-label">Free Shipping Above (₹)</label><input type="number" name="free_shipping_above" class="form-control" value="<?= e(get_setting('free_shipping_above')) ?>"></div>
        <div class="form-group"><label class="form-label">Default Comm (%)</label><input type="number" step="0.5" name="default_commission_pct" class="form-control" value="<?= e(get_setting('default_commission_pct')) ?>"></div>
        <div class="form-group"><label class="form-label">Min Withdrawal (₹)</label><input type="number" name="min_withdrawal_amount" class="form-control" value="<?= e(get_setting('min_withdrawal_amount')) ?>"></div>
        <div class="form-group">
          <label class="form-label">Primary Courier</label>
          <select name="courier_provider" class="form-control">
            <option value="Delhivery" <?= get_setting('courier_provider') === 'Delhivery' ? 'selected' : '' ?>>Delhivery</option>
            <option value="India Post" <?= get_setting('courier_provider') === 'India Post' ? 'selected' : '' ?>>India Post</option>
          </select>
        </div>
      </div>

      <hr style="border:none; border-top:1px solid var(--mz-border); margin:16px 0;">
      <h4 style="margin:0 0 12px; color:var(--mz-green);">UPI / Payment QR Configuration (Checkout)</h4>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; align-items:center;">
        <div>
          <div class="form-group"><label class="form-label">Merchant UPI ID</label><input type="text" name="payment_upi_id" class="form-control" value="<?= e(get_setting('payment_upi_id', 'mazooqtea@upi')) ?>" placeholder="e.g. mazooqtea@upi"></div>
          <div class="form-group"><label class="form-label">Upload Payment QR Image (PNG/JPG)</label><input type="file" name="payment_qr_file" accept="image/*" class="form-control"></div>
        </div>
        <div style="text-align:center; background:var(--mz-cream); padding:12px; border-radius:12px; border:1px solid var(--mz-border);">
          <?php if ($qrImg = get_setting('payment_qr_image')): ?>
            <img src="<?= BASE_URL ?>/<?= e($qrImg) ?>" alt="Payment QR" style="max-height:130px; margin:0 auto; border-radius:8px;">
            <div style="font-size:11px; color:var(--mz-muted); margin-top:4px;">Active Checkout QR</div>
          <?php else: ?>
            <div style="padding:26px 10px; font-size:12px; color:var(--mz-muted);">No QR uploaded yet.<br>Upload your UPI QR image.</div>
          <?php endif; ?>
        </div>
      </div>
      <div class="form-group"><label class="form-label">Customer Payment Instructions</label><textarea name="payment_instructions" rows="2" class="form-control"><?= e(get_setting('payment_instructions')) ?></textarea></div>
      <div class="form-group">
        <label class="form-label">Monthly Top Salesman Popup</label>
        <select name="show_top_salesman_popup" class="form-control">
          <option value="1" <?= get_setting('show_top_salesman_popup') === '1' ? 'selected' : '' ?>>Enabled on Homepage</option>
          <option value="0" <?= get_setting('show_top_salesman_popup') === '0' ? 'selected' : '' ?>>Disabled</option>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Warehouse Address</label><input type="text" name="store_address" class="form-control" value="<?= e(get_setting('store_address')) ?>"></div>

      <hr style="border:none; border-top:1px solid var(--mz-border); margin:16px 0;">
      <h4 style="margin:0 0 12px; color:var(--mz-green);">SMTP Email Configuration (For Forgot Password & Order Alerts)</h4>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
        <div class="form-group"><label class="form-label">SMTP Host</label><input type="text" name="smtp_host" class="form-control" value="<?= e(get_setting('smtp_host')) ?>" placeholder="smtp.gmail.com"></div>
        <div class="form-group"><label class="form-label">SMTP Port</label><input type="number" name="smtp_port" class="form-control" value="<?= e(get_setting('smtp_port', '587')) ?>"></div>
        <div class="form-group"><label class="form-label">SMTP Username</label><input type="text" name="smtp_user" class="form-control" value="<?= e(get_setting('smtp_user')) ?>" placeholder="you@gmail.com"></div>
        <div class="form-group"><label class="form-label">SMTP App Password</label><input type="password" name="smtp_pass" class="form-control" value="<?= e(get_setting('smtp_pass')) ?>" placeholder="App password"></div>
      </div>
      <div class="form-group"><label class="form-label">From Email</label><input type="email" name="smtp_from_email" class="form-control" value="<?= e(get_setting('smtp_from_email', get_setting('store_email'))) ?>"></div>
      <button type="submit" class="btn btn-primary btn-sm">Save Settings</button>
    </form>
  </div>

  <div class="card">
    <h3 style="margin:0 0 14px; font-size:20px;">Security & Audit Logs</h3>
    <?php if (empty($logs)): ?>
      <p style="font-size:13px; color:var(--mz-muted);">No audit events recorded yet.</p>
    <?php else: ?>
      <?php foreach ($logs as $lg): ?>
        <div style="padding:8px 0; border-bottom:1px solid var(--mz-border); font-size:12.5px;">
          <div style="display:flex; justify-content:space-between;">
            <strong style="color:var(--mz-green);"><?= e($lg['action']) ?></strong>
            <span style="color:var(--mz-muted);"><?= date('d M, h:i A', strtotime($lg['created_at'])) ?></span>
          </div>
          <div style="color:var(--mz-muted);"><?= e($lg['actor_name']) ?> • <?= e($lg['details']) ?></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
