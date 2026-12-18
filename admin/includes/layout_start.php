<?php
require_once __DIR__ . '/../../includes/functions.php';
if (empty($_SESSION['admin_id'])) {
    redirect(BASE_URL . '/admin/login.php');
}
$curAdminPage = basename($_SERVER['PHP_SELF']);
$pendingOrders = (int)db()->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('pending','processing')")->fetchColumn();
$pendingKyc = (int)db()->query("SELECT COUNT(*) FROM salesmen WHERE kyc_status = 'pending'")->fetchColumn();
$pendingPayouts = (int)db()->query("SELECT COUNT(*) FROM withdrawal_requests WHERE status = 'pending'")->fetchColumn();
$unreadNotifs = (int)db()->query("SELECT COUNT(*) FROM notifications WHERE is_read = 0")->fetchColumn();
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
  <link rel="manifest" href="<?= BASE_URL ?>/admin/manifest.json?v=3">
  <title><?= e($adminTitle ?? 'MAZOOQ Business — Admin Panel') ?></title>
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/brand/logo-mark-192.png">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=7">
  <style>
    .admin-shell { display:flex; min-height:100vh; }
    .admin-sidebar { width:256px; background:#0B2A1B; color:#D5E2DA; flex-shrink:0; display:flex; flex-direction:column; padding:16px 12px; position:sticky; top:0; height:100vh; overflow-y:auto; z-index:120; transition:all .22s ease; }
    .admin-sidebar.collapsed { width:72px; }
    .admin-sidebar.collapsed .nav-text, .admin-sidebar.collapsed .brand-logo-text, .admin-sidebar.collapsed .nav-pill, .admin-sidebar.collapsed .nav-group-lbl { display:none; }
    .nav-group-lbl { font-size:10px; text-transform:uppercase; letter-spacing:0.1em; color:#7BA08B; padding:10px 10px 4px; font-weight:700; }
    .admin-nav a { display:flex; align-items:center; justify-content:space-between; padding:8.5px 11px; border-radius:9px; font-size:13px; font-weight:600; color:#D5E2DA; margin-bottom:2px; transition:all .16s; }
    .admin-nav a .nav-lbl { display:inline-flex; align-items:center; gap:9px; white-space:nowrap; }
    .admin-nav a:hover { background:rgba(255,255,255,0.08); color:#fff; }
    .admin-nav a.active { background:var(--mz-gold); color:var(--mz-green-deep); }
    .nav-pill { background:rgba(255,255,255,0.16); color:#fff; font-size:10.5px; padding:1px 7px; border-radius:999px; }
    .admin-nav a.active .nav-pill { background:var(--mz-green-deep); color:var(--mz-gold); }
    .admin-main { flex:1; min-width:0; display:flex; flex-direction:column; }
    .admin-topbar { background:#fff; border-bottom:1px solid var(--mz-border); padding:12px 24px; display:flex; justify-content:space-between; align-items:center; gap:14px; position:sticky; top:0; z-index:40; }
    .admin-menu-btn { background:var(--mz-cream); border:1px solid var(--mz-border); border-radius:9px; padding:7px 9px; cursor:pointer; color:var(--mz-green); display:inline-flex; align-items:center; }
    .admin-backdrop { display:none; position:fixed; inset:0; background:rgba(11,42,27,0.55); z-index:110; }
    .admin-content { padding:24px; flex:1; }
    .kpi-grid { display:grid; grid-template-columns:repeat(4, 1fr); gap:14px; margin-bottom:20px; }
    .kpi-card { background:#fff; border:1px solid var(--mz-border); border-radius:14px; padding:16px; display:flex; justify-content:space-between; align-items:flex-start; }
    .kpi-label { font-size:12px; color:var(--mz-muted); font-weight:600; margin-bottom:5px; }
    .kpi-val { font-size:22px; font-weight:700; color:var(--mz-green); }
    @media (max-width: 1150px) { .kpi-grid { grid-template-columns:repeat(2, 1fr); } }
    @media (max-width: 960px) {
      .admin-content > div[style*="grid-template-columns"] { grid-template-columns: 1fr !important; }
      .admin-topbar form { display: none !important; }
      .admin-topbar .admin-user-lbl { display: none; }
    }
    @media (max-width: 860px) {
      .admin-sidebar { position:fixed; left:0; top:0; bottom:0; transform:translateX(-100%); }
      .admin-sidebar.open { transform:translateX(0); }
      .admin-backdrop.open { display:block; }
      .admin-content { padding:14px; }
      .admin-topbar { padding:10px 14px; }
    }
  </style>
</head>
<body>
<div class="admin-backdrop" id="adminBackdrop" onclick="toggleAdminMobile(false)"></div>
<div class="admin-shell">
  <aside class="admin-sidebar" id="adminSidebar">
    <a href="<?= BASE_URL ?>/admin/" class="brand-logo" style="padding:4px 8px 14px; border-bottom:1px solid rgba(255,255,255,0.1); margin-bottom:8px;">
      <img src="<?= BASE_URL ?>/assets/images/brand/logo-mark.png" alt="MAZOOQ" style="height:32px; width:auto;">
      <div class="brand-logo-text">
        <img src="<?= BASE_URL ?>/assets/images/brand/logo-wordmark.png" alt="MAZOOQ" style="height:17px; width:auto;">
        <span class="brand-tag" style="margin-top:3px;">BUSINESS ADMIN</span>
      </div>
    </a>
    <nav class="admin-nav">
      <div class="nav-group-lbl">Core</div>
      <a href="<?= BASE_URL ?>/admin/index.php" class="<?= $curAdminPage === 'index.php' ? 'active' : '' ?>"><span class="nav-lbl"><?= mz_icon('home', 15) ?> <span class="nav-text">Dashboard</span></span></a>
      <a href="<?= BASE_URL ?>/admin/orders.php" class="<?= $curAdminPage === 'orders.php' ? 'active' : '' ?>"><span class="nav-lbl"><?= mz_icon('package', 15) ?> <span class="nav-text">Orders</span></span><?php if($pendingOrders): ?><span class="nav-pill"><?= $pendingOrders ?></span><?php endif; ?></a>
      <a href="<?= BASE_URL ?>/admin/products.php" class="<?= $curAdminPage === 'products.php' ? 'active' : '' ?>"><span class="nav-lbl"><?= mz_icon('leaf', 15) ?> <span class="nav-text">Products</span></span></a>
      <a href="<?= BASE_URL ?>/admin/categories.php" class="<?= $curAdminPage === 'categories.php' ? 'active' : '' ?>"><span class="nav-lbl"><?= mz_icon('tag', 15) ?> <span class="nav-text">Categories</span></span></a>
      <a href="<?= BASE_URL ?>/admin/inventory.php" class="<?= $curAdminPage === 'inventory.php' ? 'active' : '' ?>"><span class="nav-lbl"><?= mz_icon('clipboard', 15) ?> <span class="nav-text">Inventory</span></span></a>
      <a href="<?= BASE_URL ?>/admin/customers.php" class="<?= $curAdminPage === 'customers.php' ? 'active' : '' ?>"><span class="nav-lbl"><?= mz_icon('user', 15) ?> <span class="nav-text">Customers</span></span></a>

      <div class="nav-group-lbl">Partners & Finance</div>
      <a href="<?= BASE_URL ?>/admin/salesmen.php" class="<?= $curAdminPage === 'salesmen.php' ? 'active' : '' ?>"><span class="nav-lbl"><?= mz_icon('users', 15) ?> <span class="nav-text">Salesmen & KYC</span></span><?php if($pendingKyc): ?><span class="nav-pill"><?= $pendingKyc ?></span><?php endif; ?></a>
      <a href="<?= BASE_URL ?>/admin/payouts.php" class="<?= $curAdminPage === 'payouts.php' ? 'active' : '' ?>"><span class="nav-lbl"><?= mz_icon('wallet', 15) ?> <span class="nav-text">Commissions & Payouts</span></span><?php if($pendingPayouts): ?><span class="nav-pill"><?= $pendingPayouts ?></span><?php endif; ?></a>
      <a href="<?= BASE_URL ?>/admin/coupons.php" class="<?= $curAdminPage === 'coupons.php' ? 'active' : '' ?>"><span class="nav-lbl"><?= mz_icon('percent', 15) ?> <span class="nav-text">Coupons & Offers</span></span></a>
      <a href="<?= BASE_URL ?>/admin/shipping.php" class="<?= $curAdminPage === 'shipping.php' ? 'active' : '' ?>"><span class="nav-lbl"><?= mz_icon('truck', 15) ?> <span class="nav-text">Shipping & Delivery</span></span></a>
      <a href="<?= BASE_URL ?>/admin/indiapost.php" class="<?= $curAdminPage === 'indiapost.php' ? 'active' : '' ?>"><span class="nav-lbl"><?= mz_icon('package', 15) ?> <span class="nav-text">India Post API</span></span></a>
      <a href="<?= BASE_URL ?>/admin/reports.php" class="<?= $curAdminPage === 'reports.php' ? 'active' : '' ?>"><span class="nav-lbl"><?= mz_icon('chart', 15) ?> <span class="nav-text">Reports & BI</span></span></a>

      <div class="nav-group-lbl">Content & System</div>
      <a href="<?= BASE_URL ?>/admin/reviews.php" class="<?= $curAdminPage === 'reviews.php' ? 'active' : '' ?>"><span class="nav-lbl"><?= mz_icon('star', 15) ?> <span class="nav-text">Reviews</span></span></a>
      <a href="<?= BASE_URL ?>/admin/content.php" class="<?= $curAdminPage === 'content.php' ? 'active' : '' ?>"><span class="nav-lbl"><?= mz_icon('file-text', 15) ?> <span class="nav-text">Website Content</span></span></a>
      <a href="<?= BASE_URL ?>/admin/notifications.php" class="<?= $curAdminPage === 'notifications.php' ? 'active' : '' ?>"><span class="nav-lbl"><?= mz_icon('bell', 15) ?> <span class="nav-text">Notifications</span></span><?php if($unreadNotifs): ?><span class="nav-pill"><?= $unreadNotifs ?></span><?php endif; ?></a>
      <a href="<?= BASE_URL ?>/admin/settings.php" class="<?= $curAdminPage === 'settings.php' ? 'active' : '' ?>"><span class="nav-lbl"><?= mz_icon('settings', 15) ?> <span class="nav-text">Settings & Logs</span></span></a>
    </nav>
    <div style="margin-top:auto; padding-top:12px; border-top:1px solid rgba(255,255,255,0.12); font-size:12px;">
      <a href="<?= BASE_URL ?>/" target="_blank" style="display:block; color:var(--mz-gold); margin-bottom:6px;" class="nav-text">View Storefront →</a>
      <a href="<?= BASE_URL ?>/admin/login.php?logout=1" style="display:block; color:#FCA5A5;" class="nav-text">Sign Out</a>
    </div>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <div style="display:flex; align-items:center; gap:12px;">
        <button type="button" class="admin-menu-btn" onclick="handleSidebarToggle()" aria-label="Menu"><?= mz_icon('menu', 18) ?></button>
        <div>
          <strong style="font-size:16px; color:var(--mz-green);"><?= e($adminHeading ?? 'Dashboard') ?></strong>
          <div style="font-size:11px; color:var(--mz-muted);"><?= date('D, d M Y') ?></div>
        </div>
      </div>

      <form action="<?= BASE_URL ?>/admin/orders.php" method="get" style="flex:1; max-width:300px; display:flex; gap:6px;">
        <input type="text" name="q" class="form-control" style="padding:7px 12px; font-size:13px;" placeholder="Global search orders, customers...">
      </form>

      <div style="display:flex; align-items:center; gap:10px; font-size:13px;">
        <button type="button" id="adminPwaInstallBtn" onclick="triggerAdminPwaInstall()" class="btn btn-gold btn-sm" style="padding:6px 12px; font-size:12px;">Install App</button>
        <a href="<?= BASE_URL ?>/admin/notifications.php" class="btn btn-outline btn-sm" style="position:relative;">
          <?= mz_icon('bell', 15) ?>
          <span class="cart-badge notif-pulse" id="adminNotifCount" style="width:17px; height:17px; font-size:10px; <?= $unreadNotifs > 0 ? '' : 'display:none;' ?>"><?= $unreadNotifs ?></span>
        </a>
        <span class="admin-user-lbl" style="color:var(--mz-muted);"><strong><?= e($_SESSION['admin_name'] ?? 'Admin') ?></strong></span>
        <a href="<?= BASE_URL ?>/admin/login.php?logout=1" class="btn btn-outline btn-sm">Logout</a>
      </div>
    </header>
    <main class="admin-content">
      <?php if ($flash = get_flash()): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
      <?php endif; ?>
<script>
function toggleAdminMobile(open) {
  document.getElementById('adminSidebar').classList.toggle('open', open);
  document.getElementById('adminBackdrop').classList.toggle('open', open);
}
function handleSidebarToggle() {
  if (window.innerWidth <= 860) {
    toggleAdminMobile(!document.getElementById('adminSidebar').classList.contains('open'));
  } else {
    document.getElementById('adminSidebar').classList.toggle('collapsed');
  }
}
</script>
