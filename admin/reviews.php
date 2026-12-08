<?php
$adminTitle = 'Reviews Moderation — MAZOOQ Business';
$adminHeading = 'Customer Product Reviews';
require_once __DIR__ . '/includes/layout_start.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $rid = (int)$_POST['id'];
    if (isset($_POST['toggle_review'])) {
        db()->prepare("UPDATE product_reviews SET is_approved = NOT is_approved WHERE id = ?")->execute([$rid]);
    } elseif (isset($_POST['delete_review'])) {
        db()->prepare("DELETE FROM product_reviews WHERE id = ?")->execute([$rid]);
    }
    redirect(BASE_URL . '/admin/reviews.php');
}
$reviews = db()->query("SELECT r.*, p.name AS product_name FROM product_reviews r JOIN products p ON p.id = r.product_id ORDER BY r.id DESC")->fetchAll();
?>

<div class="card table-wrap">
  <h3 style="margin:0 0 14px; font-size:20px;">All Customer Reviews (<?= count($reviews) ?>)</h3>
  <table class="mz-table">
    <thead><tr><th>Product</th><th>Customer</th><th>Rating</th><th>Comment</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
      <?php foreach ($reviews as $r): ?>
        <tr>
          <td><strong><?= e($r['product_name']) ?></strong></td>
          <td><?= e($r['customer_name']) ?></td>
          <td><?= (int)$r['rating'] ?> / 5</td>
          <td style="max-width:340px;"><?= e($r['comment']) ?></td>
          <td><span class="badge <?= $r['is_approved'] ? 'badge-green' : 'badge-amber' ?>"><?= $r['is_approved'] ? 'Approved' : 'Hidden' ?></span></td>
          <td>
            <form method="post" style="display:flex; gap:6px;">
              <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button type="submit" name="toggle_review" value="1" class="btn btn-outline btn-sm"><?= $r['is_approved'] ? 'Hide' : 'Approve' ?></button>
              <button type="submit" name="delete_review" value="1" class="btn btn-outline btn-sm" style="color:#991B1B;">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
