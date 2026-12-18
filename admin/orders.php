<?php
$adminTitle = 'Orders & Shipments — MAZOOQ Business';
$adminHeading = 'Orders & Shipments';
require_once __DIR__ . '/includes/layout_start.php';
require_once __DIR__ . '/../includes/indiapost.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['verify_payment'])) {
        $oid = (int)$_POST['order_id'];
        $action = $_POST['verify_payment'];
        $ord = db()->query("SELECT * FROM orders WHERE id = $oid")->fetch();
        if ($ord) {
            if ($action === 'approve') {
                $nextSt = $ord['order_status'] === 'pending' ? 'processing' : $ord['order_status'];
                db()->prepare("UPDATE orders SET payment_status = 'paid', order_status = ? WHERE id = ?")->execute([$nextSt, $oid]);
                db()->prepare("INSERT INTO order_status_history (order_id, status, note, created_by) VALUES (?, ?, 'Payment screenshot verified & order confirmed', ?)")
                    ->execute([$oid, $nextSt, $_SESSION['admin_name'] ?? 'Admin']);
                if (!empty($ord['customer_id'])) {
                    add_customer_notification((int)$ord['customer_id'], 'order_done', "Order #{$ord['order_number']} Has Been Done!", "Your payment is confirmed and your GST Invoice is now ready to download.", "track-order.php?order={$ord['order_number']}");
                }
                log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'payment_verified', "Verified payment for Order #{$ord['order_number']}");
                set_flash('success', "Payment verified! Order #{$ord['order_number']} confirmed and customer notified.");
            } elseif ($action === 'reject') {
                db()->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = ?")->execute([$oid]);
                db()->prepare("INSERT INTO order_status_history (order_id, status, note, created_by) VALUES (?, ?, 'Payment screenshot rejected by Admin', ?)")
                    ->execute([$oid, $ord['order_status'], $_SESSION['admin_name'] ?? 'Admin']);
                if (!empty($ord['customer_id'])) {
                    add_customer_notification((int)$ord['customer_id'], 'payment_issue', "Payment Issue on #{$ord['order_number']}", "Your payment screenshot could not be verified. Please contact support.", "track-order.php?order={$ord['order_number']}");
                }
                set_flash('error', "Payment marked as failed and customer notified.");
            }
        }
        redirect(BASE_URL . '/admin/orders.php?view=' . $oid);
    }
    if (isset($_POST['book_indiapost'])) {
        $oid = (int)$_POST['order_id'];
        $ord = db()->query("SELECT * FROM orders WHERE id = $oid")->fetch();
        if ($ord) {
            $ipClient = new IndiaPostClient();
            $res = $ipClient->bookOrder($ord, [
                'article_type' => $_POST['ip_article_type'] ?? '',
                'barcode_no' => $_POST['ip_barcode_no'] ?? '',
                'pickup_or_dropoff' => $_POST['ip_mode'] ?? '',
            ]);
            if ($res['ok']) {
                log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'indiapost_book', "Booked Order #{$ord['order_number']} -> AWB {$res['barcode_no']}");
                set_flash('success', "Booked with India Post! AWB: {$res['barcode_no']}");
            } else {
                set_flash('error', 'India Post Booking Failed: ' . ($res['error'] ?? 'Unknown error'));
            }
        }
        redirect(BASE_URL . '/admin/orders.php?view=' . $oid);
    }
    if (isset($_POST['sync_indiapost_order'])) {
        $oid = (int)$_POST['order_id'];
        $awb = trim((string)($_POST['ip_barcode_no'] ?? ''));
        if ($awb !== '') {
            $ipClient = new IndiaPostClient();
            $res = $ipClient->trackBulk([$awb]);
            if ($res['ok']) {
                set_flash('success', "India Post tracking synced for AWB $awb.");
            } else {
                set_flash('error', 'Tracking sync failed: ' . ($res['error'] ?? 'Unknown error'));
            }
        }
        redirect(BASE_URL . '/admin/orders.php?view=' . $oid);
    }
    if (isset($_POST['update_order'])) {
        $oid = (int)$_POST['order_id'];
        $newStatus = trim((string)$_POST['order_status']);
        $courier = trim((string)($_POST['courier_name'] ?? ''));
        $tracking = trim((string)($_POST['tracking_number'] ?? ''));
        $notes = trim((string)($_POST['internal_notes'] ?? ''));
        if (update_order_status_with_sync($oid, $newStatus, $courier ?: null, $tracking ?: null, $_SESSION['admin_name'] ?? 'Admin')) {
            db()->prepare("UPDATE orders SET internal_notes = ? WHERE id = ?")->execute([$notes ?: null, $oid]);
            db()->prepare("INSERT INTO order_status_history (order_id, status, note, created_by) VALUES (?, ?, ?, ?)")
                ->execute([$oid, $newStatus, $notes ?: "Updated to $newStatus", $_SESSION['admin_name'] ?? 'Admin']);
            $ord = db()->query("SELECT order_number, customer_id FROM orders WHERE id = $oid")->fetch();
            if ($ord && !empty($ord['customer_id'])) {
                $niceSt = ucwords(str_replace('_', ' ', $newStatus));
                add_customer_notification((int)$ord['customer_id'], 'order_status', "Order #{$ord['order_number']} is $niceSt", "Your order status has been updated to $niceSt" . ($tracking ? " (AWB: $tracking)" : "."), "track-order.php?order={$ord['order_number']}");
            }
            log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'order_update', "Order ID $oid -> $newStatus");
            set_flash('success', 'Order updated, customer notified, and stock/commissions synchronized.');
        }
        redirect(BASE_URL . '/admin/orders.php?view=' . $oid);
    }
    if (isset($_POST['book_indiapost'])) {
        $oid = (int)$_POST['order_id'];
        $ord = db()->query("SELECT * FROM orders WHERE id = $oid")->fetch();
        if ($ord) {
            $ipClient = new IndiaPostClient();
            $res = $ipClient->bookOrder($ord, [
                'article_type' => $_POST['ip_article_type'] ?? '',
                'barcode_no' => $_POST['ip_barcode_no'] ?? '',
                'pickup_or_dropoff' => $_POST['ip_mode'] ?? '',
            ]);
            if ($res['ok']) {
                log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'indiapost_book', "Booked Order #{$ord['order_number']} -> AWB {$res['barcode_no']}");
                set_flash('success', "Booked with India Post! AWB: {$res['barcode_no']}");
            } else {
                set_flash('error', 'India Post Booking Failed: ' . ($res['error'] ?? 'Unknown error'));
            }
        }
        redirect(BASE_URL . '/admin/orders.php?view=' . $oid);
    }
    if (isset($_POST['sync_indiapost_order'])) {
        $oid = (int)$_POST['order_id'];
        $awb = trim((string)($_POST['ip_barcode_no'] ?? ''));
        if ($awb !== '') {
            $ipClient = new IndiaPostClient();
            $res = $ipClient->trackBulk([$awb]);
            if ($res['ok']) {
                set_flash('success', "India Post tracking synced for AWB $awb.");
            } else {
                set_flash('error', 'Tracking sync failed: ' . ($res['error'] ?? 'Unknown error'));
            }
        }
        redirect(BASE_URL . '/admin/orders.php?view=' . $oid);
    }
    if (isset($_POST['bulk_action']) && !empty($_POST['selected_orders']) && is_array($_POST['selected_orders'])) {
        $bStatus = trim((string)($_POST['bulk_status'] ?? ''));
        if ($bStatus !== '') {
            foreach ($_POST['selected_orders'] as $oid) {
                $oid = (int)$oid;
                update_order_status_with_sync($oid, $bStatus, null, null, $_SESSION['admin_name'] ?? 'Admin');
                db()->prepare("INSERT INTO order_status_history (order_id, status, note, created_by) VALUES (?, ?, 'Bulk status update', ?)")
                    ->execute([$oid, $bStatus, $_SESSION['admin_name'] ?? 'Admin']);
            }
            set_flash('success', count($_POST['selected_orders']) . ' orders updated to ' . $bStatus);
        }
        redirect(BASE_URL . '/admin/orders.php');
    }
}

$statusFilter = $_GET['status'] ?? '';
$q = trim((string)($_GET['q'] ?? ''));
$where = ["1=1"];
$params = [];
if ($statusFilter !== '') { $where[] = "o.order_status = ?"; $params[] = $statusFilter; }
if ($q !== '') {
    $where[] = "(o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ? OR o.tracking_number LIKE ?)";
    $like = "%$q%"; array_push($params, $like, $like, $like, $like);
}
$stmt = db()->prepare("SELECT o.*, s.name AS salesman_name FROM orders o LEFT JOIN salesmen s ON s.id = o.salesman_id WHERE " . implode(' AND ', $where) . " ORDER BY o.id DESC");
$stmt->execute($params);
$orders = $stmt->fetchAll();

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="mazooq_orders_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Order #', 'Date', 'Customer', 'Phone', 'State', 'Total', 'Payment', 'Status', 'Courier', 'Tracking']);
    foreach ($orders as $o) fputcsv($out, [$o['order_number'], $o['created_at'], $o['customer_name'], $o['customer_phone'], $o['shipping_state'], $o['total_amount'], $o['payment_status'], $o['order_status'], $o['courier_name'], $o['tracking_number']]);
    fclose($out); exit;
}

$viewOrder = null; $viewItems = []; $viewHistory = [];
if (!empty($_GET['view'])) {
    $vStmt = db()->prepare("SELECT o.*, s.name AS salesman_name FROM orders o LEFT JOIN salesmen s ON s.id = o.salesman_id WHERE o.id = ?");
    $vStmt->execute([(int)$_GET['view']]);
    $viewOrder = $vStmt->fetch();
    if ($viewOrder) {
        $iStmt = db()->prepare("SELECT * FROM order_items WHERE order_id = ?"); $iStmt->execute([$viewOrder['id']]); $viewItems = $iStmt->fetchAll();
        $hStmt = db()->prepare("SELECT * FROM order_status_history WHERE order_id = ? ORDER BY id DESC"); $hStmt->execute([$viewOrder['id']]); $viewHistory = $hStmt->fetchAll();
    }
}
?>

<div class="card" style="margin-bottom:16px; padding:16px;">
  <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
    <div style="display:flex; gap:6px; flex-wrap:wrap;">
      <?php foreach ([''=>'All','pending'=>'Pending','processing'=>'Processing','ready_to_ship'=>'Ready to Ship','shipped'=>'Shipped','delivered'=>'Delivered','cancelled'=>'Cancelled'] as $k => $lbl): ?>
        <a href="?status=<?= urlencode($k) ?>" class="btn btn-sm <?= $statusFilter === $k ? 'btn-primary' : 'btn-outline' ?>"><?= $lbl ?></a>
      <?php endforeach; ?>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
      <form method="get" style="display:flex; gap:6px;">
        <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
        <input type="text" name="q" value="<?= e($q) ?>" class="form-control" style="width:210px; padding:7px 12px;" placeholder="Order #, customer, AWB...">
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
      </form>
      <a href="?status=<?= urlencode($statusFilter) ?>&q=<?= urlencode($q) ?>&export=csv" class="btn btn-gold btn-sm"><?= mz_icon('download', 14) ?> Export CSV</a>
    </div>
  </div>
</div>

<div style="display:grid; grid-template-columns:<?= $viewOrder ? '1.2fr 0.8fr' : '1fr' ?>; gap:20px; align-items:start;">
  <form method="post" class="card table-wrap">
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
    <input type="hidden" name="bulk_action" value="1">
    <div style="display:flex; gap:8px; align-items:center; margin-bottom:12px;">
      <select name="bulk_status" class="form-control" style="max-width:190px; padding:6px 10px;">
        <option value="">Bulk Status Update...</option>
        <option value="processing">Mark Processing</option>
        <option value="ready_to_ship">Mark Ready to Ship</option>
        <option value="shipped">Mark Shipped</option>
        <option value="delivered">Mark Delivered</option>
      </select>
      <button type="submit" class="btn btn-outline btn-sm">Apply Bulk</button>
    </div>
    <table class="mz-table">
      <thead><tr><th><input type="checkbox" onclick="document.querySelectorAll('.ord-chk').forEach(c=>c.checked=this.checked)"></th><th>Order ID</th><th>Customer</th><th>Amount</th><th>Payment</th><th>Status</th><th>Courier / AWB</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td><input type="checkbox" name="selected_orders[]" value="<?= (int)$o['id'] ?>" class="ord-chk"></td>
            <td><strong>#<?= e($o['order_number']) ?></strong><br><span style="font-size:11px; color:var(--mz-muted);"><?= date('d M, h:i A', strtotime($o['created_at'])) ?></span></td>
            <td><?= e($o['customer_name']) ?><br><span style="font-size:11.5px; color:var(--mz-muted);"><?= e($o['customer_phone']) ?></span></td>
            <td class="tabular-nums"><strong><?= inr((float)$o['total_amount']) ?></strong></td>
            <td><span class="badge <?= status_badge_class($o['payment_status']) ?>"><?= strtoupper(e($o['payment_method'])) ?> • <?= e($o['payment_status']) ?></span></td>
            <td><span class="badge <?= status_badge_class($o['order_status']) ?>"><?= e(str_replace('_',' ',$o['order_status'])) ?></span></td>
            <td style="font-size:12px;"><?= e($o['courier_name'] ?: '-') ?><br><?= e($o['tracking_number'] ?: '') ?></td>
            <td><a href="?status=<?= urlencode($statusFilter) ?>&view=<?= (int)$o['id'] ?>" class="btn btn-outline btn-sm">Manage</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </form>

  <?php if ($viewOrder): ?>
    <div class="card admin-order-panel" style="position:sticky; top:76px;">
      <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--mz-border); padding-bottom:12px; margin-bottom:14px;">
        <div>
          <h3 style="margin:0; font-size:22px;">Order #<?= e($viewOrder['order_number']) ?></h3>
          <span style="font-size:12px; color:var(--mz-muted);">Invoice: <?= e($viewOrder['invoice_number']) ?></span>
        </div>
        <a href="<?= BASE_URL ?>/invoice.php?order=<?= e($viewOrder['order_number']) ?>" target="_blank" class="btn btn-outline btn-sm"><?= mz_icon('receipt', 14) ?> Invoice</a>
      </div>

      <div style="font-size:13px; background:var(--mz-cream); padding:12px; border-radius:10px; margin-bottom:14px;">
        <strong><?= e($viewOrder['customer_name']) ?></strong> (<?= e($viewOrder['customer_phone']) ?>)<br>
        <?= e($viewOrder['shipping_address']) ?>, <?= e($viewOrder['shipping_city']) ?>, <?= e($viewOrder['shipping_state']) ?> - <?= e($viewOrder['shipping_pincode']) ?>
        <?php if ($viewOrder['salesman_name']): ?><div style="margin-top:6px; color:var(--mz-green);"><strong>Salesman:</strong> <?= e($viewOrder['salesman_name']) ?> (<?= e($viewOrder['referral_code_used']) ?>)</div><?php endif; ?>
        <?php if ($viewOrder['coupon_code']): ?><div style="color:var(--mz-leaf);"><strong>Coupon:</strong> <?= e($viewOrder['coupon_code']) ?> (-<?= inr((float)$viewOrder['discount_amount']) ?>)</div><?php endif; ?>
      </div>

      <div style="margin-bottom:14px; font-size:13px;">
        <?php foreach ($viewItems as $it): ?>
          <div style="display:flex; justify-content:space-between; padding:5px 0; border-bottom:1px solid #F0EAE0;">
            <span><?= e($it['product_name']) ?> (<?= e($it['weight_label']) ?>) × <?= (int)$it['qty'] ?></span>
            <strong><?= inr((float)$it['line_total']) ?></strong>
          </div>
        <?php endforeach; ?>
      </div>

      <?php if ($viewOrder['payment_method'] === 'upi_qr' || !empty($viewOrder['payment_screenshot'])): ?>
        <div style="background:var(--mz-gold-soft); border:1px solid #EAD394; border-radius:12px; padding:12px; margin-bottom:14px; font-size:13px;">
          <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
            <strong style="color:var(--mz-green);">UPI / QR Payment Proof</strong>
            <span class="badge <?= status_badge_class($viewOrder['payment_status']) ?>"><?= e($viewOrder['payment_status']) ?></span>
          </div>
          <?php if (!empty($viewOrder['payment_utr'])): ?>
            <div style="margin-bottom:6px;">UTR / Ref: <code><?= e($viewOrder['payment_utr']) ?></code></div>
          <?php endif; ?>
          <?php if (!empty($viewOrder['payment_screenshot'])): ?>
            <a href="<?= BASE_URL ?>/<?= e($viewOrder['payment_screenshot']) ?>" target="_blank" style="display:inline-block; margin-bottom:10px;">
              <img src="<?= BASE_URL ?>/<?= e($viewOrder['payment_screenshot']) ?>" alt="Payment Screenshot" style="max-height:140px; border-radius:8px; border:1px solid var(--mz-border);">
              <div style="font-size:11px; color:var(--mz-green); font-weight:700; margin-top:3px;">View Full Screenshot ↗</div>
            </a>
          <?php endif; ?>
          <?php if ($viewOrder['payment_status'] !== 'paid'): ?>
            <form method="post" style="display:flex; gap:8px;">
              <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
              <input type="hidden" name="order_id" value="<?= (int)$viewOrder['id'] ?>">
              <button type="submit" name="verify_payment" value="approve" class="btn btn-primary btn-sm" style="flex:1;">Verify Payment & Mark Done</button>
              <button type="submit" name="verify_payment" value="reject" class="btn btn-outline btn-sm" style="color:#991B1B;">Reject</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="update_order" value="1">
        <input type="hidden" name="order_id" value="<?= (int)$viewOrder['id'] ?>">
        <div class="form-group">
          <label class="form-label">Order Status</label>
          <select name="order_status" class="form-control">
            <?php foreach (['pending','processing','ready_to_ship','shipped','delivered','cancelled','returned'] as $st): ?>
              <option value="<?= $st ?>" <?= $viewOrder['order_status'] === $st ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$st)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
          <div class="form-group">
            <label class="form-label">Courier</label>
            <select name="courier_name" class="form-control">
              <option value="Delhivery" <?= $viewOrder['courier_name'] === 'Delhivery' ? 'selected' : '' ?>>Delhivery</option>
              <option value="India Post" <?= $viewOrder['courier_name'] === 'India Post' ? 'selected' : '' ?>>India Post</option>
              <option value="Manual" <?= $viewOrder['courier_name'] === 'Manual' ? 'selected' : '' ?>>Manual</option>
            </select>
          </div>
          <div class="form-group"><label class="form-label">Tracking / AWB</label><input type="text" name="tracking_number" class="form-control" value="<?= e($viewOrder['tracking_number']) ?>"></div>
        </div>
        <div class="form-group"><label class="form-label">Internal Notes</label><input type="text" name="internal_notes" class="form-control" value="<?= e($viewOrder['internal_notes']) ?>" placeholder="Internal packing/dispatch note"></div>
        <button type="submit" class="btn btn-primary btn-block btn-sm">Update Status & Sync</button>
      </form>

      <?php
      $ipShipStmt = db()->prepare("SELECT * FROM indiapost_shipments WHERE order_id = ? ORDER BY id DESC LIMIT 1");
      $ipShipStmt->execute([(int)$viewOrder['id']]);
      $ipShip = $ipShipStmt->fetch();
      ?>
      <div style="margin-top:16px; border-top:1px solid var(--mz-border); padding-top:14px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
          <strong style="font-size:13px; color:var(--mz-green);">India Post Dispatch</strong>
          <a href="<?= BASE_URL ?>/admin/indiapost.php" style="font-size:11.5px; color:var(--mz-muted);">API Console →</a>
        </div>
        <?php if ($ipShip): ?>
          <div style="background:var(--mz-cream); border:1px solid var(--mz-border); border-radius:10px; padding:10px 12px; font-size:12.5px; margin-bottom:8px;">
            <div>AWB: <code><strong><?= e($ipShip['barcode_no']) ?></strong></code> (<?= e($ipShip['article_type']) ?>)</div>
            <?php if ($ipShip['calculated_tariff'] !== null): ?><div>Tariff: <strong><?= inr((float)$ipShip['calculated_tariff']) ?></strong></div><?php endif; ?>
            <?php if (!empty($ipShip['last_event_desc'])): ?><div style="color:var(--mz-muted); margin-top:3px;">Latest: <?= e($ipShip['last_event_desc']) ?><?= $ipShip['last_event_office'] ? ' (' . e($ipShip['last_event_office']) . ')' : '' ?></div><?php endif; ?>
          </div>
          <div style="display:flex; gap:6px; flex-wrap:wrap;">
            <a href="<?= BASE_URL ?>/api/indiapost_label.php?order_id=<?= (int)$viewOrder['id'] ?>&size=A6" target="_blank" class="btn btn-outline btn-sm">A6 Label PDF</a>
            <a href="<?= BASE_URL ?>/api/indiapost_label.php?order_id=<?= (int)$viewOrder['id'] ?>&size=A7" target="_blank" class="btn btn-outline btn-sm">A7 Label</a>
            <form method="post" style="margin:0;">
              <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
              <input type="hidden" name="sync_indiapost_order" value="1">
              <input type="hidden" name="order_id" value="<?= (int)$viewOrder['id'] ?>">
              <input type="hidden" name="ip_barcode_no" value="<?= e($ipShip['barcode_no']) ?>">
              <button type="submit" class="btn btn-gold btn-sm">Sync Tracking</button>
            </form>
          </div>
        <?php else: ?>
          <form method="post" style="display:grid; gap:8px;">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="book_indiapost" value="1">
            <input type="hidden" name="order_id" value="<?= (int)$viewOrder['id'] ?>">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px;">
              <select name="ip_article_type" class="form-control" style="padding:6px 8px; font-size:12px;">
                <option value="SP_INLAND_PARCEL">Speed Post Parcel</option>
                <option value="SP_INLAND_DOC">Speed Post Doc (≤500g)</option>
                <option value="BUSINESS_PARCEL">Business Parcel</option>
                <option value="24_SPP_PARSPL">24h SPP Parspl</option>
                <option value="24_SPEEDPOST_DOC">24h SP Doc</option>
                <option value="48_SPEEDPOST_DOC">48h SP Doc</option>
              </select>
              <select name="ip_mode" class="form-control" style="padding:6px 8px; font-size:12px;">
                <option value="DROPOFF">Dropoff at PO</option>
                <option value="PICKUP">Doorstep Pickup</option>
              </select>
            </div>
            <input type="text" name="ip_barcode_no" class="form-control" style="padding:6px 8px; font-size:12px;" placeholder="Custom AWB (leave blank to auto-generate)">
            <button type="submit" class="btn btn-outline btn-sm" style="border-color:var(--mz-green); color:var(--mz-green);">Book with India Post API</button>
          </form>
        <?php endif; ?>
      </div>

      <?php if (!empty($viewHistory)): ?>
        <div style="margin-top:16px; border-top:1px solid var(--mz-border); padding-top:12px;">
          <strong style="font-size:12.5px; color:var(--mz-green);">Status Timeline</strong>
          <?php foreach ($viewHistory as $h): ?>
            <div style="font-size:12px; color:var(--mz-muted); margin-top:6px;">
              <strong><?= e(ucwords(str_replace('_',' ',$h['status']))) ?></strong> — <?= e($h['note']) ?> (<?= date('d M, h:i A', strtotime($h['created_at'])) ?>)
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<style>@media(max-width:960px){ .admin-order-panel { position: static !important; } }</style>
<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
