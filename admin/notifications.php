<?php
$adminTitle = 'Notifications & Inbox — MAZOOQ Business';
$adminHeading = 'Alerts, Partner Broadcast & Contact Messages';
require_once __DIR__ . '/includes/layout_start.php';

if (isset($_GET['mark_read'])) {
    db()->exec("UPDATE notifications SET is_read = 1");
    redirect(BASE_URL . '/admin/notifications.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_partner_notif'])) {
    verify_csrf();
    $target = $_POST['target_salesman'] ?? 'all';
    $title = trim((string)($_POST['title'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));
    $link = trim((string)($_POST['link'] ?? 'partner/index.php'));
    $actor = $_SESSION['admin_name'] ?? 'Admin';

    if ($title === '' || $message === '') {
        set_flash('error', 'Please enter both notification title and message.');
    } else {
        if ($target === 'all') {
            $ids = db()->query("SELECT id FROM salesmen WHERE is_active = 1")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($ids as $sid) {
                add_partner_notification((int)$sid, $title, $message, $link, $actor);
            }
            log_audit('admin', (int)$_SESSION['admin_id'], $actor, 'partner_notif_broadcast', "Sent '$title' to " . count($ids) . " partners");
            set_flash('success', 'Notification sent to all ' . count($ids) . ' active partners!');
        } else {
            $sid = (int)$target;
            add_partner_notification($sid, $title, $message, $link, $actor);
            log_audit('admin', (int)$_SESSION['admin_id'], $actor, 'partner_notif_single', "Sent '$title' to partner #$sid");
            set_flash('success', 'Notification sent to selected partner!');
        }
        redirect(BASE_URL . '/admin/notifications.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_customer_notif'])) {
    verify_csrf();
    $target = $_POST['target_customer'] ?? 'all';
    $title = trim((string)($_POST['title'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));
    $link = trim((string)($_POST['link'] ?? 'account.php?tab=orders'));
    $actor = $_SESSION['admin_name'] ?? 'Admin';

    if ($title === '' || $message === '') {
        set_flash('error', 'Please enter both customer notification title and message.');
    } else {
        if ($target === 'all') {
            $ids = db()->query("SELECT id FROM customers")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($ids as $cid) {
                add_customer_notification((int)$cid, 'admin_msg', $title, $message, $link);
            }
            log_audit('admin', (int)$_SESSION['admin_id'], $actor, 'customer_notif_broadcast', "Sent '$title' to " . count($ids) . " customers");
            set_flash('success', 'Notification sent to all ' . count($ids) . ' registered customers!');
        } else {
            $cid = (int)$target;
            add_customer_notification($cid, 'admin_msg', $title, $message, $link);
            log_audit('admin', (int)$_SESSION['admin_id'], $actor, 'customer_notif_single', "Sent '$title' to customer #$cid");
            set_flash('success', 'Notification sent to selected customer!');
        }
        redirect(BASE_URL . '/admin/notifications.php');
    }
}

$salesmenList = db()->query("SELECT id, name, salesman_code, kyc_status FROM salesmen WHERE is_active = 1 ORDER BY name ASC")->fetchAll();
$customersList = db()->query("SELECT id, name, phone FROM customers ORDER BY name ASC")->fetchAll();
$sentPartnerNotifs = db()->query("SELECT pn.*, s.name AS salesman_name, s.salesman_code FROM partner_notifications pn JOIN salesmen s ON s.id = pn.salesman_id ORDER BY pn.id DESC LIMIT 15")->fetchAll();
$sentCustNotifs = db()->query("SELECT cn.*, c.name AS customer_name, c.phone FROM customer_notifications cn JOIN customers c ON c.id = cn.customer_id ORDER BY cn.id DESC LIMIT 15")->fetchAll();
$notifs = db()->query("SELECT * FROM notifications ORDER BY id DESC LIMIT 30")->fetchAll();
$msgs = db()->query("SELECT * FROM contact_messages ORDER BY id DESC LIMIT 20")->fetchAll();
?>

<!-- Send Notification to Partner(s) -->
<div class="mz-split-2" style="margin-bottom:20px;">
  <div class="card">
    <h3 style="margin:0 0 14px; font-size:20px;">Send Notification to Partner(s)</h3>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="send_partner_notif" value="1">
      <div class="form-group">
        <label class="form-label">Select Partner</label>
        <select name="target_salesman" class="form-control">
          <option value="all">All Active Partners (Broadcast)</option>
          <?php foreach ($salesmenList as $sm): ?>
            <option value="<?= (int)$sm['id'] ?>"><?= e($sm['name']) ?> (<?= e($sm['salesman_code']) ?> • <?= e($sm['kyc_status']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Notification Title *</label>
        <input type="text" name="title" required class="form-control" placeholder="e.g. Monthly Bonus Offer or KYC Update">
      </div>
      <div class="form-group">
        <label class="form-label">Message *</label>
        <textarea name="message" rows="3" required class="form-control" placeholder="Write the message your partner will see in their Partner App & mobile notification..."></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Open Screen on Click</label>
        <select name="link" class="form-control">
          <option value="partner/index.php">Partner Dashboard</option>
          <option value="partner/refer.php">Refer & Earn</option>
          <option value="partner/orders.php">My Orders & Customers</option>
          <option value="partner/commission.php">Commissions</option>
          <option value="partner/wallet.php">Wallet & Withdrawals</option>
          <option value="partner/ranking.php">Monthly Rankings</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-sm">Send Partner Notification →</button>
    </form>
  </div>

  <div class="card">
    <h3 style="margin:0 0 14px; font-size:20px;">Recently Sent to Partners</h3>
    <?php if (empty($sentPartnerNotifs)): ?>
      <p style="color:var(--mz-muted); font-size:13.5px;">No partner notifications sent yet.</p>
    <?php else: ?>
      <div style="max-height:360px; overflow-y:auto;">
        <?php foreach ($sentPartnerNotifs as $pn): ?>
          <div style="padding:10px 12px; border-radius:10px; background:var(--mz-cream); border:1px solid var(--mz-border); margin-bottom:8px; font-size:13px;">
            <div style="display:flex; justify-content:space-between; gap:8px;">
              <strong style="color:var(--mz-green);"><?= e($pn['title']) ?></strong>
              <span class="badge <?= $pn['is_read'] ? 'badge-gray' : 'badge-amber' ?>" style="font-size:10px;"><?= $pn['is_read'] ? 'Read' : 'Unread' ?></span>
            </div>
            <div style="font-size:12px; color:var(--mz-muted); margin:2px 0;">To: <strong><?= e($pn['salesman_name']) ?></strong> (<?= e($pn['salesman_code']) ?>) • <?= date('d M, h:i A', strtotime($pn['created_at'])) ?></div>
            <div style="font-size:12.5px; color:var(--mz-text);"><?= e($pn['message']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Send Notification to Customer(s) -->
<div class="mz-split-2" style="margin-bottom:20px;">
  <div class="card">
    <h3 style="margin:0 0 14px; font-size:20px;">Send Notification to Customer(s)</h3>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="send_customer_notif" value="1">
      <div class="form-group">
        <label class="form-label">Select Customer</label>
        <select name="target_customer" class="form-control">
          <option value="all">All Registered Customers (Broadcast)</option>
          <?php foreach ($customersList as $cm): ?>
            <option value="<?= (int)$cm['id'] ?>"><?= e($cm['name']) ?> (<?= e($cm['phone']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Notification Title *</label>
        <input type="text" name="title" required class="form-control" placeholder="e.g. Fresh Assam Harvest Offer or Order Update">
      </div>
      <div class="form-group">
        <label class="form-label">Message *</label>
        <textarea name="message" rows="3" required class="form-control" placeholder="Write the message your customer will see in their Notification Bell & mobile alert..."></textarea>
      </div>
      <div class="form-group">
        <label class="form-label">Open Page on Click</label>
        <select name="link" class="form-control">
          <option value="shop.php">Shop Tea Catalogue</option>
          <option value="account.php?tab=orders">My Orders & Invoices</option>
          <option value="track-order.php">Track Order</option>
          <option value="wishlist.php">My Wishlist</option>
          <option value="index.php">Homepage</option>
        </select>
      </div>
      <button type="submit" class="btn btn-gold btn-sm">Send Customer Notification →</button>
    </form>
  </div>

  <div class="card">
    <h3 style="margin:0 0 14px; font-size:20px;">Recently Sent to Customers</h3>
    <?php if (empty($sentCustNotifs)): ?>
      <p style="color:var(--mz-muted); font-size:13.5px;">No customer notifications yet.</p>
    <?php else: ?>
      <div style="max-height:360px; overflow-y:auto;">
        <?php foreach ($sentCustNotifs as $cn): ?>
          <div style="padding:10px 12px; border-radius:10px; background:var(--mz-cream); border:1px solid var(--mz-border); margin-bottom:8px; font-size:13px;">
            <div style="display:flex; justify-content:space-between; gap:8px;">
              <strong style="color:var(--mz-green);"><?= e($cn['title']) ?></strong>
              <span class="badge <?= $cn['is_read'] ? 'badge-gray' : 'badge-amber' ?>" style="font-size:10px;"><?= $cn['is_read'] ? 'Read' : 'Unread' ?></span>
            </div>
            <div style="font-size:12px; color:var(--mz-muted); margin:2px 0;">To: <strong><?= e($cn['customer_name']) ?></strong> (<?= e($cn['phone']) ?>) • <?= date('d M, h:i A', strtotime($cn['created_at'])) ?></div>
            <div style="font-size:12.5px; color:var(--mz-text);"><?= e($cn['message']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<div class="mz-split-2">
  <div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
      <h3 style="margin:0; font-size:20px;">Admin System Alerts</h3>
      <a href="?mark_read=1" class="btn btn-outline btn-sm">Mark All Read</a>
    </div>
    <?php foreach ($notifs as $n): ?>
      <div style="padding:10px 12px; border-radius:10px; margin-bottom:8px; background:<?= $n['is_read'] ? 'var(--mz-cream)' : 'var(--mz-green-soft)' ?>; border:1px solid var(--mz-border);">
        <div style="display:flex; justify-content:space-between;">
          <strong style="font-size:13.5px; color:var(--mz-green);"><?= e($n['title']) ?></strong>
          <span style="font-size:11px; color:var(--mz-muted);"><?= date('d M, h:i A', strtotime($n['created_at'])) ?></span>
        </div>
        <div style="font-size:13px; color:var(--mz-text); margin-top:2px;"><?= e($n['message']) ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <h3 style="margin:0 0 14px; font-size:20px;">Customer Contact Messages (<?= count($msgs) ?>)</h3>
    <?php if (empty($msgs)): ?>
      <p style="color:var(--mz-muted); font-size:13.5px;">No contact form messages yet.</p>
    <?php else: ?>
      <?php foreach ($msgs as $m): ?>
        <div style="padding:12px; border-radius:10px; background:var(--mz-cream); border:1px solid var(--mz-border); margin-bottom:10px; font-size:13px;">
          <strong><?= e($m['name']) ?></strong> (<?= e($m['email']) ?> <?= $m['phone'] ? '• ' . e($m['phone']) : '' ?>)<br>
          <span style="color:var(--mz-green); font-weight:600;"><?= e($m['subject']) ?></span>
          <p style="margin:6px 0 0; color:var(--mz-muted);"><?= e($m['message']) ?></p>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
