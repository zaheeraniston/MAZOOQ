<?php
require_once __DIR__ . '/includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_contact'])) {
    verify_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $subject = trim((string)($_POST['subject'] ?? 'General Enquiry'));
    $msg = trim((string)($_POST['message'] ?? ''));
    if ($name && $email && $msg) {
        db()->prepare("INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)")
            ->execute([$name, $email, $phone, $subject, $msg]);
        add_notification('contact', 'New Contact Message', "$name: $subject", 'admin/notifications.php');
        set_flash('success', 'Thank you! Your message has been received. Our team will respond within 24 hours.');
        redirect(BASE_URL . '/contact.php');
    }
}
$pageTitle = 'Contact Us — MAZOOQ Tea';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:34px;">
  <div class="container">
    <div style="margin-bottom:28px;">
      <div class="section-eyebrow">We're Here to Help</div>
      <h1 class="section-title">Contact <span class="serif-italic">MAZOOQ</span></h1>
    </div>

    <div style="display:grid; grid-template-columns:1.2fr 0.8fr; gap:26px; align-items:start;">
      <div class="card">
        <h3 style="margin:0 0 16px; font-size:24px;">Send Us a Message</h3>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
          <input type="hidden" name="send_contact" value="1">
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
            <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="name" required class="form-control"></div>
            <div class="form-group"><label class="form-label">Email Address *</label><input type="email" name="email" required class="form-control"></div>
          </div>
          <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
            <div class="form-group"><label class="form-label">Mobile Number</label><input type="text" name="phone" class="form-control"></div>
            <div class="form-group"><label class="form-label">Subject</label><input type="text" name="subject" class="form-control" placeholder="Order / Bulk / Partner Enquiry"></div>
          </div>
          <div class="form-group"><label class="form-label">Message *</label><textarea name="message" rows="4" required class="form-control"></textarea></div>
          <button type="submit" class="btn btn-primary">Send Message →</button>
        </form>
      </div>

      <div class="card" style="display:grid; gap:16px;">
        <h3 style="margin:0; font-size:24px;">Reach Our Assam Office</h3>
        <div style="display:flex; gap:12px;"><div class="trust-icon"><?= mz_icon('map-pin', 18) ?></div><div><strong>Registered Address</strong><br><span style="font-size:13.5px; color:var(--mz-muted);"><?= e(get_setting('store_address')) ?></span></div></div>
        <div style="display:flex; gap:12px;"><div class="trust-icon"><?= mz_icon('phone', 18) ?></div><div><strong>Customer Care</strong><br><span style="font-size:13.5px; color:var(--mz-muted);"><?= e(get_setting('store_phone')) ?></span></div></div>
        <div style="display:flex; gap:12px;"><div class="trust-icon"><?= mz_icon('mail', 18) ?></div><div><strong>Email</strong><br><span style="font-size:13.5px; color:var(--mz-muted);"><?= e(get_setting('store_email')) ?></span></div></div>
        <div style="display:flex; gap:12px;"><div class="trust-icon"><?= mz_icon('clock', 18) ?></div><div><strong>Business Hours</strong><br><span style="font-size:13.5px; color:var(--mz-muted);">Mon – Sat: 9:30 AM – 6:30 PM IST</span></div></div>
      </div>
    </div>
  </div>
</section>

<style>@media(max-width:820px){ .container > div[style*="grid-template-columns:1.2fr"] { grid-template-columns:1fr !important; } }</style>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
