<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Contact';
?>
<!DOCTYPE html>
<html lang="<?php echo isset($_SESSION['language']) ? $_SESSION['language'] : 'en'; ?>" data-theme="dark">
<script>document.documentElement.setAttribute('data-theme','dark');</script>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo sanitize($pageTitle); ?> - <?php echo sanitize(SITE_NAME); ?></title>
<meta name="description" content="Get in touch with the impano yawe team for support, questions, or collaboration.">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="assets/css/premium-forms.css" rel="stylesheet">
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

@media (max-width: 1200px) {
  .studio-sidebar { width: 72px; }
  .studio-main { margin-left: 72px; }
  .studio-nav-item span { display: none; }
  .studio-nav-item { justify-content: center; padding: 12px; }
  .studio-nav-item i { width: auto; }
}
@media (max-width: 768px) {
  .studio-sidebar { display: none; }
  .studio-main { margin-left: 0; }
}
.premium-form-container {
  background: radial-gradient(circle at top left, rgba(201, 168, 76, 0.1), transparent 40%),
              radial-gradient(circle at top right, rgba(120, 0, 255, 0.1), transparent 40%),
              #0A0A0A;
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

<div class="premium-form-container">
  <div class="container" style="max-width: 700px;">
    <div class="premium-form-header">
      <h2 class="premium-form-title">Contact Us</h2>
      <p class="premium-form-subtitle">Get in touch with the impano yawe team for support, questions, or collaboration.</p>
    </div>

    <div class="premium-form-card" style="margin-bottom: 24px;">
      <p style="color: rgba(255,255,255,0.7);">If you need help, have a question about the platform, or want to collaborate, we are here to help.</p>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px; margin-bottom: 32px;">
      <div class="premium-form-card">
        <h3 style="margin-bottom: 16px; color: #fff;"><i class="fa fa-envelope me-2" style="color:#C9A84C"></i>Support</h3>
        <p style="color: rgba(255,255,255,0.7); margin-bottom: 8px;">Email us at <a href="mailto:agaswiti@gmail.com" style="color: #C9A84C;">agaswiti@gmail.com</a></p>
        <p style="color: rgba(255,255,255,0.7);">We aim to respond as quickly as possible during business hours.</p>
      </div>
      <div class="premium-form-card">
        <h3 style="margin-bottom: 16px; color: #fff;"><i class="fa fa-map-marker-alt me-2" style="color:#C9A84C"></i>Connect</h3>
        <p style="color: rgba(255,255,255,0.7); margin-bottom: 8px;">Follow impano yawe on social media for updates, new features, and community news.</p>
        <p style="color: rgba(255,255,255,0.7);">Location: Kigali, Rwanda</p>
      </div>
    </div>

    <div class="premium-form-card">
      <h3 style="margin-bottom: 24px; color: #fff;">Send us a message</h3>
      <form method="POST" data-validate>
        <div class="premium-form-group">
          <label for="name" class="premium-form-label required">Name</label>
          <div class="premium-input-wrapper">
            <i class="premium-input-icon fa fa-user"></i>
            <input type="text" id="name" name="name" class="premium-form-input" placeholder="Your name" required data-validate="required">
          </div>
        </div>

        <div class="premium-form-group">
          <label for="email" class="premium-form-label required">Email</label>
          <div class="premium-input-wrapper">
            <i class="premium-input-icon fa fa-envelope"></i>
            <input type="email" id="email" name="email" class="premium-form-input" placeholder="your@email.com" required data-validate="required|email">
          </div>
        </div>

        <div class="premium-form-group">
          <label for="subject" class="premium-form-label required">Subject</label>
          <div class="premium-input-wrapper">
            <i class="premium-input-icon fa fa-heading"></i>
            <input type="text" id="subject" name="subject" class="premium-form-input" placeholder="How can we help?" required data-validate="required">
          </div>
        </div>

        <div class="premium-form-group">
          <label for="message" class="premium-form-label required">Message</label>
          <textarea id="message" name="message" class="premium-form-textarea" placeholder="Tell us more about your inquiry..." rows="5" required data-validate="required"></textarea>
        </div>

        <button type="submit" class="premium-btn premium-btn-primary premium-btn-full">
          <i class="fa fa-paper-plane"></i>
          Send Message
        </button>
      </form>
    </div>
  </div>
</div>
</div><!-- /premium-form-container -->
</div><!-- /studio-main -->
</div><!-- /studio-container -->

<script src="assets/js/premium-forms.js"></script>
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
<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
