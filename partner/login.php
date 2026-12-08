<?php
require_once __DIR__ . '/../includes/functions.php';

if (isset($_GET['logout'])) {
    unset($_SESSION['salesman_id'], $_SESSION['salesman_name']);
    redirect(BASE_URL . '/partner/login.php');
}
if (!empty($_SESSION['salesman_id'])) {
    redirect(BASE_URL . '/partner/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $phone = preg_replace('/\D/', '', (string)($_POST['phone'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $stmt = db()->prepare("SELECT * FROM salesmen WHERE phone = ? OR email = ? LIMIT 1");
    $stmt->execute([$phone, trim((string)($_POST['phone'] ?? ''))]);
    $s = $stmt->fetch();
    if ($s && password_verify($pass, $s['password_hash'])) {
        if (!$s['is_active']) {
            $error = 'Your partner account is currently inactive.';
        } else {
            $_SESSION['salesman_id'] = (int)$s['id'];
            $_SESSION['salesman_name'] = $s['name'];
            redirect(BASE_URL . '/partner/index.php');
        }
    } else {
        $error = 'Invalid mobile number or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#103C27">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <link rel="apple-touch-icon" href="<?= BASE_URL ?>/assets/images/brand/logo-mark-192.png">
  <link rel="manifest" href="<?= BASE_URL ?>/partner/manifest.json">
  <title>Partner Login — MAZOOQ Partner</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=4">
</head>
<body style="min-height:100vh; display:grid; place-items:center; background:linear-gradient(155deg,#092718,#165133); padding:20px;">
  <div class="card" style="max-width:410px; width:100%; padding:30px;">
    <div style="text-align:center; margin-bottom:20px;">
      <img src="<?= BASE_URL ?>/assets/images/brand/logo-full-dark.png" width="84" height="84" style="margin:0 auto 12px; border-radius:18px;">
      <h1 style="margin:0; font-size:28px; color:var(--mz-green);">MAZOOQ Partner</h1>
      <p style="margin:4px 0 0; font-size:13px; color:var(--mz-muted);">Salesman Web App (PWA) • Earn on the go</p>
    </div>
    <?php if ($flash = get_flash()): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <div class="form-group">
        <label class="form-label">Mobile Number</label>
        <input type="text" name="phone" required class="form-control" placeholder="10-digit mobile number">
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" name="password" required class="form-control" placeholder="••••••••">
      </div>
      <button type="submit" class="btn btn-primary btn-block">Login to Partner App →</button>
      <div id="partnerBioBox" style="display:none; margin-top:10px;">
        <button type="button" onclick="loginPartnerWithBiometric(<?= json_encode(BASE_URL) ?>)" class="btn btn-gold btn-block" style="gap:8px;">
          <?= mz_icon('shield', 16) ?> <span id="partnerBioLabel">Login with Biometric</span>
        </button>
      </div>
      <div style="text-align:right; margin-top:8px;"><a href="<?= BASE_URL ?>/forgot-password.php" style="font-size:12px; color:var(--mz-green); font-weight:600;">Forgot Password?</a></div>
    </form>
    <script src="<?= BASE_URL ?>/assets/js/biometric.js"></script>
    <script>
      if (window.PublicKeyCredential && localStorage.getItem('mz_partner_bio_cred')) {
        document.getElementById('partnerBioBox').style.display = 'block';
        const nm = localStorage.getItem('mz_partner_bio_name');
        if (nm) document.getElementById('partnerBioLabel').textContent = 'Biometric Login (' + nm + ')';
      }
    </script>
    <div style="text-align:center; margin-top:16px; font-size:13px;">
      New Sales Partner? <a href="<?= BASE_URL ?>/partner/register.php" style="color:var(--mz-green); font-weight:700;">Create Account & Submit KYC</a>
    </div>
    <div style="margin-top:14px; font-size:12.5px; text-align:center;">
      <a href="<?= BASE_URL ?>/" style="color:var(--mz-green); font-weight:700;">← Back to MAZOOQ Store</a>
    </div>
  </div>
</body>
</html>
