function showToast(msg) {
  const el = document.getElementById('toastMsg');
  if (!el) return;
  el.textContent = msg;
  el.style.display = 'block';
  clearTimeout(window._toastTimer);
  window._toastTimer = setTimeout(() => { el.style.display = 'none'; }, 3000);
}

function selectVariant(btn) {
  const card = btn.closest('.product-card') || btn.closest('.product-detail-box');
  if (!card) return;
  card.querySelectorAll('.variant-pill').forEach(p => p.classList.remove('active'));
  btn.classList.add('active');

  const price = parseFloat(btn.dataset.price || 0);
  const mrp = parseFloat(btn.dataset.mrp || 0);
  const stock = parseInt(btn.dataset.stock || 0, 10);
  const vid = btn.dataset.variantId;
  const disc = (mrp > price) ? Math.round(((mrp - price) / mrp) * 100) : 0;

  const priceEl = card.querySelector('.price-now');
  const mrpEl = card.querySelector('.price-mrp');
  const discEl = card.querySelector('.discount-tag');
  const stockEl = card.querySelector('.stock-tag');
  const addBtn = card.querySelector('.add-to-cart-btn');
  const buyBtn = card.querySelector('.buy-now-btn');

  if (priceEl) priceEl.textContent = '₹' + price.toLocaleString('en-IN');
  if (mrpEl) mrpEl.textContent = mrp > price ? '₹' + mrp.toLocaleString('en-IN') : '';
  if (discEl) {
    discEl.textContent = disc > 0 ? (disc + '% OFF') : '';
    discEl.style.display = disc > 0 ? 'inline-block' : 'none';
  }
  if (stockEl) {
    if (stock <= 0) {
      stockEl.textContent = 'Out of Stock';
      stockEl.style.color = '#991B1B';
    } else if (stock <= 20) {
      stockEl.textContent = 'Low (' + stock + ')';
      stockEl.style.color = '#92400E';
    } else {
      stockEl.textContent = 'In Stock';
      stockEl.style.color = '#174B30';
    }
  }
  if (addBtn) {
    addBtn.dataset.variantId = vid;
    addBtn.disabled = stock <= 0;
  }
  if (buyBtn) {
    buyBtn.dataset.variantId = vid;
    buyBtn.disabled = stock <= 0;
  }
}

async function addToCart(variantId, qty = 1, goCheckout = false) {
  try {
    const res = await fetch(window.MAZOOQ_BASE + '/api/cart.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'add', variant_id: parseInt(variantId, 10), qty: parseInt(qty, 10) })
    });
    const data = await res.json();
    if (data.ok) {
      if (goCheckout) {
        window.location.href = window.MAZOOQ_BASE + '/checkout.php';
        return;
      }
      updateCartUI(data.cart);
      showToast('Added to your tea cart');
      openCartDrawer();
    } else {
      showToast(data.error || 'Could not add item');
    }
  } catch (e) {
    showToast('Network error adding to cart');
  }
}

async function toggleWishlist(productId, btn) {
  try {
    const res = await fetch(window.MAZOOQ_BASE + '/api/wishlist.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ product_id: parseInt(productId, 10) })
    });
    const data = await res.json();
    if (data.require_login) {
      showToast(data.error || 'Please sign in to save to wishlist');
      setTimeout(() => {
        window.location.href = data.login_url + '?next=' + encodeURIComponent(window.location.href);
      }, 900);
      return;
    }
    if (data.ok) {
      btn.classList.toggle('active', data.added);
      const wc = document.getElementById('headerWishCount');
      if (wc) wc.textContent = data.count;
      showToast(data.added ? 'Saved to your wishlist' : 'Removed from wishlist');
    }
  } catch (e) {}
}

async function updateCartQty(variantId, qty) {
  const res = await fetch(window.MAZOOQ_BASE + '/api/cart.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'update', variant_id: parseInt(variantId, 10), qty: parseInt(qty, 10) })
  });
  const data = await res.json();
  if (data.ok) updateCartUI(data.cart);
}

async function removeFromCart(variantId) {
  const res = await fetch(window.MAZOOQ_BASE + '/api/cart.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'remove', variant_id: parseInt(variantId, 10) })
  });
  const data = await res.json();
  if (data.ok) updateCartUI(data.cart);
}

async function loadCartDrawer() {
  const res = await fetch(window.MAZOOQ_BASE + '/api/cart.php?action=get');
  const data = await res.json();
  if (data.ok) updateCartUI(data.cart);
}

function updateCartUI(cart) {
  const hc = document.getElementById('headerCartCount');
  const dc = document.getElementById('drawerCartCount');
  const ds = document.getElementById('drawerSubtotal');
  const body = document.getElementById('cartDrawerBody');
  const foot = document.getElementById('cartDrawerFoot');

  if (hc) hc.textContent = cart.count;
  if (dc) dc.textContent = cart.count;
  if (ds) ds.textContent = '₹' + Number(cart.subtotal).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  if (!body) return;
  if (!cart.items || cart.items.length === 0) {
    body.innerHTML = `
      <div style="text-align:center; padding:50px 16px;">
        <div style="width:56px; height:56px; border-radius:50%; background:var(--mz-green-soft); color:var(--mz-green); display:grid; place-items:center; margin:0 auto 12px;">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
        </div>
        <h4 style="margin:0 0 6px; color:var(--mz-green);">Your tea cart is empty</h4>
        <p style="font-size:13px; color:var(--mz-muted); margin-bottom:16px;">Explore our fresh Assam & Nilgiri blends.</p>
        <a href="${window.MAZOOQ_BASE}/shop.php" class="btn btn-primary btn-sm">Browse Teas</a>
      </div>`;
    if (foot) foot.style.display = 'none';
    return;
  }

  if (foot) foot.style.display = 'block';
  body.innerHTML = cart.items.map(item => `
    <div style="display:flex; gap:12px; padding:12px 0; border-bottom:1px solid var(--mz-border); align-items:center;">
      <img src="${window.MAZOOQ_BASE}/${item.image}" alt="" style="width:58px; height:64px; object-fit:cover; background:var(--mz-cream); border-radius:10px;">
      <div style="flex:1; min-width:0;">
        <div style="font-weight:700; font-size:13.5px; color:var(--mz-green); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">${item.product_name}</div>
        <div style="font-size:12px; color:var(--mz-muted);">${item.weight_label} • ₹${item.unit_price}</div>
        <div style="display:flex; align-items:center; gap:8px; margin-top:6px;">
          <button type="button" onclick="updateCartQty(${item.variant_id}, ${item.qty - 1})" style="width:24px; height:24px; border-radius:6px; border:1px solid var(--mz-border); background:#fff; cursor:pointer;">-</button>
          <span style="font-size:13px; font-weight:700;">${item.qty}</span>
          <button type="button" onclick="updateCartQty(${item.variant_id}, ${item.qty + 1})" style="width:24px; height:24px; border-radius:6px; border:1px solid var(--mz-border); background:#fff; cursor:pointer;">+</button>
          <button type="button" onclick="removeFromCart(${item.variant_id})" style="margin-left:auto; background:none; border:none; color:#991B1B; font-size:12px; cursor:pointer;">Remove</button>
        </div>
      </div>
    </div>
  `).join('');
}

function openCartDrawer() {
  document.getElementById('cartBackdrop')?.classList.add('open');
  document.getElementById('cartDrawer')?.classList.add('open');
  loadCartDrawer();
}
function closeCartDrawer() {
  document.getElementById('cartBackdrop')?.classList.remove('open');
  document.getElementById('cartDrawer')?.classList.remove('open');
}

// Live Search Suggestions
document.addEventListener('DOMContentLoaded', () => {
  const welcomeModal = document.getElementById('welcomeAuthModal');
  const topModal = document.getElementById('topSalesmanModal');
  if (welcomeModal) {
    setTimeout(() => welcomeModal.classList.add('open'), 900);
  } else if (topModal) {
    setTimeout(() => topModal.classList.add('open'), 1500);
  }

  const inp = document.getElementById('liveSearchInput');
  const drop = document.getElementById('liveSearchDropdown');
  if (inp && drop) {
    let t;
    inp.addEventListener('input', () => {
      clearTimeout(t);
      const q = inp.value.trim();
      if (q.length < 2) { drop.classList.remove('open'); return; }
      t = setTimeout(async () => {
        const res = await fetch(`${window.MAZOOQ_BASE}/api/search.php?q=${encodeURIComponent(q)}`);
        const data = await res.json();
        if (!data.items || data.items.length === 0) {
          drop.innerHTML = `<div style="padding:14px; font-size:13px; color:var(--mz-muted);">No tea blends found for "${q}"</div>`;
        } else {
          drop.innerHTML = data.items.map(it => `
            <a href="${window.MAZOOQ_BASE}/product.php?slug=${it.slug}" style="display:flex; align-items:center; gap:10px; padding:10px 14px; border-bottom:1px solid var(--mz-border);">
              <img src="${window.MAZOOQ_BASE}/${it.image}" style="width:42px; height:42px; object-fit:cover; border-radius:8px;">
              <div style="flex:1; min-width:0;">
                <div style="font-weight:700; font-size:13px; color:var(--mz-green);">${it.name}</div>
                <div style="font-size:11.5px; color:var(--mz-muted);">${it.cat_name} • From ₹${it.min_price}</div>
              </div>
            </a>
          `).join('');
        }
        drop.classList.add('open');
      }, 220);
    });
    document.addEventListener('click', (e) => {
      if (!inp.contains(e.target) && !drop.contains(e.target)) drop.classList.remove('open');
    });
  }
});

async function dismissWelcomeModal() {
  document.getElementById('welcomeAuthModal')?.classList.remove('open');
  await fetch(window.MAZOOQ_BASE + '/api/cart.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'dismiss_welcome' })
  });
}

async function dismissTopSalesman() {
  document.getElementById('topSalesmanModal')?.classList.remove('open');
  await fetch(window.MAZOOQ_BASE + '/api/cart.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'dismiss_popup' })
  });
}

async function applyTopReferral(code) {
  await fetch(window.MAZOOQ_BASE + '/api/cart.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'apply_ref', code })
  });
  document.getElementById('topSalesmanModal')?.classList.remove('open');
  showToast('Referral code ' + code + ' applied');
  setTimeout(() => location.reload(), 650);
}

function toggleNotifPanel() {
  const drop = document.getElementById('notifDropdown');
  if (!drop) return;
  const opening = !drop.classList.contains('open');
  drop.classList.toggle('open', opening);
  if (opening) loadNotifs();
}

async function loadNotifs() {
  const body = document.getElementById('notifListBody');
  if (!body) return;
  const res = await fetch(window.MAZOOQ_BASE + '/api/notifications.php');
  const data = await res.json();
  if (!data.items || data.items.length === 0) {
    body.innerHTML = `<div style="padding:24px 12px; text-align:center; font-size:13px; color:var(--mz-muted);">No notifications yet.</div>`;
    return;
  }
  body.innerHTML = data.items.map(n => `
    <a href="${n.link ? window.MAZOOQ_BASE + '/' + n.link : '#'}" class="notif-card ${n.is_read == 0 ? 'unread' : ''}">
      <div style="display:flex; justify-content:space-between; gap:8px; margin-bottom:2px;">
        <strong style="font-size:13px; color:var(--mz-green);">${n.title}</strong>
        ${n.is_read == 0 ? '<span style="width:8px;height:8px;border-radius:50%;background:#D9A92E;flex-shrink:0;margin-top:4px;"></span>' : ''}
      </div>
      <div style="font-size:12px; color:var(--mz-muted); line-height:1.4;">${n.message}</div>
    </a>
  `).join('');
}

async function markAllNotifsRead() {
  await fetch(window.MAZOOQ_BASE + '/api/notifications.php?action=mark_read');
  const badge = document.getElementById('headerNotifCount');
  if (badge) badge.style.display = 'none';
  loadNotifs();
  showToast('All notifications marked as read');
}

document.addEventListener('click', (e) => {
  const drop = document.getElementById('notifDropdown');
  const btn = document.getElementById('notifBellBtn');
  if (drop && btn && !drop.contains(e.target) && !btn.contains(e.target)) {
    drop.classList.remove('open');
  }
});

// ============================================================
// Mobile & Browser Notification Permission + Live OS Alerts
// ============================================================
if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register(window.MAZOOQ_BASE + '/sw.js').catch(() => {});
}

function showBrowserNotification(title, body, url) {
  if (!('Notification' in window) || Notification.permission !== 'granted') return;
  const opts = {
    body: body,
    icon: window.MAZOOQ_BASE + '/assets/images/brand/logo-mark-192.png',
    badge: window.MAZOOQ_BASE + '/assets/images/brand/logo-mark-192.png',
    data: { url: url || (window.MAZOOQ_BASE + '/account.php') }
  };
  if (navigator.serviceWorker && navigator.serviceWorker.controller) {
    navigator.serviceWorker.ready.then(reg => reg.showNotification(title, opts)).catch(() => new Notification(title, opts));
  } else {
    new Notification(title, opts);
  }
}

async function requestMzNotificationPermission() {
  if (!('Notification' in window)) {
    showToast('Browser notifications are not supported on this device');
    return;
  }
  const perm = await Notification.requestPermission();
  document.getElementById('notifPermBar')?.remove();
  if (perm === 'granted') {
    showToast('Mobile & browser order alerts enabled');
    showBrowserNotification('MAZOOQ Tea Alerts Active', 'You will receive instant updates for order confirmation, shipping & invoices.', window.MAZOOQ_BASE + '/');
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if ('Notification' in window && Notification.permission === 'default' && !sessionStorage.getItem('mz_notif_asked')) {
    const bar = document.createElement('div');
    bar.id = 'notifPermBar';
    bar.className = 'no-print';
    bar.style.cssText = 'position:fixed; bottom:74px; left:14px; right:14px; max-width:440px; margin:0 auto; background:#103C27; color:#fff; border:1px solid rgba(217,169,46,0.5); border-radius:14px; padding:12px 14px; z-index:260; display:flex; align-items:center; justify-content:space-between; gap:10px; box-shadow:0 16px 36px rgba(0,0,0,0.28);';
    bar.innerHTML = `
      <div style="font-size:12.5px; line-height:1.35;">
        <strong style="color:#D9A92E; display:block;">Enable Order & Delivery Alerts</strong>
        <span>Get instant mobile notifications when payment is confirmed & shipped.</span>
      </div>
      <div style="display:flex; gap:6px; flex-shrink:0;">
        <button type="button" onclick="requestMzNotificationPermission()" class="btn btn-gold btn-sm" style="padding:6px 12px; min-height:34px;">Allow</button>
        <button type="button" onclick="sessionStorage.setItem('mz_notif_asked','1'); this.closest('#notifPermBar').remove();" style="background:none; border:none; color:#D5E2DA; font-size:18px; cursor:pointer; padding:0 4px;">&times;</button>
      </div>
    `;
    document.body.appendChild(bar);
  }

  // Poll logged-in customer notifications every 15s for real-time OS + Bell updates
  if (document.getElementById('notifBellBtn')) {
    let lastSeenId = parseInt(localStorage.getItem('mz_last_notif_id') || '0', 10);
    const pollNotifs = async () => {
      try {
        const res = await fetch(window.MAZOOQ_BASE + '/api/notifications.php');
        const data = await res.json();
        if (!data.ok || !data.items) return;
        const badge = document.getElementById('headerNotifCount');
        if (badge) {
          badge.textContent = data.unread;
          badge.style.display = data.unread > 0 ? 'inline-grid' : 'none';
        }
        const newest = data.items[0];
        if (newest && newest.is_read == 0 && parseInt(newest.id, 10) > lastSeenId) {
          lastSeenId = parseInt(newest.id, 10);
          localStorage.setItem('mz_last_notif_id', String(lastSeenId));
          showToast(newest.title);
          showBrowserNotification(newest.title, newest.message, newest.link ? (window.MAZOOQ_BASE + '/' + newest.link) : undefined);
        }
      } catch (e) {}
    };
    setTimeout(pollNotifs, 2500);
    setInterval(pollNotifs, 15000);
  }
});
