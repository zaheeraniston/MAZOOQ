<?php
require_once __DIR__ . '/includes/functions.php';

if (empty($_SESSION['customer_id'])) {
    set_flash('info', 'Please create a free MAZOOQ account or sign in to place your order, track delivery, and access GST invoices.');
    redirect(BASE_URL . '/login.php?next=' . urlencode(BASE_URL . '/checkout.php'));
}

$cartInit = get_cart_details();
if (empty($cartInit['items'])) {
    set_flash('info', 'Your cart is empty. Add some Assam tea first!');
    redirect(BASE_URL . '/shop.php');
}

$customer = null;
$savedAddresses = [];
if (!empty($_SESSION['customer_id'])) {
    $cStmt = db()->prepare("SELECT * FROM customers WHERE id = ?");
    $cStmt->execute([$_SESSION['customer_id']]);
    $customer = $cStmt->fetch();
    $aStmt = db()->prepare("SELECT * FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id DESC");
    $aStmt->execute([$_SESSION['customer_id']]);
    $savedAddresses = $aStmt->fetchAll();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    verify_csrf();
    $name = trim((string)($_POST['customer_name'] ?? ''));
    $phone = preg_replace('/\D/', '', (string)($_POST['customer_phone'] ?? ''));
    $email = trim((string)($_POST['customer_email'] ?? ''));
    $address = trim((string)($_POST['shipping_address'] ?? ''));
    $city = trim((string)($_POST['shipping_city'] ?? ''));
    $state = trim((string)($_POST['shipping_state'] ?? 'Assam'));
    $pincode = trim((string)($_POST['shipping_pincode'] ?? ''));
    $payMethod = ($_POST['payment_method'] ?? 'upi_qr') === 'cod' ? 'cod' : 'upi_qr';
    $paymentUtr = trim((string)($_POST['payment_utr'] ?? ''));
    $refInput = strtoupper(trim((string)($_POST['referral_code'] ?? '')));
    $couponInput = strtoupper(trim((string)($_POST['coupon_code'] ?? '')));

    $screenshotPath = null;
    if ($payMethod === 'upi_qr') {
        if (!empty($_FILES['payment_screenshot']['name']) && $_FILES['payment_screenshot']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['payment_screenshot']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','webp'], true)) {
                $fname = 'pay_' . time() . '_' . rand(100,999) . '.' . $ext;
                move_uploaded_file($_FILES['payment_screenshot']['tmp_name'], __DIR__ . '/assets/uploads/payments/' . $fname);
                $screenshotPath = 'assets/uploads/payments/' . $fname;
            }
        }
    }

    if ($name === '' || strlen($phone) < 10 || $address === '' || $city === '' || !preg_match('/^\d{6}$/', $pincode)) {
        $error = 'Please complete all delivery details including a valid 6-digit PIN code.';
    } elseif ($payMethod === 'upi_qr' && !$screenshotPath) {
        $error = 'Please upload your UPI payment screenshot to submit the order.';
    } else {
        $cart = get_cart_details($state);
        $couponDiscount = 0.0;
        $appliedCoupon = null;
        if ($couponInput !== '') {
            $cRes = validate_coupon($couponInput, $cart['subtotal']);
            if ($cRes['valid']) {
                $couponDiscount = $cRes['discount'];
                $appliedCoupon = $cRes['coupon'];
            }
        }
        $finalTotal = max(0, round($cart['subtotal'] - $couponDiscount + $cart['shipping_charge'], 2));
        if (empty($cart['items'])) {
            $error = 'Your cart is empty.';
        } else {
            // Determine salesman attribution:
            // 1. Existing customer's mapped salesman (repeat-order attribution)
            // 2. Or referral code entered / in session (with self-referral check)
            $salesman = null;
            if ($customer && !empty($customer['referred_by_salesman_id'])) {
                $sStmt = db()->prepare("SELECT * FROM salesmen WHERE id = ? AND kyc_status = 'approved' AND is_active = 1");
                $sStmt->execute([$customer['referred_by_salesman_id']]);
                $salesman = $sStmt->fetch() ?: null;
            }
            if (!$salesman && $refInput !== '') {
                $salesman = resolve_salesman_by_code($refInput, $phone, $email);
            }

            $pdo = db();
            $pdo->beginTransaction();
            try {
                // Verify & deduct stock atomically
                foreach ($cart['items'] as $it) {
                    $vStmt = $pdo->prepare("SELECT stock_qty FROM product_variants WHERE id = ? FOR UPDATE");
                    $vStmt->execute([$it['variant_id']]);
                    $curStock = (int)$vStmt->fetchColumn();
                    if ($curStock < $it['qty']) {
                        throw new RuntimeException("Insufficient stock for {$it['product_name']} ({$it['weight_label']}).");
                    }
                }

                $nextNum = (int)$pdo->query("SELECT COALESCE(MAX(id), 1000) + 1001 FROM orders")->fetchColumn();
                $orderNumber = 'MZ' . $nextNum;
                $invoiceNumber = 'INV-' . date('Y') . '-' . $nextNum;

                $payStatus = 'pending';
                $ordStatus = 'pending';
                $courierDefault = get_setting('courier_provider', 'Delhivery');

                $insOrd = $pdo->prepare("INSERT INTO orders (
                    order_number, invoice_number, customer_id, salesman_id, referral_code_used, coupon_code,
                    customer_name, customer_phone, customer_email,
                    shipping_address, shipping_city, shipping_state, shipping_pincode,
                    total_weight_grams, subtotal, taxable_amount, cgst_amount, sgst_amount, igst_amount, total_gst,
                    shipping_charge, discount_amount, total_amount, payment_method, payment_status, payment_screenshot, payment_utr,
                    order_status, courier_name
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

                $insOrd->execute([
                    $orderNumber, $invoiceNumber,
                    $customer ? (int)$customer['id'] : null,
                    $salesman ? (int)$salesman['id'] : null,
                    $salesman ? $salesman['referral_code'] : null,
                    $appliedCoupon ? $appliedCoupon['code'] : null,
                    $name, $phone, $email ?: null,
                    $address, $city, $state, $pincode,
                    $cart['total_weight_grams'], $cart['subtotal'], $cart['taxable_amount'],
                    $cart['cgst_amount'], $cart['sgst_amount'], $cart['igst_amount'], $cart['total_gst'],
                    $cart['shipping_charge'], $couponDiscount, $finalTotal,
                    $payMethod, $payStatus, $screenshotPath, $paymentUtr ?: null,
                    $ordStatus, $courierDefault
                ]);
                $orderId = (int)$pdo->lastInsertId();
                if ($appliedCoupon) {
                    $pdo->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE id = ?")->execute([$appliedCoupon['id']]);
                }
                $pdo->prepare("INSERT INTO order_status_history (order_id, status, note, created_by) VALUES (?, 'pending', 'Order placed — awaiting payment verification', 'Customer')")
                    ->execute([$orderId]);
                add_notification('order', "New Order #$orderNumber", "$name placed a " . strtoupper($payMethod) . " order for " . inr($finalTotal), "admin/orders.php?view=$orderId");
                if ($customer) {
                    add_customer_notification((int)$customer['id'], 'order', "Order #$orderNumber Placed", "Your order for " . inr($finalTotal) . " is pending payment verification.", "track-order.php?order=$orderNumber");
                }

                $insItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, variant_id, product_name, weight_label, hsn_code, qty, unit_price, gst_pct, gst_amount, line_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $updStock = $pdo->prepare("UPDATE product_variants SET stock_qty = stock_qty - ? WHERE id = ?");
                $insInv = $pdo->prepare("INSERT INTO inventory_transactions (variant_id, type, qty_change, balance_after, reference_type, reference_id, note, created_by) VALUES (?, 'order_deduct', ?, ?, 'order', ?, ?, 'System')");

                foreach ($cart['items'] as $it) {
                    $insItem->execute([
                        $orderId, $it['product_id'], $it['variant_id'],
                        $it['product_name'], $it['weight_label'], $it['hsn_code'],
                        $it['qty'], $it['unit_price'], $it['gst_pct'], $it['gst_amount'], $it['line_total']
                    ]);
                    $updStock->execute([$it['qty'], $it['variant_id']]);
                    $bal = (int)$pdo->query("SELECT stock_qty FROM product_variants WHERE id = " . (int)$it['variant_id'])->fetchColumn();
                    $insInv->execute([$it['variant_id'], -$it['qty'], $bal, $orderId, "Order #$orderNumber"]);
                    if ($bal <= 20) {
                        add_notification('stock', "Low Stock Alert", "{$it['product_name']} ({$it['weight_label']}) has $bal packs left.", 'admin/inventory.php');
                    }
                }

                // Map customer to salesman if not yet mapped
                if ($customer && empty($customer['referred_by_salesman_id']) && $salesman) {
                    $pdo->prepare("UPDATE customers SET referred_by_salesman_id = ?, referral_code_used = ? WHERE id = ?")
                        ->execute([$salesman['id'], $salesman['referral_code'], $customer['id']]);
                }

                // Create pending commission record
                if ($salesman) {
                    $commPct = (float)$salesman['commission_pct'];
                    $commAmt = round(($cart['subtotal'] * $commPct) / 100, 2);
                    if ($commAmt > 0) {
                        $pdo->prepare("INSERT INTO commissions (salesman_id, order_id, order_number, order_amount, commission_pct, commission_amount, status, note) VALUES (?, ?, ?, ?, ?, ?, 'pending', 'Pending order delivery')")
                            ->execute([$salesman['id'], $orderId, $orderNumber, $cart['subtotal'], $commPct, $commAmt]);
                        $pdo->prepare("UPDATE salesmen SET pending_balance = pending_balance + ? WHERE id = ?")
                            ->execute([$commAmt, $salesman['id']]);
                    }
                }

                $pdo->commit();
                $_SESSION['cart'] = [];
                redirect(BASE_URL . '/order-success.php?order=' . urlencode($orderNumber));
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = $ex->getMessage();
            }
        }
    }
}

$states = get_shipping_states();
$defaultAddr = $savedAddresses[0] ?? null;
$defaultState = $defaultAddr['state'] ?? 'Assam';
$cart = get_cart_details($defaultState);
$activeRef = get_active_referral_code();

$pageTitle = 'Checkout — MAZOOQ Tea';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:30px;">
  <div class="container">
    <h1 class="section-title" style="margin-bottom:22px;">Secure <span class="serif-italic">Checkout</span></h1>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <form method="post" id="checkoutForm" enctype="multipart/form-data" style="display:grid; grid-template-columns:1.3fr 0.7fr; gap:26px; align-items:start;">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="place_order" value="1">

      <div style="display:flex; flex-direction:column; gap:20px;">
        <div class="card">
          <h3 style="margin:0 0 14px; font-size:22px; color:var(--mz-green);">1. Customer & Delivery Address</h3>
          <?php if (!empty($savedAddresses)): ?>
            <div style="margin-bottom:14px;">
              <label class="form-label">Quick-fill from Saved Address:</label>
              <select class="form-control" onchange="fillSavedAddress(this)">
                <?php foreach ($savedAddresses as $ad): ?>
                  <option value='<?= json_encode($ad, JSON_HEX_APOS | JSON_HEX_QUOT) ?>'>
                    <?= e($ad['label']) ?> — <?= e($ad['address_line1']) ?>, <?= e($ad['city']) ?> (<?= e($ad['state']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
            <div class="form-group">
              <label class="form-label">Full Name *</label>
              <input type="text" name="customer_name" id="fName" required class="form-control" value="<?= e($defaultAddr['full_name'] ?? $customer['name'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Mobile Number *</label>
              <input type="text" name="customer_phone" id="fPhone" required class="form-control" value="<?= e($defaultAddr['phone'] ?? $customer['phone'] ?? '') ?>">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address (for GST Invoice)</label>
            <input type="email" name="customer_email" id="fEmail" class="form-control" value="<?= e($customer['email'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Street Address / House / Landmark *</label>
            <input type="text" name="shipping_address" id="fAddr" required class="form-control" value="<?= e($defaultAddr['address_line1'] ?? '') ?>">
          </div>
          <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px;">
            <div class="form-group">
              <label class="form-label">City *</label>
              <input type="text" name="shipping_city" id="fCity" required class="form-control" value="<?= e($defaultAddr['city'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">State *</label>
              <select name="shipping_state" id="fState" class="form-control" onchange="refreshQuote()">
                <?php foreach ($states as $st): ?>
                  <option value="<?= e($st['state_name']) ?>" <?= $defaultState === $st['state_name'] ? 'selected' : '' ?>>
                    <?= e($st['state_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">PIN Code *</label>
              <input type="text" name="shipping_pincode" id="fPin" required class="form-control" value="<?= e($defaultAddr['pincode'] ?? '') ?>">
            </div>
          </div>
        </div>

        <div class="card">
          <h3 style="margin:0 0 12px; font-size:22px; color:var(--mz-green);">2. Referral & Promo Coupon (Optional)</h3>
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
            <div>
              <label class="form-label">Salesman Referral Code</label>
              <div style="display:flex; gap:8px;">
                <input type="text" name="referral_code" id="fRef" class="form-control" value="<?= e($activeRef) ?>" placeholder="e.g. SALMAN5">
                <button type="button" class="btn btn-outline btn-sm" onclick="refreshQuote()">Apply</button>
              </div>
              <div id="refStatusMsg" style="font-size:12px; margin-top:6px;"></div>
            </div>
            <div>
              <label class="form-label">Promo Coupon Code</label>
              <div style="display:flex; gap:8px;">
                <input type="text" name="coupon_code" id="fCoupon" class="form-control" placeholder="Try ASSAM10">
                <button type="button" class="btn btn-outline btn-sm" onclick="refreshQuote()">Apply</button>
              </div>
              <div id="couponStatusMsg" style="font-size:12px; margin-top:6px;"></div>
            </div>
          </div>
        </div>

        <div class="card">
          <h3 style="margin:0 0 12px; font-size:22px; color:var(--mz-green);">3. Pay via UPI / QR Code</h3>

          <label style="display:flex; align-items:center; gap:12px; padding:14px; border:2px solid var(--mz-green); background:var(--mz-green-soft); border-radius:12px; cursor:pointer; margin-bottom:12px;">
            <input type="radio" name="payment_method" value="upi_qr" checked onchange="togglePayBox()">
            <div>
              <strong style="color:var(--mz-green);">Scan & Pay via UPI QR Code (Upload Screenshot)</strong>
              <div style="font-size:12px; color:var(--mz-muted);">Pay via Google Pay, PhonePe, Paytm or any UPI app & upload screenshot</div>
            </div>
          </label>

          <div id="upiQrBox" style="background:var(--mz-cream); border:1px solid var(--mz-border); border-radius:14px; padding:18px; margin-bottom:14px;">
            <div class="mz-split-2" style="gap:18px; align-items:center;">
              <div style="text-align:center; background:#fff; padding:14px; border-radius:12px; border:1px solid var(--mz-border);">
                <?php if ($qrImg = get_setting('payment_qr_image')): ?>
                  <img src="<?= BASE_URL ?>/<?= e($qrImg) ?>" alt="MAZOOQ Payment QR" style="max-height:190px; margin:0 auto; border-radius:8px;">
                <?php else: ?>
                  <div id="fallbackUpiQr" style="display:inline-block;"></div>
                <?php endif; ?>
                <div style="margin-top:10px; font-size:12.5px;">
                  UPI ID: <strong id="merchantUpiId"><?= e(get_setting('payment_upi_id', 'mazooqtea@upi')) ?></strong>
                  <button type="button" onclick="navigator.clipboard?.writeText(document.getElementById('merchantUpiId').textContent); showToast('UPI ID copied');" style="margin-left:6px; background:var(--mz-green); color:#fff; border:none; padding:2px 8px; border-radius:6px; font-size:11px; cursor:pointer;">Copy</button>
                </div>
              </div>
              <div>
                <p style="font-size:13px; color:var(--mz-text); margin:0 0 12px;"><?= e(get_setting('payment_instructions')) ?></p>
                <div class="form-group">
                  <label class="form-label">Upload Payment Screenshot *</label>
                  <input type="file" name="payment_screenshot" id="payScreenshotInp" accept="image/*" required class="form-control" onchange="previewPayShot(this)">
                  <img id="payShotPreview" style="display:none; max-height:90px; margin-top:8px; border-radius:8px; border:1px solid var(--mz-border);">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                  <label class="form-label">UTR / Transaction ID (Optional)</label>
                  <input type="text" name="payment_utr" class="form-control" placeholder="12-digit UPI Ref / UTR">
                </div>
              </div>
            </div>
          </div>

          <label style="display:flex; align-items:center; gap:12px; padding:14px; border:1px solid var(--mz-border); border-radius:12px; cursor:pointer;">
            <input type="radio" name="payment_method" value="cod" onchange="togglePayBox()">
            <div>
              <strong>Cash on Delivery (COD)</strong>
              <div style="font-size:12px; color:var(--mz-muted);">Pay in cash or UPI upon doorstep delivery</div>
            </div>
          </label>
        </div>
      </div>

      <!-- Right Summary -->
      <div class="card" style="position:sticky; top:90px;">
        <h3 style="margin:0 0 14px; font-size:22px; color:var(--mz-green);">Order & GST Summary</h3>
        <div style="max-height:220px; overflow-y:auto; margin-bottom:14px; border-bottom:1px solid var(--mz-border); padding-bottom:10px;">
          <?php foreach ($cart['items'] as $it): ?>
            <div style="display:flex; justify-content:space-between; font-size:13.5px; margin-bottom:8px;">
              <span><?= e($it['product_name']) ?> (<?= e($it['weight_label']) ?>) × <?= (int)$it['qty'] ?></span>
              <strong><?= inr($it['line_total']) ?></strong>
            </div>
          <?php endforeach; ?>
        </div>

        <div style="font-size:13.5px; display:flex; flex-direction:column; gap:7px; margin-bottom:14px;">
          <div style="display:flex; justify-content:space-between;"><span>Taxable Value</span><span id="qTaxable"><?= inr($cart['taxable_amount']) ?></span></div>
          <div style="display:flex; justify-content:space-between; color:var(--mz-muted);" id="qGstRow">
            <span>GST (CGST + SGST / IGST)</span><span id="qGst"><?= inr($cart['total_gst']) ?></span>
          </div>
          <div style="display:flex; justify-content:space-between;"><span>Subtotal (Incl. GST)</span><strong id="qSub"><?= inr($cart['subtotal']) ?></strong></div>
          <div style="display:flex; justify-content:space-between;"><span>Shipping (<?= number_format($cart['total_weight_grams']/1000,2) ?> kg)</span><strong id="qShip"><?= $cart['shipping_charge'] > 0 ? inr($cart['shipping_charge']) : 'FREE' ?></strong></div>
        </div>

        <div style="border-top:2px solid var(--mz-border); padding-top:12px; display:flex; justify-content:space-between; align-items:center; margin-bottom:18px;">
          <strong style="font-size:16px;">Grand Total</strong>
          <strong style="font-size:24px; color:var(--mz-green);" id="qTotal"><?= inr($cart['total_amount']) ?></strong>
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="padding:14px; font-size:15px;">
          Place Order & Submit Payment →
        </button>
      </div>
    </form>
  </div>
</section>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
const fbQr = document.getElementById('fallbackUpiQr');
if (fbQr) {
  new QRCode(fbQr, {
    text: 'upi://pay?pa=' + encodeURIComponent(<?= json_encode(get_setting('payment_upi_id', 'mazooqtea@upi')) ?>) + '&pn=MAZOOQ+Tea&cu=INR',
    width: 160, height: 160, colorDark: '#103C27', colorLight: '#ffffff'
  });
}
function togglePayBox() {
  const isQr = document.querySelector('input[name="payment_method"]:checked').value === 'upi_qr';
  document.getElementById('upiQrBox').style.display = isQr ? 'block' : 'none';
  document.getElementById('payScreenshotInp').required = isQr;
}
function previewPayShot(inp) {
  const prev = document.getElementById('payShotPreview');
  if (inp.files && inp.files[0]) {
    prev.src = URL.createObjectURL(inp.files[0]);
    prev.style.display = 'block';
  }
}
function fillSavedAddress(sel) {
  try {
    const ad = JSON.parse(sel.value);
    document.getElementById('fName').value = ad.full_name || '';
    document.getElementById('fPhone').value = ad.phone || '';
    document.getElementById('fAddr').value = ad.address_line1 || '';
    document.getElementById('fCity').value = ad.city || '';
    document.getElementById('fState').value = ad.state || 'Assam';
    document.getElementById('fPin').value = ad.pincode || '';
    refreshQuote();
  } catch(e) {}
}

async function refreshQuote() {
  const state = document.getElementById('fState').value;
  const ref = document.getElementById('fRef').value;
  const coupon = document.getElementById('fCoupon')?.value || '';
  const phone = document.getElementById('fPhone').value;
  const email = document.getElementById('fEmail').value;
  const res = await fetch(`${window.MAZOOQ_BASE}/api/shipping_quote.php?state=${encodeURIComponent(state)}&ref=${encodeURIComponent(ref)}&coupon=${encodeURIComponent(coupon)}&phone=${encodeURIComponent(phone)}&email=${encodeURIComponent(email)}`);
  const data = await res.json();
  if (!data.ok) return;
  const c = data.cart;
  const fmt = n => '₹' + Number(n).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
  document.getElementById('qTaxable').textContent = fmt(c.taxable_amount);
  const gstLabel = (c.igst_amount > 0)
    ? `IGST: ${fmt(c.igst_amount)}`
    : `CGST: ${fmt(c.cgst_amount)} + SGST: ${fmt(c.sgst_amount)}`;
  document.getElementById('qGstRow').innerHTML = `<span>${gstLabel}</span><span>${fmt(c.total_gst)}</span>`;
  document.getElementById('qSub').textContent = fmt(c.subtotal);
  document.getElementById('qShip').textContent = c.shipping_charge > 0 ? fmt(c.shipping_charge) : 'FREE';
  document.getElementById('qTotal').textContent = fmt(c.total_amount);

  const cMsg = document.getElementById('couponStatusMsg');
  if (cMsg) {
    cMsg.innerHTML = data.coupon_msg ? `<span style="color:#174B30; font-weight:600;">${data.coupon_msg}</span>` : (data.coupon_error ? `<span style="color:#991B1B;">${data.coupon_error}</span>` : '');
  }

  const refMsg = document.getElementById('refStatusMsg');
  if (data.referral) {
    refMsg.innerHTML = `<span style="color:#166534; font-weight:600;">✓ Partner Verified: ${data.referral.name} (${data.referral.salesman_code})</span>`;
  } else if (data.referral_error) {
    refMsg.innerHTML = `<span style="color:#991B1B;">${data.referral_error}</span>`;
  } else {
    refMsg.innerHTML = '';
  }
}

function handleCheckoutSubmit() {
  const form = document.getElementById('checkoutForm');
  if (!form.reportValidity()) return;
  const payMethod = form.querySelector('input[name="payment_method"]:checked').value;
  if (payMethod === 'razorpay') {
    document.getElementById('razorpayModal').classList.add('open');
  } else {
    form.submit();
  }
}

function completeSimulatedRazorpay(methodLabel) {
  const payId = 'pay_RZP_' + Math.random().toString(36).substring(2, 10).toUpperCase();
  document.getElementById('razorpayPaymentId').value = payId;
  document.getElementById('razorpayModal').classList.remove('open');
  showToast('Payment authorized via ' + methodLabel);
  document.getElementById('checkoutForm').submit();
}

window.addEventListener('DOMContentLoaded', refreshQuote);
</script>

<style>
@media (max-width: 860px) {
  #checkoutForm { grid-template-columns: 1fr !important; }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
