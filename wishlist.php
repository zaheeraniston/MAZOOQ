<?php
require_once __DIR__ . '/includes/functions.php';
if (empty($_SESSION['customer_id'])) {
    set_flash('info', 'Please sign in or create a free MAZOOQ account to save and view your Wishlist.');
    redirect(BASE_URL . '/login.php?next=' . urlencode(BASE_URL . '/wishlist.php'));
}
$pageTitle = 'My Wishlist — MAZOOQ Tea';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/product_card.php';

$products = [];
$varsByProd = [];
if (!empty($wishlistIds)) {
    $ph = implode(',', array_fill(0, count($wishlistIds), '?'));
    $stmt = db()->prepare("SELECT p.* FROM products p WHERE p.id IN ($ph) AND p.is_active = 1");
    $stmt->execute($wishlistIds);
    $products = $stmt->fetchAll();

    $vStmt = db()->prepare("SELECT * FROM product_variants WHERE product_id IN ($ph) ORDER BY weight_grams ASC");
    $vStmt->execute($wishlistIds);
    foreach ($vStmt->fetchAll() as $v) $varsByProd[(int)$v['product_id']][] = $v;
}
?>

<section class="section" style="padding-top:32px;">
  <div class="container">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
      <div>
        <div class="section-eyebrow">Saved Blends</div>
        <h1 class="section-title">My <span class="serif-italic">Wishlist</span></h1>
      </div>
      <a href="<?= BASE_URL ?>/shop.php" class="btn btn-outline btn-sm">Continue Shopping →</a>
    </div>

    <?php if (empty($products)): ?>
      <div class="card" style="text-align:center; padding:60px 20px;">
        <div style="width:56px; height:56px; border-radius:50%; background:var(--mz-green-soft); color:var(--mz-green); display:grid; place-items:center; margin:0 auto 14px;"><?= mz_icon('heart', 26) ?></div>
        <h3 style="margin:0 0 8px;">Your wishlist is empty</h3>
        <p style="color:var(--mz-muted); margin-bottom:18px;">Tap the heart icon on any Assam tea blend to save it for later.</p>
        <a href="<?= BASE_URL ?>/shop.php" class="btn btn-primary btn-sm">Explore Tea Blends</a>
      </div>
    <?php else: ?>
      <div class="product-grid">
        <?php foreach ($products as $prod): render_product_card($prod, $varsByProd[(int)$prod['id']] ?? [], $wishlistIds); endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
