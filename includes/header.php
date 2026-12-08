<?php
require_once __DIR__ . '/functions.php';
capture_referral_from_request();
$cartData = get_cart_details();
$wishlistIds = get_wishlist_ids();
$activeRef = get_active_referral_code();
$currentPage = basename($_SERVER['PHP_SELF']);
$annCms = get_cms('announcement', ['title' => 'Complimentary pan-India shipping on orders above ₹999 • Authentic Upper Assam Blends']);
$metaDesc = $metaDesc ?? 'MAZOOQ Tea — Taste the smile. Pure Upper Assam & Nilgiri tea blends, CTC, dust tea, and orthodox leaf tea delivered fresh across India.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#103C27">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <link rel="apple-touch-icon" href="<?= BASE_URL ?>/assets/images/brand/logo-mark-192.png">
  <title><?= e($pageTitle ?? 'MAZOOQ Tea — Pure Assam. Naturally Extraordinary.') ?></title>
  <meta name="description" content="<?= e($metaDesc) ?>">
  <meta property="og:title" content="<?= e($pageTitle ?? 'MAZOOQ Tea — Taste the Smile') ?>">
  <meta property="og:description" content="<?= e($metaDesc) ?>">
  <meta property="og:type" content="website">
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/brand/logo-mark-192.png">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=10">
  <style>
    @media (max-width: 480px) { .header-auth-lbl { display: none; } }
  </style>
</head>
<body class="storefront-body">

<?php if ($currentPage === 'index.php'): ?>
<div class="mz-splash no-print" id="mzSplashScreen" style="display:none;">
  <div class="mz-splash-inner">
    <div class="mz-splash-halo">
      <div class="mz-splash-ring"></div>
      <div class="mz-splash-ring-2"></div>
      <img src="<?= BASE_URL ?>/assets/images/brand/logo-full.png" alt="MAZOOQ Tea" style="height:118px; width:auto; position:relative; z-index:2;">
    </div>
    <p class="mz-splash-title">A taste of Assam. A smile in every cup.</p>
    <div class="mz-splash-dots"><span></span><span></span><span></span></div>
  </div>
</div>
<script>
(function(){
  var sp = document.getElementById('mzSplashScreen');
  if (!sp) return;
  if (!sessionStorage.getItem('mz_store_splashed')) {
    sp.style.display = 'grid';
    sessionStorage.setItem('mz_store_splashed', '1');
    setTimeout(function(){
      sp.classList.add('hide');
      setTimeout(function(){ sp.remove(); }, 600);
    }, 1700);
  }
})();
</script>
<?php endif; ?>

<div class="topbar-promo no-print">
  <div class="container">
    <div style="display:flex; align-items:center; gap:10px;">
      <span style="display:inline-flex; align-items:center; gap:6px;"><?= mz_icon('leaf', 14) ?> <?= e($annCms['title']) ?></span>
      <?php if ($activeRef): ?>
        <span style="background:rgba(217,169,46,0.2); color:var(--mz-gold); padding:2px 10px; border-radius:999px; font-weight:700; font-size:11.5px;">
          Partner Code: <?= e($activeRef) ?>
        </span>
      <?php endif; ?>
    </div>
    <div class="topbar-links">
      <a href="<?= BASE_URL ?>/track-order.php">Track Order</a>
      <a href="<?= BASE_URL ?>/partner/">Partner App</a>
      <a href="<?= BASE_URL ?>/admin/">Business Admin</a>
    </div>
  </div>
</div>

<header class="site-header no-print">
  <div class="container header-inner">
    <a href="<?= BASE_URL ?>/" class="brand-logo">
      <img src="<?= BASE_URL ?>/assets/images/brand/logo-mark.png" alt="MAZOOQ" style="height:38px; width:auto;">
      <div class="brand-logo-text">
        <img src="<?= BASE_URL ?>/assets/images/brand/logo-wordmark.png" alt="MAZOOQ" style="height:20px; width:auto;">
        <span class="brand-tag" style="margin-top:3px;">TASTE THE SMILE</span>
      </div>
    </a>

    <nav class="nav-links">
      <a href="<?= BASE_URL ?>/" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a>
      <a href="<?= BASE_URL ?>/shop.php" class="<?= $currentPage === 'shop.php' ? 'active' : '' ?>">Shop</a>
      <a href="<?= BASE_URL ?>/category.php" class="<?= $currentPage === 'category.php' ? 'active' : '' ?>">Tea Collections</a>
      <a href="<?= BASE_URL ?>/about.php" class="<?= $currentPage === 'about.php' ? 'active' : '' ?>">About MAZOOQ</a>
      <a href="<?= BASE_URL ?>/contact.php" class="<?= $currentPage === 'contact.php' ? 'active' : '' ?>">Contact</a>
    </nav>

    <div class="header-search">
      <form action="<?= BASE_URL ?>/shop.php" method="get">
        <input type="text" name="q" id="liveSearchInput" autocomplete="off" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Search Assam tea, CTC, dust...">
        <button type="submit" aria-label="Search"><?= mz_icon('search', 14) ?></button>
      </form>
      <div class="search-dropdown" id="liveSearchDropdown"></div>
    </div>

    <div class="header-actions">
      <a href="<?= BASE_URL ?>/wishlist.php" class="icon-btn header-wish-btn" title="Wishlist" aria-label="Wishlist">
        <?= mz_icon('heart', 16) ?>
        <span class="cart-badge" id="headerWishCount" style="background:rgba(255,255,255,0.2); color:#fff;"><?= count($wishlistIds) ?></span>
      </a>

      <?php if (!empty($_SESSION['customer_id'])):
        $custUnread = (int)db()->query("SELECT COUNT(*) FROM customer_notifications WHERE customer_id=" . (int)$_SESSION['customer_id'] . " AND is_read=0")->fetchColumn();
      ?>
        <div style="position:relative;">
          <button type="button" class="icon-btn" id="notifBellBtn" onclick="toggleNotifPanel()" aria-label="Notifications">
            <?= mz_icon('bell', 16) ?>
            <?php if ($custUnread > 0): ?><span class="cart-badge notif-pulse" id="headerNotifCount"><?= $custUnread ?></span><?php endif; ?>
          </button>
          <div class="notif-dropdown" id="notifDropdown">
            <div style="padding:12px 14px; background:var(--mz-green); color:#fff; display:flex; justify-content:space-between; align-items:center;">
              <strong style="font-size:13.5px;">Notifications</strong>
              <button type="button" onclick="markAllNotifsRead()" style="background:none; border:none; color:var(--mz-gold); font-size:11.5px; font-weight:700; cursor:pointer;">Mark all read</button>
            </div>
            <div id="notifListBody" style="max-height:310px; overflow-y:auto; padding:8px;">
              <div style="padding:18px; text-align:center; font-size:12.5px; color:var(--mz-muted);">Loading...</div>
            </div>
          </div>
        </div>
        <a href="<?= BASE_URL ?>/account.php" class="icon-btn">
          <?= mz_icon('user', 16) ?>
          <span class="header-auth-lbl"><?= e(explode(' ', $_SESSION['customer_name'] ?? 'Account')[0]) ?></span>
        </a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/login.php" class="icon-btn">
          <?= mz_icon('user', 16) ?>
          <span class="header-auth-lbl">Sign In</span>
        </a>
      <?php endif; ?>

      <button type="button" class="icon-btn" onclick="openCartDrawer()">
        <?= mz_icon('cart', 16) ?>
        <span class="cart-badge" id="headerCartCount"><?= (int)$cartData['count'] ?></span>
      </button>
    </div>
  </div>
</header>

<?php if ($flash = get_flash()): ?>
  <div class="container" style="margin-top:16px;">
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
  </div>
<?php endif; ?>
