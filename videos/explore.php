<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/search.php';

// ── Parse search parameters ────────────────────────────────
$search   = isset($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$tab      = isset($_GET['tab']) ? $_GET['tab'] : 'videos';
$sort     = isset($_GET['sort']) ? $_GET['sort'] : 'relevance';
$page     = max(1, (int)($_GET['page'] ?? 1));
$duration = isset($_GET['duration']) ? $_GET['duration'] : '';
$upload   = isset($_GET['upload_date']) ? $_GET['upload_date'] : '';

// Validate tab
$validTabs = array('videos', 'channels', 'trending');
if (!in_array($tab, $validTabs)) $tab = 'videos';

// ── Run search ─────────────────────────────────────────────
$rtsSearch = new RTSSearch($pdo);
$results   = $rtsSearch->search($search, array(
    'tab'      => $tab,
    'sort'     => $sort,
    'page'     => $page,
    'limit'    => 20,
    'category' => $category,
));

$videos      = $results['videos'];
$channels    = $results['channels'];
$totalVideos = $results['total_videos'];
$pages       = $results['pages'];
$isFallback  = $results['is_fallback'];
$suggestions = $results['suggestions'];

// ── AJAX endpoint for infinite scroll ───────────────────────
if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    header('Content-Type: text/html; charset=utf-8');
    if (!empty($videos)) {
        foreach ($videos as $v) {
            renderVideoCard($v, $search);
        }
    }
    exit();
}

// ── Helper: render a video card ─────────────────────────────
function renderVideoCard($v, $search = '') {
    $base = defined('SITE_URL') ? rtrim(SITE_URL, '/') : '';
    $thumbUrl = $base . '/assets/images/thumbnails/' . sanitize($v['thumbnail'] ?? '');
    $videoUrl = $base . '/assets/videos/uploads/' . sanitize($v['video_file'] ?? '');
    $watchUrl = $base . '/videos/watch.php?id=' . $v['video_id'] . ($search ? '&source=search&q=' . urlencode($search) : '');
    $profileUrl = $base . '/user/profile.php?username=' . sanitize($v['username']);
    ?>
    <div class="video-card" onclick="window.location.href='<?php echo $watchUrl; ?>'">
      <div class="video-thumb" data-video-id="<?php echo $v['video_id']; ?>">
        <?php if (!empty($v['thumbnail'])): ?>
          <img src="<?php echo $thumbUrl; ?>" alt="" loading="lazy" decoding="async">
        <?php else: ?>
          <div class="d-flex align-items-center justify-content-center h-100">
            <i class="fa fa-film fa-2x icon-dim"></i>
          </div>
        <?php endif; ?>
        <?php if (!empty($v['video_file'])): ?>
          <video muted loop preload="none" data-src="<?php echo $videoUrl; ?>">
            <source type="video/mp4">
          </video>
        <?php endif; ?>
        <?php if (!empty($v['duration'])): ?>
          <span class="video-duration"><?php echo sanitize($v['duration']); ?></span>
        <?php endif; ?>
        <?php if (!empty($v['category_name'])): ?>
          <span class="video-badge"><?php echo sanitize($v['category_name']); ?></span>
        <?php endif; ?>
        <div class="play-overlay"><div class="play-btn"><i class="fa fa-play"></i></div></div>
      </div>
      <div class="video-info">
        <div class="video-title"><?php echo sanitize($v['title']); ?></div>
        <div class="video-meta">
          <a href="<?php echo $profileUrl; ?>">@<?php echo sanitize($v['username']); ?></a>
        </div>
        <div class="video-meta">
          <span><i class="fa fa-eye me-1"></i> <?php echo formatCount((int)($v['views'] ?? 0)); ?></span>
          <span><i class="fa fa-heart me-1"></i> <?php echo formatCount((int)($v['likes_count'] ?? 0)); ?></span>
        </div>
      </div>
    </div>
    <?php
}

// ── Helper: render a channel card ───────────────────────────
function renderChannelCard($ch) {
    $base = defined('SITE_URL') ? rtrim(SITE_URL, '/') : '';
    $avatar = !empty($ch['profile_image']) && $ch['profile_image'] !== 'default.png'
        ? $base . '/assets/images/users/' . sanitize($ch['profile_image'])
        : $base . '/assets/images/users/default.png';
    ?>
    <div class="search-channel-card" onclick="window.location.href='<?php echo $base; ?>/user/profile.php?username=<?php echo sanitize($ch['username']); ?>'">
      <img src="<?php echo $avatar; ?>" alt="" class="search-channel-avatar">
      <div class="search-channel-info">
        <div class="search-channel-name"><?php echo sanitize($ch['full_name'] ?: $ch['username']); ?></div>
        <div class="search-channel-meta">@<?php echo sanitize($ch['username']); ?></div>
        <div class="search-channel-stats">
          <span><i class="fa fa-users me-1"></i><?php echo formatCount((int)$ch['followers_count']); ?> subscribers</span>
          <span><i class="fa fa-video me-1"></i><?php echo formatCount((int)$ch['video_count']); ?> videos</span>
        </div>
      </div>
      <button class="btn-gold btn-sm" onclick="event.stopPropagation(); window.location.href='<?php echo $base; ?>/user/profile.php?username=<?php echo sanitize($ch['username']); ?>'">View Channel</button>
    </div>
    <?php
}
?>
<!DOCTYPE html>
<html lang="<?php echo isset($_SESSION['language']) ? $_SESSION['language'] : 'en'; ?>" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $search ? sanitize($search) . ' - Search' : 'Explore'; ?> - <?php echo sanitize(SITE_NAME); ?></title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="<?php echo SITE_URL; ?>/assets/css/style.css" rel="stylesheet">
<link href="<?php echo SITE_URL; ?>/assets/css/accessibility.css" rel="stylesheet">
<link href="<?php echo SITE_URL; ?>/assets/css/modern-ui.css" rel="stylesheet">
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
  .studio-main { margin-left: 0; }
}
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
    <a href="<?php echo $base; ?>/videos/explore.php" class="studio-nav-item active">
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

<!-- SEARCH HEADER -->
<div class="search-header-bar">
  <div class="container-fluid">
    <?php if ($category && !$search): ?>
      <h4 class="search-header-title">
        <i class="fa fa-folder me-2" style="color:var(--gold)"></i>
        <?php echo ucfirst($category); ?> Videos
      </h4>
      <p class="search-header-subtitle">
        <?php echo number_format($totalVideos); ?> video<?php echo $totalVideos !== 1 ? 's' : ''; ?>
      </p>
    <?php elseif ($search): ?>
      <h4 class="search-header-title">
        <?php if ($isFallback): ?>
          <i class="fa fa-fire me-2" style="color:#ff003c"></i>
          No results for "<?php echo sanitize($search); ?>" — showing trending instead
        <?php else: ?>
          <i class="fa fa-search me-2" style="color:var(--gold)"></i>
          Results for "<?php echo sanitize($search); ?>"
        <?php endif; ?>
      </h4>
      <p class="search-header-subtitle">
        <?php if ($isFallback): ?>
          Try different keywords or check out what's trending
        <?php else: ?>
          <?php echo number_format($totalVideos); ?> video<?php echo $totalVideos !== 1 ? 's' : ''; ?>
          <?php if (!empty($channels)): ?>
            &middot; <?php echo number_format(count($channels)); ?> channel<?php echo count($channels) !== 1 ? 's' : '' ?>
          <?php endif; ?>
        <?php endif; ?>
      </p>
    <?php else: ?>
      <h4 class="search-header-title">
        <i class="fa fa-compass me-2" style="color:var(--gold)"></i>
        Explore
      </h4>
      <p class="search-header-subtitle">
        Discover trending videos and channels
      </p>
    <?php endif; ?>
  </div>
</div>

<!-- SEARCH TABS -->
<div class="search-tabs-bar">
  <div class="container">
    <div class="search-tabs">
      <a href="?<?php echo http_build_query(array_merge($_GET, ['tab' => 'videos', 'page' => 1])); ?>"
         class="search-tab <?php echo $tab === 'videos' ? 'active' : ''; ?>">
        <i class="fa fa-play-circle me-1"></i> Videos
      </a>
      <a href="?<?php echo http_build_query(array_merge($_GET, ['tab' => 'channels', 'page' => 1])); ?>"
         class="search-tab <?php echo $tab === 'channels' ? 'active' : ''; ?>">
        <i class="fa fa-users me-1"></i> Channels
      </a>
      <a href="?<?php echo http_build_query(array_merge($_GET, ['tab' => 'trending', 'page' => 1])); ?>"
         class="search-tab <?php echo $tab === 'trending' ? 'active' : ''; ?>">
        <i class="fa fa-fire me-1"></i> Trending
      </a>
    </div>

    <!-- SORT / FILTER CHIPS -->
    <?php if ($tab === 'videos'): ?>
    <div class="search-filters-row">
      <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'relevance', 'page' => 1])); ?>"
         class="filter-chip <?php echo $sort === 'relevance' ? 'active' : ''; ?>">
        <i class="fa fa-magic me-1"></i> Relevance
      </a>
      <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'newest', 'page' => 1])); ?>"
         class="filter-chip <?php echo $sort === 'newest' ? 'active' : ''; ?>">
        <i class="fa fa-clock me-1"></i> Newest
      </a>
      <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'views', 'page' => 1])); ?>"
         class="filter-chip <?php echo $sort === 'views' ? 'active' : ''; ?>">
        <i class="fa fa-eye me-1"></i> Most viewed
      </a>
      <a href="?<?php echo http_build_query(array_merge($_GET, ['sort' => 'likes', 'page' => 1])); ?>"
         class="filter-chip <?php echo $sort === 'likes' ? 'active' : ''; ?>">
        <i class="fa fa-heart me-1"></i> Most liked
      </a>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- MAIN CONTENT -->
<div class="container-fluid search-container">
  <div class="search-layout">

    <!-- LEFT: Results -->
    <div class="search-results-main">

      <?php if ($tab === 'channels'): ?>
        <!-- CHANNELS TAB -->
        <?php if (empty($channels)): ?>
          <div class="search-empty-state">
            <i class="fa fa-users fa-3x mb-3"></i>
            <h5>No channels found</h5>
            <p>Try a different search term</p>
          </div>
        <?php else: ?>
          <div class="search-channels-list">
            <?php foreach ($channels as $ch): ?>
              <?php renderChannelCard($ch); ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

      <?php else: ?>
        <!-- VIDEOS / TRENDING TAB -->

        <!-- Video results -->
        <?php if (empty($videos)): ?>
          <div class="search-empty-state">
            <i class="fa fa-film fa-3x mb-3"></i>
            <h5>No videos found</h5>
            <p>Try different keywords or check trending</p>
            <a href="?tab=trending" class="btn-gold mt-2"><i class="fa fa-fire me-2"></i>View Trending</a>
          </div>
        <?php else: ?>
          <?php if ($isFallback && $search): ?>
            <div class="search-fallback-notice">
              <i class="fa fa-info-circle me-2"></i>
              Showing trending videos since no exact matches were found for "<strong><?php echo sanitize($search); ?></strong>"
            </div>
          <?php endif; ?>

          <div class="video-grid search-grid" id="searchGrid">
            <?php foreach ($videos as $v): ?>
              <?php renderVideoCard($v, $search); ?>
            <?php endforeach; ?>
          </div>

          <div id="scroll-sentinel" style="height:1px;width:100%;"></div>

          <?php if ($pages > 1): ?>
            <nav class="mt-4 d-flex justify-content-center">
              <ul class="pagination rts-pagination">
                <?php for ($i = 1; $i <= min($pages, 20); $i++): ?>
                  <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                    <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                  </li>
                <?php endfor; ?>
              </ul>
            </nav>
          <?php endif; ?>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <!-- RIGHT: Sidebar -->
    <div class="search-sidebar">

      <?php if (!empty($suggestions)): ?>
      <div class="search-sidebar-card">
        <h6 class="sidebar-card-title"><i class="fa fa-lightbulb me-2" style="color:#ffcc00"></i>Related searches</h6>
        <div class="sidebar-suggestions">
          <?php foreach ($suggestions as $s): ?>
            <a href="?q=<?php echo urlencode($s['text']); ?>" class="sidebar-suggestion">
              <i class="<?php echo $s['icon']; ?> me-2"></i>
              <?php echo sanitize($s['text']); ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>


    </div>

  </div>
</div>

</div><!-- /main-content -->
</div><!-- /studio-main -->
</div><!-- /studio-container -->

<?php include __DIR__ . '/../includes/footer.php'; ?>
<script>
window.isLoggedIn = <?php echo isLoggedIn() ? 'true' : 'false'; ?>;
window.RTS_BASE_URL = <?php echo json_encode(rtrim(SITE_URL, '/')); ?>;
window.RTS_SEARCH_QUERY = <?php echo json_encode($search); ?>;
window.RTS_SEARCH_PAGE = <?php echo json_encode((int)$page); ?>;
window.RTS_SEARCH_PAGES = <?php echo json_encode((int)$pages); ?>;
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="<?php echo SITE_URL; ?>/assets/js/search.js"></script>
<script src="<?php echo SITE_URL; ?>/assets/js/app.js"></script>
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
