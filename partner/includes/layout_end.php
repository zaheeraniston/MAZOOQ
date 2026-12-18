</main>

<nav class="pwa-bottom-nav">
  <a href="<?= BASE_URL ?>/partner/index.php" class="<?= $curPwaPage === 'index.php' ? 'active' : '' ?>">
    <?= mz_icon('home', 19) ?><span>Home</span>
  </a>
  <a href="<?= BASE_URL ?>/partner/orders.php" class="<?= $curPwaPage === 'orders.php' ? 'active' : '' ?>">
    <?= mz_icon('package', 19) ?><span>Orders</span>
  </a>
  <a href="<?= BASE_URL ?>/partner/commission.php" class="<?= $curPwaPage === 'commission.php' ? 'active' : '' ?>">
    <?= mz_icon('percent', 19) ?><span>Commission</span>
  </a>
  <a href="<?= BASE_URL ?>/partner/wallet.php" class="<?= $curPwaPage === 'wallet.php' ? 'active' : '' ?>">
    <?= mz_icon('wallet', 19) ?><span>Wallet</span>
  </a>
  <a href="<?= BASE_URL ?>/partner/profile.php" class="<?= ($curPwaPage === 'profile.php' || $curPwaPage === 'ranking.php') ? 'active' : '' ?>">
    <?= mz_icon('user', 19) ?><span>Profile</span>
  </a>
</nav>

<div class="toast-msg" id="toastMsg"></div>

<!-- PWA Install Instructions Modal (iOS & Browser Fallback) -->
<div class="modal-overlay" id="pwaInstallModal">
  <div class="modal-box" style="max-width:400px;">
    <div style="background:#103C27; color:#fff; padding:20px 22px; display:flex; justify-content:space-between; align-items:center;">
      <div style="display:flex; align-items:center; gap:10px;">
        <img src="<?= BASE_URL ?>/assets/images/brand/logo-mark-192.png" width="36" height="36" style="border-radius:9px;">
        <div>
          <strong style="font-size:16px; display:block;">Install MAZOOQ Partner</strong>
          <span style="font-size:11.5px; color:#D5E2DA;">Add to your Home Screen</span>
        </div>
      </div>
      <button type="button" onclick="document.getElementById('pwaInstallModal').classList.remove('open')" style="background:none; border:none; color:#fff; font-size:22px; cursor:pointer;">&times;</button>
    </div>
    <div style="padding:20px 22px; font-size:13.5px; color:var(--mz-text); line-height:1.6;">
      <div id="pwaDownloadProgWrap" style="display:none; padding:6px 0 4px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
          <span id="pwaDownloadStatus" style="font-size:13px; font-weight:600; color:var(--mz-green);">Downloading app...</span>
          <strong id="pwaDownloadPct" style="font-size:14px; color:var(--mz-green);">0%</strong>
        </div>
        <div style="width:100%; height:10px; background:#E5E7EB; border-radius:999px; overflow:hidden;">
          <div id="pwaDownloadBar" style="width:0%; height:100%; background:linear-gradient(90deg, #103C27, #D9A92E); border-radius:999px; transition:width 0.18s ease;"></div>
        </div>
        <div style="font-size:11.5px; color:var(--mz-muted); margin-top:8px;">Preparing offline-ready Partner App package...</div>
      </div>
      <div id="pwaNativeBtnWrap" style="display:none; text-align:center; padding:6px 0;">
        <div style="font-size:14px; font-weight:700; color:var(--mz-green); margin-bottom:4px;">Download Complete (100%)</div>
        <div style="font-size:12.5px; color:var(--mz-muted); margin-bottom:14px;">Tap below to install MAZOOQ Partner App on your device.</div>
        <button type="button" class="btn btn-primary btn-sm btn-block" onclick="window.mzConfirmNativeInstall()">Install App Now</button>
      </div>
      <div id="pwaFallbackWrap">
        <div id="pwaIosSteps" style="display:none;">
          <strong>For iPhone / iPad (Safari):</strong>
          <ol style="padding-left:18px; margin:8px 0 0;">
            <li>Tap the <strong>Share</strong> icon at the bottom of Safari.</li>
            <li>Scroll down and tap <strong>Add to Home Screen</strong>.</li>
            <li>Tap <strong>Add</strong> in the top-right corner.</li>
          </ol>
        </div>
        <div id="pwaAndroidSteps">
          <strong>For Android / Chrome:</strong>
          <ol style="padding-left:18px; margin:8px 0 0;">
            <li>Tap the browser menu (<strong>⋮</strong>) in the top-right corner.</li>
            <li>Tap <strong>Install app</strong> or <strong>Add to Home screen</strong>.</li>
            <li>Confirm <strong>Install</strong> to launch like a native app.</li>
          </ol>
        </div>
        <button type="button" class="btn btn-primary btn-sm btn-block" style="margin-top:16px;" onclick="document.getElementById('pwaInstallModal').classList.remove('open')">Got It</button>
      </div>
    </div>
  </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/pwa_install.js?v=2"></script>
<script>
if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register('<?= BASE_URL ?>/partner/sw.js').catch(()=>{});
}

if (window.mzIsStandalonePwa && window.mzIsStandalonePwa()) {
  document.getElementById('pwaInstallBtn')?.style.setProperty('display', 'none');
}
function triggerPwaInstall() {
  window.mzStartPwaInstall({
    appName: 'MAZOOQ Partner App',
    modalId: 'pwaInstallModal',
    progressWrapId: 'pwaDownloadProgWrap',
    progressBarId: 'pwaDownloadBar',
    progressPctId: 'pwaDownloadPct',
    progressStatusId: 'pwaDownloadStatus',
    nativeBtnWrapId: 'pwaNativeBtnWrap',
    fallbackWrapId: 'pwaFallbackWrap',
    iosStepsId: 'pwaIosSteps',
    androidStepsId: 'pwaAndroidSteps',
    installBtnId: 'pwaInstallBtn',
    cacheName: 'mazooq-partner-v3',
    assets: [
      '<?= BASE_URL ?>/partner/offline.html',
      '<?= BASE_URL ?>/assets/css/style.css?v=7',
      '<?= BASE_URL ?>/assets/images/brand/logo-mark-192.png',
      '<?= BASE_URL ?>/assets/images/brand/logo-mark-512.png'
    ],
    onInstalled: () => showToast('MAZOOQ Partner App installed!')
  });
}
if ('Notification' in window && Notification.permission === 'default' && !sessionStorage.getItem('mz_pwa_notif')) {
  const bar = document.createElement('div');
  bar.style.cssText = 'position:fixed; bottom:74px; left:14px; right:14px; max-width:440px; margin:0 auto; background:#103C27; color:#fff; border:1px solid rgba(217,169,46,0.5); border-radius:14px; padding:12px 14px; z-index:260; display:flex; align-items:center; justify-content:space-between; gap:10px; box-shadow:0 16px 36px rgba(0,0,0,0.28);';
  bar.innerHTML = '<div style="font-size:12.5px;"><strong style="color:#D9A92E;display:block;">Enable Partner Alerts</strong><span>Get notified on new referral commissions & payouts.</span></div><div style="display:flex;gap:6px;"><button type="button" onclick="Notification.requestPermission().then(()=>this.closest(\'div[style]\').parentElement.remove())" class="btn btn-gold btn-sm" style="padding:6px 12px;min-height:34px;">Allow</button><button type="button" onclick="sessionStorage.setItem(\'mz_pwa_notif\',\'1\');this.closest(\'div[style]\').parentElement.remove()" style="background:none;border:none;color:#D5E2DA;font-size:18px;cursor:pointer;">&times;</button></div>';
  document.body.appendChild(bar);
}
function showToast(msg) {
  const el = document.getElementById('toastMsg');
  if (!el) return;
  el.textContent = msg;
  el.style.display = 'block';
  setTimeout(() => { el.style.display = 'none'; }, 3200);
}

const MZ_PARTNER_BASE = <?= json_encode(BASE_URL) ?>;
function firePartnerOsNotif(title, body, link) {
  if (!('Notification' in window) || Notification.permission !== 'granted') return;
  const target = link ? (MZ_PARTNER_BASE + '/' + link.replace(/^\/+/, '')) : (MZ_PARTNER_BASE + '/partner/index.php');
  const opts = { body, icon: MZ_PARTNER_BASE + '/assets/images/brand/logo-mark-192.png', badge: MZ_PARTNER_BASE + '/assets/images/brand/logo-mark-192.png', data: { url: target } };
  if (navigator.serviceWorker && navigator.serviceWorker.controller) {
    navigator.serviceWorker.ready.then(r => r.showNotification(title, opts)).catch(() => new Notification(title, opts));
  } else {
    new Notification(title, opts);
  }
}

function togglePartnerNotifPanel() {
  const drop = document.getElementById('partnerNotifDropdown');
  if (!drop) return;
  const opening = !drop.classList.contains('open');
  drop.classList.toggle('open', opening);
  if (opening) loadPartnerNotifs();
}

async function loadPartnerNotifs() {
  const body = document.getElementById('partnerNotifListBody');
  if (!body) return;
  const res = await fetch(MZ_PARTNER_BASE + '/partner/api_notifications.php');
  const data = await res.json();
  if (!data.items || data.items.length === 0) {
    body.innerHTML = '<div style="padding:22px 12px; text-align:center; font-size:13px; color:var(--mz-muted);">No notifications yet.</div>';
    return;
  }
  body.innerHTML = data.items.map(n => `
    <a href="${n.link ? MZ_PARTNER_BASE + '/' + n.link.replace(/^\/+/, '') : '#'}" class="notif-card ${n.is_read == 0 ? 'unread' : ''}">
      <div style="display:flex; justify-content:space-between; gap:8px; margin-bottom:2px;">
        <strong style="font-size:13px; color:var(--mz-green);">${n.title}</strong>
        ${n.is_read == 0 ? '<span style="width:8px;height:8px;border-radius:50%;background:#D9A92E;flex-shrink:0;margin-top:4px;"></span>' : ''}
      </div>
      <div style="font-size:12px; color:var(--mz-muted); line-height:1.4;">${n.message}</div>
    </a>
  `).join('');
}

async function markPartnerNotifsRead() {
  await fetch(MZ_PARTNER_BASE + '/partner/api_notifications.php?action=mark_read');
  const b = document.getElementById('partnerNotifCount');
  if (b) b.style.display = 'none';
  loadPartnerNotifs();
  showToast('All partner notifications marked as read');
}

document.addEventListener('click', (e) => {
  const drop = document.getElementById('partnerNotifDropdown');
  const btn = document.getElementById('partnerNotifBellBtn');
  if (drop && btn && !drop.contains(e.target) && !btn.contains(e.target)) drop.classList.remove('open');
});

let lastPartnerNotifId = parseInt(localStorage.getItem('mz_partner_last_notif_id') || '0', 10);
const pollPartnerNotifs = async () => {
  try {
    const res = await fetch(MZ_PARTNER_BASE + '/partner/api_notifications.php');
    if (!res.ok) return;
    const data = await res.json();
    if (!data.ok || !data.items) return;
    const b = document.getElementById('partnerNotifCount');
    if (b) {
      b.textContent = data.unread;
      b.style.display = data.unread > 0 ? 'inline-grid' : 'none';
    }
    const newest = data.items[0];
    if (newest && newest.is_read == 0 && parseInt(newest.id, 10) > lastPartnerNotifId) {
      lastPartnerNotifId = parseInt(newest.id, 10);
      localStorage.setItem('mz_partner_last_notif_id', String(lastPartnerNotifId));
      showToast(newest.title);
      firePartnerOsNotif(newest.title, newest.message, newest.link);
    }
  } catch (e) {}
};
setTimeout(pollPartnerNotifs, 2000);
setInterval(pollPartnerNotifs, 10000);
</script>
</body>
</html>
