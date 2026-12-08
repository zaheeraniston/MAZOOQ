<?php
$pageTitle = 'Shop Tea Powders — MAZOOQ Tea';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/product_card.php';

$catSlug = trim((string)($_GET['cat'] ?? ''));
$q = trim((string)($_GET['q'] ?? ''));
$weight = (int)($_GET['weight'] ?? 0);
$maxPrice = (float)($_GET['max_price'] ?? 1500);
$sort = $_GET['sort'] ?? 'popular';

$categories = db()->query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS prod_count FROM categories c WHERE c.is_active = 1 ORDER BY c.sort_order ASC")->fetchAll();

$where = ["p.is_active = 1"];
$params = [];

if ($catSlug !== '') {
    $where[] = "c.slug = ?";
    $params[] = $catSlug;
}
if ($q !== '') {
    $where[] = "(p.name LIKE ? OR p.short_desc LIKE ? OR p.origin LIKE ?)";
    $like = "%$q%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($weight > 0) {
    $where[] = "EXISTS (SELECT 1 FROM product_variants pv WHERE pv.product_id = p.id AND pv.weight_grams = ?)";
    $params[] = $weight;
}
if ($maxPrice > 0 && $maxPrice < 1500) {
    $where[] = "EXISTS (SELECT 1 FROM product_variants pv WHERE pv.product_id = p.id AND pv.price <= ?)";
    $params[] = $maxPrice;
}

$orderBy = match ($sort) {
    'price_asc' => "(SELECT MIN(price) FROM product_variants pv WHERE pv.product_id = p.id) ASC",
    'price_desc' => "(SELECT MIN(price) FROM product_variants pv WHERE pv.product_id = p.id) DESC",
    'newest' => "p.id DESC",
    default => "p.is_featured DESC, p.review_count DESC",
};

$sql = "SELECT p.*, c.name AS cat_name FROM products p JOIN categories c ON c.id = p.category_id WHERE " . implode(' AND ', $where) . " ORDER BY $orderBy";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$prodIds = array_column($products, 'id');
$variantsByProd = [];
if (!empty($prodIds)) {
    $ph = implode(',', array_fill(0, count($prodIds), '?'));
    $vStmt = db()->prepare("SELECT * FROM product_variants WHERE product_id IN ($ph) ORDER BY weight_grams ASC");
    $vStmt->execute($prodIds);
    foreach ($vStmt->fetchAll() as $v) {
        $variantsByProd[(int)$v['product_id']][] = $v;
    }
}
?>

<section class="section" style="padding-top:30px;">
  <div class="container">
    <div style="background:linear-gradient(135deg,#0E3A24,#165133); color:#fff; border-radius:20px; padding:28px 30px; margin-bottom:28px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
      <div>
        <div style="font-size:12px; color:#F5B82E; font-weight:700; text-transform:uppercase; letter-spacing:0.08em;">MAZOOQ Store Catalogue</div>
        <h1 style="margin:4px 0 6px; font-size:34px; color:#fff;">Shop Tea Powders & Blends</h1>
        <p style="margin:0; font-size:14px; color:#CFE0D6;">Explore our Assam & Nilgiri range with weight-wise packs from 250g to 2kg.</p>
      </div>
      <div style="font-size:13px; background:rgba(255,255,255,0.1); padding:8px 14px; border-radius:10px;">
        Showing <strong><?= count($products) ?></strong> blends
      </div>
    </div>

    <div style="display:grid; grid-template-columns:260px 1fr; gap:24px; align-items:start;">
      <!-- Sidebar Filters -->
      <aside class="card" style="padding:18px;">
        <form method="get" action="">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
            <strong style="color:var(--mz-green); font-size:15px;">Filter Products</strong>
            <a href="<?= BASE_URL ?>/shop.php" style="font-size:12px; color:var(--mz-muted);">Clear All</a>
          </div>

          <div class="form-group">
            <label class="form-label">Search</label>
            <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="e.g. Dust, CTC, Gold">
          </div>

          <div class="form-group">
            <label class="form-label">Category</label>
            <select name="cat" class="form-control">
              <option value="">All Tea Categories</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= e($c['slug']) ?>" <?= $catSlug === $c['slug'] ? 'selected' : '' ?>>
                  <?= e($c['name']) ?> (<?= (int)$c['prod_count'] ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Pack Weight</label>
            <select name="weight" class="form-control">
              <option value="0">All Weights</option>
              <option value="250" <?= $weight === 250 ? 'selected' : '' ?>>250 g</option>
              <option value="500" <?= $weight === 500 ? 'selected' : '' ?>>500 g</option>
              <option value="1000" <?= $weight === 1000 ? 'selected' : '' ?>>1 kg</option>
              <option value="2000" <?= $weight === 2000 ? 'selected' : '' ?>>2 kg</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label">Max Starting Price: <span id="maxPriceLabel">₹<?= (int)$maxPrice ?></span></label>
            <input type="range" name="max_price" min="150" max="1500" step="50" value="<?= (int)$maxPrice ?>" oninput="document.getElementById('maxPriceLabel').textContent='₹'+this.value" style="width:100%; accent-color:var(--mz-green);">
          </div>

          <div class="form-group">
            <label class="form-label">Sort By</label>
            <select name="sort" class="form-control">
              <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Popularity</option>
              <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
              <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
              <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
            </select>
          </div>

          <button type="submit" class="btn btn-primary btn-block btn-sm">Apply Filters</button>
        </form>
      </aside>

      <!-- Products Grid -->
      <div>
        <?php if (empty($products)): ?>
          <div class="card" style="text-align:center; padding:50px 20px;">
            <div style="width:52px; height:52px; border-radius:50%; background:var(--mz-green-soft); color:var(--mz-green); display:grid; place-items:center; margin:0 auto 12px;"><?= mz_icon('leaf', 24) ?></div>
            <h3 style="margin:0 0 8px; color:var(--mz-green);">No tea blends matched your filter</h3>
            <p style="color:var(--mz-muted); font-size:14px;">Try clearing filters or searching for Dust Tea or CTC.</p>
            <a href="<?= BASE_URL ?>/shop.php" class="btn btn-primary btn-sm">Reset Filters</a>
          </div>
        <?php else: ?>
          <div class="product-grid" style="grid-template-columns:repeat(3, 1fr);">
            <?php foreach ($products as $prod): ?>
              <?php render_product_card($prod, $variantsByProd[(int)$prod['id']] ?? []); ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<style>
@media (max-width: 900px) {
  .container > div[style*="grid-template-columns:260px"] { grid-template-columns: 1fr !important; }
  .product-grid[style*="repeat(3"] { grid-template-columns: repeat(2, 1fr) !important; }
}
@media (max-width: 520px) {
  .product-grid[style*="repeat(3"] { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
