<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$trendingTalentsStmt = $pdo->query('
    SELECT u.user_id, u.username, u.profile_image, u.full_name,
           COUNT(v.video_id) AS video_count,
           COALESCE(SUM(v.views), 0) AS total_views
    FROM users u
    LEFT JOIN videos v ON u.user_id = v.user_id AND v.moderation_status = "approved"
    GROUP BY u.user_id
    ORDER BY total_views DESC, video_count DESC
    LIMIT 24
');
$trendingTalents = $trendingTalentsStmt->fetchAll();

$pageTitle = 'Trending Talents';
?>
<!DOCTYPE html>
<html lang="<?php echo isset($_SESSION['language']) ? $_SESSION['language'] : 'en'; ?>" data-theme="dark">
<script>document.documentElement.setAttribute('data-theme','dark');</script>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo sanitize($pageTitle); ?> - impano yawe</title>
<meta name="description" content="Discover trending Rwandan talents on impano yawe.">
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@700;900&display=swap" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
<link href="assets/css/modern-ui.css" rel="stylesheet">
<style>
.talents-section {
    background: var(--bg2);
    border-top: 1px solid var(--border);
    border-bottom: 1px solid var(--border);
    padding: 40px 0;
}

.talent-card-horizontal {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px;
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: var(--radius-md);
    transition: all 0.3s ease;
    cursor: pointer;
}

.talent-card-horizontal:hover {
    border-color: var(--gold-border);
    background: var(--card-hover);
    transform: translateX(4px);
}

.talent-rank-badge {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, var(--gold), #A68A32);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 1.5rem;
    font-weight: 900;
    flex-shrink: 0;
    box-shadow: 0 4px 16px rgba(201, 168, 76, 0.3);
}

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
  .studio-main { margin-left: 0; }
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
    <a href="<?php echo $base; ?>/trending_talents.php" class="studio-nav-item active">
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

<div class="page-wrap" style="padding-top: 0px;">
  <div class="page-content">
    <div class="container-fluid">
      <div class="section-header mb-4">
        <h2 class="section-title">
          <i class="fa fa-trophy me-3" style="color: var(--gold)"></i> Trending Talents
        </h2>
      </div>
      
      <?php if (!empty($trendingTalents)): ?>
        <div class="row g-3">
          <?php foreach ($trendingTalents as $i => $talent): ?>
            <div class="col-md-6 col-lg-3">
              <a href="user/profile.php?username=<?php echo sanitize($talent['username']); ?>" class="talent-card-horizontal text-decoration-none">
                <div class="talent-rank-badge"><?php echo $i + 1; ?></div>
                <img src="<?php echo UPLOAD_USERS . sanitize($talent['profile_image'] ? $talent['profile_image'] : 'default.png'); ?>" 
                     alt="" class="avatar-md avatar-gold"
                     onerror="this.src='assets/images/default/avatar.png'">
                <div class="flex-grow-1">
                  <div style="font-weight: 700; font-size: 0.95rem; margin-bottom: 2px;">
                    <?php echo sanitize($talent['full_name'] ?: $talent['username']); ?>
                  </div>
                  <div style="color: var(--text-muted); font-size: 0.8rem; margin-bottom: 6px;">
                    @<?php echo sanitize($talent['username']); ?>
                  </div>
                  <div style="display: flex; gap: 12px; font-size: 0.78rem; color: var(--text-muted);">
                    <span><i class="fa fa-video me-1"></i> <?php echo formatCount((int)$talent['video_count']); ?></span>
                    <span><i class="fa fa-eye me-1"></i> <?php echo formatCount((int)$talent['total_views']); ?></span>
                  </div>
                </div>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="rts-card p-5 text-center">
          <i class="fa fa-users fa-3x mb-4 icon-dim"></i>
          <h5 class="mb-2">No talents yet</h5>
          <p class="text-muted">Be the first to showcase your talent!</p>
        </div>
      <?php endif; ?>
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
