    </main>
  </div>
</div>

<div class="toast-msg no-print" id="adminToastMsg"></div>

<script>
window.MAZOOQ_BASE = <?= json_encode(BASE_URL) ?>;
if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register(window.MAZOOQ_BASE + '/sw.js').catch(() => {});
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
