<?php
require_once __DIR__ . '/../includes/functions.php';
if (!empty($_SESSION['salesman_id'])) redirect(BASE_URL . '/partner/index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $phone = preg_replace('/\D/', '', (string)($_POST['phone'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $docType = trim((string)($_POST['kyc_doc_type'] ?? 'PAN Card'));
    $docNum = trim((string)($_POST['kyc_doc_number'] ?? ''));
    $bankName = trim((string)($_POST['bank_name'] ?? ''));
    $bankAcc = trim((string)($_POST['bank_account_no'] ?? ''));
    $bankIfsc = strtoupper(trim((string)($_POST['bank_ifsc'] ?? '')));

    if ($name === '' || strlen($phone) < 10 || strlen($pass) < 6) {
        $error = 'Please enter valid name, 10-digit mobile number, and password (min 6 chars).';
    } else {
        $chk = db()->prepare("SELECT id FROM salesmen WHERE phone = ?");
        $chk->execute([$phone]);
        if ($chk->fetch()) {
            $error = 'A partner account with this mobile number already exists.';
        } else {
            $docFile = null;
            if (!empty($_FILES['kyc_doc_file']['name']) && $_FILES['kyc_doc_file']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['kyc_doc_file']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg','jpeg','png','pdf','webp'], true)) {
                    $fname = 'kyc_' . time() . '_' . rand(100,999) . '.' . $ext;
                    move_uploaded_file($_FILES['kyc_doc_file']['tmp_name'], __DIR__ . '/../assets/uploads/kyc/' . $fname);
                    $docFile = 'assets/uploads/kyc/' . $fname;
                }
            }
            $nextId = (int)db()->query("SELECT COALESCE(MAX(id),0) + 1001 FROM salesmen")->fetchColumn();
            $sCode = 'MZP' . $nextId;
            $refCode = strtoupper(substr(preg_replace('/[^A-Z]/i', '', $name), 0, 5)) . rand(10, 99);
            $defComm = (float)get_setting('default_commission_pct', '5.00');

            db()->prepare("INSERT INTO salesmen (salesman_code, name, phone, email, password_hash, referral_code, commission_pct, kyc_status, kyc_doc_type, kyc_doc_number, kyc_doc_file, bank_name, bank_account_no, bank_ifsc) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?, ?)")
                ->execute([$sCode, $name, $phone, $email ?: null, password_hash($pass, PASSWORD_DEFAULT), $refCode, $defComm, $docType, $docNum, $docFile, $bankName, $bankAcc, $bankIfsc]);

            $_SESSION['salesman_id'] = (int)db()->lastInsertId();
            $_SESSION['salesman_name'] = $name;
            add_notification('kyc', "New Partner KYC: $name", "Partner $sCode ($phone) submitted KYC for approval.", 'admin/salesmen.php');
            set_flash('success', 'Partner account created! Your KYC is pending admin verification.');
            redirect(BASE_URL . '/partner/index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Become a Partner — MAZOOQ Partner</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body style="min-height:100vh; display:grid; place-items:center; background:linear-gradient(155deg,#092718,#165133); padding:20px;">
  <div class="card" style="max-width:520px; width:100%; padding:28px; position:relative;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
      <a href="<?= BASE_URL ?>/login.php?tab=partner" class="btn btn-outline btn-sm" style="padding:6px 12px; font-size:12px;">← Back</a>
      <a href="<?= BASE_URL ?>/" aria-label="Close" title="Close & Return to Store" style="width:32px; height:32px; border-radius:50%; background:var(--mz-cream); border:1px solid var(--mz-border); display:grid; place-items:center; font-size:18px; color:var(--mz-text); line-height:1;">&times;</a>
    </div>
    <h1 style="margin:0 0 4px; font-size:28px; color:var(--mz-green);">Partner Registration & KYC</h1>
    <p style="margin:0 0 18px; font-size:13px; color:var(--mz-muted);">Join MAZOOQ Tea as a Sales Partner and earn commissions on every referral order.</p>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
        <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="name" required class="form-control"></div>
        <div class="form-group"><label class="form-label">Mobile Number *</label><input type="text" name="phone" required class="form-control"></div>
      </div>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
        <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control"></div>
        <div class="form-group"><label class="form-label">Password *</label><input type="password" name="password" required class="form-control"></div>
      </div>
      <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
        <div class="form-group">
          <label class="form-label">KYC Document Type</label>
          <select name="kyc_doc_type" class="form-control"><option>PAN Card</option><option>Aadhaar Card</option></select>
        </div>
        <div class="form-group"><label class="form-label">Document Number</label><input type="text" name="kyc_doc_number" required class="form-control"></div>
      </div>
      <div class="form-group"><label class="form-label">Address</label><input type="text" name="address" required class="form-control" placeholder="City, District, State"></div>
      <div class="form-group"><label class="form-label">Upload KYC Document (Image/PDF)</label><input type="file" name="kyc_doc_file" class="form-control"></div>
      <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:10px;">
        <div class="form-group"><label class="form-label">Bank Name</label><input type="text" name="bank_name" required class="form-control"></div>
        <div class="form-group"><label class="form-label">Account No</label><input type="text" name="bank_account_no" required class="form-control"></div>
        <div class="form-group"><label class="form-label">IFSC Code</label><input type="text" name="bank_ifsc" required class="form-control"></div>
      </div>
      <div class="form-group" style="font-size:12.5px;"><label><input type="checkbox" required> I accept the MAZOOQ Partner Terms & Commission Policy.</label></div>
      <button type="submit" class="btn btn-primary btn-block">Submit Partner Application</button>
    </form>
    <div style="text-align:center; margin-top:14px; font-size:13px;">
      Already registered? <a href="<?= BASE_URL ?>/partner/login.php" style="color:var(--mz-green); font-weight:700;">Partner Login</a>
    </div>
  </div>
</body>
</html>
