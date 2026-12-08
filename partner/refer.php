<?php
$pwaTitle = 'Refer & Earn — MAZOOQ Partner';
require_once __DIR__ . '/includes/layout_start.php';

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$refLink = $scheme . '://' . $host . BASE_URL . '/?ref=' . urlencode($salesman['referral_code']);
$waText = rawurlencode("Hello! Order fresh Assam & Nilgiri Tea from MAZOOQ Tea using my partner link & code {$salesman['referral_code']}: $refLink");

$refCusts = (int)db()->query("SELECT COUNT(*) FROM customers WHERE referred_by_salesman_id = $sid")->fetchColumn();
$refOrders = (int)db()->query("SELECT COUNT(*) FROM orders WHERE salesman_id = $sid")->fetchColumn();
$refEarned = (float)db()->query("SELECT COALESCE(SUM(commission_amount),0) FROM commissions WHERE salesman_id = $sid AND status != 'reversed'")->fetchColumn();
?>

<div class="card" style="text-align:center; padding:30px 22px; margin-bottom:18px;">
<?php if ($salesman['kyc_status'] !== 'approved'): ?>
  <div style="width:68px; height:68px; border-radius:20px; background:var(--mz-gold-soft); color:#92400E; display:grid; place-items:center; margin:0 auto 16px; border:1px solid #EAD394;">
    <?= mz_icon('lock', 30) ?>
  </div>
  <div class="section-eyebrow" style="color:#92400E;">KYC Status: <?= strtoupper(e($salesman['kyc_status'])) ?></div>
  <h2 style="margin:6px 0 10px; font-size:28px;">Referral Tools <span class="serif-italic">Locked</span></h2>
  <p style="font-size:14px; color:var(--mz-muted); max-width:460px; margin:0 auto 20px; line-height:1.65;">
    <?php if ($salesman['kyc_status'] === 'rejected'): ?>
      Your KYC verification was rejected<?= !empty($salesman['kyc_remarks']) ? ' (' . e($salesman['kyc_remarks']) . ')' : '' ?>. Please contact Admin to resubmit your documents and unlock referrals.
    <?php else: ?>
      Your KYC documents (<strong><?= e($salesman['kyc_doc_type'] ?: 'ID Proof') ?></strong>) are currently under Admin review. Your referral code, personal QR code, and sharing links will unlock automatically once approved.
    <?php endif; ?>
  </p>
  <div style="background:var(--mz-cream); border:1px dashed var(--mz-border); border-radius:14px; padding:14px; max-width:340px; margin:0 auto 20px; font-size:13px; color:var(--mz-muted);">
    Partner ID: <strong style="color:var(--mz-green);"><?= e($salesman['salesman_code']) ?></strong> • Commission Rate: <strong><?= (float)$salesman['commission_pct'] ?>%</strong>
  </div>
  <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
    <a href="<?= BASE_URL ?>/partner/profile.php" class="btn btn-primary btn-sm">View KYC & Profile</a>
    <a href="<?= BASE_URL ?>/partner/index.php" class="btn btn-outline btn-sm">Back to Dashboard</a>
  </div>
<?php else: ?>
  <div class="section-eyebrow">Invite Customers & Earn <?= (float)$salesman['commission_pct'] ?>%</div>
  <h2 style="margin:4px 0 8px; font-size:30px;">Share Your <span class="serif-italic">Referral Identity</span></h2>
  <p style="font-size:13.5px; color:var(--mz-muted); max-width:500px; margin:0 auto 20px;">
    Share your personal link, code, or QR code. Every customer who registers or orders through it is mapped to your account for first and repeat orders.
  </p>

  <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:10px; max-width:460px; margin:0 auto 20px;">
    <div style="background:var(--mz-cream); padding:10px; border-radius:10px; border:1px solid var(--mz-border);">
      <div style="font-size:11px; color:var(--mz-muted);">Referred Customers</div>
      <strong class="tabular-nums" style="font-size:18px; color:var(--mz-green);"><?= $refCusts ?></strong>
    </div>
    <div style="background:var(--mz-cream); padding:10px; border-radius:10px; border:1px solid var(--mz-border);">
      <div style="font-size:11px; color:var(--mz-muted);">Total Orders</div>
      <strong class="tabular-nums" style="font-size:18px; color:var(--mz-green);"><?= $refOrders ?></strong>
    </div>
    <div style="background:var(--mz-cream); padding:10px; border-radius:10px; border:1px solid var(--mz-border);">
      <div style="font-size:11px; color:var(--mz-muted);">Total Earned</div>
      <strong class="tabular-nums" style="font-size:18px; color:var(--mz-green);"><?= inr_clean($refEarned) ?></strong>
    </div>
  </div>

  <div style="background:var(--mz-cream); border:1px dashed var(--mz-green); border-radius:14px; padding:14px; max-width:320px; margin:0 auto 18px;">
    <div style="font-size:11px; text-transform:uppercase; color:var(--mz-muted);">Your Referral Code</div>
    <div style="font-size:28px; font-weight:800; color:var(--mz-green); letter-spacing:3px;"><?= e($salesman['referral_code']) ?></div>
  </div>

  <div style="display:inline-block; background:#fff; padding:14px; border-radius:16px; border:1px solid var(--mz-border); margin-bottom:18px;">
    <div id="qrcodeBox"></div>
    <div style="font-size:11.5px; color:var(--mz-muted); margin-top:6px;">Scan to shop with <?= e($salesman['referral_code']) ?></div>
  </div>

  <div style="max-width:480px; margin:0 auto 16px;">
    <input type="text" id="refLinkInput" readonly class="form-control" value="<?= e($refLink) ?>" style="text-align:center; font-size:13px;">
  </div>

  <div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
    <button type="button" class="btn btn-primary" onclick="copyRefLink()"><?= mz_icon('copy', 15) ?> Copy Referral Link</button>
    <a href="https://wa.me/?text=<?= $waText ?>" target="_blank" class="btn btn-gold"><?= mz_icon('share', 15) ?> Share on WhatsApp</a>
  </div>
<?php endif; ?>
</div>

<!-- Visual How Referral & Earning Works Flow -->
<div class="card">
  <div class="section-eyebrow">Step-by-Step Earning Flow</div>
  <h3 style="margin:2px 0 16px; font-size:22px;">How You Earn with Every Referral</h3>
  <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:12px;">
    <div style="background:var(--mz-cream); border:1px solid var(--mz-border); border-radius:14px; padding:16px;">
      <div style="width:28px; height:28px; border-radius:50%; background:var(--mz-green); color:#fff; display:grid; place-items:center; font-size:12px; font-weight:700; margin-bottom:10px;">1</div>
      <strong style="display:block; font-size:14px; color:var(--mz-green); margin-bottom:4px;">Share Link or QR</strong>
      <p style="margin:0; font-size:12.5px; color:var(--mz-muted);">Send your personal link, code, or QR via WhatsApp or in person.</p>
    </div>
    <div style="background:var(--mz-cream); border:1px solid var(--mz-border); border-radius:14px; padding:16px;">
      <div style="width:28px; height:28px; border-radius:50%; background:var(--mz-green); color:#fff; display:grid; place-items:center; font-size:12px; font-weight:700; margin-bottom:10px;">2</div>
      <strong style="display:block; font-size:14px; color:var(--mz-green); margin-bottom:4px;">Customer Registers</strong>
      <p style="margin:0; font-size:12.5px; color:var(--mz-muted);">Customer creates their MAZOOQ account and gets permanently mapped to you.</p>
    </div>
    <div style="background:var(--mz-cream); border:1px solid var(--mz-border); border-radius:14px; padding:16px;">
      <div style="width:28px; height:28px; border-radius:50%; background:var(--mz-green); color:#fff; display:grid; place-items:center; font-size:12px; font-weight:700; margin-bottom:10px;">3</div>
      <strong style="display:block; font-size:14px; color:var(--mz-green); margin-bottom:4px;">Earn <?= (float)$salesman['commission_pct'] ?>% Commission</strong>
      <p style="margin:0; font-size:12.5px; color:var(--mz-muted);">You earn on their first order and every repeat order once delivered.</p>
    </div>
    <div style="background:var(--mz-green-soft); border:1px solid var(--mz-green); border-radius:14px; padding:16px;">
      <div style="width:28px; height:28px; border-radius:50%; background:var(--mz-gold); color:var(--mz-green-deep); display:grid; place-items:center; font-size:12px; font-weight:700; margin-bottom:10px;">4</div>
      <strong style="display:block; font-size:14px; color:var(--mz-green); margin-bottom:4px;">Withdraw to Bank</strong>
      <p style="margin:0; font-size:12.5px; color:var(--mz-text);">Released into your Wallet on delivery. Request payout anytime.</p>
    </div>
  </div>
</div>

<style>
@media (max-width: 760px) {
  .card > div[style*="repeat(4,1fr)"] { grid-template-columns: 1fr 1fr !important; }
}
@media (max-width: 460px) {
  .card > div[style*="repeat(4,1fr)"], .card > div[style*="repeat(3,1fr)"] { grid-template-columns: 1fr !important; }
}
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
const qrEl = document.getElementById("qrcodeBox");
if (qrEl) {
  new QRCode(qrEl, {
    text: <?= json_encode($refLink) ?>,
    width: 170,
    height: 170,
    colorDark: "#103C27",
    colorLight: "#ffffff"
  });
}

function copyRefLink() {
  const inp = document.getElementById('refLinkInput');
  inp.select();
  navigator.clipboard?.writeText(inp.value);
  showToast('Referral link copied!');
}
</script>

<?php require_once __DIR__ . '/includes/layout_end.php'; ?>
