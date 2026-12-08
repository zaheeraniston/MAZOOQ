<?php
function render_product_card(array $p, array $variants, array $wishlistIds = []): void {
    if (empty($variants)) return;
    $def = $variants[0];
    foreach ($variants as $v) {
        if (!empty($v['is_default'])) { $def = $v; break; }
    }
    $stock = (int)$def['stock_qty'];
    $price = (float)$def['price'];
    $mrp = (float)$def['mrp'];
    $discPct = ($mrp > $price) ? (int)round((($mrp - $price) / $mrp) * 100) : 0;
    $isWished = in_array((int)$p['id'], $wishlistIds, true);
    ?>
    <article class="product-card">
      <?php if (!empty($p['badge'])): ?>
        <span class="product-badge"><?= e($p['badge']) ?></span>
      <?php endif; ?>
      <button type="button"
        class="wishlist-float-btn <?= $isWished ? 'active' : '' ?>"
        onclick="toggleWishlist(<?= (int)$p['id'] ?>, this)"
        aria-label="Toggle Wishlist">
        <?= mz_icon($isWished ? 'heart-fill' : 'heart', 16) ?>
      </button>
      <a href="<?= BASE_URL ?>/product.php?slug=<?= e($p['slug']) ?>" class="product-img-wrap">
        <img src="<?= BASE_URL ?>/<?= e($p['image']) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
      </a>
      <div class="product-body">
        <div class="product-rating" style="display:flex; align-items:center; gap:4px;"><?= mz_icon('star', 13) ?> <?= number_format((float)$p['rating'], 1) ?> <span style="color:var(--mz-muted); font-weight:500;">(<?= (int)$p['review_count'] ?>)</span></div>
        <a href="<?= BASE_URL ?>/product.php?slug=<?= e($p['slug']) ?>">
          <h3 class="product-title"><?= e($p['name']) ?></h3>
        </a>
        <p class="product-desc"><?= e($p['short_desc']) ?></p>

        <div class="variant-pills">
          <?php foreach ($variants as $v):
            $isAct = ($v['id'] === $def['id']);
          ?>
            <button type="button"
              class="variant-pill <?= $isAct ? 'active' : '' ?>"
              data-variant-id="<?= (int)$v['id'] ?>"
              data-price="<?= (float)$v['price'] ?>"
              data-mrp="<?= (float)$v['mrp'] ?>"
              data-stock="<?= (int)$v['stock_qty'] ?>"
              onclick="selectVariant(this)">
              <?= e($v['weight_label']) ?>
            </button>
          <?php endforeach; ?>
        </div>

        <div class="product-price-row">
          <span class="price-now"><?= inr_clean($price) ?></span>
          <?php if ($mrp > $price): ?>
            <span class="price-mrp"><?= inr_clean($mrp) ?></span>
          <?php endif; ?>
          <?php if ($discPct > 0): ?>
            <span class="discount-tag"><?= $discPct ?>% OFF</span>
          <?php endif; ?>
          <span class="stock-tag" style="color:<?= $stock <= 0 ? '#991B1B' : ($stock <= 20 ? '#92400E' : '#174B30') ?>;">
            <?= $stock <= 0 ? 'Out of Stock' : ($stock <= 20 ? "Low ($stock)" : 'In Stock') ?>
          </span>
        </div>

        <button type="button"
          class="btn btn-primary btn-block btn-sm add-to-cart-btn"
          data-variant-id="<?= (int)$def['id'] ?>"
          <?= $stock <= 0 ? 'disabled' : '' ?>
          onclick="addToCart(this.dataset.variantId, 1)">
          <?= mz_icon('cart', 15) ?> <span><?= $stock <= 0 ? 'Out of Stock' : 'Add to Cart' ?></span>
        </button>
      </div>
    </article>
    <?php
}
