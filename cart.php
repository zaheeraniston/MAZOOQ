<?php
$pageTitle = 'Shopping Cart — MAZOOQ Tea';
require_once __DIR__ . '/includes/header.php';
$cart = get_cart_details();
?>

<section class="section" style="padding-top:32px;">
  <div class="container">
    <h1 class="section-title" style="margin-bottom:24px;">Your Shopping <span class="serif-italic">Cart</span></h1>

    <?php if (empty($cart['items'])): ?>
      <div class="card" style="text-align:center; padding:60px 20px;">
        <div style="width:60px; height:60px; border-radius:50%; background:var(--mz-green-soft); color:var(--mz-green); display:grid; place-items:center; margin:0 auto 14px;"><?= mz_icon('cart', 26) ?></div>
        <h3 style="margin:0 0 8px; color:var(--mz-green);">Your cart is currently empty</h3>
        <p style="color:var(--mz-muted); margin-bottom:20px;">Discover our fresh Assam & Nilgiri tea blends.</p>
        <a href="<?= BASE_URL ?>/shop.php" class="btn btn-primary">Explore Tea Blends →</a>
      </div>
    <?php else: ?>
      <div style="display:grid; grid-template-columns:1.4fr 0.6fr; gap:24px; align-items:start;">
        <div class="card table-wrap">
          <table class="mz-table">
            <thead>
              <tr><th>Product</th><th>Pack</th><th>Price</th><th>Quantity</th><th>Total</th><th></th></tr>
            </thead>
            <tbody>
              <?php foreach ($cart['items'] as $it): ?>
                <tr>
                  <td>
                    <div style="display:flex; align-items:center; gap:12px;">
                      <img src="<?= BASE_URL ?>/<?= e($it['image']) ?>" alt="" style="width:52px; height:58px; object-fit:contain; background:var(--mz-cream); border-radius:8px; padding:4px;">
                      <a href="<?= BASE_URL ?>/product.php?slug=<?= e($it['slug']) ?>" style="font-weight:700; color:var(--mz-green);"><?= e($it['product_name']) ?></a>
                    </div>
                  </td>
                  <td><?= e($it['weight_label']) ?></td>
                  <td><?= inr($it['unit_price']) ?></td>
                  <td>
                    <div style="display:inline-flex; align-items:center; gap:6px;">
                      <button type="button" class="btn btn-outline btn-sm" style="padding:3px 10px;" onclick="updateCartQty(<?= $it['variant_id'] ?>, <?= $it['qty'] - 1 ?>).then(()=>location.reload())">-</button>
                      <strong style="min-width:22px; text-align:center;"><?= $it['qty'] ?></strong>
                      <button type="button" class="btn btn-outline btn-sm" style="padding:3px 10px;" onclick="updateCartQty(<?= $it['variant_id'] ?>, <?= $it['qty'] + 1 ?>).then(()=>location.reload())">+</button>
                    </div>
                  </td>
                  <td><strong><?= inr($it['line_total']) ?></strong></td>
                  <td>
                    <button type="button" onclick="removeFromCart(<?= $it['variant_id'] ?>).then(()=>location.reload())" style="background:none; border:none; color:#991B1B; cursor:pointer; font-size:13px;">Remove</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="card">
          <h3 style="margin:0 0 14px; font-size:24px; color:var(--mz-green);">Order Summary</h3>
          <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:14px;">
            <span>Subtotal (<?= (int)$cart['count'] ?> items)</span>
            <strong><?= inr($cart['subtotal']) ?></strong>
          </div>
          <div style="display:flex; justify-content:space-between; margin-bottom:8px; font-size:13.5px; color:var(--mz-muted);">
            <span>Total Weight</span>
            <span><?= number_format($cart['total_weight_grams'] / 1000, 2) ?> kg</span>
          </div>
          <div style="display:flex; justify-content:space-between; margin-bottom:14px; font-size:13.5px; color:var(--mz-muted);">
            <span>Included GST</span>
            <span><?= inr($cart['total_gst']) ?></span>
          </div>
          <div style="background:var(--mz-green-soft); color:var(--mz-green); padding:10px 12px; border-radius:10px; font-size:12.5px; margin-bottom:16px;">
            <?php $freeAt = (float)get_setting('free_shipping_above', '999'); ?>
            <?php if ($cart['subtotal'] >= $freeAt): ?>
              <?= mz_icon('check', 15) ?> You unlocked <strong>FREE Delivery</strong> across India!
            <?php else: ?>
              Add <strong><?= inr($freeAt - $cart['subtotal']) ?></strong> more for FREE Delivery!
            <?php endif; ?>
          </div>
          <a href="<?= BASE_URL ?>/checkout.php" class="btn btn-primary btn-block">Proceed to Checkout →</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<style>@media(max-width:860px){ .container > div[style*="grid-template-columns:1.4fr"] { grid-template-columns:1fr !important; } }</style>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
