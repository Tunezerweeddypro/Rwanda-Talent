<?php
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/cache.php';
require_once __DIR__ . '/includes/functions.php';

// ============================================================
// 1. STATISTICS – cached 1 hour, stale-while-revalidate
// ============================================================
$stats = RTSCache::warm('stats', 'homepage', function() use ($pdo) {
    return [
        'totalUsers'  => (int) $pdo->query('SELECT COUNT(*) FROM users WHERE account_status = "active"')->fetchColumn(),
        'totalVideos' => (int) $pdo->query('SELECT COUNT(*) FROM videos WHERE moderation_status = "approved" AND visibility = "public"')->fetchColumn(),
        'totalViews'  => (int) $pdo->query('SELECT COALESCE(SUM(views), 0) FROM videos WHERE visibility = "public"')->fetchColumn(),
    ];
}, 3600);

$totalUsers  = $stats['totalUsers']  ?? 0;
$totalVideos = $stats['totalVideos'] ?? 0;
$totalViews  = $stats['totalViews']  ?? 0;

// ============================================================
// 2. TRENDING VIDEOS – cached 15 min, uses optimized index
// ============================================================
// Single optimized query: uses idx_trending_covering for index-only scan
$trending = RTSCache::warm('trending', 'week24', function() use ($pdo) {
    $stmt = $pdo->query(
        "SELECT v.video_id, v.title, v.thumbnail, v.video_file, v.views,
                v.likes_count, v.duration, v.created_at,
                u.username, u.profile_image,
                c.category_name
         FROM videos v
         JOIN users u ON v.user_id = u.user_id
         LEFT JOIN categories c ON v.category_id = c.category_id
         WHERE v.moderation_status = 'approved' AND v.visibility = 'public'
         ORDER BY v.views DESC, v.created_at DESC
         LIMIT 24"
    );
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}, 900);

// ============================================================
// 3. AJAX INFINITE SCROLL – lightweight endpoint
// ============================================================
if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    header('Content-Type: text/html; charset=utf-8');
    $page   = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = 12;
    $offset  = ($page - 1) * $perPage;

    // Cache each page of results for 5 minutes
    $cacheKey = 'feed_p' . $page;
    $rows = RTSCache::warm('feed', $cacheKey, function() use ($pdo, $perPage, $offset) {
        $stmt = $pdo->prepare(
            "SELECT v.video_id, v.title, v.thumbnail, v.video_file, v.views,
                    v.likes_count, v.duration, v.created_at,
                    u.username, u.profile_image,
                    c.category_name
             FROM videos v
             JOIN users u ON v.user_id = u.user_id
             LEFT JOIN categories c ON v.category_id = c.category_id
             WHERE v.moderation_status = 'approved' AND v.visibility = 'public'
             ORDER BY v.views DESC, v.created_at DESC
             LIMIT ? OFFSET ?"
        );
        $stmt->execute([$perPage, $offset]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }, 300);

    if (empty($rows)) {
        exit();
    }

    foreach ($rows as $v):
    ?>
    <div class="video-card" onclick="window.location.href='videos/watch.php?id=<?php echo $v['video_id']; ?>'">
        <div class="video-thumb" data-video-id="<?php echo $v['video_id']; ?>">
            <?php if (!empty($v['thumbnail'])): ?>
                <img src="<?php echo UPLOAD_THUMBNAILS . sanitize($v['thumbnail']); ?>" alt="" loading="lazy" decoding="async">
            <?php else: ?>
                <div class="d-flex align-items-center justify-content-center h-100">
                    <i class="fa fa-film fa-2x icon-dim"></i>
                </div>
            <?php endif; ?>
            <?php if ($v['duration']): ?>
                <span class="video-duration"><?php echo sanitize($v['duration']); ?></span>
            <?php endif; ?>
            <?php if ($v['category_name']): ?>
                <span class="video-badge"><?php echo sanitize($v['category_name']); ?></span>
            <?php endif; ?>
            <div class="play-overlay"><div class="play-btn"><i class="fa fa-play"></i></div></div>
        </div>
        <div class="video-info">
            <div class="video-title"><?php echo sanitize($v['title']); ?></div>
            <div class="video-meta">
                <a href="user/profile.php?username=<?php echo sanitize($v['username']); ?>">@<?php echo sanitize($v['username']); ?></a>
            </div>
            <div class="video-meta">
                <span><i class="fa fa-eye me-1"></i> <?php echo formatCount((int)$v['views']); ?></span>
                <span><i class="fa fa-heart me-1"></i> <?php echo formatCount((int)$v['likes_count']); ?></span>
            </div>
        </div>
    </div>
    <?php
    endforeach;
    exit();
}
$featuredVideos = array_slice($trending, 0, 4);
?>
<!DOCTYPE html>
<html lang="<?php echo isset($_SESSION['language']) ? $_SESSION['language'] : 'en'; ?>" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="X-UA-Compatible" content="ie=edge">
<title><?php echo sanitize(SITE_NAME); ?> - Discover Amazing Talent</title>
<meta name="description" content="Discover and support amazing local talent on impano yawe. Watch videos, follow creators, and join a vibrant community.">
<meta name="keywords" content="talent, videos, streaming, Rwanda, community">
<meta property="og:title" content="impano yawe - Discover Amazing Talent">
<meta property="og:description" content="Discover and support amazing local talent on impano yawe">
<link rel="preconnect" href="https://cdnjs.cloudflare.com">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Playfair+Display:wght@700;900&display=swap" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
<link href="assets/css/accessibility.css" rel="stylesheet">
<link href="assets/css/error-handling.css" rel="stylesheet">
<link href="assets/css/index.css" rel="stylesheet">
<link href="assets/css/modern-ui.css" rel="stylesheet">
<style>
/* Loading Screen */
.loading-screen{position:fixed;top:0;left:0;width:100%;height:100%;background:#0a0a0a;display:flex;flex-direction:column;align-items:center;justify-content:center;z-index:9999;transition:opacity .4s ease,visibility .4s ease}
.loading-screen.hidden{opacity:0;visibility:hidden;pointer-events:none}
.loading-logo{font-size:3rem;font-weight:900;color:var(--gold);margin-bottom:30px;letter-spacing:2px}
.loading-circle{width:60px;height:60px;border:4px solid rgba(201,168,76,.2);border-top:4px solid var(--gold);border-radius:50%;animation:spin .8s linear infinite}
@keyframes spin{0%{transform:rotate(0deg)}100%{transform:rotate(360deg)}}
.loading-text{color:var(--text-muted);font-size:.9rem;margin-top:20px;font-family:'Inter',sans-serif}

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

/* Trending Section - YouTube Style */
.trending-section {
    padding: 0;
    background: #0f0f0f;
}

.category-bar {
    margin-top: 0;
}

/* YouTube-style Video Grid */
.video-grid-modern {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 40px 16px;
    padding: 0;
}

.video-card-modern {
    cursor: pointer;
    transition: none;
    background: transparent;
    border: none;
    border-radius: 12px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

.video-card-modern:hover {
    transform: none;
    box-shadow: none;
}

.video-thumbnail {
    position: relative;
    aspect-ratio: 16/9;
    overflow: hidden;
    background: #1a1a1a;
    border-radius: 12px;
    margin-bottom: 12px;
}

.video-thumbnail img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: none;
    border-radius: 12px;
}

.video-card-modern:hover .video-thumbnail img {
    transform: none;
    border-radius: 12px;
}

.thumbnail-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: rgba(255, 255, 255, 0.3);
    font-size: 3rem;
}

.duration-badge {
    position: absolute;
    bottom: 8px;
    right: 8px;
    background: rgba(0, 0, 0, 0.8);
    color: white;
    padding: 3px 6px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 500;
    backdrop-filter: blur(10px);
}

.play-overlay {
    display: none;
}

.video-card-content {
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.video-card-title {
    font-size: 16px;
    font-weight: 600;
    color: #f1f1f1;
    margin: 0;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.video-card-meta {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.creator-info {
    display: flex;
    align-items: center;
    gap: 8px;
}

.creator-avatar {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
}

.creator-name {
    color: #aaa;
    font-size: 14px;
    font-weight: 500;
    line-height: 1.2;
}

.video-time {
    color: #aaa;
    font-size: 12px;
    font-weight: 400;
}

.video-stats {
    display: flex;
    gap: 16px;
}

.stat {
    display: flex;
    align-items: center;
    gap: 6px;
    color: #aaa;
    font-size: 14px;
    font-weight: 400;
}

.stat i {
    display: none;
}

/* Empty State */
.empty-state {
    text-align: center;
    padding: 80px 20px;
    background: rgba(255, 255, 255, 0.02);
    border-radius: 20px;
    border: 1px dashed rgba(255, 255, 255, 0.1);
}

.empty-icon {
    width: 80px;
    height: 80px;
    background: rgba(255, 0, 80, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 24px;
    color: #ff0050;
    font-size: 2rem;
}

.empty-state h3 {
    color: white;
    font-size: 1.5rem;
    margin-bottom: 12px;
}

.empty-state p {
    color: rgba(255, 255, 255, 0.6);
    margin-bottom: 24px;
}

/* Responsive */
@media (max-width: 768px) {
    .video-grid-modern {
        grid-template-columns: 1fr;
        padding: 0 16px;
        gap: 24px 12px;
    }
    
    .video-card-content {
        padding: 12px 0 0 0;
    }
    
    .video-card-title {
        font-size: 14px;
    }
    
    .video-thumbnail {
        border-radius: 8px;
    }
    
    .creator-avatar {
        width: 32px;
        height: 32px;
    }
    
    .creator-name {
        font-size: 13px;
    }
    
    .video-time {
        font-size: 11px;
    }
    
    .stat {
        font-size: 13px;
    }
}

@media (max-width: 480px) {
    .video-grid-modern {
        grid-template-columns: 1fr;
        padding: 0 12px;
        gap: 20px 8px;
    }
    
    .video-card-title {
        font-size: 13px;
    }
    
    .creator-avatar {
        width: 28px;
        height: 28px;
    }
    
    .creator-name {
        font-size: 12px;
    }
    
    .video-time {
        font-size: 10px;
    }
    
    .stat {
        font-size: 12px;
    }
    
    .duration-badge {
        font-size: 10px;
        padding: 2px 4px;
    }
}
</style>
</head>
<body>

<!-- Loading Screen -->
<div class="loading-screen" id="loadingScreen">
    <div class="loading-logo">impano yawe</div>
    <div class="loading-circle"></div>
    <div class="loading-text">Loading...</div>
</div>

<?php 
$base = SITE_URL;
include __DIR__ . '/includes/navbar.php'; 
?>

<div class="studio-container">
  <!-- Sidebar -->
  <div class="studio-sidebar collapsed" id="studioSidebar">
    <a href="<?php echo $base; ?>/index.php" class="studio-nav-item active">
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

<div class="main-content">
<!-- TRENDING VIDEOS -->
<section class="trending-section">
    <div class="container-fluid">
        <?php if (empty($trending)): ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fa fa-video"></i>
                </div>
                <h3>No videos yet</h3>
                <p>Be the first to share your talent with Rwanda!</p>
                <a href="auth/register.php" class="btn btn-primary">
                    <i class="fa fa-rocket me-2"></i>Get Started
                </a>
            </div>
        <?php else: ?>
            <div class="video-grid-modern" id="homeGrid">
                <?php foreach ($trending as $v): ?>
                    <div class="video-card-modern" onclick="window.location.href='videos/watch.php?id=<?php echo $v['video_id']; ?>'">
                        <div class="video-thumbnail" data-video-id="<?php echo $v['video_id']; ?>">
                            <?php if ($v['thumbnail']): ?>
                                <img src="<?php echo UPLOAD_THUMBNAILS . sanitize($v['thumbnail']); ?>" alt="" loading="lazy" decoding="async">
                            <?php else: ?>
                                <div class="thumbnail-placeholder">
                                    <i class="fa fa-film"></i>
                                </div>
                            <?php endif; ?>
                            <?php if ($v['duration']): ?>
                                <span class="duration-badge"><?php echo sanitize($v['duration']); ?></span>
                            <?php endif; ?>
                            <div class="play-overlay">
                                <div class="play-button">
                                    <i class="fa fa-play"></i>
                                </div>
                            </div>
                        </div>
                        <div class="video-card-content">
                            <h3 class="video-card-title"><?php echo sanitize($v['title']); ?></h3>
                            <div class="video-card-meta">
                                <div class="creator-info">
                                    <span class="creator-name"><?php echo sanitize($v['username']); ?></span>
                                </div>
                                <div class="video-stats">
                                    <span class="stat">
                                        <?php echo formatCount((int)$v['views']); ?> views • <?php echo timeAgo($v['created_at']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <!-- Infinite scroll sentinel -->
            <div id="scroll-sentinel" style="height:1px;"></div>
        <?php endif; ?>
    </div>
</section>

<!-- LOGIN MODAL -->
<div id="loginModal" class="modal-overlay">
    <?php
        $id = 'modalSignInBtn';
        include __DIR__ . '/includes/components/signin_pill.php';
    ?>
</div>
</div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script>
window.isLoggedIn = <?php echo isLoggedIn() ? 'true' : 'false'; ?>;
window.RTS_BASE_URL = <?php echo json_encode(rtrim(SITE_URL, '/')); ?>;
window.RTS_CSRF_TOKEN = <?php echo json_encode($_SESSION['csrf_token'] ?? ''); ?>;
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js" defer></script>
<script src="assets/js/app.js" defer></script>
<script src="assets/js/error-handler.js" defer></script>
<script src="assets/js/validators.js" defer></script>
<script src="assets/js/ajax-manager.js" defer></script>
<script>
// Loading screen dismiss
document.addEventListener('DOMContentLoaded', function() {
    var ls = document.getElementById('loadingScreen');
    if (ls) { ls.classList.add('hidden'); }
});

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
