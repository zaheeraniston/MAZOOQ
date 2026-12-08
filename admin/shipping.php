<?php
$adminTitle = 'Shipping & Delivery — MAZOOQ Business';
$adminHeading = 'State-Wise Shipping Rates & Courier Config';
require_once __DIR__ . '/includes/layout_start.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_rate'])) {
    verify_csrf();
    $id = (int)$_POST['id'];
    $base = (float)$_POST['base_rate'];
    $perKg = (float)$_POST['per_kg_rate'];
    $days = trim((string)$_POST['est_days']);
    db()->prepare("UPDATE shipping_rates SET base_rate=?, per_kg_rate=?, est_days=? WHERE id=?")->execute([$base, $perKg, $days, $id]);
    set_flash('success', 'Shipping rate updated.');
    redirect(BASE_URL . '/admin/shipping.php');
}
$rates = db()->query("SELECT * FROM shipping_rates ORDER BY (state_name='Other States'), state_name ASC")->fetchAll();
?>

<div class="card table-wrap">
  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
    <h3 style="margin:0; font-size:20px;">State-Wise & Weight-Based Shipping Rates</h3>
    <span class="badge badge-green">Active Courier: <?= e(get_setting('courier_provider', 'Delhivery')) ?></span>
  </div>
  <table class="mz-table">
    <thead><tr><th>State / Region</th><th>Base Rate (up to 1kg)</th><th>Extra Per kg</th><th>Est. Delivery</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($rates as $r): ?>
        <tr>
          <td><strong><?= e($r['state_name']) ?></strong></td>
          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="save_rate" value="1">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <td><input type="number" step="1" name="base_rate" value="<?= (float)$r['base_rate'] ?>" class="form-control" style="width:100px; padding:5px 8px;"></td>
            <td><input type="number" step="1" name="per_kg_rate" value="<?= (float)$r['per_kg_rate'] ?>" class="form-control" style="width:100px; padding:5px 8px;"></td>
            <td><input type="text" name="est_days" value="<?= e($r['est_days']) ?>" class="form-control" style="width:110px; padding:5px 8px;"></td>
            <td><button type="submit" class="btn btn-primary btn-sm">Save</button></td>
          </form>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
