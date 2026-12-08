<?php
$showPopup = get_setting('show_top_salesman_popup', '1') === '1';
$topSalesman = $showPopup ? get_monthly_top_salesman() : null;
?>
<footer class="site-footer no-print">
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="brand-logo" style="margin-bottom:14px;">
          <img src="<?= BASE_URL ?>/assets/images/brand/logo-mark.png" alt="MAZOOQ" style="height:38px; width:auto;">
          <div class="brand-logo-text">
            <img src="<?= BASE_URL ?>/assets/images/brand/logo-wordmark.png" alt="MAZOOQ" style="height:20px; width:auto;">
            <span class="brand-tag" style="margin-top:3px;">TASTE THE SMILE</span>
          </div>
        </div>
        <p style="font-size:13.5px; color:#C4D6CC; max-width:290px;">
          A taste of Assam. A smile in every cup. Crafted from heritage Upper Assam & Nilgiri tea estates.
        </p>
        <p style="font-size:12px; color:#96B3A3; margin-top:10px;">
          GSTIN: <?= e(get_setting('store_gstin', '18AABCM4921K1Z5')) ?>
        </p>
      </div>
      <div>
        <h4>Tea Collections</h4>
        <ul>
          <li><a href="<?= BASE_URL ?>/shop.php">All Tea Blends</a></li>
          <li><a href="<?= BASE_URL ?>/category.php?cat=dust-tea">Premium Dust Tea</a></li>
          <li><a href="<?= BASE_URL ?>/category.php?cat=strong-ctc-blends">Strong CTC Blends</a></li>
          <li><a href="<?= BASE_URL ?>/category.php?cat=premium-leaf-tea">Orthodox Leaf Tea</a></li>
          <li><a href="<?= BASE_URL ?>/category.php?cat=iced-masala-tea">Masala & Iced Tea</a></li>
        </ul>
      </div>
      <div>
        <h4>Company & Care</h4>
        <ul>
          <li><a href="<?= BASE_URL ?>/about.php">About MAZOOQ</a></li>
          <li><a href="<?= BASE_URL ?>/contact.php">Contact Us</a></li>
          <li><a href="<?= BASE_URL ?>/track-order.php">Track Your Order</a></li>
          <li><a href="<?= BASE_URL ?>/wishlist.php">My Wishlist</a></li>
          <li><a href="<?= BASE_URL ?>/account.php">My Account & Invoices</a></li>
        </ul>
      </div>
      <div>
        <h4>Policies</h4>
        <ul>
          <li><a href="<?= BASE_URL ?>/policies.php?p=shipping">Shipping Policy</a></li>
          <li><a href="<?= BASE_URL ?>/policies.php?p=privacy">Privacy Policy</a></li>
          <li><a href="<?= BASE_URL ?>/policies.php?p=refund">Refund & Return Policy</a></li>
          <li><a href="<?= BASE_URL ?>/policies.php?p=terms">Terms & Conditions</a></li>
          <li><a href="<?= BASE_URL ?>/policies.php?p=faq">FAQs</a></li>
        </ul>
      </div>
      <div>
        <h4>Platforms & Contact</h4>
        <ul>
          <li><a href="<?= BASE_URL ?>/partner/">MAZOOQ Partner App (PWA)</a></li>
          <li><a href="<?= BASE_URL ?>/admin/">MAZOOQ Business Admin</a></li>
          <li style="margin-top:10px; font-size:12.5px; color:#C4D6CC;"><?= e(get_setting('store_address')) ?></li>
          <li style="font-size:12.5px; color:var(--mz-gold);"><?= e(get_setting('store_phone')) ?></li>
        </ul>
      </div>
    </div>
    <div style="padding-top:22px; display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px; font-size:12.5px; color:#96B3A3;">
      <span>© <?= date('Y') ?> MAZOOQ Tea. All rights reserved.</span>
      <span>Assam Heritage • Verified UPI QR • GST Compliant</span>
    </div>

    <!-- Developer Credit Spotlight: Neurox Technology -->
    <div class="dev-credit-bar">
      <div class="dev-credit-info">
        <span class="dev-badge">CRAFTED WITH EXCELLENCE</span>
        <div class="dev-title">
          Developed by <strong>Zaheer Abbas</strong> <span class="dev-sep">•</span> <span class="dev-founder">Founder of Neurox Technology</span>
        </div>
      </div>
      <div class="dev-actions">
        <a href="https://wa.me/918822849800" target="_blank" rel="noopener" class="dev-btn dev-btn-wa">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
          <span>WhatsApp</span>
        </a>
        <a href="https://instagram.com/neuroxtechnology" target="_blank" rel="noopener" class="dev-btn dev-btn-ig">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
          <span>Instagram</span>
        </a>
        <a href="https://neuroxtechnology.com" target="_blank" rel="noopener" class="dev-btn dev-btn-web">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
          <span>neuroxtechnology.com</span>
        </a>
      </div>
    </div>
  </div>
</footer>

<!-- Slide-Out Cart Drawer -->
<div class="drawer-backdrop no-print" id="cartBackdrop" onclick="closeCartDrawer()"></div>
<aside class="cart-drawer no-print" id="cartDrawer" aria-hidden="true">
  <div class="drawer-head">
    <div style="display:flex; align-items:center; gap:10px;">
      <strong style="font-size:16px;">Your Tea Cart</strong>
      <span class="cart-badge" id="drawerCartCount"><?= (int)$cartData['count'] ?></span>
    </div>
    <button type="button" onclick="closeCartDrawer()" style="background:none; border:none; color:#fff; font-size:22px; cursor:pointer; line-height:1;">&times;</button>
  </div>
  <div class="drawer-body" id="cartDrawerBody">
    <div style="text-align:center; padding:40px 10px; color:var(--mz-muted);">Loading cart...</div>
  </div>
  <div class="drawer-foot" id="cartDrawerFoot">
    <div style="display:flex; justify-content:space-between; margin-bottom:6px; font-size:14px;">
      <span>Subtotal (GST incl.)</span>
      <strong id="drawerSubtotal"><?= inr($cartData['subtotal']) ?></strong>
    </div>
    <p style="font-size:12px; color:var(--mz-muted); margin:0 0 14px;">Shipping, coupons & referral benefits calculated at checkout.</p>
    <a href="<?= BASE_URL ?>/checkout.php" class="btn btn-primary btn-block" style="margin-bottom:8px;">Proceed to Checkout →</a>
    <a href="<?= BASE_URL ?>/cart.php" class="btn btn-outline btn-block btn-sm">View Full Cart</a>
  </div>
</aside>

<?php if (empty($_SESSION['customer_id']) && empty($_SESSION['welcome_prompt_dismissed']) && $currentPage === 'index.php'): ?>
<div class="modal-overlay no-print" id="welcomeAuthModal">
  <div class="modal-box" style="max-width:440px;">
    <div style="background:linear-gradient(135deg,#0B2A1B,#174B30); padding:26px; text-align:center; color:#fff; position:relative;">
      <button type="button" onclick="dismissWelcomeModal()" style="position:absolute; right:14px; top:12px; background:rgba(255,255,255,0.14); border:none; color:#fff; width:30px; height:30px; border-radius:50%; cursor:pointer; font-size:18px;">&times;</button>
      <div style="display:inline-flex; align-items:center; gap:6px; background:rgba(217,169,46,0.2); border:1px solid var(--mz-gold); color:var(--mz-gold); font-size:11px; font-weight:700; padding:4px 12px; border-radius:999px; letter-spacing:0.08em; margin-bottom:10px;">
        <?= mz_icon('leaf', 13) ?> WELCOME TO MAZOOQ TEA
      </div>
      <h3 style="margin:0; font-size:26px; color:#fff;">Create Your Tea Account</h3>
      <p style="margin:6px 0 0; font-size:13px; color:#D5E2DA;">Sign in or register to order, track shipments, and download GST invoices.</p>
    </div>
    <div style="padding:22px 24px; text-align:center;">
      <?php if ($activeRef): ?>
        <div style="background:var(--mz-green-soft); border:1px solid var(--mz-green); border-radius:10px; padding:10px; font-size:12.5px; color:var(--mz-green); margin-bottom:16px;">
          Partner Referral Code <strong><?= e($activeRef) ?></strong> will be linked to your new account automatically.
        </div>
      <?php endif; ?>
      <div style="display:flex; gap:10px;">
        <a href="<?= BASE_URL ?>/login.php" class="btn btn-primary" style="flex:1;">Create Account / Sign In</a>
        <button type="button" class="btn btn-outline" onclick="dismissWelcomeModal()">Browse First</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Monthly Best-Performing Salesman Popup -->
<?php if ($topSalesman && $currentPage === 'index.php' && empty($_SESSION['top_popup_dismissed'])): ?>
<div class="modal-overlay no-print" id="topSalesmanModal">
  <div class="modal-box">
    <div style="background:linear-gradient(135deg,#0B2A1B,#174B30); padding:26px; text-align:center; color:#fff; position:relative;">
      <button type="button" onclick="dismissTopSalesman()" style="position:absolute; right:14px; top:12px; background:rgba(255,255,255,0.14); border:none; color:#fff; width:30px; height:30px; border-radius:50%; cursor:pointer; font-size:18px;">&times;</button>
      <div style="display:inline-flex; align-items:center; gap:6px; background:rgba(217,169,46,0.2); border:1px solid var(--mz-gold); color:var(--mz-gold); font-size:11px; font-weight:700; padding:4px 12px; border-radius:999px; letter-spacing:0.08em; margin-bottom:10px;">
        <?= mz_icon('award', 14) ?> TOP SALESMAN OF THE MONTH
      </div>
      <h3 style="margin:0; font-size:26px; color:#fff;"><?= e($topSalesman['name']) ?></h3>
      <p style="margin:4px 0 0; font-size:12.5px; color:#D5E2DA;">Partner ID: <?= e($topSalesman['salesman_code']) ?> • <?= (int)$topSalesman['month_orders'] ?> Orders This Month</p>
    </div>
    <div style="padding:22px 24px; text-align:center;">
      <p style="font-size:14px; color:var(--mz-muted); margin:0 0 16px;">
        Celebrate our top Assam Tea Partner. Apply their verified referral code at checkout for dedicated partner support.
      </p>
      <div style="background:var(--mz-cream); border:1px dashed var(--mz-green); border-radius:12px; padding:12px; margin-bottom:18px;">
        <span style="font-size:11px; text-transform:uppercase; color:var(--mz-muted); display:block;">Referral Code</span>
        <strong style="font-size:22px; color:var(--mz-green); letter-spacing:2px;"><?= e($topSalesman['referral_code']) ?></strong>
      </div>
      <div style="display:flex; gap:10px;">
        <button type="button" class="btn btn-primary" style="flex:1;" onclick="applyTopReferral('<?= e($topSalesman['referral_code']) ?>')">Apply Code & Shop</button>
        <button type="button" class="btn btn-outline" onclick="dismissTopSalesman()">Maybe Later</button>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="toast-msg no-print" id="toastMsg"></div>

<nav class="store-mobile-nav no-print" aria-label="Mobile Navigation">
  <a href="<?= BASE_URL ?>/" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>"><?= mz_icon('home', 18) ?><span>Home</span></a>
  <a href="<?= BASE_URL ?>/shop.php" class="<?= $currentPage === 'shop.php' ? 'active' : '' ?>"><?= mz_icon('leaf', 18) ?><span>Shop</span></a>
  <a href="<?= BASE_URL ?>/wishlist.php" class="<?= $currentPage === 'wishlist.php' ? 'active' : '' ?>"><?= mz_icon('heart', 18) ?><span>Wishlist</span></a>
  <a href="<?= BASE_URL ?>/account.php" class="<?= $currentPage === 'account.php' || $currentPage === 'login.php' ? 'active' : '' ?>"><?= mz_icon('user', 18) ?><span>Account</span></a>
  <button type="button" onclick="openCartDrawer()"><?= mz_icon('cart', 18) ?><span>Cart (<?= (int)$cartData['count'] ?>)</span></button>
</nav>

<script>window.MAZOOQ_BASE = <?= json_encode(BASE_URL) ?>;</script>
<script src="<?= BASE_URL ?>/assets/js/store.js?v=6"></script>
</body>
</html>
