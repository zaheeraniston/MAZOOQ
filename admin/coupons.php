<?php
$adminTitle = 'Coupons & Offers — MAZOOQ Business';
$adminHeading = 'Promotional Coupons & Discounts';
require_once __DIR__ . '/includes/layout_start.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['create_coupon'])) {
        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        $type = $_POST['discount_type'] === 'fixed' ? 'fixed' : 'percent';
        $val = (float)($_POST['discount_value'] ?? 10);
        $min = (float)($_POST['min_order_amount'] ?? 0);
        $max = (float)($_POST['max_discount'] ?? 500);
        $limit = max(1, (int)($_POST['usage_limit'] ?? 100));
        $end = $_POST['end_date'] ?: null;
        if ($code !== '') {
            db()->prepare("INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_discount, usage_limit, end_date, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)")
                ->execute([$code, $type, $val, $min, $max, $limit, $end]);
            log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'coupon_create', "Created coupon $code");
            set_flash('success', "Coupon $code created!");
        }
        redirect(BASE_URL . '/admin/coupons.php');
    }
    if (isset($_POST['toggle_coupon'])) {
        db()->prepare("UPDATE coupons SET is_active = NOT is_active WHERE id = ?")->execute([(int)$_POST['id']]);
        redirect(BASE_URL . '/admin/coupons.php');
    }
}
$coupons = db()->query("SELECT * FROM coupons ORDER BY id DESC")->fetchAll();
?>

<div style="display:grid; grid-template-columns:1.3fr 0.7fr; gap:20px; align-items:start;">
  <div class="card table-wrap">
    <h3 style="margin:0 0 14px; font-size:20px;">Active & Past Coupons</h3>
    <table class="mz-table">
      <thead><tr><th>Code</th><th>Discount</th><th>Min Order</th><th>Usage</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($coupons as $c): ?>
          <tr>
            <td><code style="font-weight:700; color:var(--mz-green);"><?= e($c['code']) ?></code></td>
            <td><?= $c['discount_type']==='percent' ? (float)$c['discount_value'].'%' : inr((float)$c['discount_value']) ?> (Max <?= inr_clean((float)$c['max_discount']) ?>)</td>
            <td><?= inr_clean((float)$c['min_order_amount']) ?></td>
            <td><?= (int)$c['used_count'] ?> / <?= (int)$c['usage_limit'] ?></td>
            <td><span class="badge <?= $c['is_active'] ? 'badge-green' : 'badge-gray' ?>"><?= $c['is_active'] ? 'Active' : 'Paused' ?></span></td>
            <td>
              <form method="post"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"><input type="hidden" name="toggle_coupon" value="1"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button type="submit" class="btn btn-outline btn-sm"><?= $c['is_active'] ? 'Pause' : 'Activate' ?></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h3 style="margin:0 0 14px; font-size:20px;">Create Coupon</h3>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="create_coupon" value="1">
      <div class="form-group"><label class="form-label">Coupon Code *</label><input type="text" name="code" required class="form-control" placeholder="e.g. CHAI15"></div>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
        <div class="form-group"><label class="form-label">Type</label><select name="discount_type" class="form-control"><option value="percent">Percentage (%)</option><option value="fixed">Fixed Amount (₹)</option></select></div>
        <div class="form-group"><label class="form-label">Value</label><input type="number" step="0.5" name="discount_value" required class="form-control" value="10"></div>
      </div>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
        <div class="form-group"><label class="form-label">Min Order (₹)</label><input type="number" name="min_order_amount" class="form-control" value="399"></div>
        <div class="form-group"><label class="form-label">Max Discount (₹)</label><input type="number" name="max_discount" class="form-control" value="250"></div>
      </div>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
        <div class="form-group"><label class="form-label">Usage Limit</label><input type="number" name="usage_limit" class="form-control" value="200"></div>
        <div class="form-group"><label class="form-label">Expiry Date</label><input type="date" name="end_date" class="form-control"></div>
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-sm">Create Coupon</button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
