<?php
$adminTitle = 'Customers — MAZOOQ Business';
$adminHeading = 'Customer Directory & Purchase History';
require_once __DIR__ . '/includes/layout_start.php';

$customers = db()->query("SELECT c.*, s.name AS salesman_name,
    (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS total_orders,
    (SELECT COALESCE(SUM(o.total_amount),0) FROM orders o WHERE o.customer_id = c.id AND o.order_status NOT IN ('cancelled','returned')) AS total_spent
    FROM customers c LEFT JOIN salesmen s ON s.id = c.referred_by_salesman_id ORDER BY c.id DESC")->fetchAll();
?>

<div class="card table-wrap">
  <h3 style="margin:0 0 14px; font-size:20px;">Registered Customers (<?= count($customers) ?>)</h3>
  <table class="mz-table">
    <thead><tr><th>ID</th><th>Customer</th><th>Phone & Email</th><th>Assigned Partner</th><th>Orders</th><th>Total Spending</th><th>Joined</th></tr></thead>
    <tbody>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td>#<?= (int)$c['id'] ?></td>
          <td><strong><?= e($c['name']) ?></strong></td>
          <td><?= e($c['phone']) ?><br><span style="font-size:12px; color:var(--mz-muted);"><?= e($c['email'] ?: '-') ?></span></td>
          <td><?= e($c['salesman_name'] ?: 'Direct') ?></td>
          <td><?= (int)$c['total_orders'] ?></td>
          <td class="tabular-nums"><strong><?= inr((float)$c['total_spent']) ?></strong></td>
          <td><?= date('d M Y', strtotime($c['created_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
