<?php
$p = $_GET['p'] ?? 'shipping';
$pages = [
    'shipping' => ['Shipping Policy', 'Orders are dispatched from our Guwahati, Assam warehouse within 24–48 business hours via Delhivery or India Post. Free shipping applies on orders above ₹999. Standard delivery takes 1–7 business days depending on your state.'],
    'privacy' => ['Privacy Policy', 'MAZOOQ Tea respects your privacy. Customer contact details, delivery addresses, and order records are used strictly for order fulfilment, GST invoicing, and shipment tracking. Payment credentials are processed securely through Razorpay and never stored on our servers.'],
    'refund' => ['Refund & Return Policy', 'Tea is a perishable food item; returns are accepted within 7 days of delivery only for damaged, tampered, or incorrect shipments. Approved refunds are processed within 5–7 business days to the original payment method.'],
    'terms' => ['Terms & Conditions', 'By placing an order on MAZOOQ Store, you agree to provide accurate delivery and contact information. All prices are inclusive of applicable GST unless stated otherwise.'],
    'faq' => ['Frequently Asked Questions', 'Q: Are MAZOOQ teas sourced from Assam? Yes, our blends are crafted from Upper Assam and Nilgiri gardens. Q: Do I get a GST Invoice? Yes, every order generates a downloadable GST Tax Invoice with HSN breakdown. Q: How do Partner referral codes work? Enter a verified Partner code at checkout or shop via their referral link.'],
];
$cur = $pages[$p] ?? $pages['shipping'];
$pageTitle = $cur[0] . ' — MAZOOQ Tea';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:34px;">
  <div class="container" style="max-width:920px;">
    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:22px;">
      <?php foreach ($pages as $k => $info): ?>
        <a href="?p=<?= $k ?>" class="btn btn-sm <?= $p === $k ? 'btn-primary' : 'btn-outline' ?>"><?= e($info[0]) ?></a>
      <?php endforeach; ?>
    </div>
    <div class="card" style="padding:32px;">
      <div class="section-eyebrow">MAZOOQ Information</div>
      <h1 class="section-title" style="margin-bottom:16px;"><?= e($cur[0]) ?></h1>
      <p style="font-size:15px; line-height:1.8; color:var(--mz-text);"><?= nl2br(e($cur[1])) ?></p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
