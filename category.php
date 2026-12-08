<?php
$pageTitle = 'Tea Collections — MAZOOQ Tea';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/product_card.php';

$catSlug = trim((string)($_GET['cat'] ?? ''));
$sort = $_GET['sort'] ?? 'popular';
$categories = db()->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll();
$activeCat = null;
foreach ($categories as $c) {
    if ($c['slug'] === $catSlug) { $activeCat = $c; break; }
}

$where = ["p.is_active = 1", "p.status = 'published'"];
$params = [];
if ($activeCat) {
    $where[] = "p.category_id = ?";
    $params[] = $activeCat['id'];
}

$orderBy = match ($sort) {
    'price_asc' => "(SELECT MIN(price) FROM product_variants pv WHERE pv.product_id = p.id) ASC",
    'price_desc' => "(SELECT MIN(price) FROM product_variants pv WHERE pv.product_id = p.id) DESC",
    default => "p.is_bestseller DESC, p.id ASC",
};

$stmt = db()->prepare("SELECT p.*, c.name AS cat_name FROM products p JOIN categories c ON c.id = p.category_id WHERE " . implode(' AND ', $where) . " ORDER BY $orderBy");
$stmt->execute($params);
$products = $stmt->fetchAll();

$prodIds = array_column($products, 'id');
$variantsByProd = [];
if (!empty($prodIds)) {
    $ph = implode(',', array_fill(0, count($prodIds), '?'));
    $vStmt = db()->prepare("SELECT * FROM product_variants WHERE product_id IN ($ph) ORDER BY weight_grams ASC");
    $vStmt->execute($prodIds);
    foreach ($vStmt->fetchAll() as $v) $variantsByProd[(int)$v['product_id']][] = $v;
}
?>

<section class="section" style="padding-top:28px;">
  <div class="container">
    <div style="background:linear-gradient(135deg,#103C27,#174B30); color:#fff; border-radius:20px; padding:34px 36px; margin-bottom:28px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:20px;">
      <div style="max-width:620px;">
        <div class="section-eyebrow" style="color:var(--mz-gold);">Tea Collection</div>
        <h1 style="margin:4px 0 8px; font-size:38px; color:#fff;"><?= e($activeCat ? $activeCat['name'] : 'All Tea Collections') ?></h1>
        <p style="margin:0; font-size:14.5px; color:#D5E2DA;"><?= e($activeCat ? $activeCat['description'] : 'Explore our complete Assam & Nilgiri range crafted for every brewing preference.') ?></p>
      </div>
      <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <a href="<?= BASE_URL ?>/category.php" class="btn btn-sm <?= !$activeCat ? 'btn-gold' : 'btn-outline' ?>" style="<?= $activeCat ? 'color:#fff; border-color:rgba(255,255,255,0.3);' : '' ?>">All</a>
        <?php foreach ($categories as $c): ?>
          <a href="<?= BASE_URL ?>/category.php?cat=<?= e($c['slug']) ?>" class="btn btn-sm <?= ($activeCat && $activeCat['id'] === $c['id']) ? 'btn-gold' : 'btn-outline' ?>" style="<?= (!$activeCat || $activeCat['id'] !== $c['id']) ? 'color:#fff; border-color:rgba(255,255,255,0.3);' : '' ?>">
            <?= e($c['name']) ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; flex-wrap:wrap; gap:10px;">
      <span style="font-size:13.5px; color:var(--mz-muted);">Showing <strong><?= count($products) ?></strong> blends</span>
      <form method="get" style="display:flex; gap:8px; align-items:center;">
        <?php if ($catSlug): ?><input type="hidden" name="cat" value="<?= e($catSlug) ?>"><?php endif; ?>
        <select name="sort" class="form-control" style="width:190px; padding:7px 12px;" onchange="this.form.submit()">
          <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Sort: Bestselling</option>
          <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
          <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
        </select>
      </form>
    </div>

    <div class="product-grid">
      <?php foreach ($products as $prod): ?>
        <?php render_product_card($prod, $variantsByProd[(int)$prod['id']] ?? [], $wishlistIds); ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
