<?php
$pwaTitle = 'Orders & Customers — MAZOOQ Partner';
require_once __DIR__ . '/includes/layout_start.php';

$customers = db()->query("SELECT c.*, (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS order_count, (SELECT COALESCE(SUM(o.subtotal),0) FROM orders o WHERE o.customer_id = c.id AND o.order_status NOT IN ('cancelled','returned')) AS total_spent FROM customers c WHERE c.referred_by_salesman_id = $sid ORDER BY c.id DESC")->fetchAll();
$orders = db()->query("SELECT o.*, c.commission_amount, c.status AS comm_status FROM orders o LEFT JOIN commissions c ON c.order_id = o.id WHERE o.salesman_id = $sid ORDER BY o.id DESC")->fetchAll();
?>

<div class="card table-wrap" style="margin-bottom:20px;">
  <h3 style="margin:0 0 12px; font-size:20px; color:var(--mz-green);">My Referred Customers (<?= count($customers) ?>)</h3>
  <?php if (empty($customers)): ?>
    <p style="color:var(--mz-muted); font-size:13.5px;">No customers mapped yet.</p>
  <?php else: ?>
    <table class="mz-table">
      <thead><tr><th>Customer</th><th>Phone</th><th>Orders</th><th>Total Spent</th></tr></thead>
      <tbody>
        <?php foreach ($customers as $c): ?>
          <tr>
            <td><strong><?= e($c['name']) ?></strong></td>
            <td><?= e($c['phone']) ?></td>
            <td><?= (int)$c['order_count'] ?></td>
            <td><strong><?= inr((float)$c['total_spent']) ?></strong></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="card table-wrap">
  <h3 style="margin:0 0 12px; font-size:20px; color:var(--mz-green);">Referred Orders & Commissions</h3>
  <?php if (empty($orders)): ?>
    <p style="color:var(--mz-muted); font-size:13.5px;">No orders attributed yet.</p>
  <?php else: ?>
    <table class="mz-table">
      <thead><tr><th>Order #</th><th>Customer</th><th>Order Value</th><th>Order Status</th><th>Commission</th></tr></thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><strong>#<?= e($o['order_number']) ?></strong><br><span style="font-size:11px; color:var(--mz-muted);"><?= date('d M Y', strtotime($o['created_at'])) ?></span></td>
            <td><?= e($o['customer_name']) ?></td>
            <td><?= inr((float)$o['subtotal']) ?></td>
            <td><span class="badge <?= status_badge_class($o['order_status']) ?>"><?= e(str_replace('_',' ',$o['order_status'])) ?></span></td>
            <td>
              <strong><?= inr((float)($o['commission_amount'] ?? 0)) ?></strong><br>
              <span class="badge <?= status_badge_class($o['comm_status'] ?? 'pending') ?>" style="font-size:10px;"><?= e($o['comm_status'] ?? 'pending') ?></span>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
