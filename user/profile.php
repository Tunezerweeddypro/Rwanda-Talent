<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$myId = isLoggedIn() ? (int) $_SESSION['user_id'] : 0;

$tab    = isset($_GET['tab']) ? sanitize($_GET['tab']) : 'videos';

if (isset($_GET['username'])) {
    $username = sanitize($_GET['username']);
    $stmt = $pdo->prepare('SELECT user_id, full_name, username, email, phone, profile_image, cover_image, bio, gender, province, district, support_phone, website_link, facebook_link, instagram_link, youtube_link, tiktok_link, followers_count, following_count, total_likes, account_status, role, created_at FROM users WHERE username = ? LIMIT 1');
    $stmt->execute(array($username));
} else {
    $viewId = isset($_GET['id']) ? (int)$_GET['id'] : $myId;
    $stmt = $pdo->prepare('SELECT user_id, full_name, username, email, phone, profile_image, cover_image, bio, gender, province, district, support_phone, website_link, facebook_link, instagram_link, youtube_link, tiktok_link, followers_count, following_count, total_likes, account_status, role, created_at FROM users WHERE user_id = ? LIMIT 1');
    $stmt->execute(array($viewId));
}
$profile = $stmt->fetch();
if (!$profile) redirect('/videos/explore.php');

$viewId = $profile['user_id'];
$isOwn = ($myId === $viewId);

$isFollowing = false;
if (!$isOwn && isLoggedIn()) {
    $fs = $pdo->prepare('SELECT follow_id FROM followers WHERE follower_id=? AND following_id=? LIMIT 1');
    $fs->execute(array($myId, $viewId));
    $isFollowing = (bool)$fs->fetch();
}

// Videos
$visibilityClause = $isOwn ? '' : 'AND v.visibility = "public"';
$videosStmt = $pdo->prepare(
    "SELECT v.video_id, v.title, v.thumbnail, v.video_file, v.views, v.likes_count, v.duration, v.created_at, v.category_id, c.category_name FROM videos v
    LEFT JOIN categories c ON v.category_id = c.category_id
    WHERE v.user_id = ? AND v.moderation_status = 'approved' $visibilityClause
    ORDER BY v.created_at DESC"
);
$videosStmt->execute(array($viewId));
$videos = $videosStmt->fetchAll();

// Total views
$totalViews = 0;
foreach ($videos as $v) $totalViews += (int)$v['views'];

$base = defined('SITE_URL') ? parse_url(SITE_URL, PHP_URL_PATH) : '/';
?>
<!DOCTYPE html>
<html lang="<?php echo isset($_SESSION['language']) ? $_SESSION['language'] : 'en'; ?>" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo sanitize($profile['full_name']); ?> - impano yawe</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<link href="../assets/css/dashboard-layout.css" rel="stylesheet">
<link href="../assets/css/modern-ui.css" rel="stylesheet">
<style>
/* Modern Profile Page Layout */
.profile-page {
  background: var(--app-bg);
  min-height: 100vh;
}

.profile-cover {
  width: 100%;
  height: 280px;
  background: var(--app-bg);
  position: relative;
  overflow: hidden;
}

.profile-cover img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  filter: brightness(0.7);
}

.profile-cover-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(to bottom, transparent 0%, rgba(5,5,5,0.8) 100%);
}

.profile-header {
  width: 100%;
  margin: -40px auto 0;
  padding: 0 24px;
  position: relative;
  z-index: 10;
}

.profile-header-content {
  background: var(--app-bg);
  backdrop-filter: none;
  border: none;
  border-radius: 20px;
  padding: 24px;
  display: flex;
  gap: 24px;
  align-items: center;
  width: 100%;
}

.profile-avatar-large {
  width: 140px;
  height: 140px;
  border-radius: 50%;
  border: 4px solid rgba(255,0,80,0.3);
  object-fit: cover;
  flex-shrink: 0;
  background: rgba(255,255,255,0.05);
}

.profile-details {
  flex: 1;
  min-width: 0;
  text-align: left;
}

.profile-name-large {
  font-size: 28px;
  font-weight: 800;
  color: #fff;
  margin-bottom: 8px;
  display: flex;
  align-items: center;
  gap: 12px;
  justify-content: flex-start;
}

.profile-username-large {
  font-size: 15px;
  color: #9ca3af;
  margin-bottom: 12px;
  font-weight: 500;
}

.profile-badge {
  background: linear-gradient(135deg, #ff0050, #ff2670);
  color: #fff;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 700;
  text-transform: uppercase;
}

.profile-bio-large {
  color: rgba(255,255,255,0.7);
  font-size: 14px;
  line-height: 1.6;
  margin-bottom: 16px;
  max-width: 600px;
  margin-left: auto;
  margin-right: auto;
}

.profile-stats-large {
  display: flex;
  gap: 24px;
  margin-bottom: 16px;
  justify-content: center;
}

.profile-stat-large {
  text-align: center;
}

.profile-stat-value-large {
  font-size: 20px;
  font-weight: 800;
  color: #ff0050;
}

.profile-stat-label-large {
  font-size: 12px;
  color: #9ca3af;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.profile-social-large {
  display: flex;
  gap: 12px;
  margin-bottom: 20px;
  justify-content: center;
}

.profile-social-link-large {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.1);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #9ca3af;
  text-decoration: none;
  transition: all 0.3s;
}

.profile-social-link-large:hover {
  background: rgba(255,0,80,0.1);
  border-color: rgba(255,0,80,0.3);
  color: #ff0050;
  transform: translateY(-2px);
}

.profile-actions-large {
  display: flex;
  gap: 12px;
  justify-content: center;
}

.profile-btn-large {
  padding: 12px 24px;
  border-radius: 12px;
  font-weight: 700;
  font-size: 14px;
  cursor: pointer;
  transition: all 0.3s;
  border: none;
  display: flex;
  align-items: center;
  gap: 8px;
  text-decoration: none;
}

.profile-btn-primary {
  background: linear-gradient(135deg, #ff0050, #ff2670);
  color: #fff;
  box-shadow: 0 4px 20px rgba(255,0,80,0.3);
}

.profile-btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 30px rgba(255,0,80,0.4);
}

.profile-btn-secondary {
  background: rgba(255,255,255,0.05);
  border: 1px solid rgba(255,255,255,0.1);
  color: #fff;
}

.profile-btn-secondary:hover {
  background: rgba(255,255,255,0.1);
  border-color: rgba(255,255,255,0.2);
}

.profile-content {
  width: 100%;
  margin: 16px auto;
  padding: 0 24px;
}

.profile-tabs-modern {
  display: flex;
  gap: 8px;
  background: rgba(255,255,255,0.03);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 16px;
  padding: 8px;
  margin-bottom: 24px;
  overflow-x: auto;
  justify-content: center;
}

.profile-tab-modern {
  padding: 12px 24px;
  color: #9ca3af;
  text-decoration: none;
  font-weight: 600;
  font-size: 14px;
  border-radius: 10px;
  transition: all 0.3s;
  white-space: nowrap;
  display: flex;
  align-items: center;
  gap: 8px;
}

.profile-tab-modern:hover {
  color: #fff;
  background: rgba(255,255,255,0.05);
}

.profile-tab-modern.active {
  background: linear-gradient(135deg, #ff0050, #ff2670);
  color: #fff;
  box-shadow: 0 4px 15px rgba(255,0,80,0.3);
}

.profile-section-title {
  font-size: 20px;
  font-weight: 700;
  color: #fff;
  margin-bottom: 16px;
  display: flex;
  align-items: center;
  gap: 12px;
  justify-content: center;
}

.profile-section-title i {
  color: #ff0050;
}

.video-grid-modern {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 24px;
  justify-content: center;
}

.video-card-modern {
  background: rgba(255,255,255,0.03);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 16px;
  overflow: hidden;
  cursor: pointer;
  transition: all 0.3s;
  text-decoration: none;
  color: inherit;
}

.video-card-modern:hover {
  transform: translateY(-8px);
  box-shadow: 0 20px 40px rgba(0,0,0,0.3);
  border-color: rgba(255,0,80,0.3);
}

.video-thumbnail-modern {
  width: 100%;
  height: 180px;
  position: relative;
  overflow: hidden;
  background: rgba(255,255,255,0.05);
}

.video-thumbnail-modern img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  transition: transform 0.3s;
}

.video-card-modern:hover .video-thumbnail-modern img {
  transform: scale(1.05);
}

.duration-badge-modern {
  position: absolute;
  bottom: 12px;
  right: 12px;
  background: rgba(0,0,0,0.8);
  color: #fff;
  padding: 4px 10px;
  border-radius: 8px;
  font-size: 12px;
  font-weight: 600;
}

.play-overlay-modern {
  position: absolute;
  inset: 0;
  background: rgba(0,0,0,0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.3s;
}

.video-card-modern:hover .play-overlay-modern {
  opacity: 1;
}

.play-button-modern {
  width: 56px;
  height: 56px;
  background: rgba(255,0,80,0.9);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #fff;
  font-size: 20px;
}

.video-card-content-modern {
  padding: 16px;
}

.video-card-title-modern {
  font-size: 15px;
  font-weight: 700;
  color: #fff;
  margin-bottom: 8px;
  line-height: 1.4;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.video-card-meta-modern {
  font-size: 13px;
  color: #9ca3af;
}

.about-section-modern {
  background: rgba(255,255,255,0.03);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 16px;
  padding: 32px;
  width: 100%;
}

.about-item-modern {
  display: flex;
  gap: 16px;
  padding: 16px 0;
  border-bottom: 1px solid rgba(255,255,255,0.08);
}

.about-item-modern:last-child {
  border-bottom: none;
}

.about-icon-modern {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  background: rgba(255,0,80,0.1);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #ff0050;
  font-size: 16px;
  flex-shrink: 0;
}

.about-content-modern {
  flex: 1;
}

.about-label-modern {
  font-size: 12px;
  color: #9ca3af;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  margin-bottom: 4px;
}

.about-value-modern {
  font-size: 15px;
  color: #fff;
  font-weight: 500;
}

.empty-state-modern {
  text-align: center;
  padding: 80px 32px;
  background: rgba(255,255,255,0.03);
  border: 2px dashed rgba(255,255,255,0.1);
  border-radius: 20px;
  width: 100%;
}

.empty-state-modern i {
  font-size: 48px;
  color: #9ca3af;
  margin-bottom: 16px;
}

.empty-state-modern h3 {
  font-size: 20px;
  color: #fff;
  margin-bottom: 8px;
}

.empty-state-modern p {
  color: #9ca3af;
  margin-bottom: 24px;
}

@media (max-width: 768px) {
  .profile-cover {
    height: 180px;
  }
  
  .profile-header {
    margin-top: -60px;
    padding: 0 16px;
  }
  
  .profile-header-content {
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 24px;
  }
  
  .profile-avatar-large {
    width: 100px;
    height: 100px;
  }
  
  .profile-name-large {
    font-size: 22px;
    justify-content: center;
  }
  
  .profile-stats-large {
    justify-content: center;
  }
  
  .profile-social-large {
    justify-content: center;
  }
  
  .profile-actions-large {
    justify-content: center;
    flex-wrap: wrap;
  }
  
  .profile-content {
    padding: 0 16px;
  }
  
  .video-grid-modern {
    grid-template-columns: 1fr;
  }
}

/* Dashboard Sidebar Styles */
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
  margin-left: 0;
  flex: 1;
  padding: 0;
  transition: margin-left 0.3s ease;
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
<body class="profile-page">
<?php 
$base = SITE_URL;
include __DIR__ . '/../includes/navbar.php'; 
?>

<div class="studio-container">
  <!-- Main Content -->
  <div class="studio-main">

<!-- Profile Cover -->
<div class="profile-cover">
  <?php if ($profile['cover_image']): ?>
    <img src="../assets/images/covers/<?php echo sanitize($profile['cover_image']); ?>" alt="Cover">
  <?php endif; ?>
  <div class="profile-cover-overlay"></div>
</div>

<!-- Profile Header -->
<div class="profile-header">
  <div class="profile-header-content">
    <!-- Avatar -->
    <img src="../assets/images/users/<?php echo sanitize($profile['profile_image'] ? $profile['profile_image'] : 'default.png'); ?>"
         class="profile-avatar-large" alt="Profile"
         onerror="this.src='../assets/images/default/avatar.png'">

    <!-- Profile Details -->
    <div class="profile-details">
      <div class="profile-name-large">
        @<?php echo sanitize($profile['username']); ?>
      </div>
      
      <!-- Followers Only -->
      <div class="profile-stats-large">
        <div class="profile-stat-large">
          <div class="profile-stat-value-large"><?php echo formatCount((int)$profile['followers_count']); ?></div>
          <div class="profile-stat-label-large">Followers</div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Profile Content -->
<div class="profile-content">
  <!-- Tabs Navigation -->
  <div class="profile-tabs-modern">
    <?php if ($isOwn): ?>
      <a href="?id=<?php echo $viewId; ?>&tab=home" class="profile-tab-modern <?php echo $tab==='home'||$tab===''?'active':''; ?>">
        <i class="fa fa-home"></i>Home
      </a>
      <a href="?id=<?php echo $viewId; ?>&tab=videos" class="profile-tab-modern <?php echo $tab==='videos'?'active':''; ?>">
        <i class="fa fa-video"></i>Videos
      </a>
      <a href="?id=<?php echo $viewId; ?>&tab=about" class="profile-tab-modern <?php echo $tab==='about'?'active':''; ?>">
        <i class="fa fa-info-circle"></i>About
      </a>
    <?php else: ?>
      <a href="?id=<?php echo $viewId; ?>&tab=videos" class="profile-tab-modern <?php echo $tab==='videos'||$tab===''?'active':''; ?>">
        <i class="fa fa-video"></i>Videos
      </a>
      <a href="?id=<?php echo $viewId; ?>&tab=about" class="profile-tab-modern <?php echo $tab==='about'?'active':''; ?>">
        <i class="fa fa-info-circle"></i>About
      </a>
    <?php endif; ?>
  </div>

  <!-- Content Sections -->
  <?php if ($tab === 'home' || $tab === ''): ?>
    <?php
    $byCategory = array();
    foreach ($videos as $v) {
        $cat = $v['category_name'] ? $v['category_name'] : 'Recent Videos';
        $byCategory[$cat][] = $v;
    }
    if (empty($byCategory)): ?>
      <div class="empty-state-modern">
        <i class="fa fa-video"></i>
        <h3>No videos uploaded yet</h3>
        <p>Be the first to share your talent with Rwanda!</p>
        <?php if ($isOwn): ?><a href="../upload/upload_video.php" class="profile-btn-large profile-btn-primary">Upload First Video</a><?php endif; ?>
      </div>
    <?php else:
      foreach ($byCategory as $catName => $catVideos): ?>
        <div style="margin-bottom: 48px;">
          <div class="profile-section-title">
            <i class="fa fa-film"></i><?php echo sanitize($catName); ?>
          </div>
          <div class="video-grid-modern">
            <?php foreach ($catVideos as $v): ?>
              <a href="../videos/watch.php?id=<?php echo $v['video_id']; ?>" class="video-card-modern">
                <div class="video-thumbnail-modern">
                  <?php if (!empty($v['thumbnail'])): ?>
                    <img src="../<?php echo UPLOAD_THUMBNAILS . sanitize($v['thumbnail']); ?>" alt="" loading="lazy">
                  <?php else: ?>
                    <div style="display: flex; align-items: center; justify-content: center; height: 100%;">
                      <i class="fa fa-film fa-2x" style="color:rgba(255,255,255,0.2)"></i>
                    </div>
                  <?php endif; ?>
                  <?php if ($v['duration']): ?>
                    <span class="duration-badge-modern"><?php echo sanitize($v['duration']); ?></span>
                  <?php endif; ?>
                  <div class="play-overlay-modern"><div class="play-button-modern"><i class="fa fa-play"></i></div></div>
                </div>
                <div class="video-card-content-modern">
                  <div class="video-card-title-modern"><?php echo sanitize($v['title']); ?></div>
                  <div class="video-card-meta-modern">
                    <?php echo formatCount((int)$v['views']); ?> views • <?php echo timeAgo($v['created_at']); ?>
                  </div>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach;
    endif; ?>

  <!-- VIDEOS TAB -->
  <?php elseif ($tab === 'videos'): ?>
    <?php if (empty($videos)): ?>
      <div class="empty-state-modern">
        <i class="fa fa-video"></i>
        <h3>No videos yet</h3>
        <p>This profile hasn't uploaded any videos yet.</p>
      </div>
    <?php else: ?>
      <div class="profile-section-title">
        <i class="fa fa-video"></i>All Videos
      </div>
      <div class="video-grid-modern">
        <?php foreach ($videos as $v): ?>
          <a href="../videos/watch.php?id=<?php echo $v['video_id']; ?>" class="video-card-modern">
            <div class="video-thumbnail-modern">
              <?php if ($v['thumbnail']): ?>
                <img src="../<?php echo UPLOAD_THUMBNAILS . sanitize($v['thumbnail']); ?>" alt="" loading="lazy">
              <?php else: ?>
                <div style="display: flex; align-items: center; justify-content: center; height: 100%;">
                  <i class="fa fa-film fa-2x" style="color:rgba(255,255,255,0.2)"></i>
                </div>
              <?php endif; ?>
              <?php if ($v['duration']): ?><span class="duration-badge-modern"><?php echo sanitize($v['duration']); ?></span><?php endif; ?>
              <div class="play-overlay-modern"><div class="play-button-modern"><i class="fa fa-play"></i></div></div>
            </div>
            <div class="video-card-content-modern">
              <div class="video-card-title-modern"><?php echo sanitize($v['title']); ?></div>
              <div class="video-card-meta-modern">
                <?php echo formatCount((int)$v['views']); ?> views • <?php echo timeAgo($v['created_at']); ?>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  <!-- ABOUT TAB -->
  <?php elseif ($tab === 'about'): ?>
    <div class="profile-section-title">
      <i class="fa fa-info-circle"></i>About
    </div>
    <div class="about-section-modern">
      <?php if ($profile['bio']): ?>
        <div class="about-item-modern">
          <div class="about-icon-modern"><i class="fa fa-align-left"></i></div>
          <div class="about-content-modern">
            <div class="about-label-modern">Bio</div>
            <div class="about-value-modern"><?php echo sanitize($profile['bio']); ?></div>
          </div>
        </div>
      <?php endif; ?>

      <div class="about-item-modern">
        <div class="about-icon-modern"><i class="fa fa-users"></i></div>
        <div class="about-content-modern">
          <div class="about-label-modern">Followers</div>
          <div class="about-value-modern"><?php echo formatCount((int)$profile['followers_count']); ?></div>
        </div>
      </div>

      <div class="about-item-modern">
        <div class="about-icon-modern"><i class="fa fa-eye"></i></div>
        <div class="about-content-modern">
          <div class="about-label-modern">Total Views</div>
          <div class="about-value-modern"><?php echo formatCount($totalViews); ?></div>
        </div>
      </div>

      <div class="about-item-modern">
        <div class="about-icon-modern"><i class="fa fa-calendar"></i></div>
        <div class="about-content-modern">
          <div class="about-label-modern">Joined</div>
          <div class="about-value-modern"><?php echo date('F Y', strtotime($profile['created_at'])); ?></div>
        </div>
      </div>

      <?php if ($profile['province']): ?>
        <div class="about-item-modern">
          <div class="about-icon-modern"><i class="fa fa-map-marker-alt"></i></div>
          <div class="about-content-modern">
            <div class="about-label-modern">Location</div>
            <div class="about-value-modern"><?php echo sanitize($profile['province']); ?>, Rwanda</div>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($profile['website_link']): ?>
        <div class="about-item-modern">
          <div class="about-icon-modern"><i class="fa fa-link"></i></div>
          <div class="about-content-modern">
            <div class="about-label-modern">Website</div>
            <div class="about-value-modern"><a href="<?php echo sanitize($profile['website_link']); ?>" target="_blank" style="color:#ff0050; text-decoration: none;"><?php echo sanitize($profile['website_link']); ?></a></div>
          </div>
        </div>
      <?php endif; ?>

      <!-- Social links -->
      <?php
      $socials = array(
        'facebook_link'  => array('fab fa-facebook-f',  '#1877f2', 'Facebook'),
        'instagram_link' => array('fab fa-instagram',   '#e1306c', 'Instagram'),
        'youtube_link'   => array('fab fa-youtube',     '#ff0000', 'YouTube'),
        'tiktok_link'    => array('fab fa-tiktok',      '#25f4ee', 'TikTok'),
      );
      foreach ($socials as $field => $info):
        if (!empty($profile[$field])):
      ?>
        <div class="about-item-modern">
          <div class="about-icon-modern"><i class="<?php echo $info[0]; ?>"></i></div>
          <div class="about-content-modern">
            <div class="about-label-modern"><?php echo $info[2]; ?></div>
            <div class="about-value-modern"><a href="<?php echo sanitize($profile[$field]); ?>" target="_blank" style="color:#ff0050; text-decoration: none;">View Profile</a></div>
          </div>
        </div>
      <?php endif; endforeach; ?>
    </div>
  <?php endif; ?>
</div>
</div><!-- /studio-main -->
</div><!-- /studio-container -->

<?php include __DIR__ . '/../includes/footer.php'; ?>

<!-- LOGIN MODAL -->
<div id="loginModal" class="modal-overlay">
    <?php include __DIR__ . '/../includes/components/signin_pill.php'; ?>
</div>

<script>window.isLoggedIn = <?php echo isLoggedIn() ? 'true' : 'false'; ?>;</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
</body>
</html>
