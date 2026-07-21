<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

// Check remember me cookie first
if (!isLoggedIn()) {
    try {
        $rememberedUser = validateRememberMeCookie();
        if ($rememberedUser) {
            session_regenerate_id(true);
            $_SESSION['user_id']       = $rememberedUser['user_id'];
            $_SESSION['username']      = $rememberedUser['username'];
            $_SESSION['full_name']     = $rememberedUser['full_name'];
            $_SESSION['role']          = $rememberedUser['role'];
            $_SESSION['profile_image'] = $rememberedUser['profile_image'];
            
            $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
            updateUserLoginInfo($rememberedUser['user_id'], $ip);
            
            if ($rememberedUser['role'] === 'admin') {
                redirect('/admin/dashboard.php');
            } else {
                redirect('/index.php');
            }
        }
    } catch (Exception $e) {
        $logger->warning('Remember me cookie validation failed', [], $e);
        // Continue with normal login
    }
}

if (isLoggedIn()) redirect('/index.php');
$error = '';
$ipAddress = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!verifyCSRF($csrf_token)) {
            $error = t('error_occurred');
        } else {
            $identifier = sanitize(isset($_POST['email_phone']) ? $_POST['email_phone'] : '');
            $password   = isset($_POST['password']) ? $_POST['password'] : '';
            $remember   = isset($_POST['remember']) ? true : false;
            
            if (empty($identifier) || empty($password)) {
                $error = t('error_occurred');
            } else {
                // Check login rate limit
                if (!checkLoginRateLimit($identifier, $ipAddress)) {
                    $error = 'Too many login attempts. Please try again in 15 minutes.';
                } else {
                    try {
                        $stmt = $pdo->prepare('SELECT user_id,full_name,username,email,password,role,profile_image,verified,account_status FROM users WHERE email=? OR phone=? LIMIT 1');
                        if (!$stmt) {
                            throw new Exception('Failed to prepare login query');
                        }
                        
                        if (!$stmt->execute(array($identifier, $identifier))) {
                            throw new Exception('Database query failed during login');
                        }
                        
                        $user = $stmt->fetch();
                        $passwordValid = false;
                        
                        if ($user) {
                            if (password_verify($password, $user['password'])) {
                                $passwordValid = true;
                            } elseif (strlen($user['password']) === 32) {
                                if (md5($password) === $user['password']) {
                                    $passwordValid = true;
                                    try {
                                        $newHash = password_hash($password, PASSWORD_BCRYPT, array('cost' => 12));
                                        $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?')->execute(array($newHash, $user['user_id']));
                                    } catch (Exception $hashError) {
                                        $logger->warning('Failed to upgrade password hash', ['user_id' => $user['user_id']], $hashError);
                                    }
                                }
                            }
                        }
                        
                        if (!$user || !$passwordValid) {
                            recordLoginAttempt($identifier, $ipAddress, false);
                            $remaining = getLoginAttemptsRemaining($identifier, $ipAddress);
                            if ($remaining > 0) {
                                $error = "Invalid credentials. $remaining attempts remaining.";
                            } else {
                                $error = 'Too many login attempts. Please try again in 15 minutes.';
                            }
                            $logger->info('Failed login attempt', ['identifier' => substr($identifier, 0, 10), 'ip' => $ipAddress]);
                        } elseif ($user['account_status'] === 'banned') {
                            $error = 'Your account has been banned.';
                            $logger->warning('Login attempt on banned account', ['user_id' => $user['user_id']]);
                        } elseif ($user['account_status'] === 'suspended') {
                            $error = 'Your account is suspended.';
                            $logger->warning('Login attempt on suspended account', ['user_id' => $user['user_id']]);
                        } elseif (!$user['verified']) {
                            $_SESSION['pending_user_id'] = $user['user_id'];
                            $_SESSION['pending_email']   = $user['email'];
                            setFlash('info', 'Please verify your email first.');
                            redirect('auth/verify_otp.php');
                        } else {
                            // Successful login
                            try {
                                recordLoginAttempt($identifier, $ipAddress, true);
                                updateUserLoginInfo($user['user_id'], $ipAddress);
                                
                                session_regenerate_id(true);
                                $_SESSION['user_id']       = $user['user_id'];
                                $_SESSION['username']      = $user['username'];
                                $_SESSION['full_name']     = $user['full_name'];
                                $_SESSION['role']          = $user['role'];
                                $_SESSION['profile_image'] = $user['profile_image'];
                                
                                $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
                                $auditStmt = $pdo->prepare('INSERT INTO audit_logs (user_id,action,ip_address) VALUES (?,?,?)');
                                if ($auditStmt) {
                                    $auditStmt->execute(array($user['user_id'],'login',$ip));
                                }
                                
                                // Set remember me cookie if requested
                                if ($remember) {
                                    setRememberMeCookie($user['user_id']);
                                }
                                
                                $logger->info('Successful login', ['user_id' => $user['user_id'], 'ip' => $ip]);
                                
                                $redirectUrl = isset($_POST['redirect_url']) ? $_POST['redirect_url'] : '';
                                $redirectUrl = safeRedirectUrl($redirectUrl);
                                if ($user['role'] === 'admin') {
                                    redirect('/admin/dashboard.php');
                                } elseif (!empty($redirectUrl)) {
                                    ?>
                                    <!DOCTYPE html>
                                    <html>
                                    <head>
                                    <script>
                                        sessionStorage.removeItem('redirectAfterLogin');
                                        window.location.href = <?php echo json_encode($redirectUrl); ?>;
                                    </script>
                                    </head>
                                    <body>
                                    Redirecting...
                                    </body>
                                    </html>
                                    <?php
                                    exit;
                                } else {
                                    redirect('/index.php');
                                }
                            } catch (Exception $e) {
                                $logger->error('Error during successful login process', ['user_id' => $user['user_id']], $e);
                                $error = 'An error occurred during login. Please try again.';
                            }
                        }
                    } catch (Exception $e) {
                        $logger->error('Database error during login', ['identifier' => substr($identifier, 0, 10)], $e);
                        $error = 'A database error occurred. Please try again.';
                    }
                }
            }
        }
    } catch (Exception $e) {
        $logger->error('Uncaught error in login form handler', [], $e);
        $error = 'An unexpected error occurred. Please try again.';
    }
}
$csrf = generateCSRF();
?>
<!DOCTYPE html>
<html lang="<?php echo isset($_SESSION['language']) ? $_SESSION['language'] : 'en'; ?>" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo t('login'); ?> - <?php echo sanitize(SITE_NAME); ?></title>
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
  max-width: 420px;
  margin: 0 auto;
  margin-top: -260px;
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
      <p class="premium-form-subtitle">Sign in to your <?php echo sanitize(SITE_NAME); ?> account</p>
    </div>

    <?php if ($error): ?>
      <div class="premium-form-message error">
        <i class="fa fa-exclamation-circle"></i>
        <?php echo sanitize($error); ?>
      </div>
    <?php endif; ?>

    <?php $flash = getFlash(); if ($flash): ?>
      <div class="premium-form-message <?php echo $flash['type']; ?>">
        <i class="fa fa-check-circle"></i>
        <?php echo sanitize($flash['msg']); ?>
      </div>
    <?php endif; ?>

    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
      <input type="hidden" name="redirect_url" id="redirectUrl">
      
      <div class="premium-form-group">
        <label for="email_phone" class="premium-form-label">Email or Phone</label>
        <div class="premium-input-wrapper">
          <i class="premium-input-icon fa fa-envelope"></i>
          <input
            type="text"
            id="email_phone"
            name="email_phone"
            class="premium-form-input"
            placeholder="Enter email or phone"
            value="<?php echo sanitize(isset($_POST['email_phone']) ? $_POST['email_phone'] : ''); ?>"
            required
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
            placeholder="Enter password"
            required
          >
          <button type="button" class="premium-input-action" onclick="togglePassword()" aria-label="Toggle password visibility">
            <i class="fa fa-eye" id="eyeIcon"></i>
          </button>
        </div>
      </div>

      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <label class="premium-form-checkbox">
          <input type="checkbox" id="remember" name="remember">
          <span class="premium-checkbox-label">Remember me</span>
        </label>
        <a href="forgot_password.php" style="color: #C9A84C; font-size: 0.85rem; text-decoration: none; font-weight: 600;">
          Forgot password?
        </a>
      </div>

      <button type="submit" class="premium-btn premium-btn-primary premium-btn-full" id="loginBtn">
        <i class="fa fa-sign-in-alt" id="loginIcon"></i>
        <span id="loginText">Sign in</span>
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
      <?php echo t('no_account'); ?> <a href="register.php" style="color: #C9A84C; font-weight: 600; text-decoration: none;">Register</a>
    </div>
  </div>
</div>

<script src="../assets/js/premium-forms.js"></script>
<script>
function togglePassword() {
  const field = document.getElementById('password');
  const icon = document.getElementById('eyeIcon');
  
  if (field.type === 'password') {
    field.type = 'text';
    icon.className = 'fa fa-eye-slash';
  } else {
    field.type = 'password';
    icon.className = 'fa fa-eye';
  }
}

document.addEventListener('DOMContentLoaded', function() {
  const redirectUrl = sessionStorage.getItem('redirectAfterLogin');
  if (redirectUrl) {
    document.getElementById('redirectUrl').value = redirectUrl;
  }

  const loginForm = document.querySelector('form');
  const loginBtn = document.getElementById('loginBtn');
  const loginIcon = document.getElementById('loginIcon');
  const loginText = document.getElementById('loginText');
  
  if (loginForm && loginBtn) {
    loginForm.addEventListener('submit', function() {
      loginBtn.disabled = true;
      loginBtn.classList.add('loading');
      
      if (loginIcon) {
        loginIcon.className = 'fa fa-spinner fa-spin';
      }
      
      if (loginText) {
        loginText.textContent = 'Signing in...';
      }
    });
  }
});
</script>
</body></html>
