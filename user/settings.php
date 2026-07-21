<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$userId  = (int) $_SESSION['user_id'];
$success = '';
$errors  = array();
$GLOBALS['_hide_catbar'] = true;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!verifyCSRF($csrf_token)) {
        $errors[] = 'Invalid request.';
    } else {
        $action = isset($_POST['action']) ? $_POST['action'] : '';

        if ($action === 'change_password') {
            $current = isset($_POST['current_password']) ? $_POST['current_password'] : '';
            $new     = isset($_POST['new_password'])     ? $_POST['new_password']     : '';
            $confirm = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

            $stmt = $pdo->prepare('SELECT password FROM users WHERE user_id=? LIMIT 1');
            $stmt->execute(array($userId));
            $row = $stmt->fetch();

            if (!password_verify($current, $row['password'])) {
                $errors[] = 'Current password is incorrect.';
            } elseif (strlen($new) < 8) {
                $errors[] = 'New password must be at least 8 characters.';
            } elseif ($new !== $confirm) {
                $errors[] = 'Passwords do not match.';
            } else {
                $hash = password_hash($new, PASSWORD_BCRYPT, array('cost' => 12));
                $pdo->prepare('UPDATE users SET password=? WHERE user_id=?')->execute(array($hash, $userId));
                $success = 'Password changed successfully.';
            }
        }

        if ($action === 'change_language') {
            $lang = isset($_POST['language']) ? $_POST['language'] : 'en';
            $allowed = array('en','rw','fr','sw');
            if (in_array($lang, $allowed)) {
                $_SESSION['language'] = $lang;
                $pdo->prepare('UPDATE users SET language=? WHERE user_id=?')->execute(array($lang, $userId));
                $success = 'Language updated.';
            }
        }
    }
}

$csrf = generateCSRF();
$stmt = $pdo->prepare('SELECT user_id, full_name, username, email, phone, profile_image, cover_image, bio, gender, province, district, support_phone, website_link, facebook_link, instagram_link, youtube_link, tiktok_link, followers_count, following_count, total_likes, account_status, role, language, created_at FROM users WHERE user_id=? LIMIT 1');
$stmt->execute(array($userId));
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Settings - impano yawe</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<link href="../assets/css/premium-forms.css" rel="stylesheet">
<style>
/* Dashboard Sidebar Styles */
body { background: #0f0f0f; }
.studio-container { display: flex; min-height: 100vh; }
.studio-sidebar {
  width: 240px;
  background: #0f0f0f;
  border-right: 1px solid rgba(255,255,255,0.1);
  padding: 16px 0;
  position: fixed;
  left: 0;
  top: 56px;
  height: calc(100vh - 56px);
  overflow-y: auto;
  transition: width 0.3s ease;
}
.studio-sidebar.collapsed {
  width: 72px;
}
.studio-sidebar.collapsed .studio-nav-item span {
  display: none;
}
.studio-sidebar.collapsed .studio-nav-item {
  justify-content: center;
  padding: 12px;
}
.studio-sidebar.collapsed .studio-nav-item i {
  width: auto;
}
.studio-main {
  margin-left: 240px;
  flex: 1;
  padding: 24px 32px;
  transition: margin-left 0.3s ease;
}
.studio-main.expanded {
  margin-left: 72px;
}
.studio-nav-item {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 12px 24px;
  color: #fff;
  text-decoration: none;
  font-size: 14px;
  font-weight: 500;
  transition: background 0.2s;
}
.studio-nav-item:hover, .studio-nav-item.active {
  background: rgba(255,255,255,0.1);
}
.studio-nav-item i { width: 24px; text-align: center; color: #fff; }
.studio-nav-item.active { color: #3ea6ff; }
.studio-nav-item.active i { color: #3ea6ff; }

@media (max-width: 1200px) {
  .studio-sidebar { width: 72px; }
  .studio-main { margin-left: 72px; }
  .studio-nav-item span { display: none; }
  .studio-nav-item { justify-content: center; padding: 12px; }
  .studio-nav-item i { width: auto; }
}
@media (max-width: 768px) {
  .studio-sidebar { display: none; }
  .studio-main { margin-left: 0; padding: 16px 16px; }
  .page-content { padding: 16px 16px 24px; }
}
@media (max-width: 480px) {
  .studio-main { padding: 16px 12px; }
  .page-content { padding: 16px 12px 24px; }
  .page-content { max-width: 100%; }
}
@media (max-width: 360px) {
  .studio-main { padding: 16px 8px; }
  .page-content { padding: 16px 8px 24px; }
  .page-content { max-width: 100%; }
}
.page-wrap {
  display: block;
  background: var(--app-bg);
}
.page-content {
  margin: 0;
  padding: 16px 16px 24px;
  overflow-y: auto;
  width: 100%;
  box-sizing: border-box;
  max-width: 100%;
}

@media (max-width: 768px) {
  .page-content {
    padding: 10px 8px 24px;
  }
}

@media (max-width: 480px) {
  .page-content {
    padding: 8px 6px 24px;
  }
}

@media (max-width: 360px) {
  .page-content {
    padding: 6px 4px 24px;
  }
}

/* Settings grid layout for full width */
.settings-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
  gap: 24px;
  width: 100%;
}

@media (max-width: 768px) {
  .settings-grid {
    grid-template-columns: 1fr;
    gap: 16px;
  }
}

@media (max-width: 480px) {
  .settings-grid {
    gap: 12px;
  }
}

/* Responsive form cards */
.premium-form-card {
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
}

@media (max-width: 768px) {
  .premium-form-card {
    padding: 16px;
    margin-bottom: 16px !important;
  }
}

@media (max-width: 480px) {
  .premium-form-card {
    padding: 12px;
    margin-bottom: 12px !important;
  }
}

@media (max-width: 360px) {
  .premium-form-card {
    padding: 10px;
    margin-bottom: 10px !important;
  }
}

/* Responsive headings */
h2 {
  font-size: clamp(1.5rem, 4vw, 2rem);
}

@media (max-width: 768px) {
  h2 {
    font-size: 1.5rem;
  }
}

@media (max-width: 480px) {
  h2 {
    font-size: 1.25rem;
  }
}

@media (max-width: 360px) {
  h2 {
    font-size: 1.1rem;
  }
}

/* Responsive buttons */
.premium-btn {
  width: 100%;
  max-width: 100%;
}

@media (max-width: 480px) {
  .premium-btn {
    padding: 12px 16px;
    font-size: 0.9rem;
  }
}

@media (max-width: 360px) {
  .premium-btn {
    padding: 10px 14px;
    font-size: 0.85rem;
  }
}
}</style>
</head>
<body>
<?php 
$base = SITE_URL;
include __DIR__ . '/../includes/navbar.php'; 
?>

<div class="studio-container">
  <!-- Sidebar -->
  <div class="studio-sidebar collapsed" id="studioSidebar">
    <a href="<?php echo $base; ?>/index.php" class="studio-nav-item">
      <i class="fa fa-home"></i>
      <span>Home</span>
    </a>
    <a href="<?php echo $base; ?>/videos/explore.php" class="studio-nav-item">
      <i class="fa fa-compass"></i>
      <span>Explore</span>
    </a>
    <a href="<?php echo $base; ?>/competitions/competitions.php" class="studio-nav-item">
      <i class="fa fa-trophy"></i>
      <span>Competitions</span>
    </a>
    <a href="<?php echo $base; ?>/trending_talents.php" class="studio-nav-item">
      <i class="fa fa-fire"></i>
      <span>Trending</span>
    </a>
    <a href="<?php echo $base; ?>/upload/upload_video.php" class="studio-nav-item">
      <i class="fa fa-video"></i>
      <span>Upload</span>
    </a>
    <a href="<?php echo $base; ?>/user/profile.php" class="studio-nav-item">
      <i class="fa fa-user"></i>
      <span>Profile</span>
    </a>
    <a href="<?php echo $base; ?>/user/dashboard.php" class="studio-nav-item">
      <i class="fa fa-tachometer-alt"></i>
      <span>Dashboard</span>
    </a>
    <a href="<?php echo $base; ?>/user/settings.php" class="studio-nav-item active">
      <i class="fa fa-cog"></i>
      <span>Settings</span>
    </a>
    <a href="<?php echo $base; ?>/user/notifications.php" class="studio-nav-item">
      <i class="fa fa-bell"></i>
      <span>Notifications</span>
    </a>
    <a href="<?php echo $base; ?>/chat/messages.php" class="studio-nav-item">
      <i class="fa fa-comment-dots"></i>
      <span>Messages</span>
    </a>
  </div>

  <!-- Main Content -->
  <div class="studio-main expanded">
    <div class="page-wrap">
      <div class="page-content">
    <h2 style="margin-bottom:8px;">Settings<span style="color:#C9A84C">.</span></h2>
      <p style="color:rgba(255,255,255,0.6);margin-bottom:16px;">Manage your account preferences.</p>

      <?php foreach ($errors as $e): ?>
        <div class="premium-form-message error">
          <i class="fa fa-exclamation-circle"></i>
          <?php echo sanitize($e); ?>
        </div>
      <?php endforeach; ?>
      
      <?php if ($success): ?>
        <div class="premium-form-message success">
          <i class="fa fa-check-circle"></i>
          <?php echo sanitize($success); ?>
        </div>
      <?php endif; ?>

      <div class="settings-grid">
        <!-- Change Password -->
        <div class="premium-form-card">
          <h6 style="margin-bottom: 16px; color: #fff;"><i class="fa fa-lock me-2" style="color:#C9A84C"></i>Change Password</h6>
          <form method="POST" data-validate>
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" value="change_password">
            
            <div class="premium-form-group">
              <label for="current_password" class="premium-form-label">Current Password</label>
              <div class="premium-input-wrapper">
                <i class="premium-input-icon fa fa-lock"></i>
                <input type="password" id="current_password" name="current_password" class="premium-form-input" required data-validate="required">
              </div>
            </div>
            
            <div class="premium-form-group">
              <label for="new_password" class="premium-form-label">New Password</label>
              <div class="premium-input-wrapper">
                <i class="premium-input-icon fa fa-key"></i>
                <input type="password" id="new_password" name="new_password" class="premium-form-input" placeholder="Min 8 characters" required data-validate="required|minLength:8" data-strength>
              </div>
            </div>
            
            <div class="premium-form-group">
              <label for="confirm_password" class="premium-form-label">Confirm New Password</label>
              <div class="premium-input-wrapper">
                <i class="premium-input-icon fa fa-key"></i>
                <input type="password" id="confirm_password" name="confirm_password" class="premium-form-input" required data-validate="required|match:new_password">
              </div>
            </div>
            
            <button type="submit" class="premium-btn premium-btn-primary premium-btn-full">Update Password</button>
          </form>
        </div>

        <!-- Language -->
        <div class="premium-form-card">
          <h6 style="margin-bottom: 16px; color: #fff;"><i class="fa fa-globe me-2" style="color:#C9A84C"></i>Language</h6>
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" value="change_language">
            
            <div class="premium-form-group">
              <label for="language" class="premium-form-label">Language</label>
              <select id="language" name="language" class="premium-form-select">
                <option value="en" <?php echo (isset($_SESSION['language']) && $_SESSION['language']==='en') ? 'selected':''; ?>>English</option>
                <option value="rw" <?php echo (isset($_SESSION['language']) && $_SESSION['language']==='rw') ? 'selected':''; ?>>Kinyarwanda</option>
                <option value="fr" <?php echo (isset($_SESSION['language']) && $_SESSION['language']==='fr') ? 'selected':''; ?>>French</option>
                <option value="sw" <?php echo (isset($_SESSION['language']) && $_SESSION['language']==='sw') ? 'selected':''; ?>>Swahili</option>
              </select>
            </div>
            
            <button type="submit" class="premium-btn premium-btn-primary premium-btn-full">Save Language</button>
          </form>
        </div>

        <!-- Appearance -->
        <div class="premium-form-card">
          <h6 style="margin-bottom: 16px; color: #fff;"><i class="fa fa-moon me-2" style="color:#C9A84C"></i>Appearance</h6>
          <p style="color:rgba(255,255,255,0.6); margin-bottom:0;">Dark mode is enforced across the site.</p>
        </div>

        <!-- Danger Zone -->
        <div class="premium-form-card" style="border-color:rgba(231,76,60,0.3);">
          <h6 style="margin-bottom: 16px; color:#e74c3c;"><i class="fa fa-exclamation-triangle me-2"></i>Account</h6>
          <a href="../auth/logout.php" class="premium-btn premium-btn-danger" style="width: auto; min-width: 150px;">
            <i class="fa fa-sign-out-alt"></i>
            Logout
          </a>
        </div>
      </div>
    </div>
  </div>
  </div>
</div>

<script src="../assets/js/premium-forms.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
