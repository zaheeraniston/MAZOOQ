<?php
$adminTitle = 'Inventory & Stock — MAZOOQ Business';
$adminHeading = 'Inventory & Stock History';
require_once __DIR__ . '/includes/layout_start.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adjust_stock'])) {
    verify_csrf();
    $vid = (int)$_POST['variant_id'];
    $delta = (int)$_POST['qty_change'];
    $note = trim((string)($_POST['note'] ?? 'Manual adjustment'));
    if ($delta !== 0) {
        $pdo = db();
        $pdo->beginTransaction();
        $cur = (int)$pdo->query("SELECT stock_qty FROM product_variants WHERE id = $vid FOR UPDATE")->fetchColumn();
        $newBal = max(0, $cur + $delta);
        $pdo->prepare("UPDATE product_variants SET stock_qty = ? WHERE id = ?")->execute([$newBal, $vid]);
        $type = $delta > 0 ? 'stock_in' : 'adjustment';
        $pdo->prepare("INSERT INTO inventory_transactions (variant_id, type, qty_change, balance_after, reference_type, note, created_by) VALUES (?, ?, ?, ?, 'manual', ?, ?)")
            ->execute([$vid, $type, $delta, $newBal, $note, $_SESSION['admin_name'] ?? 'Admin']);
        $pdo->commit();
        set_flash('success', 'Stock updated and logged in inventory history.');
        redirect(BASE_URL . '/admin/inventory.php');
    }
}

$variants = db()->query("SELECT pv.*, p.name AS product_name FROM product_variants pv JOIN products p ON p.id = pv.product_id ORDER BY pv.stock_qty ASC")->fetchAll();
$txns = db()->query("SELECT it.*, pv.weight_label, p.name AS product_name FROM inventory_transactions it JOIN product_variants pv ON pv.id = it.variant_id JOIN products p ON p.id = pv.product_id ORDER BY it.id DESC LIMIT 20")->fetchAll();
?>

<div style="display:grid; grid-template-columns:1.25fr 0.75fr; gap:20px; align-items:start;">
  <div class="card table-wrap">
    <h3 style="margin:0 0 14px; font-size:20px; color:var(--mz-green);">Current Stock Levels</h3>
    <table class="mz-table">
      <thead><tr><th>SKU</th><th>Product & Pack</th><th>Price</th><th>Stock</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($variants as $v):
          $st = (int)$v['stock_qty'];
          $cls = $st <= 0 ? 'badge-red' : ($st <= (int)$v['low_stock_threshold'] ? 'badge-amber' : 'badge-green');
          $lbl = $st <= 0 ? 'Out of Stock' : ($st <= (int)$v['low_stock_threshold'] ? 'Low Stock' : 'In Stock');
        ?>
          <tr>
            <td><code><?= e($v['sku']) ?></code></td>
            <td><strong><?= e($v['product_name']) ?></strong> • <?= e($v['weight_label']) ?></td>
            <td><?= inr_clean((float)$v['price']) ?></td>
            <td><strong><?= $st ?></strong></td>
            <td><span class="badge <?= $cls ?>"><?= $lbl ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div style="display:flex; flex-direction:column; gap:18px;">
    <div class="card">
      <h3 style="margin:0 0 12px; font-size:19px; color:var(--mz-green);">Adjust / Add Stock</h3>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="adjust_stock" value="1">
        <div class="form-group">
          <label class="form-label">Select Product Variant</label>
          <select name="variant_id" class="form-control">
            <?php foreach ($variants as $v): ?>
              <option value="<?= (int)$v['id'] ?>"><?= e($v['product_name']) ?> (<?= e($v['weight_label']) ?>) — Cur: <?= (int)$v['stock_qty'] ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Quantity Change (+ to add, - to deduct)</label>
          <input type="number" name="qty_change" required class="form-control" placeholder="e.g. 50 or -10">
        </div>
        <div class="form-group">
          <label class="form-label">Reason / Batch Note</label>
          <input type="text" name="note" class="form-control" placeholder="New Assam tea batch arrival">
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-sm">Update Stock</button>
      </form>
    </div>

    <div class="card">
      <h3 style="margin:0 0 12px; font-size:18px; color:var(--mz-green);">Recent Inventory Transactions</h3>
      <?php if (empty($txns)): ?>
        <p style="font-size:13px; color:var(--mz-muted);">No transactions logged yet.</p>
      <?php else: ?>
        <?php foreach ($txns as $t): ?>
          <div style="padding:8px 0; border-bottom:1px solid #F0EAE0; font-size:12.5px; display:flex; justify-content:space-between;">
            <div>
              <strong><?= e($t['product_name']) ?> (<?= e($t['weight_label']) ?>)</strong><br>
              <span style="color:var(--mz-muted);"><?= e($t['note']) ?> • <?= e($t['created_by']) ?></span>
            </div>
            <div style="text-align:right;">
              <strong style="color:<?= (int)$t['qty_change'] >= 0 ? '#166534' : '#991B1B' ?>;">
                <?= (int)$t['qty_change'] >= 0 ? '+' . (int)$t['qty_change'] : (int)$t['qty_change'] ?>
              </strong><br>
              <span style="color:var(--mz-muted);">Bal: <?= (int)$t['balance_after'] ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
