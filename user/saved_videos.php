<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$userId = (int) $_SESSION['user_id'];
$GLOBALS['_hide_catbar'] = true;
$stmt = $pdo->prepare('
    SELECT v.video_id, v.title, v.thumbnail, v.video_file, v.views, v.likes_count, v.duration, v.created_at, v.user_id, v.category_id, u.username, u.profile_image, c.category_name
    FROM saved_videos sv
    JOIN videos v ON sv.video_id = v.video_id
    JOIN users u ON v.user_id = u.user_id
    LEFT JOIN categories c ON v.category_id = c.category_id
    WHERE sv.user_id = ?
    ORDER BY sv.created_at DESC
');
$stmt->execute(array($userId));
$videos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Saved Videos - impano yawe</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<link href="../assets/css/modern-ui.css" rel="stylesheet">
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
.page-wrap{display:flex;min-height:100vh;flex-direction:column;}.page-content{margin-left:0;flex:1;padding:16px 24px;padding-bottom:170px;overflow-y:auto;margin-top:0;max-width:1400px;margin-left:auto;margin-right:auto;width:100%;}.sb-brand{display:none!important;}.rts-navbar{margin-left:0;}@media(max-width:991px){.page-content{margin-left:0;margin-top:0;}.rts-navbar{margin-left:0;}}
</style>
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
    <a href="<?php echo $base; ?>/user/saved_videos.php" class="studio-nav-item active">
      <i class="fa fa-bookmark"></i>
      <span>Saved Videos</span>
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
    <h2 style="margin-bottom:4px;">Saved Videos<span style="color:var(--gold)">.</span></h2>
    <p style="color:var(--text-muted);margin-bottom:24px;"><?php echo count($videos); ?> saved videos</p>

    <?php if (empty($videos)): ?>
      <div class="rts-card p-5 text-center">
        <i class="fa fa-bookmark fa-3x mb-3" style="color:var(--text-dim)"></i>
        <h5>No saved videos</h5>
        <p style="color:var(--text-muted)">Videos you save will appear here.</p>
        <a href="../videos/explore.php" class="btn-gold mt-2">Explore Videos</a>
      </div>
    <?php else: ?>
      <div class="video-grid">
        <?php foreach ($videos as $v): ?>
          <div class="video-card">
            <div class="video-thumb" data-video-id="<?php echo $v['video_id']; ?>">
              <?php if (!empty($v['thumbnail'])): ?>
                <img src="../<?php echo UPLOAD_THUMBNAILS . sanitize($v['thumbnail']); ?>" alt="" loading="lazy">
              <?php endif; ?>
              <?php if (!empty($v['video_file'])): ?>
                <video muted loop preload="none">
                  <source src="../<?php echo UPLOAD_VIDEOS . sanitize($v['video_file']); ?>" type="video/mp4">
                </video>
              <?php endif; ?>
              <?php if ($v['category_name']): ?><span class="video-badge"><?php echo sanitize($v['category_name']); ?></span><?php endif; ?>
              <a href="../videos/watch.php?id=<?php echo $v['video_id']; ?>" class="play-overlay">
                <div class="play-btn"><i class="fa fa-play"></i></div>
              </a>
            </div>
            <div class="video-info">
              <div class="video-title"><?php echo sanitize($v['title']); ?></div>
              <div class="video-meta">
                <a href="profile.php?username=<?php echo sanitize($v['username']); ?>" style="color:var(--text-muted)">@<?php echo sanitize($v['username']); ?></a>
              </div>
              <div class="video-meta">
                <span><i class="fa fa-eye me-1"></i><?php echo formatCount((int)$v['views']); ?></span>
                <span><i class="fa fa-heart me-1"></i><?php echo formatCount((int)$v['likes_count']); ?></span>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<script>
// YouTube-style skeleton loading for video cards
document.addEventListener('DOMContentLoaded', function() {
    var videoCards = document.querySelectorAll('.video-card');
    
    videoCards.forEach(function(card) {
        var img = card.querySelector('img');
        if (img) {
            card.classList.add('skeleton');
            img.addEventListener('load', function() {
                card.classList.remove('skeleton');
            });
            img.addEventListener('error', function() {
                card.classList.remove('skeleton');
            });
            setTimeout(function() {
                card.classList.remove('skeleton');
            }, 3000);
        }
    });

    // Autoplay on hover functionality
    var videoThumbs = document.querySelectorAll('.video-thumb');
    
    videoThumbs.forEach(function(thumb) {
        var video = thumb.querySelector('video');
        var img = thumb.querySelector('img');
        
        if (video && img) {
            thumb.addEventListener('mouseenter', function() {
                video.classList.add('active');
                img.classList.add('hidden');
                video.currentTime = 0;
                video.play().catch(function(e) {
                    console.log('Autoplay prevented:', e);
                });
            });
            
            thumb.addEventListener('mouseleave', function() {
                video.classList.remove('active');
                img.classList.remove('hidden');
                video.pause();
                video.currentTime = 0;
            });
        }
    });
});
</script>
</div><!-- /page-content -->
</div><!-- /page-wrap -->
</div><!-- /studio-main -->
</div><!-- /studio-container -->

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
