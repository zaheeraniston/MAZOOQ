<?php
require_once __DIR__ . '/../../includes/functions.php';
if (empty($_SESSION['salesman_id'])) {
    redirect(BASE_URL . '/partner/login.php');
}
$sid = (int)$_SESSION['salesman_id'];
$stmt = db()->prepare("SELECT * FROM salesmen WHERE id = ?");
$stmt->execute([$sid]);
$salesman = $stmt->fetch();
if (!$salesman) {
    unset($_SESSION['salesman_id']);
    redirect(BASE_URL . '/partner/login.php');
}
$curPwaPage = basename($_SERVER['PHP_SELF']);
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
  <link rel="manifest" href="<?= BASE_URL ?>/partner/manifest.json?v=3">
  <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/images/brand/logo-mark-192.png">
  <title><?= e($pwaTitle ?? 'MAZOOQ Partner App') ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=7">
  <style>
    body { padding-bottom: 78px; background: var(--mz-cream); }
    .pwa-header { background:var(--mz-green); color:#fff; padding:14px 20px; position:sticky; top:0; z-index:60; box-shadow:0 4px 16px rgba(9,39,24,0.18); }
    .pwa-header-inner { max-width:960px; margin:0 auto; display:flex; justify-content:space-between; align-items:center; gap:12px; }
    .pwa-container { max-width:960px; margin:0 auto; padding:20px; }
    .pwa-bottom-nav { position:fixed; bottom:0; left:0; right:0; background:#fff; border-top:1px solid var(--mz-border); display:grid; grid-template-columns:repeat(5,1fr); z-index:80; box-shadow:0 -6px 24px rgba(14,58,36,0.08); }
    .pwa-bottom-nav a { display:flex; flex-direction:column; align-items:center; justify-content:center; padding:10px 4px; font-size:11px; font-weight:600; color:var(--mz-muted); gap:3px; }
    .pwa-bottom-nav a.active { color:var(--mz-green); font-weight:800; background:var(--mz-green-soft); }
    .wallet-hero { background:linear-gradient(135deg,#092718,#185134); color:#fff; border-radius:20px; padding:22px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; margin-bottom:18px; }
  </style>
</head>
<body class="pwa-body">
<?php if (empty($_SESSION['pwa_splashed'])): $_SESSION['pwa_splashed'] = 1; ?>
<div id="pwaSplash" style="position:fixed; inset:0; background:#0B2A1B; z-index:999; display:grid; place-items:center; text-align:center; color:#fff; transition:opacity .45s ease;">
  <div>
    <img src="<?= BASE_URL ?>/assets/images/brand/logo-full.png" alt="MAZOOQ" style="height:130px; width:auto; margin:0 auto 14px;">
    <div style="font-size:12px; color:#D5E2DA; letter-spacing:0.16em;">PARTNER APP</div>
  </div>
</div>
<script>setTimeout(()=>{ const s=document.getElementById('pwaSplash'); if(s){ s.style.opacity='0'; setTimeout(()=>s.remove(),450); } }, 650);</script>
<?php endif; ?>
<header class="pwa-header">
  <div class="pwa-header-inner">
    <a href="<?= BASE_URL ?>/partner/" class="brand-logo">
      <img src="<?= BASE_URL ?>/assets/images/brand/logo-mark.png" alt="MAZOOQ" style="height:32px; width:auto;">
      <div class="brand-logo-text">
        <img src="<?= BASE_URL ?>/assets/images/brand/logo-wordmark.png" alt="MAZOOQ" style="height:17px; width:auto;">
        <span class="brand-tag" style="margin-top:3px;">PARTNER APP</span>
      </div>
    </a>
    <?php $partnerUnread = (int)db()->query("SELECT COUNT(*) FROM partner_notifications WHERE salesman_id = $sid AND is_read = 0")->fetchColumn(); ?>
    <div style="display:flex; align-items:center; gap:8px;">
      <div style="position:relative;">
        <button type="button" id="partnerNotifBellBtn" onclick="togglePartnerNotifPanel()" class="icon-btn" style="padding:6px 9px; min-height:32px;" aria-label="Notifications">
          <?= mz_icon('bell', 15) ?>
          <span class="cart-badge notif-pulse" id="partnerNotifCount" style="min-width:16px; height:16px; font-size:10px; <?= $partnerUnread > 0 ? '' : 'display:none;' ?>"><?= $partnerUnread ?></span>
        </button>
        <div class="notif-dropdown" id="partnerNotifDropdown">
          <div style="padding:12px 14px; background:var(--mz-green); color:#fff; display:flex; justify-content:space-between; align-items:center;">
            <strong style="font-size:13.5px;">Partner Notifications</strong>
            <button type="button" onclick="markPartnerNotifsRead()" style="background:none; border:none; color:var(--mz-gold); font-size:11.5px; font-weight:700; cursor:pointer;">Mark all read</button>
          </div>
          <div id="partnerNotifListBody" style="max-height:300px; overflow-y:auto; padding:8px;">
            <div style="padding:18px; text-align:center; font-size:12.5px; color:var(--mz-muted);">Loading...</div>
          </div>
        </div>
      </div>
      <button type="button" id="pwaInstallBtn" onclick="triggerPwaInstall()" class="btn btn-gold btn-sm" style="padding:6px 11px; font-size:11.5px; min-height:32px; border-radius:999px;">
        <?= mz_icon('download', 13) ?> <span>Download App</span>
      </button>
      <span class="badge <?= status_badge_class($salesman['kyc_status']) ?>" style="font-size:11px;">KYC: <?= e($salesman['kyc_status']) ?></span>
      <a href="<?= BASE_URL ?>/partner/login.php?logout=1" style="color:#FCA5A5; font-size:12.5px; font-weight:600;">Logout</a>
    </div>
  </div>
</header>

<main class="pwa-container">
  <?php if ($salesman['kyc_status'] !== 'approved'): ?>
    <div class="alert alert-info">
      Your KYC status is currently <strong><?= e($salesman['kyc_status']) ?></strong>. Referral links and payouts activate once Admin approves your KYC.
    </div>
  <?php endif; ?>
  <?php if ($flash = get_flash()): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
  <?php endif; ?>
