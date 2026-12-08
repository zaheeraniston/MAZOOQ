<?php
require_once __DIR__ . '/includes/functions.php';
$slug = trim((string)($_GET['slug'] ?? ''));
$stmt = db()->prepare("SELECT p.*, c.name AS cat_name, c.slug AS cat_slug FROM products p JOIN categories c ON c.id = p.category_id WHERE p.slug = ? AND p.is_active = 1 LIMIT 1");
$stmt->execute([$slug]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('error', 'Tea product not found.');
    redirect(BASE_URL . '/shop.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    verify_csrf();
    $rName = trim((string)($_POST['customer_name'] ?? ''));
    $rRating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
    $rComment = trim((string)($_POST['comment'] ?? ''));
    if ($rName !== '' && $rComment !== '') {
        db()->prepare("INSERT INTO product_reviews (product_id, customer_name, rating, comment, is_approved, is_verified_purchase) VALUES (?, ?, ?, ?, 1, 1)")
            ->execute([$product['id'], $rName, $rRating, $rComment]);
        db()->prepare("UPDATE products SET review_count = review_count + 1 WHERE id = ?")->execute([$product['id']]);
        add_notification('review', "New Review on {$product['name']}", "$rName rated $rRating/5 stars.", 'admin/reviews.php');
        set_flash('success', 'Thank you for your review!');
        redirect(BASE_URL . '/product.php?slug=' . urlencode($slug));
    }
}

$vStmt = db()->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY weight_grams ASC");
$vStmt->execute([$product['id']]);
$variants = $vStmt->fetchAll();
$def = $variants[0] ?? null;
foreach ($variants as $v) {
    if (!empty($v['is_default'])) { $def = $v; break; }
}

$revStmt = db()->prepare("SELECT * FROM product_reviews WHERE product_id = ? AND is_approved = 1 ORDER BY id DESC LIMIT 10");
$revStmt->execute([$product['id']]);
$reviews = $revStmt->fetchAll();

// Related products
$relStmt = db()->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? AND is_active = 1 LIMIT 4");
$relStmt->execute([$product['category_id'], $product['id']]);
$related = $relStmt->fetchAll();
$relVars = [];
if (!empty($related)) {
    $rIds = array_column($related, 'id');
    $ph = implode(',', array_fill(0, count($rIds), '?'));
    $rv = db()->prepare("SELECT * FROM product_variants WHERE product_id IN ($ph) ORDER BY weight_grams ASC");
    $rv->execute($rIds);
    foreach ($rv->fetchAll() as $v) $relVars[(int)$v['product_id']][] = $v;
}

$gallery = [$product['image'], 'assets/images/brand-story-assam.jpg', 'assets/images/hero-tea-garden.jpg'];
if (!empty($product['gallery_images'])) {
    $extra = json_decode($product['gallery_images'], true);
    if (is_array($extra)) $gallery = array_unique(array_merge([$product['image']], $extra));
}

$pageTitle = ($product['meta_title'] ?: $product['name']) . ' — MAZOOQ Tea';
$metaDesc = $product['meta_description'] ?: $product['short_desc'];
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/product_card.php';
$isWished = in_array((int)$product['id'], $wishlistIds, true);
?>

<section class="section" style="padding-top:26px;">
  <div class="container">
    <div style="font-size:13px; color:var(--mz-muted); margin-bottom:18px;">
      <a href="<?= BASE_URL ?>/">Home</a> ›
      <a href="<?= BASE_URL ?>/shop.php">Shop</a> ›
      <a href="<?= BASE_URL ?>/category.php?cat=<?= e($product['cat_slug']) ?>"><?= e($product['cat_name']) ?></a> ›
      <strong style="color:var(--mz-green);"><?= e($product['name']) ?></strong>
    </div>

    <div class="card product-detail-box" style="display:grid; grid-template-columns:1fr 1.15fr; gap:36px; align-items:start; padding:28px;">
      <!-- Left Gallery + Zoom -->
      <div>
        <div style="background:var(--mz-cream); border-radius:18px; overflow:hidden; position:relative; border:1px solid var(--mz-border); margin-bottom:12px;">
          <?php if (!empty($product['badge'])): ?>
            <span class="product-badge" style="top:16px; left:16px;"><?= e($product['badge']) ?></span>
          <?php endif; ?>
          <img id="mainProdImg" src="<?= BASE_URL ?>/<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>" style="width:100%; height:400px; object-fit:cover; transition:transform .35s ease; cursor:zoom-in;" onmouseover="this.style.transform='scale(1.08)'" onmouseout="this.style.transform='scale(1)'">
        </div>
        <div style="display:flex; gap:10px;">
          <?php foreach ($gallery as $gImg): ?>
            <img src="<?= BASE_URL ?>/<?= e($gImg) ?>" alt="Thumbnail" onclick="document.getElementById('mainProdImg').src=this.src" style="width:74px; height:74px; object-fit:cover; border-radius:10px; border:2px solid var(--mz-border); cursor:pointer;">
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Right Info -->
      <div>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
          <span style="font-size:12.5px; color:var(--mz-gold); font-weight:700; display:inline-flex; align-items:center; gap:5px;">
            <?= mz_icon('star', 14) ?> <?= number_format((float)$product['rating'], 1) ?> (<?= (int)$product['review_count'] ?> Reviews) • HSN <?= e($product['hsn_code']) ?>
          </span>
          <button type="button" class="btn btn-outline btn-sm <?= $isWished ? 'active' : '' ?>" onclick="toggleWishlist(<?= (int)$product['id'] ?>, this)">
            <?= mz_icon($isWished ? 'heart-fill' : 'heart', 15) ?> Wishlist
          </button>
        </div>

        <h1 style="margin:0 0 10px; font-size:36px;"><?= e($product['name']) ?></h1>
        <p style="font-size:15px; color:var(--mz-muted); margin:0 0 20px;"><?= e($product['short_desc']) ?></p>

        <?php if ($def):
          $dPrice = (float)$def['price'];
          $dMrp = (float)$def['mrp'];
          $dDisc = ($dMrp > $dPrice) ? (int)round((($dMrp - $dPrice) / $dMrp) * 100) : 0;
        ?>
          <div style="margin-bottom:16px;">
            <div style="font-size:12.5px; font-weight:700; color:var(--mz-green); margin-bottom:8px;">Select Weight:</div>
            <div class="variant-pills">
              <?php foreach ($variants as $v): ?>
                <button type="button"
                  class="variant-pill <?= $v['id'] === $def['id'] ? 'active' : '' ?>"
                  style="padding:8px 16px; font-size:13px;"
                  data-variant-id="<?= (int)$v['id'] ?>"
                  data-price="<?= (float)$v['price'] ?>"
                  data-mrp="<?= (float)$v['mrp'] ?>"
                  data-stock="<?= (int)$v['stock_qty'] ?>"
                  onclick="selectVariant(this)">
                  <?= e($v['weight_label']) ?> — <?= inr_clean((float)$v['price']) ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="product-price-row" style="margin-bottom:18px;">
            <span class="price-now" style="font-size:30px;"><?= inr_clean($dPrice) ?></span>
            <?php if ($dMrp > $dPrice): ?><span class="price-mrp" style="font-size:16px;"><?= inr_clean($dMrp) ?></span><?php endif; ?>
            <?php if ($dDisc > 0): ?><span class="discount-tag"><?= $dDisc ?>% OFF</span><?php endif; ?>
            <span class="stock-tag" style="font-size:13px; color:<?= (int)$def['stock_qty'] > 20 ? '#174B30' : '#92400E' ?>;">
              <?= (int)$def['stock_qty'] > 0 ? 'In Stock (' . (int)$def['stock_qty'] . ' packs)' : 'Out of Stock' ?>
            </span>
          </div>

          <div style="display:flex; gap:10px; align-items:center; margin-bottom:22px; flex-wrap:wrap;">
            <input type="number" id="detailQty" value="1" min="1" max="50" class="form-control" style="width:82px; text-align:center; font-weight:700;">
            <button type="button"
              class="btn btn-primary add-to-cart-btn"
              style="flex:1; min-width:150px;"
              data-variant-id="<?= (int)$def['id'] ?>"
              <?= (int)$def['stock_qty'] <= 0 ? 'disabled' : '' ?>
              onclick="addToCart(this.dataset.variantId, document.getElementById('detailQty').value)">
              <?= mz_icon('cart', 16) ?> Add to Cart
            </button>
            <button type="button"
              class="btn btn-gold buy-now-btn"
              style="flex:1; min-width:140px;"
              data-variant-id="<?= (int)$def['id'] ?>"
              <?= (int)$def['stock_qty'] <= 0 ? 'disabled' : '' ?>
              onclick="addToCart(this.dataset.variantId, document.getElementById('detailQty').value, true)">
              Buy Now →
            </button>
          </div>
        <?php endif; ?>

        <div style="display:grid; grid-template-columns:repeat(2,1fr); gap:10px; background:var(--mz-cream); padding:14px; border-radius:14px; font-size:12.5px; margin-bottom:18px; border:1px solid var(--mz-border);">
          <div style="display:flex; align-items:center; gap:7px;"><?= mz_icon('truck', 15) ?> <span><strong>Free Delivery</strong> above <?= inr_clean((float)get_setting('free_shipping_above', '999')) ?></span></div>
          <div style="display:flex; align-items:center; gap:7px;"><?= mz_icon('receipt', 15) ?> <span><strong>GST Invoice</strong> (<?= (float)$product['gst_pct'] ?>% incl.)</span></div>
          <div style="display:flex; align-items:center; gap:7px;"><?= mz_icon('leaf', 15) ?> <span><strong>Origin:</strong> <?= e($product['origin']) ?></span></div>
          <div style="display:flex; align-items:center; gap:7px;"><?= mz_icon('clock', 15) ?> <span><strong>Shelf Life:</strong> <?= e($product['shelf_life']) ?></span></div>
        </div>

        <div style="border-top:1px solid var(--mz-border); padding-top:16px; display:grid; gap:12px; font-size:14px;">
          <div>
            <strong style="color:var(--mz-green); display:block; margin-bottom:4px;">Description</strong>
            <p style="margin:0; color:var(--mz-text);"><?= e($product['description']) ?></p>
          </div>
          <div>
            <strong style="color:var(--mz-green); display:block; margin-bottom:4px;">Brewing Instructions</strong>
            <p style="margin:0; color:var(--mz-muted);"><?= e($product['brewing_instructions'] ?: 'Simmer 1 tsp MAZOOQ tea in boiling water & milk for 2-3 minutes.') ?></p>
          </div>
          <div style="font-size:13px; color:var(--mz-muted);">
            <strong>Ingredients:</strong> <?= e($product['ingredients']) ?> •
            <strong>Storage:</strong> <?= e($product['storage_info']) ?> •
            <strong>Packaging:</strong> <?= e($product['packaging_details'] ?: 'Aroma-lock pouch') ?>
          </div>
        </div>
      </div>
    </div>

    <!-- Reviews -->
    <div style="display:grid; grid-template-columns:1.2fr 0.8fr; gap:24px; margin-top:28px;">
      <div class="card">
        <h3 style="margin:0 0 16px; font-size:24px;">Customer Reviews (<?= count($reviews) ?>)</h3>
        <?php if (empty($reviews)): ?>
          <p style="color:var(--mz-muted);">No reviews yet. Be the first to review this blend.</p>
        <?php else: ?>
          <?php foreach ($reviews as $rev): ?>
            <div style="padding:12px 0; border-bottom:1px solid var(--mz-border);">
              <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                <div>
                  <strong><?= e($rev['customer_name']) ?></strong>
                  <?php if ($rev['is_verified_purchase']): ?><span class="badge badge-green" style="font-size:10px; margin-left:6px;">Verified</span><?php endif; ?>
                </div>
                <span style="color:var(--mz-gold); font-weight:700; display:inline-flex; gap:2px;"><?= str_repeat(mz_icon('star', 13), (int)$rev['rating']) ?></span>
              </div>
              <p style="margin:0; font-size:13.5px; color:var(--mz-muted);"><?= e($rev['comment']) ?></p>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="card">
        <h3 style="margin:0 0 14px; font-size:22px;">Write a Review</h3>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
          <input type="hidden" name="submit_review" value="1">
          <div class="form-group"><label class="form-label">Your Name</label><input type="text" name="customer_name" required class="form-control" value="<?= e($_SESSION['customer_name'] ?? '') ?>"></div>
          <div class="form-group">
            <label class="form-label">Rating</label>
            <select name="rating" class="form-control"><option value="5">5 Stars — Excellent</option><option value="4">4 Stars — Very Good</option><option value="3">3 Stars — Good</option></select>
          </div>
          <div class="form-group"><label class="form-label">Your Review</label><textarea name="comment" rows="3" required class="form-control"></textarea></div>
          <button type="submit" class="btn btn-primary btn-sm">Submit Review</button>
        </form>
      </div>
    </div>

    <?php if (!empty($related)): ?>
      <div style="margin-top:40px;">
        <h2 class="section-title" style="margin-bottom:20px; font-size:28px;">Related <span class="serif-italic">Tea Blends</span></h2>
        <div class="product-grid">
          <?php foreach ($related as $rp): render_product_card($rp, $relVars[(int)$rp['id']] ?? [], $wishlistIds); endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<style>
@media (max-width: 860px) {
  .product-detail-box, .container > div[style*="grid-template-columns:1.2fr 0.8fr"] { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
