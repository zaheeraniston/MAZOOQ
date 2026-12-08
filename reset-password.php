<?php
require_once __DIR__ . '/includes/functions.php';

$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$tokenHash = $token !== '' ? hash('sha256', $token) : '';
$resetRow = null;

if ($tokenHash !== '') {
    $stmt = db()->prepare("SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1");
    $stmt->execute([$tokenHash]);
    $resetRow = $stmt->fetch();
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $resetRow) {
    verify_csrf();
    $pass = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    if (strlen($pass) < 6) {
        $err = 'Password must be at least 6 characters.';
    } elseif ($pass !== $confirm) {
        $err = 'Passwords do not match.';
    } else {
        $table = $resetRow['account_type'] === 'salesman' ? 'salesmen' : 'customers';
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        db()->prepare("UPDATE $table SET password_hash = ? WHERE id = ?")->execute([$hash, $resetRow['account_id']]);
        db()->prepare("UPDATE password_resets SET used_at = NOW() WHERE id = ?")->execute([$resetRow['id']]);
        set_flash('success', 'Your password has been updated! Please sign in with your new password.');
        redirect(BASE_URL . '/login.php' . ($resetRow['account_type'] === 'salesman' ? '?tab=partner' : ''));
    }
}

$pageTitle = 'Set New Password — MAZOOQ Tea';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container" style="max-width:460px;">
    <div class="card" style="padding:30px;">
      <h1 style="margin:0 0 8px; font-size:28px;">Set New Password</h1>
      <?php if (!$resetRow): ?>
        <div class="alert alert-error">This password reset link is invalid or has expired.</div>
        <a href="<?= BASE_URL ?>/forgot-password.php" class="btn btn-primary btn-block">Request a New Link</a>
      <?php else: ?>
        <p style="font-size:13.5px; color:var(--mz-muted); margin-bottom:18px;">Resetting password for <strong><?= e($resetRow['email']) ?></strong></p>
        <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
        <form method="post">
          <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <div class="form-group"><label class="form-label">New Password (min 6 chars)</label><input type="password" name="password" required class="form-control"></div>
          <div class="form-group"><label class="form-label">Confirm New Password</label><input type="password" name="confirm_password" required class="form-control"></div>
          <button type="submit" class="btn btn-primary btn-block">Update Password →</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
