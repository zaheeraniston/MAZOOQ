<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/mailer.php';

$msg = '';
$err = '';
$localPreviewLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $acctType = ($_POST['account_type'] ?? 'customer') === 'salesman' ? 'salesman' : 'customer';
    $ident = trim((string)($_POST['identifier'] ?? ''));

    if ($ident === '') {
        $err = 'Please enter your registered email or mobile number.';
    } else {
        $table = $acctType === 'salesman' ? 'salesmen' : 'customers';
        $digits = preg_replace('/\D/', '', $ident);
        $stmt = db()->prepare("SELECT id, name, email FROM $table WHERE email = ? OR phone = ? LIMIT 1");
        $stmt->execute([$ident, $digits ?: $ident]);
        $user = $stmt->fetch();

        if (!$user || empty($user['email'])) {
            $err = 'No ' . ($acctType === 'salesman' ? 'Partner' : 'Customer') . ' account with a registered email was found for "' . $ident . '".';
        } else {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            $expiresAt = date('Y-m-d H:i:s', time() + 1800);

            db()->prepare("INSERT INTO password_resets (account_type, account_id, email, token_hash, expires_at) VALUES (?, ?, ?, ?, ?)")
                ->execute([$acctType, $user['id'], $user['email'], $tokenHash, $expiresAt]);

            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $resetLink = "$scheme://$host" . BASE_URL . "/reset-password.php?token=$token";

            $html = "<div style='font-family:sans-serif;max-width:520px;margin:auto;padding:24px;border:1px solid #EAE2D1;border-radius:14px;background:#F7F2E7;'>"
                  . "<h2 style='color:#103C27;margin-top:0;'>MAZOOQ Tea — Password Reset</h2>"
                  . "<p>Hello " . e($user['name']) . ",</p>"
                  . "<p>Click the button below to reset your password. This link expires in 30 minutes.</p>"
                  . "<p style='margin:22px 0;'><a href='$resetLink' style='background:#174B30;color:#fff;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:700;'>Reset Password</a></p>"
                  . "<p style='font-size:12px;color:#777D75;'>If you did not request this, please ignore this email.</p>"
                  . "</div>";

            $mailRes = send_mazooq_email($user['email'], $user['name'], 'Reset Your MAZOOQ Tea Password', $html);
            if ($mailRes['sent']) {
                $msg = 'A password reset link has been sent to ' . $user['email'] . '. Please check your inbox (and spam folder).';
            } else {
                $msg = 'Reset token generated for ' . $user['email'] . '. (SMTP is not configured yet in Admin Settings, so live email was skipped.)';
                if (in_array($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', ['127.0.0.1', '::1'], true)) {
                    $localPreviewLink = $resetLink;
                }
            }
        }
    }
}

$pageTitle = 'Forgot Password — MAZOOQ Tea';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container" style="max-width:480px;">
    <div class="card" style="padding:30px;">
      <h1 style="margin:0 0 6px; font-size:28px;">Forgot Password</h1>
      <p style="font-size:13.5px; color:var(--mz-muted); margin-bottom:18px;">Enter your registered email or mobile number to receive a password reset link.</p>
      <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
      <?php if ($msg): ?>
        <div class="alert alert-success">
          <?= e($msg) ?>
          <?php if ($localPreviewLink): ?>
            <div style="margin-top:10px; padding-top:10px; border-top:1px solid rgba(0,0,0,0.1); font-size:12.5px;">
              <strong>Localhost Test Link:</strong><br>
              <a href="<?= e($localPreviewLink) ?>" style="color:var(--mz-green); font-weight:700; word-break:break-all;"><?= e($localPreviewLink) ?></a>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <div class="form-group">
          <label class="form-label">Account Type</label>
          <select name="account_type" class="form-control">
            <option value="customer">Customer Account</option>
            <option value="salesman">Sales Partner Account</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Registered Email or Mobile Number</label>
          <input type="text" name="identifier" required class="form-control" placeholder="e.g. rahul.kalita@example.com or 9864055101">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Send Reset Link →</button>
      </form>
      <div style="text-align:center; margin-top:16px; font-size:13px;">
        <a href="<?= BASE_URL ?>/login.php" style="color:var(--mz-green); font-weight:700;">← Back to Sign In</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
