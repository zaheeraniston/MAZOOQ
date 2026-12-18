    </main>
  </div>
</div>

<div class="toast-msg no-print" id="adminToastMsg"></div>

<!-- Admin PWA Download & Install Modal -->
<div class="modal-overlay no-print" id="adminPwaInstallModal">
  <div class="modal-box" style="max-width:400px;">
    <div style="background:#0B2A1B; color:#fff; padding:18px 22px; display:flex; justify-content:space-between; align-items:center;">
      <div style="display:flex; align-items:center; gap:10px;">
        <img src="<?= BASE_URL ?>/assets/images/brand/logo-mark-192.png" width="36" height="36" style="border-radius:9px;">
        <div>
          <strong style="font-size:16px; display:block;">Install MAZOOQ Admin</strong>
          <span style="font-size:11.5px; color:#D5E2DA;">Business Control App</span>
        </div>
      </div>
      <button type="button" onclick="document.getElementById('adminPwaInstallModal').classList.remove('open')" style="background:none; border:none; color:#fff; font-size:22px; cursor:pointer;">&times;</button>
    </div>
    <div style="padding:20px 22px; font-size:13.5px; color:var(--mz-text); line-height:1.6;">
      <div id="admDownloadProgWrap" style="display:none; padding:6px 0 4px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
          <span id="admDownloadStatus" style="font-size:13px; font-weight:600; color:var(--mz-green);">Downloading app...</span>
          <strong id="admDownloadPct" style="font-size:14px; color:var(--mz-green);">0%</strong>
        </div>
        <div style="width:100%; height:10px; background:#E5E7EB; border-radius:999px; overflow:hidden;">
          <div id="admDownloadBar" style="width:0%; height:100%; background:linear-gradient(90deg, #103C27, #D9A92E); border-radius:999px; transition:width 0.18s ease;"></div>
        </div>
        <div style="font-size:11.5px; color:var(--mz-muted); margin-top:8px;">Preparing MAZOOQ Admin App package...</div>
      </div>
      <div id="admNativeBtnWrap" style="display:none; text-align:center; padding:6px 0;">
        <div style="font-size:14px; font-weight:700; color:var(--mz-green); margin-bottom:4px;">Download Complete (100%)</div>
        <div style="font-size:12.5px; color:var(--mz-muted); margin-bottom:14px;">Tap below to install MAZOOQ Admin App on your device.</div>
        <button type="button" class="btn btn-primary btn-sm btn-block" onclick="window.mzConfirmNativeInstall()">Install App Now</button>
      </div>
      <div id="admFallbackWrap">
        <div id="admIosSteps" style="display:none;">
          <strong>For iPhone / iPad (Safari):</strong>
          <ol style="padding-left:18px; margin:8px 0 0;">
            <li>Tap the <strong>Share</strong> icon at the bottom of Safari.</li>
            <li>Scroll down and tap <strong>Add to Home Screen</strong>.</li>
            <li>Tap <strong>Add</strong> in the top-right corner.</li>
          </ol>
        </div>
        <div id="admAndroidSteps">
          <strong>For Android / Chrome / Desktop:</strong>
          <ol style="padding-left:18px; margin:8px 0 0;">
            <li>Tap the browser menu (<strong>⋮</strong>) or address-bar install icon.</li>
            <li>Tap <strong>Install app</strong> or <strong>Add to Home screen</strong>.</li>
            <li>Confirm <strong>Install</strong> to launch like a native app.</li>
          </ol>
        </div>
        <button type="button" class="btn btn-primary btn-sm btn-block" style="margin-top:16px;" onclick="document.getElementById('adminPwaInstallModal').classList.remove('open')">Got It</button>
      </div>
    </div>
  </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/pwa_install.js?v=2"></script>
<script>
window.MAZOOQ_BASE = <?= json_encode(BASE_URL) ?>;
if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register(window.MAZOOQ_BASE + '/admin/sw.js').catch(() => {});
}
if (window.mzIsStandalonePwa && window.mzIsStandalonePwa()) {
  document.getElementById('adminPwaInstallBtn')?.style.setProperty('display', 'none');
}
function triggerAdminPwaInstall() {
  window.mzStartPwaInstall({
    appName: 'MAZOOQ Admin App',
    modalId: 'adminPwaInstallModal',
    progressWrapId: 'admDownloadProgWrap',
    progressBarId: 'admDownloadBar',
    progressPctId: 'admDownloadPct',
    progressStatusId: 'admDownloadStatus',
    nativeBtnWrapId: 'admNativeBtnWrap',
    fallbackWrapId: 'admFallbackWrap',
    iosStepsId: 'admIosSteps',
    androidStepsId: 'admAndroidSteps',
    installBtnId: 'adminPwaInstallBtn',
    cacheName: 'mazooq-admin-v1',
    assets: [
      window.MAZOOQ_BASE + '/admin/index.php',
      window.MAZOOQ_BASE + '/assets/css/style.css?v=7',
      window.MAZOOQ_BASE + '/assets/images/brand/logo-mark-192.png',
      window.MAZOOQ_BASE + '/assets/images/brand/logo-mark-512.png'
    ],
    onInstalled: () => showAdminToast('MAZOOQ Admin App installed!')
  });
}

function showAdminToast(msg) {
  const el = document.getElementById('adminToastMsg');
  if (!el) return;
  el.textContent = msg;
  el.style.display = 'block';
  clearTimeout(window._admToastTimer);
  window._admToastTimer = setTimeout(() => { el.style.display = 'none'; }, 4000);
}

function fireAdminOsNotification(title, body, link) {
  if (!('Notification' in window) || Notification.permission !== 'granted') return;
  const targetUrl = link ? (window.MAZOOQ_BASE + '/' + link.replace(/^\/+/, '')) : (window.MAZOOQ_BASE + '/admin/orders.php');
  const opts = {
    body: body,
    icon: window.MAZOOQ_BASE + '/assets/images/brand/logo-mark-192.png',
    badge: window.MAZOOQ_BASE + '/assets/images/brand/logo-mark-192.png',
    data: { url: targetUrl }
  };
  if (navigator.serviceWorker && navigator.serviceWorker.controller) {
    navigator.serviceWorker.ready.then(reg => reg.showNotification(title, opts)).catch(() => new Notification(title, opts));
  } else {
    new Notification(title, opts);
  }
}

async function requestAdminNotifPermission() {
  if (!('Notification' in window)) return;
  const perm = await Notification.requestPermission();
  document.getElementById('adminNotifPermBar')?.remove();
  if (perm === 'granted') {
    showAdminToast('Admin Order & KYC Alerts enabled');
    fireAdminOsNotification('MAZOOQ Business Alerts Active', 'You will receive instant notifications whenever a new order arrives.', 'admin/orders.php');
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if ('Notification' in window && Notification.permission === 'default' && !sessionStorage.getItem('mz_adm_notif_asked')) {
    const bar = document.createElement('div');
    bar.id = 'adminNotifPermBar';
    bar.className = 'no-print';
    bar.style.cssText = 'position:fixed; bottom:20px; right:20px; max-width:410px; background:#0B2A1B; color:#fff; border:1px solid rgba(217,169,46,0.55); border-radius:14px; padding:13px 16px; z-index:260; display:flex; align-items:center; justify-content:space-between; gap:12px; box-shadow:0 16px 36px rgba(0,0,0,0.28);';
    bar.innerHTML = `
      <div style="font-size:12.5px; line-height:1.35;">
        <strong style="color:#D9A92E; display:block;">Enable New Order Alerts</strong>
        <span>Receive instant desktop & mobile notifications when orders arrive.</span>
      </div>
      <div style="display:flex; gap:6px; flex-shrink:0;">
        <button type="button" onclick="requestAdminNotifPermission()" class="btn btn-gold btn-sm" style="padding:6px 12px; min-height:34px;">Allow</button>
        <button type="button" onclick="sessionStorage.setItem('mz_adm_notif_asked','1'); this.closest('#adminNotifPermBar').remove();" style="background:none; border:none; color:#D5E2DA; font-size:18px; cursor:pointer;">&times;</button>
      </div>
    `;
    document.body.appendChild(bar);
  }

  let lastAdminNotifId = parseInt(localStorage.getItem('mz_adm_last_notif_id') || '0', 10);
  const pollAdminNotifs = async () => {
    try {
      const res = await fetch(window.MAZOOQ_BASE + '/admin/api_notifications.php');
      if (!res.ok) return;
      const data = await res.json();
      if (!data.ok || !data.items) return;
      const badge = document.getElementById('adminNotifCount');
      if (badge) {
        badge.textContent = data.unread;
        badge.style.display = data.unread > 0 ? 'inline-grid' : 'none';
      }
      const newest = data.items[0];
      if (newest && newest.is_read == 0 && parseInt(newest.id, 10) > lastAdminNotifId) {
        lastAdminNotifId = parseInt(newest.id, 10);
        localStorage.setItem('mz_adm_last_notif_id', String(lastAdminNotifId));
        showAdminToast(newest.title + ' — ' + newest.message);
        fireAdminOsNotification(newest.title, newest.message, newest.link);
      }
    } catch (e) {}
  };
  setTimeout(pollAdminNotifs, 2000);
  setInterval(pollAdminNotifs, 10000);
});
</script>
</body>
</html>
