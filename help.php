<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Help Center';
?>
<!DOCTYPE html>
<html lang="<?php echo isset($_SESSION['language']) ? $_SESSION['language'] : 'en'; ?>" data-theme="dark">
<script>document.documentElement.setAttribute('data-theme','dark');</script>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo sanitize($pageTitle); ?> - <?php echo sanitize(SITE_NAME); ?></title>
<meta name="description" content="Get help with using impano yawe platform. Find answers to common questions and troubleshooting tips.">
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
<link href="assets/css/modern-ui.css" rel="stylesheet">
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
  z-index: 900;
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

.studio-nav-section {
  margin-bottom: 24px;
}

.studio-nav-section-title {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1.5px;
  color: rgba(255,255,255,0.4);
  padding: 8px 24px;
  margin-bottom: 4px;
}

.studio-nav-divider {
  height: 1px;
  background: rgba(255,255,255,0.08);
  margin: 16px 24px;
}

.help-section {
  margin-bottom: 32px;
}

.help-card {
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 12px;
  padding: 24px;
  margin-bottom: 16px;
  transition: all 0.3s ease;
}

.help-card:hover {
  background: rgba(255,255,255,0.08);
  border-color: rgba(255,255,255,0.2);
}

.help-card h3 {
  color: #fff;
  font-size: 1.25rem;
  margin-bottom: 12px;
}

.help-card p {
  color: rgba(255,255,255,0.7);
  margin-bottom: 0;
}

.help-icon {
  width: 48px;
  height: 48px;
  background: linear-gradient(135deg, #ff0050, #ff7a00);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  font-size: 1.5rem;
  margin-bottom: 16px;
}

@media (max-width: 1200px) {
  .studio-sidebar { width: 72px; }
  .studio-main { margin-left: 72px; }
  .studio-nav-item span { display: none; }
  .studio-nav-item { justify-content: center; padding: 12px; }
  .studio-nav-item i { width: auto; }
}
@media (max-width: 768px) {
  .studio-sidebar { display: none; }
  .studio-main { margin-left: 0; padding: 16px; }
}
</style>
</head>
<body class="has-navbar">
<?php 
$base = SITE_URL;
include __DIR__ . '/includes/navbar.php'; 
?>

<div class="studio-container">
  <!-- Sidebar -->
  <div class="studio-sidebar collapsed" id="studioSidebar">
    
    <!-- Main Navigation -->
    <div class="studio-nav-section">
      <div class="studio-nav-section-title">Main</div>
      <a href="<?php echo $base; ?>/index.php" class="studio-nav-item">
        <i class="fa fa-home"></i>
        <span>Home</span>
      </a>
      <a href="<?php echo $base; ?>/videos/explore.php" class="studio-nav-item">
        <i class="fa fa-compass"></i>
        <span>Explore</span>
      </a>
      <a href="<?php echo $base; ?>/trending_talents.php" class="studio-nav-item">
        <i class="fa fa-fire"></i>
        <span>Trending</span>
      </a>
    </div>

    <div class="studio-nav-divider"></div>

    <!-- Content -->
    <div class="studio-nav-section">
      <div class="studio-nav-section-title">Content</div>
      <a href="<?php echo $base; ?>/upload/upload_video.php" class="studio-nav-item">
        <i class="fa fa-cloud-upload-alt"></i>
        <span>Upload</span>
      </a>
      <a href="<?php echo $base; ?>/competitions/competitions.php" class="studio-nav-item">
        <i class="fa fa-trophy"></i>
        <span>Competitions</span>
      </a>
    </div>

    <div class="studio-nav-divider"></div>

    <!-- Account -->
    <div class="studio-nav-section">
      <div class="studio-nav-section-title">Account</div>
      <a href="<?php echo $base; ?>/user/profile.php" class="studio-nav-item">
        <i class="fa fa-user"></i>
        <span>Profile</span>
      </a>
      <a href="<?php echo $base; ?>/user/dashboard.php" class="studio-nav-item">
        <i class="fa fa-tachometer-alt"></i>
        <span>Dashboard</span>
      </a>
      <a href="<?php echo $base; ?>/user/settings.php" class="studio-nav-item">
        <i class="fa fa-cog"></i>
        <span>Settings</span>
      </a>
    </div>

    <div class="studio-nav-divider"></div>

    <!-- Social -->
    <div class="studio-nav-section">
      <div class="studio-nav-section-title">Social</div>
      <a href="<?php echo $base; ?>/user/notifications.php" class="studio-nav-item">
        <i class="fa fa-bell"></i>
        <span>Notifications</span>
      </a>
      <a href="<?php echo $base; ?>/chat/messages.php" class="studio-nav-item">
        <i class="fa fa-comment-dots"></i>
        <span>Messages</span>
      </a>
    </div>

  </div>

  <!-- Main Content -->
  <div class="studio-main expanded">

<div class="page-wrap" style="padding-top: 0px;">
  <div class="page-content">
    <div class="container py-5">
      <div class="section-header mb-4">
        <h1 class="section-title">Help Center</h1>
        <p style="color: rgba(255,255,255,0.7);">Find answers to common questions and get support</p>
      </div>

      <div class="help-section">
        <h2 style="color: #fff; margin-bottom: 24px;">Getting Started</h2>
        
        <div class="help-card">
          <div class="help-icon"><i class="fa fa-user-plus"></i></div>
          <h3>How do I create an account?</h3>
          <p>Click the "Sign up" button in the top right corner. You can sign up with your email or use social login options like Google or Facebook.</p>
        </div>

        <div class="help-card">
          <div class="help-icon"><i class="fa fa-video"></i></div>
          <h3>How do I upload a video?</h3>
          <p>After logging in, click the "Upload" button in the navigation menu. You can upload videos in MP4 format with a maximum file size of 500MB.</p>
        </div>

        <div class="help-card">
          <div class="help-icon"><i class="fa fa-search"></i></div>
          <h3>How do I discover content?</h3>
          <p>Use the Explore page to browse videos by category, check out Trending for popular content, or use the search bar to find specific creators or videos.</p>
        </div>
      </div>

      <div class="help-section">
        <h2 style="color: #fff; margin-bottom: 24px;">Account & Settings</h2>
        
        <div class="help-card">
          <div class="help-icon"><i class="fa fa-user-cog"></i></div>
          <h3>How do I edit my profile?</h3>
          <p>Go to your Profile page and click on the settings icon. You can update your profile picture, bio, and other personal information.</p>
        </div>

        <div class="help-card">
          <div class="help-icon"><i class="fa fa-lock"></i></div>
          <h3>How do I change my password?</h3>
          <p>Visit the Settings page from your profile menu. You'll find the option to change your password in the security section.</p>
        </div>

        <div class="help-card">
          <div class="help-icon"><i class="fa fa-bell"></i></div>
          <h3>How do I manage notifications?</h3>
          <p>In your Settings, you can customize which notifications you receive for likes, comments, follows, and other activities.</p>
        </div>
      </div>

      <div class="help-section">
        <h2 style="color: #fff; margin-bottom: 24px;">Competitions</h2>
        
        <div class="help-card">
          <div class="help-icon"><i class="fa fa-trophy"></i></div>
          <h3>How do I join a competition?</h3>
          <p>Visit the Competitions page to see active contests. Click on a competition to view details and follow the instructions to submit your entry.</p>
        </div>

        <div class="help-card">
          <div class="help-icon"><i class="fa fa-gift"></i></div>
          <h3>What are the prizes?</h3>
          <p>Each competition has different prizes. Check the competition details for information about rewards, recognition, and other benefits.</p>
        </div>
      </div>

      <div class="help-section">
        <h2 style="color: #fff; margin-bottom: 24px;">Contact Support</h2>
        
        <div class="help-card">
          <div class="help-icon"><i class="fa fa-envelope"></i></div>
          <h3>Need more help?</h3>
          <p>If you can't find the answer you're looking for, please contact our support team at <a href="mailto:agaswiti@gmail.com" style="color: #ff0050;">agaswiti@gmail.com</a></p>
        </div>
      </div>

    </div>
  </div>
</div>
</div><!-- /page-content -->
</div><!-- /page-wrap -->
</div><!-- /studio-main -->
</div><!-- /studio-container -->

<?php include __DIR__ . '/includes/footer.php'; ?>
<script>window.isLoggedIn = <?php echo isLoggedIn() ? 'true' : 'false'; ?>;</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
<script>
// Override navbar menu toggle for sidebar collapse
document.addEventListener('DOMContentLoaded', function() {
  const menuToggle = document.getElementById('menuToggle');
  const sidebar = document.getElementById('studioSidebar');
  const main = document.querySelector('.studio-main');

  if (menuToggle && sidebar) {
    // Remove existing click handler
    const newMenuToggle = menuToggle.cloneNode(true);
    menuToggle.parentNode.replaceChild(newMenuToggle, menuToggle);

    newMenuToggle.addEventListener('click', function() {
      sidebar.classList.toggle('collapsed');
      main.classList.toggle('expanded');
    });
  }
});
</script>
</body>
</html>
