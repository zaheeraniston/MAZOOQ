<?php
$adminTitle = 'India Post Integration — MAZOOQ Business';
$adminHeading = 'India Post API Integration & Dispatch Console';
require_once __DIR__ . '/includes/layout_start.php';
require_once __DIR__ . '/../includes/indiapost.php';

$client = new IndiaPostClient();
$pincodeResult = null;
$tariffResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['save_ip_config'])) {
        $fields = [
            'indiapost_env', 'indiapost_base_url', 'indiapost_username', 'indiapost_password',
            'indiapost_bulk_customer_id', 'indiapost_contract_id_sp', 'indiapost_contract_id_bp',
            'indiapost_contract_id_24sp', 'indiapost_contract_id_24parspl', 'indiapost_contract_id_48sp',
            'indiapost_sender_pincode', 'indiapost_sender_office_id', 'indiapost_sender_office_name',
            'indiapost_pickup_or_dropoff', 'indiapost_awb_prefix', 'indiapost_awb_next_seq',
            'indiapost_awb_suffix', 'indiapost_awb_end_seq', 'indiapost_webhook_secret'
        ];
        foreach ($fields as $f) {
            if ($f === 'indiapost_password' && trim((string)($_POST[$f] ?? '')) === '') {
                continue; // keep existing password if blank
            }
            $client->saveSetting($f, trim((string)($_POST[$f] ?? '')));
        }
        // Clear cached token when credentials/env change
        $client->saveSetting('indiapost_access_token', '');
        $client->saveSetting('indiapost_token_expires_at', '0');
        log_audit('admin', (int)$_SESSION['admin_id'], $_SESSION['admin_name'] ?? 'Admin', 'indiapost_config', 'Updated India Post API settings');
        set_flash('success', 'India Post configuration saved.');
        redirect(BASE_URL . '/admin/indiapost.php');
    }

    if (isset($_POST['test_auth'])) {
        $auth = $client->authenticate(true);
        if ($auth['ok']) {
            set_flash('success', 'India Post Authentication Successful! Access token cached (expires ' . date('h:i A', (int)$auth['expires_at']) . ').');
        } else {
            set_flash('error', 'Authentication failed: ' . ($auth['error'] ?? 'Unknown error'));
        }
        redirect(BASE_URL . '/admin/indiapost.php');
    }

    if (isset($_POST['set_origin_office'])) {
        $client->saveSetting('indiapost_sender_pincode', trim((string)$_POST['office_pin']));
        $client->saveSetting('indiapost_sender_office_id', trim((string)$_POST['office_id']));
        $client->saveSetting('indiapost_sender_office_name', trim((string)$_POST['office_name']));
        if (!empty($_POST['office_city'])) $client->saveSetting('indiapost_sender_city', trim((string)$_POST['office_city']));
        if (!empty($_POST['office_state'])) $client->saveSetting('indiapost_sender_state', trim((string)$_POST['office_state']));
        set_flash('success', 'Origin Post Office set to ' . trim((string)$_POST['office_name']) . ' (' . trim((string)$_POST['office_id']) . ').');
        redirect(BASE_URL . '/admin/indiapost.php');
    }

    if (isset($_POST['lookup_pincode'])) {
        $pincodeResult = $client->pincodeSearch((string)($_POST['search_pincode'] ?? ''));
        if (!$pincodeResult['ok']) {
            set_flash('error', $pincodeResult['error'] ?? 'Pincode lookup failed');
        }
    }

    if (isset($_POST['calc_tariff'])) {
        $tariffResult = $client->calculateTariff([
            'product_code' => $_POST['t_product'] ?? 'SP',
            'weight' => $_POST['t_weight'] ?? 500,
            'source_pincode' => $_POST['t_src_pin'] ?? '',
            'destination_pincode' => $_POST['t_dst_pin'] ?? '',
            'length' => $_POST['t_length'] ?? 20,
            'width' => $_POST['t_width'] ?? 15,
            'height' => $_POST['t_height'] ?? 10,
            'ins' => $_POST['t_ins'] ?? 0,
            'pod' => $_POST['t_pod'] ?? 'NO',
            'source_office_id' => $_POST['t_src_off'] ?? '',
            'destination_office_id' => $_POST['t_dst_off'] ?? '',
        ]);
        if (!$tariffResult['ok']) {
            set_flash('error', $tariffResult['error'] ?? 'Tariff calculation failed');
        }
    }

    if (isset($_POST['sync_all_tracking'])) {
        $awbs = db()->query("SELECT barcode_no FROM indiapost_shipments WHERE booking_status IN ('booked') ORDER BY id DESC LIMIT 500")->fetchAll(PDO::FETCH_COLUMN);
        if (empty($awbs)) {
            set_flash('error', 'No active India Post shipments to sync.');
        } else {
            $syncRes = $client->trackBulk($awbs);
            if ($syncRes['ok']) {
                set_flash('success', "Synced tracking for {$syncRes['updated']} India Post shipment(s).");
            } else {
                set_flash('error', 'Tracking sync failed: ' . ($syncRes['error'] ?? 'Unknown error'));
            }
        }
        redirect(BASE_URL . '/admin/indiapost.php');
    }
}

$shipments = db()->query("SELECT s.*, o.customer_name, o.shipping_city, o.shipping_pincode, o.order_status FROM indiapost_shipments s LEFT JOIN orders o ON o.id = s.order_id ORDER BY s.id DESC LIMIT 50")->fetchAll();
$webhookLogs = db()->query("SELECT * FROM indiapost_webhook_logs ORDER BY id DESC LIMIT 15")->fetchAll();
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$webhookUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL . '/api/indiapost_webhook.php';
$tokenExpiry = (int)$client->setting('indiapost_token_expires_at', '0');
$tokenActive = $client->setting('indiapost_access_token', '') !== '' && $tokenExpiry > time();
?>

<div style="display:grid; grid-template-columns:1.15fr 0.85fr; gap:20px; align-items:start; margin-bottom:20px;">
  <!-- Credentials & Config -->
  <div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
      <div>
        <h3 style="margin:0; font-size:20px;">India Post API Credentials</h3>
        <span style="font-size:12px; color:var(--mz-muted);">CEPT External Integration (v1)</span>
      </div>
      <div style="display:flex; gap:8px; align-items:center;">
        <span class="badge <?= $tokenActive ? 'badge-green' : 'badge-amber' ?>">
          <?= $tokenActive ? 'Token Active (' . date('h:i A', $tokenExpiry) . ')' : 'Token Inactive' ?>
        </span>
        <form method="post" style="margin:0;">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
          <input type="hidden" name="test_auth" value="1">
          <button type="submit" class="btn btn-outline btn-sm">Test Auth</button>
        </form>
      </div>
    </div>

    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="save_ip_config" value="1">
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
        <div class="form-group">
          <label class="form-label">Environment</label>
          <select name="indiapost_env" class="form-control">
            <option value="sandbox" <?= $client->setting('indiapost_env', 'sandbox') === 'sandbox' ? 'selected' : '' ?>>Sandbox / UAT (test.cept.gov.in)</option>
            <option value="production" <?= $client->setting('indiapost_env') === 'production' ? 'selected' : '' ?>>Production (Live)</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">API Base URL</label>
          <input type="url" name="indiapost_base_url" class="form-control" value="<?= e($client->setting('indiapost_base_url', 'https://test.cept.gov.in')) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">API Username (Phone / User ID)</label>
          <input type="text" name="indiapost_username" class="form-control" value="<?= e($client->setting('indiapost_username')) ?>" placeholder="e.g. 9999999999">
        </div>
        <div class="form-group">
          <label class="form-label">API Password</label>
          <input type="password" name="indiapost_password" class="form-control" placeholder="<?= $client->setting('indiapost_password') !== '' ? '•••••••• (saved)' : 'Enter password' ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Bulk Customer ID (10-digit)</label>
          <input type="text" name="indiapost_bulk_customer_id" class="form-control" value="<?= e($client->setting('indiapost_bulk_customer_id', '3000064781')) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Default Mode</label>
          <select name="indiapost_pickup_or_dropoff" class="form-control">
            <option value="DROPOFF" <?= $client->setting('indiapost_pickup_or_dropoff', 'DROPOFF') === 'DROPOFF' ? 'selected' : '' ?>>DROPOFF (Post Office Drop)</option>
            <option value="PICKUP" <?= $client->setting('indiapost_pickup_or_dropoff') === 'PICKUP' ? 'selected' : '' ?>>PICKUP (Doorstep Pickup)</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Contract ID — Speed Post</label>
          <input type="text" name="indiapost_contract_id_sp" class="form-control" value="<?= e($client->setting('indiapost_contract_id_sp', '41585456')) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Contract ID — Business Parcel</label>
          <input type="text" name="indiapost_contract_id_bp" class="form-control" value="<?= e($client->setting('indiapost_contract_id_bp', '41367422')) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Contract ID — 24h SP Doc</label>
          <input type="text" name="indiapost_contract_id_24sp" class="form-control" value="<?= e($client->setting('indiapost_contract_id_24sp', '41469430')) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Contract ID — 24h SPP Parspl</label>
          <input type="text" name="indiapost_contract_id_24parspl" class="form-control" value="<?= e($client->setting('indiapost_contract_id_24parspl', '41918281')) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Contract ID — 48h SP Doc</label>
          <input type="text" name="indiapost_contract_id_48sp" class="form-control" value="<?= e($client->setting('indiapost_contract_id_48sp', '41471113')) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Origin Pincode (6-digit)</label>
          <input type="text" name="indiapost_sender_pincode" class="form-control" value="<?= e($client->setting('indiapost_sender_pincode', '786001')) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Origin Office ID (8-digit)</label>
          <input type="text" name="indiapost_sender_office_id" class="form-control" value="<?= e($client->setting('indiapost_sender_office_id')) ?>" placeholder="Use Pincode Lookup →">
        </div>
        <div class="form-group">
          <label class="form-label">Origin Office Name</label>
          <input type="text" name="indiapost_sender_office_name" class="form-control" value="<?= e($client->setting('indiapost_sender_office_name')) ?>" placeholder="e.g. Dibrugarh HO">
        </div>
      </div>

      <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:10px; margin-top:4px;">
        <div class="form-group"><label class="form-label">AWB Prefix</label><input type="text" name="indiapost_awb_prefix" class="form-control" value="<?= e($client->setting('indiapost_awb_prefix', 'ET21433')) ?>"></div>
        <div class="form-group"><label class="form-label">Next Seq</label><input type="text" name="indiapost_awb_next_seq" class="form-control" value="<?= e($client->setting('indiapost_awb_next_seq', '001')) ?>"></div>
        <div class="form-group"><label class="form-label">End Seq</label><input type="text" name="indiapost_awb_end_seq" class="form-control" value="<?= e($client->setting('indiapost_awb_end_seq', '999')) ?>"></div>
        <div class="form-group"><label class="form-label">AWB Suffix</label><input type="text" name="indiapost_awb_suffix" class="form-control" value="<?= e($client->setting('indiapost_awb_suffix', 'XIN')) ?>"></div>
      </div>

      <div class="form-group">
        <label class="form-label">Webhook Endpoint (Share with India Post for IP Whitelisting)</label>
        <input type="text" readonly class="form-control" value="<?= e($webhookUrl) ?>" onclick="this.select()">
      </div>
      <div class="form-group">
        <label class="form-label">Webhook Secret (Optional X-Webhook-Secret)</label>
        <input type="text" name="indiapost_webhook_secret" class="form-control" value="<?= e($client->setting('indiapost_webhook_secret')) ?>" placeholder="Leave blank if India Post does not send custom secret header">
      </div>

      <button type="submit" class="btn btn-primary btn-sm">Save India Post Settings</button>
    </form>
  </div>

  <!-- Right Column: Pincode Lookup & Tariff Calculator -->
  <div style="display:flex; flex-direction:column; gap:20px;">
    <div class="card">
      <h3 style="margin:0 0 10px; font-size:18px;">Pin Code & Post Office Lookup</h3>
      <form method="post" style="display:flex; gap:8px; margin-bottom:12px;">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="lookup_pincode" value="1">
        <input type="text" name="search_pincode" class="form-control" maxlength="6" required placeholder="Enter 6-digit pincode (e.g. 570001)" value="<?= e($_POST['search_pincode'] ?? $client->setting('indiapost_sender_pincode', '786001')) ?>">
        <button type="submit" class="btn btn-primary btn-sm">Search</button>
      </form>
      <?php if ($pincodeResult && !empty($pincodeResult['ok'])): ?>
        <div style="max-height:240px; overflow-y:auto; font-size:12.5px;">
          <?php foreach ($pincodeResult['offices'] as $off):
            $isElig = !empty($off['delivery_office_flag']) && strtoupper((string)($off['office_type_code'] ?? '')) !== 'BPO';
          ?>
            <div style="padding:8px; border:1px solid var(--mz-border); border-radius:8px; margin-bottom:6px; display:flex; justify-content:space-between; align-items:center; gap:8px; background:<?= $isElig ? '#F0FDF4' : '#fff' ?>;">
              <div>
                <strong><?= e($off['office_name'] ?? '') ?></strong> (<?= e($off['office_type_code'] ?? '') ?>)<br>
                <span style="color:var(--mz-muted);">ID: <code><?= e($off['office_id'] ?? '') ?></code> • <?= e($off['city_name'] ?? '') ?>, <?= e($off['state_name'] ?? '') ?></span>
              </div>
              <?php if ($isElig): ?>
                <form method="post" style="margin:0;">
                  <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                  <input type="hidden" name="set_origin_office" value="1">
                  <input type="hidden" name="office_pin" value="<?= e((string)($off['pincode'] ?? '')) ?>">
                  <input type="hidden" name="office_id" value="<?= e((string)($off['office_id'] ?? '')) ?>">
                  <input type="hidden" name="office_name" value="<?= e((string)($off['office_name'] ?? '')) ?>">
                  <input type="hidden" name="office_city" value="<?= e((string)($off['city_name'] ?? '')) ?>">
                  <input type="hidden" name="office_state" value="<?= e((string)($off['state_name'] ?? '')) ?>">
                  <button type="submit" class="btn btn-outline btn-sm">Set Origin</button>
                </form>
              <?php else: ?>
                <span class="badge badge-gray">Non-Delivery</span>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="card">
      <h3 style="margin:0 0 10px; font-size:18px;">Live Tariff Calculator</h3>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="calc_tariff" value="1">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
          <div class="form-group">
            <label class="form-label">Service</label>
            <select name="t_product" class="form-control">
              <option value="SP">Speed Post (SP)</option>
              <option value="BP">Business Parcel (BP)</option>
              <option value="24_SPEEDPOST_DOC">24 SP DOC</option>
              <option value="24_SPP_PARSPL">24 SPP PARSPL</option>
              <option value="48_SPEEDPOST_DOC">48 SP DOC</option>
            </select>
          </div>
          <div class="form-group"><label class="form-label">Weight (grams)</label><input type="number" name="t_weight" class="form-control" value="<?= e($_POST['t_weight'] ?? '500') ?>"></div>
          <div class="form-group"><label class="form-label">Source Pincode</label><input type="text" name="t_src_pin" class="form-control" value="<?= e($_POST['t_src_pin'] ?? $client->setting('indiapost_sender_pincode', '786001')) ?>"></div>
          <div class="form-group"><label class="form-label">Destination Pincode</label><input type="text" name="t_dst_pin" class="form-control" value="<?= e($_POST['t_dst_pin'] ?? '110001') ?>"></div>
          <div class="form-group"><label class="form-label">L × W × H (cm)</label>
            <div style="display:flex; gap:4px;">
              <input type="number" step="0.5" name="t_length" class="form-control" value="<?= e($_POST['t_length'] ?? '20') ?>">
              <input type="number" step="0.5" name="t_width" class="form-control" value="<?= e($_POST['t_width'] ?? '15') ?>">
              <input type="number" step="0.5" name="t_height" class="form-control" value="<?= e($_POST['t_height'] ?? '10') ?>">
            </div>
          </div>
          <div class="form-group"><label class="form-label">Insurance (₹)</label><input type="number" name="t_ins" class="form-control" value="<?= e($_POST['t_ins'] ?? '0') ?>"></div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Calculate Tariff</button>
      </form>
      <?php if ($tariffResult && !empty($tariffResult['ok']) && !empty($tariffResult['tariff'])):
        $t = $tariffResult['tariff'];
      ?>
        <div style="margin-top:12px; background:var(--mz-cream); padding:10px 12px; border-radius:10px; font-size:13px;">
          <strong>Product:</strong> <?= e((string)($t['product_code'] ?? '')) ?> (<?= e((string)($t['delivery_type'] ?? '')) ?>)<br>
          <strong>Chargeable Weight:</strong> <?= e((string)($t['chargeable_weight'] ?? '')) ?>g<br>
          <strong>Base Tariff:</strong> ₹<?= e((string)($t['base_tariff'] ?? '0')) ?> | <strong>Tax:</strong> ₹<?= e((string)($t['total_tax'] ?? '0')) ?><br>
          <strong style="color:var(--mz-green); font-size:15px;">Final Amount: ₹<?= e((string)($t['final_amount'] ?? '0')) ?></strong>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Booked Shipments -->
<div class="card table-wrap" style="margin-bottom:20px;">
  <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
    <h3 style="margin:0; font-size:20px;">India Post Booked Shipments</h3>
    <form method="post" style="margin:0;">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="sync_all_tracking" value="1">
      <button type="submit" class="btn btn-gold btn-sm">Sync All Active AWBs (Bulk Tracking)</button>
    </form>
  </div>
  <table class="mz-table">
    <thead>
      <tr><th>Order #</th><th>AWB / Barcode</th><th>Service</th><th>Customer & PIN</th><th>Tariff</th><th>Last Tracking Event</th><th>Status</th><th>Label</th></tr>
    </thead>
    <tbody>
      <?php if (empty($shipments)): ?>
        <tr><td colspan="8" style="text-align:center; color:var(--mz-muted);">No India Post shipments booked yet. Open any order in <strong>Orders</strong> and click <strong>Book with India Post</strong>.</td></tr>
      <?php else: foreach ($shipments as $s): ?>
        <tr>
          <td><a href="<?= BASE_URL ?>/admin/orders.php?view=<?= (int)$s['order_id'] ?>"><strong>#<?= e($s['order_number']) ?></strong></a></td>
          <td><code><?= e($s['barcode_no']) ?></code></td>
          <td><?= e($s['article_type']) ?><br><span style="font-size:11px; color:var(--mz-muted);"><?= e($s['pickup_or_dropoff']) ?></span></td>
          <td><?= e($s['customer_name'] ?? '') ?><br><span style="font-size:11px; color:var(--mz-muted);"><?= e($s['shipping_city'] ?? '') ?> - <?= e($s['shipping_pincode'] ?? '') ?></span></td>
          <td><?= $s['calculated_tariff'] !== null ? inr((float)$s['calculated_tariff']) : '-' ?></td>
          <td style="font-size:12px;"><?= e($s['last_event_desc'] ?: 'Booked') ?><br><span style="color:var(--mz-muted);"><?= e($s['last_event_office'] ?: '') ?></span></td>
          <td><span class="badge <?= $s['booking_status'] === 'delivered' ? 'badge-green' : ($s['booking_status'] === 'rts' ? 'badge-red' : 'badge-amber') ?>"><?= e(strtoupper($s['booking_status'])) ?></span></td>
          <td>
            <a href="<?= BASE_URL ?>/api/indiapost_label.php?order_id=<?= (int)$s['order_id'] ?>&size=A6" target="_blank" class="btn btn-outline btn-sm">A6 Label</a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<!-- Webhook Logs -->
<div class="card table-wrap">
  <h3 style="margin:0 0 12px; font-size:18px;">Recent India Post Webhook Events</h3>
  <table class="mz-table">
    <thead><tr><th>Time</th><th>Article #</th><th>Event Code</th><th>Description</th><th>Office</th><th>Source IP</th></tr></thead>
    <tbody>
      <?php if (empty($webhookLogs)): ?>
        <tr><td colspan="6" style="text-align:center; color:var(--mz-muted);">No webhook events received yet.</td></tr>
      <?php else: foreach ($webhookLogs as $wl): ?>
        <tr>
          <td style="font-size:12px;"><?= date('d M, h:i A', strtotime($wl['created_at'])) ?></td>
          <td><code><?= e($wl['article_number'] ?? '') ?></code></td>
          <td><?= e($wl['event_code'] ?? '') ?></td>
          <td><?= e($wl['event_description'] ?? '') ?></td>
          <td><?= e($wl['event_office_name'] ?? '') ?></td>
          <td style="font-size:12px;"><?= e($wl['source_ip'] ?? '') ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
