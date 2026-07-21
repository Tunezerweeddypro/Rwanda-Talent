<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) redirect('/user/dashboard.php');
$errors = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!verifyCSRF($csrf_token)) {
        $errors[] = t('error_occurred');
    } else {
        $full_name = sanitize(isset($_POST['full_name']) ? $_POST['full_name'] : '');
        $username  = sanitize(isset($_POST['username'])  ? $_POST['username']  : '');
        $email     = sanitize(isset($_POST['email'])     ? $_POST['email']     : '');
        $phone     = sanitize(isset($_POST['phone'])     ? $_POST['phone']     : '');
        $password  = isset($_POST['password']) ? $_POST['password'] : '';
        $confirm   = isset($_POST['confirm'])  ? $_POST['confirm']  : '';

        if (empty($full_name)) $errors[] = t('full_name') . ' is required.';
        if (empty($username))  $errors[] = t('username')  . ' is required.';
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
            $errors[] = t('username') . ' must contain only letters, numbers, and underscores.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid ' . t('email') . ' is required.';
        if (!preg_match('/^[0-9]{7,15}$/', $phone)) {
            $errors[] = 'Valid ' . t('phone') . ' is required.';
        }
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';
        
        // Password strength validation
        $passwordErrors = validatePasswordStrength($password);
        foreach ($passwordErrors as $err) {
            $errors[] = $err;
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email=? OR phone=? OR username=? LIMIT 1');
            $stmt->execute(array($email, $phone, $username));
            if ($stmt->fetch()) {
                $errors[] = 'Email, phone, or username already in use.';
            } else {
                $profile_image = 'avatar.png';
                if (empty($errors)) {
                    $otp    = generateOTP(6);
                    $expiry = date('Y-m-d H:i:s', time() + OTP_EXPIRY * 60);
                    $hash   = password_hash($password, PASSWORD_BCRYPT, array('cost' => 12));
                    $pdo->prepare('INSERT INTO users (full_name,username,email,phone,password,profile_image,otp_code,otp_expiry,verified,role) VALUES (?,?,?,?,?,?,?,?,0,"user")')
                        ->execute(array($full_name,$username,$email,$phone,$hash,$profile_image,$otp,$expiry));
                    $_SESSION['pending_user_id'] = $pdo->lastInsertId();
                    $_SESSION['pending_email']   = $email;

                    // Send OTP via email only
                    require_once __DIR__ . '/../includes/mailer.php';
                    $mailer   = new RtsMailer();
                    $mailSent = $mailer->sendOTP($email, $full_name, $otp, OTP_EXPIRY);

                    if (!$mailSent) {
                        $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute(array($_SESSION['pending_user_id']));
                        unset($_SESSION['pending_user_id'], $_SESSION['pending_email']);
                        $errors[] = 'We could not send your verification email. Please contact support or try again later.';
                    } else {
                        setFlash('success', 'Account created! Check your email for the 6-digit verification code.');
                        redirect('auth/verify_otp.php');
                    }
                }
            }
        }
    }
}
$csrf = generateCSRF();
?>
<!DOCTYPE html>
<html lang="<?php echo isset($_SESSION['language']) ? $_SESSION['language'] : 'en'; ?>" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo t('register'); ?> - <?php echo sanitize(SITE_NAME); ?></title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@700;900&display=swap" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<link href="../assets/css/accessibility.css" rel="stylesheet">
<link href="../assets/css/modern-ui.css" rel="stylesheet">
<link href="../assets/css/premium-forms.css" rel="stylesheet">
<style>
.premium-form-container {
  height: calc(100vh - 56px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 0;
  overflow: hidden;
}

.premium-form-card {
  width: 100%;
  max-width: 480px;
  margin: 0 auto;
  margin-top: 0;
  display: flex;
  flex-direction: column;
  padding: 8px;
}

.premium-form-header {
  padding: 8px 16px;
  margin-bottom: 8px;
}

.premium-form-logo {
  font-size: 1.2rem;
  margin-bottom: 4px;
}

.premium-form-title {
  font-size: 1.2rem;
  margin-bottom: 0;
}

.premium-form-subtitle {
  font-size: 0.75rem;
  margin-bottom: 0;
}

.premium-form-group {
  margin-bottom: 8px;
}

.premium-form-label {
  font-size: 0.75rem;
  margin-bottom: 3px;
}

.premium-form-input {
  padding: 6px 8px 6px 32px;
  font-size: 0.8rem;
  height: 32px;
}

.premium-input-wrapper {
  margin-bottom: 0;
}

.premium-input-icon {
  font-size: 0.8rem;
  left: 10px;
}

.premium-input-action {
  padding: 0 8px;
}

.premium-form-message {
  padding: 4px 8px;
  font-size: 0.75rem;
  margin-bottom: 8px;
}

.premium-form-checkbox {
  margin-bottom: 8px;
  font-size: 0.75rem;
}

.premium-btn {
  padding: 6px 12px;
  font-size: 0.8rem;
  height: 32px;
}

.premium-social-divider {
  margin: 8px 0;
  font-size: 0.75rem;
}

.premium-social-login {
  gap: 8px;
  margin-bottom: 8px;
}

.premium-social-btn {
  padding: 6px 10px;
  font-size: 0.8rem;
  height: 32px;
}

.premium-form-card > div:last-of-type {
  margin-bottom: 0;
}

@media (max-width: 576px) {
  .premium-form-card {
    max-width: 100%;
    padding: 6px;
  }

  .premium-form-header {
    padding: 6px 12px;
    margin-bottom: 6px;
  }

  .premium-form-title {
    font-size: 1rem;
  }

  .premium-form-group {
    margin-bottom: 6px;
  }
}
</style>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="premium-form-container">
  <div class="premium-form-card">
    <div class="premium-form-header">
      <div class="premium-form-logo"><?php echo sanitize(SITE_NAME); ?></div>
      <h2 class="premium-form-title">Create account</h2>
      <p class="premium-form-subtitle">Join <?php echo sanitize(SITE_NAME); ?> and start sharing your talent</p>
    </div>

    <?php foreach ($errors as $e): ?>
      <div class="premium-form-message error">
        <i class="fa fa-exclamation-circle"></i>
        <?php echo sanitize($e); ?>
      </div>
    <?php endforeach; ?>

    <form method="POST" data-validate>
      <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
      
      <div class="premium-form-group">
        <label for="full_name" class="premium-form-label">Full Name</label>
        <div class="premium-input-wrapper">
          <i class="premium-input-icon fa fa-user"></i>
          <input 
            type="text" 
            id="full_name" 
            name="full_name" 
            class="premium-form-input" 
            placeholder="Enter your full name"
            value="<?php echo sanitize(isset($_POST['full_name']) ? $_POST['full_name'] : ''); ?>"
            required
            data-validate="required"
          >
        </div>
      </div>

      <div class="premium-form-group">
        <label for="username" class="premium-form-label">Username</label>
        <div class="premium-input-wrapper">
          <i class="premium-input-icon fa fa-at"></i>
          <input 
            type="text" 
            id="username" 
            name="username" 
            class="premium-form-input" 
            placeholder="@username"
            value="<?php echo sanitize(isset($_POST['username']) ? $_POST['username'] : ''); ?>"
            required
            data-validate="required"
          >
        </div>
      </div>

      <div class="premium-form-group">
        <label for="email" class="premium-form-label">Email</label>
        <div class="premium-input-wrapper">
          <i class="premium-input-icon fa fa-envelope"></i>
          <input 
            type="email" 
            id="email" 
            name="email" 
            class="premium-form-input" 
            placeholder="you@example.com"
            value="<?php echo sanitize(isset($_POST['email']) ? $_POST['email'] : ''); ?>"
            required
            data-validate="required|email"
          >
        </div>
      </div>

      <div class="premium-form-group">
        <label for="phone" class="premium-form-label">Phone</label>
        <div class="premium-input-wrapper">
          <i class="premium-input-icon fa fa-phone"></i>
          <input 
            type="text" 
            id="phone" 
            name="phone" 
            class="premium-form-input" 
            placeholder="07XXXXXXXX"
            value="<?php echo sanitize(isset($_POST['phone']) ? $_POST['phone'] : ''); ?>"
            required
            data-validate="required|phone"
          >
        </div>
      </div>

      <div class="premium-form-group">
        <label for="password" class="premium-form-label">Password</label>
        <div class="premium-input-wrapper">
          <i class="premium-input-icon fa fa-lock"></i>
          <input 
            type="password" 
            id="password" 
            name="password" 
            class="premium-form-input" 
            placeholder="Min 8 characters"
            required
            data-validate="required|minLength:8"
            data-strength
          >
          <button type="button" class="premium-input-action" onclick="togglePassword('password', 'eye1')" aria-label="Toggle password visibility">
            <i class="fa fa-eye" id="eye1"></i>
          </button>
        </div>
      </div>

      <div class="premium-form-group">
        <label for="confirm" class="premium-form-label">Confirm Password</label>
        <div class="premium-input-wrapper">
          <i class="premium-input-icon fa fa-lock"></i>
          <input 
            type="password" 
            id="confirm" 
            name="confirm" 
            class="premium-form-input" 
            placeholder="Repeat password"
            required
            data-validate="required|match:password"
          >
          <button type="button" class="premium-input-action" onclick="togglePassword('confirm', 'eye2')" aria-label="Toggle password visibility">
            <i class="fa fa-eye" id="eye2"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="premium-btn premium-btn-primary premium-btn-full" id="registerBtn">
        <i class="fa fa-user-plus" id="registerIcon"></i>
        <span id="registerText">Create account</span>
      </button>
    </form>

    <!-- Social Login -->
    <div class="premium-social-divider">or continue with</div>

    <div class="premium-social-login">
      <button type="button" class="premium-social-btn google" onclick="window.location.href='google_login.php'">
        <i class="fab fa-google"></i>
        Google
      </button>
    </div>

    <div style="text-align: center; margin-top: 24px; color: rgba(255,255,255,0.6); font-size: 0.9rem;">
      <?php echo t('already_account'); ?> <a href="login.php" style="color: #C9A84C; font-weight: 600; text-decoration: none;">Sign in</a>
    </div>
  </div>
</div>

<script src="../assets/js/premium-forms.js"></script>
<script>
function togglePassword(fieldId, iconId) {
  const field = document.getElementById(fieldId);
  const icon = document.getElementById(iconId);
  
  if (field.type === 'password') {
    field.type = 'text';
    icon.className = 'fa fa-eye-slash';
  } else {
    field.type = 'password';
    icon.className = 'fa fa-eye';
  }
}

document.addEventListener('DOMContentLoaded', function() {
  const registerForm = document.querySelector('form');
  const registerBtn = document.getElementById('registerBtn');
  const registerIcon = document.getElementById('registerIcon');
  const registerText = document.getElementById('registerText');
  
  if (registerForm && registerBtn) {
    registerForm.addEventListener('submit', function() {
      registerBtn.disabled = true;
      registerBtn.classList.add('loading');
      
      if (registerIcon) {
        registerIcon.className = 'fa fa-spinner fa-spin';
      }
      
      if (registerText) {
        registerText.textContent = 'Creating account...';
      }
    });
  }
});
</script>
</body></html>
