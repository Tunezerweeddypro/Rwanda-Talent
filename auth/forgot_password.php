<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$message = '';
$type    = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!verifyCSRF($csrf_token)) {
        $message = 'Invalid request.';
        $type    = 'error';
    } else {
        $email = sanitize(isset($_POST['email']) ? $_POST['email'] : '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Please enter a valid email address.';
            $type    = 'error';
        } else {
            $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute(array($email));
            $user = $stmt->fetch();

            if ($user) {
                $token  = bin2hex(openssl_random_pseudo_bytes(32));
                $expiry = date('Y-m-d H:i:s', time() + 3600);
                $pdo->prepare('UPDATE users SET otp_code = ?, otp_expiry = ? WHERE user_id = ?')
                    ->execute(array($token, $expiry, $user['user_id']));
            }
            $message = 'If that email exists, a reset link has been sent.';
            $type    = 'success';
        }
    }
}

$csrf = generateCSRF();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password - <?php echo sanitize(SITE_NAME); ?></title>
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
@media(max-width:420px){.auth-card{padding:28px 16px;}}
</style>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo"><?php echo sanitize(SITE_NAME); ?></div>

  <?php if ($message): ?>
    <div class="flash-<?php echo $type; ?>"><?php echo sanitize($message); ?></div>
  <?php endif; ?>

  <form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
    <div class="mb-4">
      <label class="form-label">Email Address</label>
      <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
    </div>
    <button type="submit" class="btn-auth">
      <i class="fa fa-paper-plane me-2"></i>Send Reset Link
    </button>
  </form>

  <div class="text-center mt-4">
    <a href="login.php" class="link-gold" style="font-size:.88rem;">
      <i class="fa fa-arrow-left me-1"></i>Back to Login
    </a>
  </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
<script src="../assets/js/app.js"></script>
</body>
</html>
