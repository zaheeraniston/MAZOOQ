<?php
require_once __DIR__ . '/includes/functions.php';

if (isset($_GET['logout'])) {
    unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['customer_phone']);
    set_flash('info', 'You have been signed out.');
    redirect(BASE_URL . '/login.php');
}

if (!empty($_SESSION['customer_id']) && ($_GET['tab'] ?? '') !== 'partner') {
    redirect(BASE_URL . '/account.php');
}

$activeTab = in_array($_GET['tab'] ?? '', ['login', 'register', 'partner'], true) ? $_GET['tab'] : 'login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $mode = $_POST['mode'] ?? 'login';

    if ($mode === 'login') {
        $activeTab = 'login';
        $phoneOrEmail = trim((string)($_POST['phone_or_email'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');
        if ($lockErr = check_login_rate_limit('cust:' . $phoneOrEmail)) {
            $error = $lockErr;
        } else {
            $stmt = db()->prepare("SELECT * FROM customers WHERE phone = ? OR email = ? LIMIT 1");
            $stmt->execute([$phoneOrEmail, $phoneOrEmail]);
            $c = $stmt->fetch();
            if ($c && password_verify($pass, $c['password_hash'])) {
                clear_login_failures('cust:' . $phoneOrEmail);
                $_SESSION['customer_id'] = (int)$c['id'];
                $_SESSION['customer_name'] = $c['name'];
                $_SESSION['customer_phone'] = $c['phone'];
                if (!empty($c['referral_code_used']) && empty($_SESSION['referral_code'])) {
                    $_SESSION['referral_code'] = $c['referral_code_used'];
                }
                redirect($_GET['next'] ?? BASE_URL . '/account.php');
            } else {
                record_login_failure('cust:' . $phoneOrEmail);
                $error = 'Invalid customer phone/email or password.';
            }
        }
    } elseif ($mode === 'register') {
        $activeTab = 'register';
        $name = trim((string)($_POST['name'] ?? ''));
        $phone = preg_replace('/\D/', '', (string)($_POST['phone'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');
        $ref = strtoupper(trim((string)($_POST['referral_code'] ?? get_active_referral_code())));

        if ($name === '' || strlen($phone) < 10 || strlen($pass) < 6) {
            $error = 'Please enter a valid name, 10-digit mobile number, and password (min 6 characters).';
        } else {
            $chk = db()->prepare("SELECT id FROM customers WHERE phone = ?");
            $chk->execute([$phone]);
            if ($chk->fetch()) {
                $error = 'An account with this mobile number already exists. Please sign in.';
            } else {
                $salesman = $ref ? resolve_salesman_by_code($ref, $phone, $email) : null;
                $sid = $salesman ? (int)$salesman['id'] : null;
                $usedCode = $salesman ? $salesman['referral_code'] : null;
                $ins = db()->prepare("INSERT INTO customers (name, phone, email, password_hash, referred_by_salesman_id, referral_code_used) VALUES (?, ?, ?, ?, ?, ?)");
                $ins->execute([$name, $phone, $email ?: null, password_hash($pass, PASSWORD_DEFAULT), $sid, $usedCode]);
                $_SESSION['customer_id'] = (int)db()->lastInsertId();
                $_SESSION['customer_name'] = $name;
                $_SESSION['customer_phone'] = $phone;
                add_notification('customer', "New Customer: $name", "$name ($phone) created a MAZOOQ account.", 'admin/customers.php');
                set_flash('success', 'Welcome to MAZOOQ Tea, ' . $name . '!');
                redirect($_GET['next'] ?? BASE_URL . '/account.php');
            }
        }
    } elseif ($mode === 'partner_login') {
        $activeTab = 'partner';
        $phoneOrEmail = trim((string)($_POST['partner_phone'] ?? ''));
        $phoneDigits = preg_replace('/\D/', '', $phoneOrEmail);
        $pass = (string)($_POST['partner_password'] ?? '');

        if ($lockErr = check_login_rate_limit('partner:' . $phoneOrEmail)) {
            $error = $lockErr;
        } else {
            $stmt = db()->prepare("SELECT * FROM salesmen WHERE phone = ? OR email = ? LIMIT 1");
            $stmt->execute([$phoneDigits ?: $phoneOrEmail, $phoneOrEmail]);
            $s = $stmt->fetch();
            if ($s && password_verify($pass, $s['password_hash'])) {
                if (!$s['is_active']) {
                    $error = 'Your Partner account is currently suspended. Contact Admin.';
                } else {
                    clear_login_failures('partner:' . $phoneOrEmail);
                    $_SESSION['salesman_id'] = (int)$s['id'];
                    $_SESSION['salesman_name'] = $s['name'];
                    redirect(BASE_URL . '/partner/index.php');
                }
            } else {
                record_login_failure('partner:' . $phoneOrEmail);
                $error = 'Invalid Partner mobile/email or password.';
            }
        }
    }
}

$pageTitle = 'Sign In or Create Account — MAZOOQ Tea';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding:36px 0 56px;">
  <div class="container" style="max-width:1040px;">
    <div class="auth-shell">
      <!-- Left Brand Editorial Panel -->
      <div class="auth-brand-panel">
        <img src="<?= BASE_URL ?>/assets/images/hero-tea-garden.jpg" alt="Assam Tea Heritage" class="auth-brand-bg">
        <div class="auth-brand-overlay"></div>
        <div class="auth-brand-inner">
          <img src="<?= BASE_URL ?>/assets/images/brand/logo-full.png" alt="MAZOOQ Tea" style="height:105px; width:auto; margin-bottom:20px;">
          <h1 style="color:#fff; font-size:32px; line-height:1.15; margin:0 0 12px;">A taste of Assam.<br><em style="color:var(--mz-gold);">A smile in every cup.</em></h1>
          <p style="color:#D5E2DA; font-size:14px; line-height:1.65; margin:0 0 24px;">
            Access your MAZOOQ account to track orders, save favourite blends, download GST invoices, or manage your Sales Partner commissions.
          </p>
          <div style="display:grid; gap:12px; font-size:13px; color:#EAE2D1;">
            <div style="display:flex; align-items:center; gap:10px;"><span class="auth-dot"><?= mz_icon('leaf', 14) ?></span> Single-origin Upper Assam & Nilgiri blends</div>
            <div style="display:flex; align-items:center; gap:10px;"><span class="auth-dot"><?= mz_icon('receipt', 14) ?></span> Instant GST tax invoices & live tracking</div>
            <div style="display:flex; align-items:center; gap:10px;"><span class="auth-dot"><?= mz_icon('users', 14) ?></span> Dedicated MAZOOQ Partner PWA access</div>
          </div>
        </div>
      </div>

      <!-- Right Interactive Auth Panel -->
      <div class="auth-form-panel">
        <!-- Segmented Tabs -->
        <div class="auth-tabs" role="tablist">
          <button type="button" class="auth-tab <?= $activeTab === 'login' ? 'active' : '' ?>" onclick="switchAuthTab('login', this)">Sign In</button>
          <button type="button" class="auth-tab <?= $activeTab === 'register' ? 'active' : '' ?>" onclick="switchAuthTab('register', this)">Create Account</button>
          <button type="button" class="auth-tab <?= $activeTab === 'partner' ? 'active' : '' ?>" onclick="switchAuthTab('partner', this)">Partner Login</button>
        </div>

        <?php if ($error): ?>
          <div class="alert alert-error" style="margin-bottom:16px;"><?= e($error) ?></div>
        <?php endif; ?>

        <!-- TAB 1: CUSTOMER SIGN IN -->
        <div id="pane-login" class="auth-pane <?= $activeTab === 'login' ? 'active' : '' ?>">
          <h2 style="margin:0 0 4px; font-size:26px;">Welcome Back</h2>
          <p style="margin:0 0 20px; font-size:13.5px; color:var(--mz-muted);">Sign in to your MAZOOQ customer account.</p>

          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="mode" value="login">
            <div class="form-group">
              <label class="form-label">Mobile Number or Email</label>
              <input type="text" name="phone_or_email" id="custLoginIdent" required class="form-control" placeholder="e.g. 9864055101">
            </div>
            <div class="form-group">
              <div style="display:flex; justify-content:space-between; align-items:center;">
                <label class="form-label">Password</label>
                <a href="<?= BASE_URL ?>/forgot-password.php" style="font-size:12px; color:var(--mz-green); font-weight:600; margin-bottom:6px;">Forgot Password?</a>
              </div>
              <input type="password" name="password" id="custLoginPass" required class="form-control" placeholder="Enter your password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Sign In to MAZOOQ →</button>
          </form>

          <div style="text-align:center; margin-top:16px; font-size:13px; color:var(--mz-muted);">
            New to MAZOOQ? <button type="button" onclick="switchAuthTab('register')" style="background:none; border:none; color:var(--mz-green); font-weight:700; cursor:pointer; padding:0; font-family:inherit;">Create a free account</button>
          </div>
        </div>

        <!-- TAB 2: CREATE CUSTOMER ACCOUNT -->
        <div id="pane-register" class="auth-pane <?= $activeTab === 'register' ? 'active' : '' ?>">
          <h2 style="margin:0 0 4px; font-size:26px;">Create Your Account</h2>
          <p style="margin:0 0 18px; font-size:13.5px; color:var(--mz-muted);">Join MAZOOQ for seamless ordering, wishlist & GST invoices.</p>

          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="mode" value="register">
            <div class="mz-split-2" style="gap:12px;">
              <div class="form-group"><label class="form-label">Full Name *</label><input type="text" name="name" required class="form-control" placeholder="Your full name"></div>
              <div class="form-group"><label class="form-label">Mobile Number *</label><input type="text" name="phone" required class="form-control" placeholder="10-digit mobile"></div>
            </div>
            <div class="mz-split-2" style="gap:12px;">
              <div class="form-group"><label class="form-label">Email (optional)</label><input type="email" name="email" class="form-control" placeholder="you@example.com"></div>
              <div class="form-group"><label class="form-label">Password *</label><input type="password" name="password" required class="form-control" placeholder="Min 6 characters"></div>
            </div>
            <div class="form-group">
              <label class="form-label">Partner Referral Code (optional)</label>
              <input type="text" name="referral_code" class="form-control" value="<?= e(get_active_referral_code()) ?>" placeholder="e.g. SALMAN5">
            </div>
            <button type="submit" class="btn btn-gold btn-block">Create Account →</button>
          </form>
        </div>

        <!-- TAB 3: PARTNER LOGIN -->
        <div id="pane-partner" class="auth-pane <?= $activeTab === 'partner' ? 'active' : '' ?>">
          <div style="display:inline-flex; align-items:center; gap:6px; background:var(--mz-green-soft); color:var(--mz-green); font-size:11px; font-weight:700; padding:4px 10px; border-radius:999px; margin-bottom:8px;">
            <?= mz_icon('award', 13) ?> MAZOOQ PARTNER PORTAL (PWA)
          </div>
          <h2 style="margin:0 0 4px; font-size:26px;">Sales Partner Sign In</h2>
          <p style="margin:0 0 20px; font-size:13.5px; color:var(--mz-muted);">Access your referral QR, commissions, wallet & rankings.</p>

          <form method="post">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="mode" value="partner_login">
            <div class="form-group">
              <label class="form-label">Partner Mobile Number or Email</label>
              <input type="text" name="partner_phone" id="partLoginIdent" required class="form-control" placeholder="e.g. 9864022111">
            </div>
            <div class="form-group">
              <label class="form-label">Password</label>
              <input type="password" name="partner_password" id="partLoginPass" required class="form-control" placeholder="Enter your partner password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Open Partner Dashboard →</button>
            <div id="unifiedBioBox" style="display:none; margin-top:10px;">
              <button type="button" onclick="loginPartnerWithBiometric(<?= json_encode(BASE_URL) ?>)" class="btn btn-gold btn-block">
                <?= mz_icon('shield', 16) ?> <span id="unifiedBioLabel">Login with Biometric</span>
              </button>
            </div>
          </form>
          <script src="<?= BASE_URL ?>/assets/js/biometric.js"></script>
          <script>
            if (window.PublicKeyCredential && localStorage.getItem('mz_partner_bio_cred')) {
              document.getElementById('unifiedBioBox').style.display = 'block';
              const nm = localStorage.getItem('mz_partner_bio_name');
              if (nm) document.getElementById('unifiedBioLabel').textContent = 'Biometric Login (' + nm + ')';
            }
          </script>

          <div style="text-align:center; margin-top:16px; font-size:13px;">
            Want to become a MAZOOQ Sales Partner? <a href="<?= BASE_URL ?>/partner/register.php" style="color:var(--mz-green); font-weight:700;">Apply & Submit KYC →</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<style>
.auth-shell {
  display: grid;
  grid-template-columns: 0.92fr 1.08fr;
  background: var(--mz-surface);
  border: 1px solid var(--mz-border);
  border-radius: 22px;
  overflow: hidden;
  box-shadow: var(--mz-shadow-lg);
}
.auth-brand-panel {
  position: relative;
  background: #0B2A1B;
  color: #fff;
  padding: 40px 34px;
  display: flex;
  align-items: center;
}
.auth-brand-bg {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  opacity: 0.42;
}
.auth-brand-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(160deg, rgba(11, 42, 27, 0.94) 0%, rgba(16, 60, 39, 0.84) 100%);
}
.auth-brand-inner { position: relative; z-index: 2; }
.auth-dot {
  width: 28px; height: 28px; border-radius: 8px;
  background: rgba(217, 169, 46, 0.18); color: var(--mz-gold);
  display: inline-grid; place-items: center; flex-shrink: 0;
}
.auth-form-panel { padding: 34px 36px; }
.auth-tabs {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 6px;
  background: var(--mz-cream);
  padding: 5px;
  border-radius: 12px;
  border: 1px solid var(--mz-border);
  margin-bottom: 24px;
}
.auth-tab {
  border: none;
  background: transparent;
  padding: 10px 8px;
  border-radius: 9px;
  font-family: inherit;
  font-size: 13px;
  font-weight: 700;
  color: var(--mz-muted);
  cursor: pointer;
  transition: all .2s;
}
.auth-tab.active {
  background: var(--mz-green);
  color: #fff;
  box-shadow: 0 4px 12px rgba(16, 60, 39, 0.18);
}
.auth-pane { display: none; animation: mzFadeUp .25s ease both; }
.auth-pane.active { display: block; }
.auth-demo-box {
  margin-top: 16px;
  background: var(--mz-cream);
  border: 1px solid var(--mz-border);
  padding: 10px 12px;
  border-radius: 10px;
  font-size: 12px;
  color: var(--mz-muted);
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
@media (max-width: 880px) {
  .auth-shell { grid-template-columns: 1fr; }
  .auth-brand-panel { padding: 26px 22px; }
  .auth-brand-panel p, .auth-brand-panel div[style*="gap:12px"] { display: none; }
  .auth-form-panel { padding: 22px 18px; }
}
</style>

<script>
function switchAuthTab(tab, btn) {
  document.querySelectorAll('.auth-pane').forEach(p => p.classList.remove('active'));
  document.getElementById('pane-' + tab)?.classList.add('active');
  document.querySelectorAll('.auth-tab').forEach((t, idx) => {
    const keys = ['login', 'register', 'partner'];
    t.classList.toggle('active', keys[idx] === tab);
  });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
