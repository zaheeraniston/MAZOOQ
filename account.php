<?php
require_once __DIR__ . '/includes/functions.php';
if (empty($_SESSION['customer_id'])) redirect(BASE_URL . '/login.php');
$cid = (int)$_SESSION['customer_id'];
$tab = $_GET['tab'] ?? 'overview';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['update_profile'])) {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        if ($name !== '') {
            db()->prepare("UPDATE customers SET name = ?, email = ? WHERE id = ?")->execute([$name, $email ?: null, $cid]);
            $_SESSION['customer_name'] = $name;
            set_flash('success', 'Profile updated.');
        }
        redirect(BASE_URL . '/account.php?tab=profile');
    }
    if (isset($_POST['change_password'])) {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $hash = db()->query("SELECT password_hash FROM customers WHERE id = $cid")->fetchColumn();
        if (!password_verify($cur, $hash)) {
            set_flash('error', 'Current password is incorrect.');
        } elseif (strlen($new) < 6) {
            set_flash('error', 'New password must be at least 6 characters.');
        } else {
            db()->prepare("UPDATE customers SET password_hash = ? WHERE id = ?")->execute([password_hash($new, PASSWORD_DEFAULT), $cid]);
            set_flash('success', 'Password changed successfully.');
        }
        redirect(BASE_URL . '/account.php?tab=security');
    }
    if (isset($_POST['add_address'])) {
        $label = trim((string)($_POST['label'] ?? 'Home'));
        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $line1 = trim((string)($_POST['address_line1'] ?? ''));
        $city = trim((string)($_POST['city'] ?? ''));
        $state = trim((string)($_POST['state'] ?? 'Assam'));
        $pin = trim((string)($_POST['pincode'] ?? ''));
        if ($fullName && $line1 && $city && $pin) {
            db()->prepare("INSERT INTO customer_addresses (customer_id, label, full_name, phone, address_line1, city, state, pincode, is_default) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)")
                ->execute([$cid, $label, $fullName, $phone, $line1, $city, $state, $pin]);
            set_flash('success', 'Delivery address saved.');
        }
        redirect(BASE_URL . '/account.php?tab=addresses');
    }
}

$cust = db()->prepare("SELECT c.*, s.name AS partner_name FROM customers c LEFT JOIN salesmen s ON s.id = c.referred_by_salesman_id WHERE c.id = ?");
$cust->execute([$cid]);
$customer = $cust->fetch();

$orders = db()->prepare("SELECT * FROM orders WHERE customer_id = ? ORDER BY id DESC");
$orders->execute([$cid]);
$myOrders = $orders->fetchAll();

$totalSpent = 0.0;
foreach ($myOrders as $mo) {
    if (!in_array($mo['order_status'], ['cancelled', 'returned'], true)) {
        $totalSpent += (float)$mo['total_amount'];
    }
}

$addrs = db()->prepare("SELECT * FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id DESC");
$addrs->execute([$cid]);
$addresses = $addrs->fetchAll();
$states = get_shipping_states();

$initials = '';
foreach (explode(' ', trim($customer['name'])) as $part) {
    if ($part !== '') $initials .= strtoupper($part[0]);
}
$initials = substr($initials ?: 'M', 0, 2);

$navItems = [
    'overview' => ['Overview', 'home'],
    'orders' => ['Orders', 'package'],
    'addresses' => ['Addresses', 'map-pin'],
    'profile' => ['Profile', 'user'],
    'security' => ['Security', 'lock'],
];

$pageTitle = 'My Account — MAZOOQ Tea';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:24px;">
  <div class="container">
    <!-- Premium Customer Hero Banner -->
    <div class="acc-hero">
      <div style="display:flex; align-items:center; gap:14px;">
        <div class="acc-avatar"><?= e($initials) ?></div>
        <div>
          <h1 style="margin:0; font-size:26px; color:#fff; line-height:1.15;"><?= e($customer['name']) ?></h1>
          <div style="font-size:13px; color:#D5E2DA; margin-top:3px;">
            <?= e($customer['phone']) ?>
            <?php if (!empty($customer['partner_name'])): ?>
              <span class="acc-partner-pill"><?= mz_icon('award', 12) ?> Partner: <?= e($customer['partner_name']) ?></span>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <div style="display:flex; gap:8px; align-items:center;">
        <a href="<?= BASE_URL ?>/wishlist.php" class="btn btn-sm" style="background:rgba(255,255,255,0.12); color:#fff; border-color:rgba(255,255,255,0.2);"><?= mz_icon('heart', 14) ?> Wishlist (<?= count($wishlistIds) ?>)</a>
        <a href="<?= BASE_URL ?>/login.php?logout=1" class="btn btn-sm" style="background:rgba(239,68,68,0.18); color:#FECACA; border-color:rgba(239,68,68,0.3);">Sign Out</a>
      </div>
    </div>

    <!-- Mobile Horizontal Pill Tabs -->
    <div class="acc-mobile-tabs">
      <?php foreach ($navItems as $k => [$lbl, $ico]): $act = ($tab === $k); ?>
        <a href="?tab=<?= $k ?>" class="<?= $act ? 'active' : '' ?>"><?= mz_icon($ico, 14) ?> <?= $lbl ?></a>
      <?php endforeach; ?>
    </div>

    <div class="acc-grid">
      <!-- Desktop Sidebar -->
      <aside class="card acc-sidebar" style="padding:14px;">
        <div style="display:flex; flex-direction:column; gap:4px;">
          <?php foreach ($navItems as $k => [$lbl, $ico]): $act = ($tab === $k); ?>
            <a href="?tab=<?= $k ?>" style="display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:10px; font-size:13.5px; font-weight:600; background:<?= $act ? 'var(--mz-green)' : 'transparent' ?>; color:<?= $act ? '#fff' : 'var(--mz-text)' ?>;">
              <?= mz_icon($ico, 16) ?> <?= $lbl ?>
            </a>
          <?php endforeach; ?>
          <a href="<?= BASE_URL ?>/wishlist.php" style="display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:10px; font-size:13.5px; font-weight:600; color:var(--mz-text);"><?= mz_icon('heart', 16) ?> Wishlist (<?= count($wishlistIds) ?>)</a>
        </div>
      </aside>

      <!-- Main Panel -->
      <div style="min-width:0;">
        <?php if ($tab === 'overview'): ?>
          <div class="acc-kpis">
            <div class="card acc-kpi-card">
              <div><div class="kpi-label">Total Orders</div><div class="kpi-val"><?= count($myOrders) ?></div></div>
              <div class="trust-icon"><?= mz_icon('package', 18) ?></div>
            </div>
            <div class="card acc-kpi-card">
              <div><div class="kpi-label">Total Spent</div><div class="kpi-val"><?= inr_clean($totalSpent) ?></div></div>
              <div class="trust-icon"><?= mz_icon('wallet', 18) ?></div>
            </div>
            <div class="card acc-kpi-card">
              <div><div class="kpi-label">Saved Addresses</div><div class="kpi-val"><?= count($addresses) ?></div></div>
              <div class="trust-icon"><?= mz_icon('map-pin', 18) ?></div>
            </div>
          </div>

          <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
              <h3 style="margin:0; font-size:22px;">Recent Orders</h3>
              <a href="?tab=orders" style="font-size:12.5px; font-weight:700; color:var(--mz-green);">View All →</a>
            </div>
            <?php if (empty($myOrders)): ?>
              <p style="color:var(--mz-muted);">No orders yet. <a href="<?= BASE_URL ?>/shop.php" style="color:var(--mz-green); font-weight:700;">Shop Assam Tea →</a></p>
            <?php else: ?>
              <div style="display:grid; gap:10px;">
                <?php foreach (array_slice($myOrders, 0, 5) as $o): ?>
                  <div class="acc-order-card">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px;">
                      <div>
                        <strong style="font-size:15px; color:var(--mz-green);">#<?= e($o['order_number']) ?></strong>
                        <span style="font-size:12px; color:var(--mz-muted); margin-left:6px;"><?= date('d M Y', strtotime($o['created_at'])) ?></span>
                      </div>
                      <span class="badge <?= status_badge_class($o['order_status']) ?>"><?= e(str_replace('_',' ',$o['order_status'])) ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                      <div class="tabular-nums" style="font-size:15px; font-weight:700; color:var(--mz-text);">
                        <?= inr((float)$o['total_amount']) ?>
                        <span class="badge <?= status_badge_class($o['payment_status']) ?>" style="font-size:10px; margin-left:4px;"><?= e($o['payment_status']) ?></span>
                      </div>
                      <div style="display:flex; gap:6px;">
                        <a href="<?= BASE_URL ?>/track-order.php?order=<?= e($o['order_number']) ?>" class="btn btn-outline btn-sm">Track</a>
                        <?php if ($o['payment_status'] === 'paid'): ?>
                          <a href="<?= BASE_URL ?>/invoice.php?order=<?= e($o['order_number']) ?>" target="_blank" class="btn btn-primary btn-sm">Invoice</a>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

        <?php elseif ($tab === 'orders'): ?>
          <div class="card">
            <h3 style="margin:0 0 14px; font-size:22px;">All Orders & GST Invoices</h3>
            <?php if (empty($myOrders)): ?>
              <p style="color:var(--mz-muted);">No orders placed yet.</p>
            <?php else: ?>
              <div style="display:grid; gap:10px;">
                <?php foreach ($myOrders as $o): ?>
                  <div class="acc-order-card">
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px;">
                      <div>
                        <strong style="font-size:15px; color:var(--mz-green);">#<?= e($o['order_number']) ?></strong>
                        <span style="font-size:12px; color:var(--mz-muted); margin-left:6px;"><?= date('d M Y, h:i A', strtotime($o['created_at'])) ?></span>
                      </div>
                      <span class="badge <?= status_badge_class($o['order_status']) ?>"><?= e(str_replace('_',' ',$o['order_status'])) ?></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                      <div class="tabular-nums" style="font-size:15px; font-weight:700;">
                        <?= inr((float)$o['total_amount']) ?>
                        <span class="badge <?= status_badge_class($o['payment_status']) ?>" style="font-size:10px; margin-left:4px;"><?= strtoupper(e($o['payment_method'])) ?> • <?= e($o['payment_status']) ?></span>
                      </div>
                      <div style="display:flex; gap:6px;">
                        <a href="<?= BASE_URL ?>/track-order.php?order=<?= e($o['order_number']) ?>" class="btn btn-outline btn-sm">Track</a>
                        <?php if ($o['payment_status'] === 'paid'): ?>
                          <a href="<?= BASE_URL ?>/invoice.php?order=<?= e($o['order_number']) ?>" target="_blank" class="btn btn-primary btn-sm">Download Invoice</a>
                        <?php else: ?>
                          <span style="font-size:11.5px; color:var(--mz-muted); align-self:center;">Invoice Pending</span>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

        <?php elseif ($tab === 'addresses'): ?>
          <div class="card">
            <h3 style="margin:0 0 14px; font-size:22px;">Saved Delivery Addresses</h3>
            <div class="mz-split-2" style="gap:12px; margin-bottom:20px;">
              <?php foreach ($addresses as $ad): ?>
                <div style="background:var(--mz-cream); padding:14px; border-radius:12px; border:1px solid var(--mz-border); font-size:13.5px;">
                  <strong style="color:var(--mz-green);"><?= e($ad['label']) ?> — <?= e($ad['full_name']) ?></strong><br>
                  <?= e($ad['address_line1']) ?>, <?= e($ad['city']) ?>, <?= e($ad['state']) ?> - <?= e($ad['pincode']) ?><br>
                  <span style="font-size:12px; color:var(--mz-muted);">Phone: <?= e($ad['phone']) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
            <h4 style="margin:0 0 10px;">Add New Address</h4>
            <form method="post" style="max-width:520px;">
              <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
              <input type="hidden" name="add_address" value="1">
              <div class="mz-split-2" style="gap:10px;">
                <div class="form-group"><input type="text" name="label" class="form-control" value="Home" required></div>
                <div class="form-group"><input type="text" name="full_name" class="form-control" value="<?= e($customer['name']) ?>" required></div>
              </div>
              <div class="form-group"><input type="text" name="phone" class="form-control" value="<?= e($customer['phone']) ?>" required></div>
              <div class="form-group"><input type="text" name="address_line1" class="form-control" placeholder="Street / House / Landmark" required></div>
              <div class="mz-split-3" style="gap:8px;">
                <input type="text" name="city" class="form-control" placeholder="City" required>
                <select name="state" class="form-control"><?php foreach ($states as $st): ?><option value="<?= e($st['state_name']) ?>"><?= e($st['state_name']) ?></option><?php endforeach; ?></select>
                <input type="text" name="pincode" class="form-control" placeholder="PIN Code" required>
              </div>
              <button type="submit" class="btn btn-primary btn-sm" style="margin-top:12px;">Save Address</button>
            </form>
          </div>

        <?php elseif ($tab === 'profile'): ?>
          <div class="card" style="max-width:520px;">
            <h3 style="margin:0 0 14px; font-size:22px;">My Profile</h3>
            <form method="post">
              <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
              <input type="hidden" name="update_profile" value="1">
              <div class="form-group"><label class="form-label">Full Name</label><input type="text" name="name" class="form-control" value="<?= e($customer['name']) ?>" required></div>
              <div class="form-group"><label class="form-label">Mobile Number</label><input type="text" class="form-control" value="<?= e($customer['phone']) ?>" disabled></div>
              <div class="form-group"><label class="form-label">Email Address</label><input type="email" name="email" class="form-control" value="<?= e($customer['email']) ?>"></div>
              <button type="submit" class="btn btn-primary btn-sm">Update Profile</button>
            </form>
          </div>

        <?php elseif ($tab === 'security'): ?>
          <div class="card" style="max-width:480px;">
            <h3 style="margin:0 0 14px; font-size:22px;">Password & Security</h3>
            <form method="post">
              <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
              <input type="hidden" name="change_password" value="1">
              <div class="form-group"><label class="form-label">Current Password</label><input type="password" name="current_password" class="form-control" required></div>
              <div class="form-group"><label class="form-label">New Password (min 6 chars)</label><input type="password" name="new_password" class="form-control" required></div>
              <button type="submit" class="btn btn-primary btn-sm">Change Password</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<style>
.acc-hero {
  background: linear-gradient(135deg, #0B2A1B 0%, #174B30 100%);
  border-radius: 18px;
  padding: 22px 26px;
  color: #fff;
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 14px;
  margin-bottom: 20px;
}
.acc-avatar {
  width: 52px; height: 52px; border-radius: 14px;
  background: var(--mz-gold); color: var(--mz-green-deep);
  display: grid; place-items: center; font-weight: 800; font-size: 18px; flex-shrink: 0;
}
.acc-partner-pill {
  display: inline-flex; align-items: center; gap: 4px;
  background: rgba(217, 169, 46, 0.2); color: var(--mz-gold);
  padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; margin-left: 6px;
}
.acc-mobile-tabs {
  display: none;
  gap: 8px;
  overflow-x: auto;
  padding-bottom: 6px;
  margin-bottom: 14px;
  -webkit-overflow-scrolling: touch;
}
.acc-mobile-tabs a {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 8px 14px; border-radius: 999px; font-size: 13px; font-weight: 600;
  background: #fff; border: 1px solid var(--mz-border); color: var(--mz-text); white-space: nowrap;
}
.acc-mobile-tabs a.active { background: var(--mz-green); color: #fff; border-color: var(--mz-green); }
.acc-grid { display: grid; grid-template-columns: 240px 1fr; gap: 22px; align-items: start; }
.acc-kpis { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 18px; }
.acc-kpi-card { display: flex; justify-content: space-between; align-items: center; padding: 16px 18px; }
.acc-order-card {
  background: var(--mz-cream);
  border: 1px solid var(--mz-border);
  border-radius: 12px;
  padding: 14px 16px;
}
@media (max-width: 860px) {
  .acc-sidebar { display: none; }
  .acc-mobile-tabs { display: flex; }
  .acc-grid { grid-template-columns: 1fr; }
  .acc-hero { padding: 18px; }
}
@media (max-width: 600px) {
  .acc-kpis { grid-template-columns: 1fr 1fr; gap: 10px; }
  .acc-kpis > div:last-child { grid-column: 1 / -1; }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
