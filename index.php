<?php
$pageTitle = 'MAZOOQ Tea — Pure Assam. Naturally Extraordinary.';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/product_card.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subscribe_newsletter'])) {
    verify_csrf();
    $subEmail = trim((string)($_POST['newsletter_email'] ?? ''));
    if (filter_var($subEmail, FILTER_VALIDATE_EMAIL)) {
        db()->prepare("INSERT IGNORE INTO newsletter_subscribers (email) VALUES (?)")->execute([$subEmail]);
        set_flash('success', 'Thank you for subscribing to MAZOOQ Tea updates and harvest releases.');
        redirect(BASE_URL . '/#newsletter');
    }
}

$heroCms = get_cms('hero', [
    'title' => 'Pure Assam. Naturally Extraordinary.',
    'subtitle' => 'Upper Assam Tea Heritage',
    'body' => 'Experience the richness of Assam tea, carefully selected from heritage gardens to bring warmth, aroma, and happiness to every cup.',
    'cta_text' => 'Shop Tea',
    'cta_link' => 'shop.php',
]);
$storyCms = get_cms('brand_story', [
    'title' => 'From the heart of Assam to your everyday cup.',
    'subtitle' => 'Our Tea Craftsmanship',
    'body' => 'Every batch of MAZOOQ Tea begins in the misty mornings of Upper Assam, where second-flush leaves are hand-selected, expertly withered, and sealed fresh to preserve their bold malty character.',
    'cta_text' => 'Discover MAZOOQ',
    'cta_link' => 'about.php',
]);

$categories = db()->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll();
$featured = db()->query("SELECT * FROM products WHERE is_active = 1 AND status = 'published' ORDER BY is_bestseller DESC, is_featured DESC, id ASC LIMIT 8")->fetchAll();
$reviews = db()->query("SELECT r.*, p.name AS product_name FROM product_reviews r JOIN products p ON p.id = r.product_id WHERE r.is_approved = 1 ORDER BY r.id DESC LIMIT 3")->fetchAll();
$topBannerSalesman = (get_setting('show_top_salesman_popup', '1') === '1') ? get_monthly_top_salesman() : null;

$prodIds = array_column($featured, 'id');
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

<!-- 1. Editorial Full-Bleed Assam Tea Garden Hero -->
<section class="hero-editorial">
  <img src="<?= BASE_URL ?>/assets/images/hero-tea-garden.jpg" alt="Upper Assam Tea Gardens" class="hero-bg-img">
  <div class="hero-overlay"></div>
  <div class="container">
    <div class="hero-content">
      <div class="hero-eyebrow"><?= mz_icon('leaf', 14) ?> <?= e($heroCms['subtitle']) ?></div>
      <h1 class="hero-title"><?= e($heroCms['title']) ?></h1>
      <p class="hero-sub"><?= e($heroCms['body']) ?></p>
      <div style="display:flex; gap:14px; flex-wrap:wrap;">
        <a href="<?= BASE_URL ?>/<?= e($heroCms['cta_link']) ?>" class="btn btn-gold"><?= e($heroCms['cta_text']) ?> <?= mz_icon('arrow-right', 16) ?></a>
        <a href="<?= BASE_URL ?>/about.php" class="btn btn-outline" style="color:#fff; border-color:rgba(255,255,255,0.38);">Discover MAZOOQ</a>
      </div>
    </div>
  </div>
</section>

<!-- 2. Trust & Brand Benefits -->
<section class="trust-strip">
  <div class="container trust-grid">
    <div class="trust-item"><div class="trust-icon"><?= mz_icon('leaf', 20) ?></div><div><h4>Authentic Assam Tea</h4><p>Single-origin garden sourcing</p></div></div>
    <div class="trust-item"><div class="trust-icon"><?= mz_icon('sparkles', 20) ?></div><div><h4>Selected Leaves</h4><p>Strict batch quality grading</p></div></div>
    <div class="trust-item"><div class="trust-icon"><?= mz_icon('cup', 20) ?></div><div><h4>Rich Aroma</h4><p>Bold liquor & lingering taste</p></div></div>
    <div class="trust-item"><div class="trust-icon"><?= mz_icon('package', 20) ?></div><div><h4>Quality Packaging</h4><p>Aroma-lock multi-layer pouches</p></div></div>
    <div class="trust-item"><div class="trust-icon"><?= mz_icon('shield', 20) ?></div><div><h4>Secure Payments</h4><p>Verified UPI QR & GST Invoice</p></div></div>
  </div>
</section>

<!-- 3. Shop by Category -->
<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <div class="section-eyebrow">Curated Tea Collections</div>
        <h2 class="section-title">Shop by <span class="serif-italic">Category</span></h2>
      </div>
      <a href="<?= BASE_URL ?>/category.php" class="btn btn-outline btn-sm">Explore Collections →</a>
    </div>
    <div class="cat-grid">
      <?php foreach ($categories as $cat): ?>
        <a href="<?= BASE_URL ?>/category.php?cat=<?= e($cat['slug']) ?>" class="cat-card">
          <div class="cat-card-img">
            <img src="<?= BASE_URL ?>/<?= e($cat['image']) ?>" alt="<?= e($cat['name']) ?>" loading="lazy">
          </div>
          <div class="cat-card-body">
            <h3><?= e($cat['name']) ?></h3>
            <span>Explore blends <?= mz_icon('chevron-right', 13) ?></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 4. Bestsellers Grid -->
<section class="section" style="padding-top:10px;">
  <div class="container">
    <div class="section-head">
      <div>
        <div class="section-eyebrow">Customer Favourites</div>
        <h2 class="section-title">Signature <span class="serif-italic">Bestsellers</span></h2>
      </div>
      <a href="<?= BASE_URL ?>/shop.php" class="btn btn-outline btn-sm">View All Teas →</a>
    </div>
    <div class="product-grid">
      <?php foreach ($featured as $prod): ?>
        <?php render_product_card($prod, $variantsByProd[(int)$prod['id']] ?? [], $wishlistIds); ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 5. Brand Story Section -->
<section class="section" style="background:var(--mz-surface); border-top:1px solid var(--mz-border); border-bottom:1px solid var(--mz-border);">
  <div class="container" style="display:grid; grid-template-columns:1fr 1fr; gap:44px; align-items:center;">
    <div style="border-radius:20px; overflow:hidden; box-shadow:var(--mz-shadow-lg);">
      <img src="<?= BASE_URL ?>/assets/images/brand-story-assam.jpg" alt="Assam Tea Plucking Heritage" style="width:100%; height:410px; object-fit:cover;">
    </div>
    <div>
      <div class="section-eyebrow"><?= e($storyCms['subtitle']) ?></div>
      <h2 class="section-title" style="margin-bottom:16px;"><?= e($storyCms['title']) ?></h2>
      <p style="font-size:15.5px; color:var(--mz-muted); margin-bottom:24px; line-height:1.75;"><?= e($storyCms['body']) ?></p>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:26px;">
        <div style="background:var(--mz-cream); padding:14px; border-radius:12px; border:1px solid var(--mz-border);">
          <strong style="color:var(--mz-green); display:block; font-size:14px;">Carefully Selected Tea</strong>
          <span style="font-size:12.5px; color:var(--mz-muted);">Sourced directly from Upper Assam estates</span>
        </div>
        <div style="background:var(--mz-cream); padding:14px; border-radius:12px; border:1px solid var(--mz-border);">
          <strong style="color:var(--mz-green); display:block; font-size:14px;">Rich Taste & Aroma</strong>
          <span style="font-size:12.5px; color:var(--mz-muted);">Consistent colour and brisk malty liquor</span>
        </div>
        <div style="background:var(--mz-cream); padding:14px; border-radius:12px; border:1px solid var(--mz-border);">
          <strong style="color:var(--mz-green); display:block; font-size:14px;">Convenient Ordering</strong>
          <span style="font-size:12.5px; color:var(--mz-muted);">250g to 2kg packs with instant UPI</span>
        </div>
        <div style="background:var(--mz-cream); padding:14px; border-radius:12px; border:1px solid var(--mz-border);">
          <strong style="color:var(--mz-green); display:block; font-size:14px;">Reliable Delivery</strong>
          <span style="font-size:12.5px; color:var(--mz-muted);">Tracked dispatch with GST tax invoices</span>
        </div>
      </div>
      <a href="<?= BASE_URL ?>/<?= e($storyCms['cta_link']) ?>" class="btn btn-primary"><?= e($storyCms['cta_text']) ?> →</a>
    </div>
  </div>
</section>

<!-- 6. Customer Testimonials -->
<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <div class="section-eyebrow">Verified Tea Lovers</div>
        <h2 class="section-title">What India <span class="serif-italic">Says About MAZOOQ</span></h2>
      </div>
    </div>
    <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:20px;">
      <?php foreach ($reviews as $rev): ?>
        <div class="card" style="display:flex; flex-direction:column; justify-content:space-between;">
          <div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
              <span style="color:var(--mz-gold); font-size:13px; display:inline-flex; gap:2px;"><?= str_repeat(mz_icon('star', 14), (int)$rev['rating']) ?></span>
              <span class="badge badge-green" style="font-size:10.5px;">Verified Purchase</span>
            </div>
            <p style="font-size:14px; color:var(--mz-text); margin:0 0 14px; line-height:1.65;">"<?= e($rev['comment']) ?>"</p>
          </div>
          <div style="border-top:1px solid var(--mz-border); padding-top:10px; font-size:12.5px;">
            <strong style="color:var(--mz-green);"><?= e($rev['customer_name']) ?></strong> • <span style="color:var(--mz-muted);"><?= e($rev['product_name']) ?></span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 7. Monthly Top Salesman Banner & Partner CTA -->
<?php if ($topBannerSalesman): ?>
<section class="section" style="padding-top:0;">
  <div class="container">
    <div style="background:linear-gradient(135deg,#103C27,#174B30); border-radius:22px; padding:34px 36px; color:#fff; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:24px;">
      <div style="max-width:600px;">
        <div class="hero-eyebrow" style="margin-bottom:10px;"><?= mz_icon('award', 14) ?> Monthly Top Salesman Spotlight</div>
        <h2 style="margin:0 0 8px; font-size:32px; color:#fff;"><?= e($topBannerSalesman['name']) ?> — <em style="color:var(--mz-gold);">Partner #1</em></h2>
        <p style="color:#D5E2DA; margin:0 0 18px; font-size:14.5px;">
          Use verified partner code <strong><?= e($topBannerSalesman['referral_code']) ?></strong> at checkout, or join our MAZOOQ Partner PWA to earn commissions on every cup.
        </p>
        <div style="display:flex; gap:12px; flex-wrap:wrap;">
          <button type="button" class="btn btn-gold btn-sm" onclick="applyTopReferral('<?= e($topBannerSalesman['referral_code']) ?>')">Apply Code <?= e($topBannerSalesman['referral_code']) ?></button>
          <a href="<?= BASE_URL ?>/partner/register.php" class="btn btn-outline btn-sm" style="color:#fff; border-color:rgba(255,255,255,0.35);">Become a Partner</a>
        </div>
      </div>
      <div style="background:rgba(255,255,255,0.08); border:1px solid rgba(217,169,46,0.3); border-radius:16px; padding:18px 26px; text-align:center;">
        <div style="font-size:11px; text-transform:uppercase; letter-spacing:0.1em; color:var(--mz-gold);">Partner Code</div>
        <div style="font-size:26px; font-weight:700; letter-spacing:2px; margin:4px 0;"><?= e($topBannerSalesman['referral_code']) ?></div>
        <div style="font-size:12px; color:#D5E2DA;"><?= (int)$topBannerSalesman['month_orders'] ?> Orders This Month</div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 8. Newsletter Subscription -->
<section id="newsletter" class="section" style="padding-top:10px; padding-bottom:20px;">
  <div class="container">
    <div class="card" style="background:var(--mz-surface); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:20px; padding:30px 34px;">
      <div style="max-width:480px;">
        <div class="section-eyebrow">Fresh Harvest Updates</div>
        <h3 style="margin:0 0 6px; font-size:26px;">Join the MAZOOQ Tea Circle</h3>
        <p style="margin:0; font-size:13.5px; color:var(--mz-muted);">Receive seasonal Assam flush announcements and exclusive family-pack offers.</p>
      </div>
      <form method="post" style="display:flex; gap:10px; flex:1; max-width:440px;">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="subscribe_newsletter" value="1">
        <input type="email" name="newsletter_email" required class="form-control" placeholder="Enter your email address">
        <button type="submit" class="btn btn-primary" style="white-space:nowrap;">Subscribe</button>
      </form>
    </div>
  </div>
</section>

<style>
@media (max-width: 860px) {
  section .container[style*="grid-template-columns:1fr 1fr"],
  section .container > div[style*="repeat(3, 1fr)"] { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
