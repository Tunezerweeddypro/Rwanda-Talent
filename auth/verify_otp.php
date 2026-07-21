<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) redirect('/user/dashboard.php');
if (empty($_SESSION['pending_user_id'])) redirect('auth/register.php');

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!verifyCSRF($csrf_token)) {
        $error = 'Invalid request.';
    } else {
        $otp    = sanitize(isset($_POST['otp']) ? $_POST['otp'] : '');
        $userId = (int) $_SESSION['pending_user_id'];

        $stmt = $pdo->prepare('SELECT otp_code, otp_expiry FROM users WHERE user_id = ? LIMIT 1');
        $stmt->execute(array($userId));
        $row = $stmt->fetch();

        if (!$row) {
            $error = 'User not found.';
        } elseif ($row['otp_code'] !== $otp) {
            $error = 'Incorrect OTP code.';
        } elseif (strtotime($row['otp_expiry']) < time()) {
            $error = 'OTP has expired. Please request a new one.';
        } else {
            $pdo->prepare('UPDATE users SET verified = 1, otp_code = NULL, otp_expiry = NULL WHERE user_id = ?')
                ->execute(array($userId));

            // Send welcome email
            $uStmt = $pdo->prepare('SELECT user_id, full_name, username, email, role, profile_image FROM users WHERE user_id = ? LIMIT 1');
            $uStmt->execute(array($userId));
            $uRow = $uStmt->fetch();
            if ($uRow) {
                require_once __DIR__ . '/../includes/mailer.php';
                $mailer = new RtsMailer();
                $mailer->sendWelcome($uRow['email'], $uRow['full_name']);
                
                // Auto-login the user
                session_regenerate_id(true);
                $_SESSION['user_id']       = $uRow['user_id'];
                $_SESSION['username']      = $uRow['username'];
                $_SESSION['full_name']     = $uRow['full_name'];
                $_SESSION['role']          = $uRow['role'];
                $_SESSION['profile_image'] = $uRow['profile_image'];
                
                $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
                $pdo->prepare('INSERT INTO audit_logs (user_id,action,ip_address) VALUES (?,?,?)')->execute(array($uRow['user_id'],'login',$ip));
            }

            unset($_SESSION['pending_user_id'], $_SESSION['pending_email']);
            setFlash('success', 'Email verified! Welcome!');
            redirect('/index.php');
        }
    }
}

$csrf          = generateCSRF();
$pending_email = isset($_SESSION['pending_email']) ? $_SESSION['pending_email'] : '';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verify OTP - <?php echo sanitize(SITE_NAME); ?></title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<link href="../assets/css/modern-ui.css" rel="stylesheet">
<style>
body{min-height:100vh;display:flex;flex-direction:column;background:var(--bg);}
.auth-page{flex:1;display:flex;align-items:center;justify-content:center;padding:40px 16px;background:var(--bg);}
.auth-card{background:var(--bg2);border:1px solid var(--border);border-radius:20px;width:100%;max-width:460px;padding:44px 40px;box-shadow:0 8px 40px rgba(0,0,0,0.3);}
.auth-logo{font-size:1.8rem;font-weight:900;color:var(--gold);margin-bottom:4px;text-align:center;}
.auth-title{font-size:1.6rem;font-weight:900;margin-bottom:4px;text-align:center;}
.auth-sub{color:var(--text-muted);font-size:0.88rem;margin-bottom:28px;text-align:center;}
.btn-auth{width:100%;border:none;border-radius:10px;padding:13px;background:var(--gold);color:#fff;font-weight:700;font-size:0.95rem;transition:.25s;cursor:pointer;}
.btn-auth:hover{background:var(--gold-light);transform:translateY(-1px);}
.link-gold{color:var(--gold);font-weight:600;}.link-gold:hover{color:var(--gold-light);}
.otp-inputs{display:flex;gap:10px;justify-content:center;margin:24px 0;}
.otp-inputs input{width:3rem;height:3.5rem;max-width:52px;text-align:center;font-size:1.5rem;font-weight:700;background:var(--bg3);border:1.5px solid var(--border);color:var(--text);border-radius:var(--radius-sm);}
.otp-inputs input:focus{border-color:var(--gold);outline:none;box-shadow:0 0 0 3px var(--gold-dim);}
@media(max-width:420px){.auth-card{padding:28px 16px;}}
</style>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo"><?php echo sanitize(SITE_NAME); ?></div>
    <h2 class="auth-title">Verify Email<span style="color:var(--gold)">.</span></h2>
    <p class="auth-sub">
      We sent a 6-digit code to <strong><?php echo sanitize($pending_email); ?></strong>
    </p>

  <?php if ($error): ?>
    <div class="flash-error"><?php echo sanitize($error); ?></div>
  <?php endif; ?>

  <?php $flash = getFlash(); if ($flash): ?>
    <div class="flash-<?php echo $flash['type']; ?>"><?php echo sanitize($flash['msg']); ?></div>
  <?php endif; ?>



  <form method="POST" id="otpForm">
    <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
    <div class="otp-inputs">
      <?php for ($i = 1; $i <= 6; $i++): ?>
        <input type="text" maxlength="1" class="otp-digit" inputmode="numeric" pattern="[0-9]">
      <?php endfor; ?>
    </div>
    <input type="hidden" name="otp" id="otpHidden">
    <button type="submit" class="btn-auth">
      <i class="fa fa-check me-2"></i>Verify
    </button>
  </form>

  <div class="mt-3">
    <a href="resend_otp.php" class="link-gold" style="font-size:.88rem;">Resend OTP</a>
  </div>
  <div class="mt-2">
    <a href="register.php" style="color:var(--text-muted);font-size:.85rem;">
      <i class="fa fa-arrow-left me-1"></i>Back to Register
    </a>
  </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<script src="../assets/js/app.js"></script>
<script>
var digits = document.querySelectorAll('.otp-digit');
for (var i = 0; i < digits.length; i++) {
  (function(idx) {
    digits[idx].addEventListener('input', function() {
      if (this.value && idx < digits.length - 1) digits[idx + 1].focus();
      var val = '';
      for (var j = 0; j < digits.length; j++) val += digits[j].value;
      document.getElementById('otpHidden').value = val;
    });
    digits[idx].addEventListener('keydown', function(e) {
      if (e.key === 'Backspace' && !this.value && idx > 0) digits[idx - 1].focus();
    });
  })(i);
}
</script>
</body>
</html>
