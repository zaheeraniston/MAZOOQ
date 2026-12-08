<?php
require_once __DIR__ . '/../includes/functions.php';

if (isset($_GET['logout'])) {
    unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_role']);
    redirect(BASE_URL . '/admin/login.php');
}

if (!empty($_SESSION['admin_id'])) {
    redirect(BASE_URL . '/admin/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim((string)($_POST['email'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $stmt = db()->prepare("SELECT * FROM admins WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($pass, $admin['password_hash'])) {
        $_SESSION['admin_id'] = (int)$admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_role'] = $admin['role'];
        redirect(BASE_URL . '/admin/index.php');
    } else {
        $error = 'Invalid admin email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title>Admin Login — MAZOOQ Business</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css?v=4">
</head>
<body style="min-height:100vh; display:grid; place-items:center; background:linear-gradient(135deg,#092718,#165133); padding:20px;">
  <div class="card" style="max-width:420px; width:100%; padding:32px;">
    <div style="text-align:center; margin-bottom:22px;">
      <img src="<?= BASE_URL ?>/assets/images/brand/logo-full-dark.png" width="84" height="84" style="margin:0 auto 12px; border-radius:18px;">
      <h1 style="margin:0; font-size:30px; color:var(--mz-green);">MAZOOQ Business</h1>
      <p style="margin:4px 0 0; font-size:13px; color:var(--mz-muted);">Centralized Admin Control Room</p>
    </div>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <div class="form-group">
        <label class="form-label">Admin Email</label>
        <input type="email" name="email" required class="form-control" placeholder="admin@yourdomain.com">
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input type="password" name="password" required class="form-control" placeholder="••••••••">
      </div>
      <button type="submit" class="btn btn-primary btn-block">Sign In to Control Room</button>
    </form>
    <div style="margin-top:16px; font-size:12.5px; text-align:center;">
      <a href="<?= BASE_URL ?>/" style="color:var(--mz-green); font-weight:700;">← Back to Storefront</a>
    </div>
  </div>
</body>
</html>
