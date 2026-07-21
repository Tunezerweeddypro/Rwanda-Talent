<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../config/config.php';

// Ensure database connection is available
if (!isset($pdo)) {
    require_once __DIR__ . '/../config/database.php';
}

if (!isset($_SESSION['language'])) $_SESSION['language'] = 'en';
$lang_session = $_SESSION['language'];
$base = getSiteBaseUrl();
$globalChatCsrf = generateCSRF();

// Fetch categories for dropdown
$categories = array();
try {
    if (isset($pdo)) {
        $categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name ASC')->fetchAll();
    }
} catch (Exception $e) {
    // Categories not available - add default categories
}
// Ensure categories always has at least default values
if (empty($categories)) {
    $categories = [
        ['category_id' => 1, 'category_name' => 'Music'],
        ['category_id' => 2, 'category_name' => 'Dance'],
        ['category_id' => 3, 'category_name' => 'Comedy'],
        ['category_id' => 4, 'category_name' => 'Poetry'],
        ['category_id' => 5, 'category_name' => 'Drama'],
        ['category_id' => 6, 'category_name' => 'Sports'],
    ];
}

// Determine current page/section for bottom-nav active state
$currentScriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
function navIsActive($needle, $path) {
    return strpos($path, $needle) !== false;
}
$navActiveHome = $navActiveExplore = $navActiveCompetitions = $navActiveUpload = $navActiveProfile = '';
if (navIsActive('/upload/', $currentScriptPath)) {
    $navActiveUpload = 'active';
} elseif (navIsActive('/user/profile.php', $currentScriptPath)) {
    $navActiveProfile = 'active';
} elseif (navIsActive('/competitions/', $currentScriptPath)) {
    $navActiveCompetitions = 'active';
} elseif (navIsActive('/videos/explore.php', $currentScriptPath)) {
    $navActiveExplore = 'active';
} else {
    $navActiveHome = 'active';
}
?>

<!-- YouTube Studio Style Navigation -->
<header class="yt-header" id="mainHeader">
  <div class="yt-header-left">
    <button class="yt-menu-toggle" id="menuToggle" aria-label="Toggle menu">
      <i class="fa fa-bars"></i>
    </button>
    <a href="<?php echo $base; ?>/index.php" class="yt-logo">
      <i class="fa fa-play-circle"></i>
      <span><?php echo sanitize(SITE_NAME); ?></span>
    </a>
    
    <!-- Categories Dropdown -->
    <div class="yt-categories-dropdown">
      <button class="yt-categories-btn" id="categoriesBtn">
        <i class="fa fa-th"></i>
        <span>Categories</span>
        <i class="fa fa-chevron-down"></i>
      </button>
      <div class="yt-categories-menu" id="categoriesMenu">
        <a href="<?php echo $base; ?>/videos/explore.php" class="yt-category-item">
          <i class="fa fa-globe"></i>
          <span>All</span>
        </a>
        <?php foreach ($categories as $cat): ?>
          <a href="<?php echo $base; ?>/videos/explore.php?category=<?php echo strtolower(sanitize($cat['category_name'])); ?>" class="yt-category-item">
            <i class="fa fa-folder"></i>
            <span><?php echo sanitize($cat['category_name']); ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="yt-header-right">
    <?php if (isLoggedIn()):
      $nav_img = isset($_SESSION['profile_image']) ? $_SESSION['profile_image'] : 'default.png';
    ?>
      <button class="yt-action-btn yt-upload-btn" onclick="window.location.href='<?php echo $base; ?>/live/start_live.php'">
        <i class="fa fa-broadcast-tower"></i>
        <span>Go Live</span>
      </button>
      <button class="yt-action-btn yt-upload-btn" onclick="window.location.href='<?php echo $base; ?>/upload/upload_video.php'">
        <i class="fa fa-video"></i>
        <span>Upload</span>
      </button>
      <div class="yt-notification-dropdown">
        <button class="yt-action-btn yt-icon-btn" id="notifBtn">
          <i class="fa fa-bell"></i>
          <span class="yt-notification-badge" id="notifBadge"></span>
        </button>
        <div class="yt-notification-menu" id="notifDropdown">
          <div class="yt-notification-header">
            <h3>Notifications</h3>
            <a href="<?php echo $base; ?>/user/notifications.php" class="yt-notification-link">See all</a>
          </div>
          <div class="yt-notification-list" id="notifList">
            <a href="<?php echo $base; ?>/videos/watch.php?v=1" class="yt-notification-item">
              <div class="yt-notification-icon">
                <i class="fa fa-heart"></i>
              </div>
              <div class="yt-notification-content">
                <p class="yt-notification-text">Someone liked your video</p>
                <span class="yt-notification-time">2 min ago</span>
              </div>
            </a>
            <a href="<?php echo $base; ?>/videos/watch.php?v=1" class="yt-notification-item">
              <div class="yt-notification-icon">
                <i class="fa fa-comment"></i>
              </div>
              <div class="yt-notification-content">
                <p class="yt-notification-text">New comment on your video</p>
                <span class="yt-notification-time">1 hour ago</span>
              </div>
            </a>
            <a href="<?php echo $base; ?>/user/profile.php" class="yt-notification-item">
              <div class="yt-notification-icon">
                <i class="fa fa-user-plus"></i>
              </div>
              <div class="yt-notification-content">
                <p class="yt-notification-text">Someone started following you</p>
                <span class="yt-notification-time">3 hours ago</span>
              </div>
            </a>
          </div>
        </div>
      </div>
      <button class="yt-action-btn yt-icon-btn" onclick="window.location.href='<?php echo $base; ?>/chat/messages.php'">
        <i class="fa fa-comment-dots"></i>
        <span class="yt-notification-badge" id="msgBadge"></span>
      </button>
      <div class="yt-user-dropdown">
        <div class="yt-user-profile" id="userProfileBtn">
          <img src="<?php echo $base; ?>/assets/images/users/<?php echo sanitize($nav_img); ?>" class="yt-user-avatar" alt="" onerror="this.src='<?php echo $base; ?>/assets/images/default/avatar.png'">
        </div>
        <div class="yt-dropdown-menu" id="profileDropdown">
          <a href="<?php echo $base; ?>/user/profile.php" class="yt-dropdown-item">
            <i class="fa fa-user"></i>
            <span>Profile</span>
          </a>
          <a href="<?php echo $base; ?>/user/dashboard.php" class="yt-dropdown-item">
            <i class="fa fa-tachometer-alt"></i>
            <span>Dashboard</span>
          </a>
          <a href="<?php echo $base; ?>/user/analytics.php" class="yt-dropdown-item">
            <i class="fa fa-chart-line"></i>
            <span>Analytics</span>
          </a>
          <a href="<?php echo $base; ?>/user/saved_videos.php" class="yt-dropdown-item">
            <i class="fa fa-bookmark"></i>
            <span>Saved Videos</span>
          </a>
          <a href="<?php echo $base; ?>/user/achievements.php" class="yt-dropdown-item">
            <i class="fa fa-trophy"></i>
            <span>Achievements</span>
          </a>
          <a href="<?php echo $base; ?>/user/settings.php" class="yt-dropdown-item">
            <i class="fa fa-cog"></i>
            <span>Settings</span>
          </a>
          <a href="<?php echo $base; ?>/user/notifications.php" class="yt-dropdown-item">
            <i class="fa fa-bell"></i>
            <span>Notifications</span>
          </a>
          <div class="yt-dropdown-divider"></div>
          <a href="<?php echo $base; ?>/auth/logout.php" class="yt-dropdown-item">
            <i class="fa fa-sign-out-alt"></i>
            <span>Logout</span>
          </a>
        </div>
      </div>
    <?php else: ?>
      <div class="yt-auth-buttons">
        <a href="<?php echo $base; ?>/auth/login.php" class="yt-btn-signin">Sign in</a>
        <a href="<?php echo $base; ?>/auth/register.php" class="yt-btn-signup">Sign up</a>
      </div>
    <?php endif; ?>
  </div>
</header>

<style>
/* YouTube Studio Header */
.yt-header {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  height: 56px;
  background: var(--app-bg);
  border-bottom: none;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 16px;
  z-index: 1000;
}

.yt-header-left {
  display: flex;
  align-items: center;
  gap: 8px;
}

.yt-menu-toggle {
  width: 40px;
  height: 40px;
  border: none;
  background: transparent;
  color: #fff;
  font-size: 18px;
  cursor: pointer;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background 0.2s;
}

.yt-menu-toggle:hover {
  background: rgba(255, 255, 255, 0.1);
}

.yt-logo {
  display: flex;
  align-items: center;
  gap: 8px;
  text-decoration: none;
  color: #fff;
  font-size: 18px;
  font-weight: 600;
}

.yt-logo i {
  color: #3ea6ff;
  font-size: 24px;
}

.yt-categories-dropdown {
  position: relative;
}

.yt-categories-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 16px;
  border: none;
  background: transparent;
  color: #fff;
  font-size: 14px;
  font-weight: 500;
  cursor: pointer;
  border-radius: 18px;
  transition: background 0.2s;
}

.yt-categories-btn:hover {
  background: rgba(255, 255, 255, 0.1);
}

.yt-categories-btn i.fa-chevron-down {
  font-size: 12px;
}

.yt-categories-menu {
  position: absolute;
  top: calc(100% + 8px);
  left: 0;
  background: #282828;
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 8px;
  min-width: 200px;
  max-height: 400px;
  overflow-y: auto;
  padding: 8px 0;
  display: none;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
  z-index: 1001;
}

.yt-categories-menu.active {
  display: block !important;
}

.yt-category-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 16px;
  color: #fff;
  text-decoration: none;
  font-size: 14px;
  transition: background 0.2s;
}

.yt-category-item:hover {
  background: rgba(255, 255, 255, 0.1);
}

.yt-category-item i {
  width: 20px;
  text-align: center;
  color: #aaa;
}

.yt-header-right {
  display: flex;
  align-items: center;
  gap: 8px;
}

.yt-action-btn {
  border: none;
  background: transparent;
  color: #fff;
  cursor: pointer;
  border-radius: 18px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background 0.2s;
}

.yt-icon-btn {
  width: 40px;
  height: 40px;
  font-size: 18px;
  position: relative;
}

.yt-icon-btn:hover {
  background: rgba(255, 255, 255, 0.1);
}

.yt-upload-btn {
  padding: 8px 16px;
  font-size: 14px;
  font-weight: 500;
  gap: 8px;
}

.yt-upload-btn:hover {
  background: rgba(255, 255, 255, 0.1);
}

.yt-notification-badge {
  position: absolute;
  top: 4px;
  right: 4px;
  background: #ff0000;
  color: #fff;
  font-size: 10px;
  font-weight: 700;
  min-width: 16px;
  height: 16px;
  border-radius: 50%;
  display: none;
  align-items: center;
  justify-content: center;
  padding: 0 4px;
}

.yt-user-dropdown {
  position: relative;
}

.yt-user-profile {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  overflow: hidden;
  cursor: pointer;
  border: 2px solid transparent;
  transition: border-color 0.2s;
}

.yt-user-profile:hover {
  border-color: #3ea6ff;
}

.yt-user-avatar {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.yt-dropdown-menu {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  background: #282828;
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 8px;
  min-width: 200px;
  padding: 8px 0;
  display: none;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
  z-index: 1001;
}

.yt-dropdown-menu.active {
  display: block !important;
}

.yt-dropdown-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 16px;
  color: #fff;
  text-decoration: none;
  font-size: 14px;
  transition: background 0.2s;
}

.yt-dropdown-item:hover {
  background: rgba(255, 255, 255, 0.1);
}

.yt-dropdown-item i {
  width: 20px;
  text-align: center;
  color: #aaa;
}

.yt-dropdown-divider {
  height: 1px;
  background: rgba(255, 255, 255, 0.1);
  margin: 8px 0;
}

/* Notification Dropdown */
.yt-notification-dropdown {
  position: relative;
  margin: 0;
  padding: 0;
}

.yt-notification-menu {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  background: #282828;
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 12px;
  min-width: 360px;
  max-width: 400px;
  max-height: 480px;
  display: none;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
  z-index: 1001;
  overflow: hidden;
  margin: 0;
  padding: 0;
}

.yt-notification-menu.active {
  display: block !important;
}

.yt-notification-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  margin: 0;
}

.yt-notification-header h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
  color: #fff;
}

.yt-notification-link {
  color: #3ea6ff;
  text-decoration: none;
  font-size: 14px;
  font-weight: 500;
}

.yt-notification-link:hover {
  text-decoration: underline;
}

.yt-notification-list {
  max-height: 400px;
  overflow-y: auto;
}

.yt-notification-item {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 12px 16px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.05);
  transition: background 0.2s;
  margin: 0;
  text-decoration: none;
  color: inherit;
}

.yt-notification-item:hover {
  background: rgba(255, 255, 255, 0.05);
}

.yt-notification-item:last-child {
  border-bottom: none;
}

.yt-notification-icon {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: rgba(62, 166, 255, 0.1);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.yt-notification-icon i {
  color: #3ea6ff;
  font-size: 16px;
}

.yt-notification-content {
  flex: 1;
  min-width: 0;
}

.yt-notification-text {
  margin: 0 0 4px 0;
  font-size: 14px;
  color: #fff;
  line-height: 1.4;
  overflow: hidden;
  text-overflow: ellipsis;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
}

.yt-notification-time {
  font-size: 12px;
  color: #aaa;
}

/* Responsive Notification Dropdown */
@media (max-width: 768px) {
  .yt-notification-menu {
    right: 0;
    min-width: 320px;
    max-width: 340px;
  }
}

@media (max-width: 480px) {
  .yt-notification-menu {
    right: 0;
    min-width: 280px;
    max-width: 300px;
    max-height: 400px;
  }
  
  .yt-notification-header {
    padding: 12px;
  }
  
  .yt-notification-header h3 {
    font-size: 14px;
  }
  
  .yt-notification-item {
    padding: 10px 12px;
  }
  
  .yt-notification-icon {
    width: 36px;
    height: 36px;
  }
  
  .yt-notification-icon i {
    font-size: 14px;
  }
  
  .yt-notification-text {
    font-size: 13px;
  }
  
  .yt-notification-time {
    font-size: 11px;
  }
}

@media (max-width: 360px) {
  .yt-notification-menu {
    right: 0;
    min-width: 260px;
    max-width: 280px;
  }
}

.yt-auth-buttons {
  display: flex;
  gap: 8px;
}

.yt-btn-signin, .yt-btn-signup {
  padding: 8px 16px;
  border-radius: 18px;
  text-decoration: none;
  font-size: 14px;
  font-weight: 500;
  transition: background 0.2s;
}

.yt-btn-signin {
  color: #3ea6ff;
  background: transparent;
}

.yt-btn-signin:hover {
  background: rgba(62, 166, 255, 0.1);
}

.yt-btn-signup {
  color: #fff;
  background: #3ea6ff;
}

.yt-btn-signup:hover {
  background: #2c8ed6;
}

@media (max-width: 768px) {
  .yt-upload-btn span {
    display: none;
  }
  
  .yt-header {
    padding: 0 12px;
  }
  
  .yt-categories-btn span {
    display: none;
  }
  
  .yt-categories-btn i.fa-chevron-down {
    display: none;
  }
}

@media (max-width: 480px) {
  .yt-logo span {
    font-size: 16px;
  }
  
  .yt-logo i {
    font-size: 20px;
  }
  
  .yt-header {
    padding: 0 8px;
  }
  
  .yt-action-btn {
    padding: 8px 12px;
  }
}

/* Mobile sidebar styles */
.mobile-sidebar {
  position: fixed;
  top: 56px;
  left: -280px;
  width: 280px;
  height: calc(100vh - 56px);
  background: var(--app-bg);
  border-right: none;
  transition: left 0.3s ease;
  z-index: 1005;
  overflow-y: auto;
}

.mobile-sidebar.active {
  left: 0;
}

.mobile-sidebar-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 20px;
  border-bottom: none;
}

.mobile-sidebar-logo {
  font-size: 18px;
  font-weight: 700;
  color: #fff;
}

.mobile-close-btn {
  width: 32px;
  height: 32px;
  border: none;
  background: transparent;
  color: #fff;
  font-size: 18px;
  cursor: pointer;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
}

.mobile-close-btn:hover {
  background: rgba(255,255,255,0.1);
}

.mobile-nav-links {
  list-style: none;
  padding: 0;
  margin: 0;
}

.mobile-nav-links li {
  border-bottom: 1px solid rgba(255,255,255,0.05);
}

.mobile-nav-links a {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 16px 20px;
  color: #fff;
  text-decoration: none;
  font-size: 15px;
  transition: background 0.2s;
}

.mobile-nav-links a:hover,
.mobile-nav-links a.active {
  background: rgba(255,255,255,0.1);
}

.mobile-nav-links a i {
  width: 20px;
  text-align: center;
  color: #aaa;
}

.mobile-nav-links a.active i {
  color: #3ea6ff;
}

.mobile-menu-overlay {
  position: fixed;
  top: 56px;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0,0,0,0.6);
  z-index: 1000;
  display: none;
}

.mobile-menu-overlay.active {
  display: block;
}

/* Bottom navigation for mobile */
.bottom-nav {
  position: fixed;
  bottom: 0;
  left: 0;
  right: 0;
  height: 56px;
  background: var(--app-bg);
  border-top: none;
  display: none;
  align-items: center;
  justify-content: space-around;
  z-index: 999;
  padding-bottom: env(safe-area-inset-bottom);
}

@media (max-width: 768px) {
  .bottom-nav {
    display: flex;
  }
  
  body {
    padding-bottom: 56px;
  }
}

.bottom-nav-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  padding: 8px 12px;
  border: none;
  background: transparent;
  color: #aaa;
  font-size: 11px;
  cursor: pointer;
  transition: color 0.2s;
  flex: 1;
}

.bottom-nav-item i {
  font-size: 20px;
}

.bottom-nav-item:hover,
.bottom-nav-item.active {
  color: #fff;
}

.bottom-nav-item.active {
  color: #3ea6ff;
}
</style>

<?php if (!isset($GLOBALS['_hide_catbar']) || !$GLOBALS['_hide_catbar']): ?>
<!-- Mobile Menu Overlay -->
<div class="mobile-menu-overlay" id="mobileMenuOverlay"></div>

<!-- Mobile Sidebar -->
<div class="mobile-sidebar" id="mobileSidebar">
  <div class="mobile-sidebar-header">
    <span class="mobile-sidebar-logo"><?php echo sanitize(SITE_NAME); ?></span>
    <button class="mobile-close-btn" id="mobileCloseBtn">
      <i class="fa fa-times"></i>
    </button>
  </div>
  <ul class="mobile-nav-links">
    <li>
      <a href="<?php echo $base; ?>/index.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : ''; ?>">
        <i class="fa fa-home"></i>
        <span>Home</span>
      </a>
    </li>
    <li>
      <a href="<?php echo $base; ?>/videos/explore.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'explore.php' ? 'active' : ''; ?>">
        <i class="fa fa-compass"></i>
        <span>Explore</span>
      </a>
    </li>
    <li>
      <a href="<?php echo $base; ?>/competitions/competitions.php" class="<?php echo strpos($_SERVER['PHP_SELF'], 'competitions') !== false ? 'active' : ''; ?>">
        <i class="fa fa-trophy"></i>
        <span>Competitions</span>
      </a>
    </li>
    <li>
      <a href="<?php echo $base; ?>/trending_talents.php" class="<?php echo basename($_SERVER['PHP_SELF']) === 'trending_talents.php' ? 'active' : ''; ?>">
        <i class="fa fa-fire"></i>
        <span>Trending</span>
      </a>
    </li>
    <?php if (isLoggedIn()): ?>
      <li>
        <a href="<?php echo $base; ?>/upload/upload_video.php">
          <i class="fa fa-video"></i>
          <span>Upload</span>
        </a>
      </li>
      <li>
        <a href="<?php echo $base; ?>/user/profile.php">
          <i class="fa fa-user"></i>
          <span>Profile</span>
        </a>
      </li>
      <li>
        <a href="<?php echo $base; ?>/user/notifications.php">
          <i class="fa fa-bell"></i>
          <span>Notifications</span>
        </a>
      </li>
      <li>
        <a href="<?php echo $base; ?>/chat/messages.php">
          <i class="fa fa-comment-dots"></i>
          <span>Messages</span>
        </a>
      </li>
    <?php else: ?>
      <li>
        <a href="<?php echo $base; ?>/auth/login.php">
          <i class="fa fa-sign-in-alt"></i>
          <span>Sign in</span>
        </a>
      </li>
      <li>
        <a href="<?php echo $base; ?>/auth/register.php">
          <i class="fa fa-user-plus"></i>
          <span>Sign up</span>
        </a>
      </li>
    <?php endif; ?>
  </ul>
</div>

<!-- Mobile Search Overlay -->
<div class="mobile-search-overlay" id="mobileSearchOverlay">
  <div class="mobile-search-header">
    <button class="mobile-search-close" id="mobileSearchClose">
      <i class="fa fa-arrow-left"></i>
    </button>
    <form method="GET" action="<?php echo $base; ?>/videos/explore.php" style="flex: 1;">
      <input type="text" name="q" class="mobile-search-input" placeholder="Search videos, creators..." value="<?php echo sanitize(isset($_GET['q']) ? $_GET['q'] : ''); ?>" autocomplete="off">
    </form>
  </div>
</div>

<!-- Bottom Navigation for Mobile -->
<nav class="bottom-nav">
  <button class="bottom-nav-item <?php echo $navActiveHome; ?>" onclick="window.location.href='<?php echo $base; ?>/index.php'">
    <i class="fa fa-home"></i>
    <span>Home</span>
  </button>
  <button class="bottom-nav-item <?php echo $navActiveExplore; ?>" onclick="window.location.href='<?php echo $base; ?>/videos/explore.php'">
    <i class="fa fa-compass"></i>
    <span>Explore</span>
  </button>
  <button class="bottom-nav-item <?php echo $navActiveCompetitions; ?>" onclick="window.location.href='<?php echo $base; ?>/competitions/competitions.php'">
    <i class="fa fa-trophy"></i>
    <span>Competitions</span>
  </button>
  <?php if (isLoggedIn()): ?>
    <button class="bottom-nav-item <?php echo $navActiveUpload; ?>" onclick="window.location.href='<?php echo $base; ?>/upload/upload_video.php'">
      <i class="fa fa-plus-circle"></i>
      <span>Upload</span>
    </button>
    <button class="bottom-nav-item <?php echo $navActiveProfile; ?>" onclick="window.location.href='<?php echo $base; ?>/user/profile.php'">
      <i class="fa fa-user"></i>
      <span>Profile</span>
    </button>
  <?php else: ?>
    <button class="bottom-nav-item" onclick="window.location.href='<?php echo $base; ?>/auth/login.php'">
      <i class="fa fa-sign-in-alt"></i>
      <span>Sign in</span>
    </button>
  <?php endif; ?>
</nav>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
  // Mobile menu functionality
  const menuToggle = document.getElementById('menuToggle');
  if (menuToggle) {
    menuToggle.addEventListener('click', function() {
      // Check if studio sidebar exists (user pages with sidebar)
      const studioSidebar = document.getElementById('studioSidebar');
      const studioMain = document.querySelector('.studio-main');
      if (studioSidebar && studioMain) {
        // Toggle collapsed/expanded state for user pages
        studioSidebar.classList.toggle('collapsed');
        studioMain.classList.toggle('expanded');
      } else {
        // Default mobile sidebar behavior
        const mobileSidebar = document.getElementById('mobileSidebar');
        const mobileMenuOverlay = document.getElementById('mobileMenuOverlay');
        if (mobileSidebar && mobileMenuOverlay) {
          mobileSidebar.classList.add('active');
          mobileMenuOverlay.classList.add('active');
        }
      }
    });
  }

  const mobileCloseBtn = document.getElementById('mobileCloseBtn');
  if (mobileCloseBtn) {
    mobileCloseBtn.addEventListener('click', function() {
      const mobileSidebar = document.getElementById('mobileSidebar');
      const mobileMenuOverlay = document.getElementById('mobileMenuOverlay');
      if (mobileSidebar && mobileMenuOverlay) {
        mobileSidebar.classList.remove('active');
        mobileMenuOverlay.classList.remove('active');
      }
    });
  }

  const mobileMenuOverlay = document.getElementById('mobileMenuOverlay');
  if (mobileMenuOverlay) {
    mobileMenuOverlay.addEventListener('click', function() {
      const mobileSidebar = document.getElementById('mobileSidebar');
      const mobileMenuOverlay = document.getElementById('mobileMenuOverlay');
      if (mobileSidebar && mobileMenuOverlay) {
        mobileSidebar.classList.remove('active');
        mobileMenuOverlay.classList.remove('active');
      }
    });
  }

  // Profile dropdown toggle
  const userProfileBtn = document.getElementById('userProfileBtn');
  const profileDropdown = document.getElementById('profileDropdown');

  if (userProfileBtn && profileDropdown) {
    userProfileBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      profileDropdown.classList.toggle('active');
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
      if (!userProfileBtn.contains(e.target) && !profileDropdown.contains(e.target)) {
        profileDropdown.classList.remove('active');
      }
    });
  }

  // Categories dropdown toggle
  const categoriesBtn = document.getElementById('categoriesBtn');
  const categoriesMenu = document.getElementById('categoriesMenu');

  if (categoriesBtn && categoriesMenu) {
    categoriesBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      categoriesMenu.classList.toggle('active');
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
      if (!categoriesBtn.contains(e.target) && !categoriesMenu.contains(e.target)) {
        categoriesMenu.classList.remove('active');
      }
    });
  }

  // Notification dropdown toggle
  const notifBtn = document.getElementById('notifBtn');
  const notifDropdown = document.getElementById('notifDropdown');

  if (notifBtn && notifDropdown) {
    notifBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      notifDropdown.classList.toggle('active');
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
      if (!notifBtn.contains(e.target) && !notifDropdown.contains(e.target)) {
        notifDropdown.classList.remove('active');
      }
    });
  }

});
</script>


<script>
(function() {
  // Toggle sidebar collapse (icons only)
  window.toggleSidebar = function() {
    const sidebar = document.getElementById('ytSidebar');
    if (sidebar) {
      sidebar.classList.toggle('collapsed');
      document.body.classList.toggle('sidebar-collapsed');
    } else {
      console.error('Sidebar element not found');
    }
  };

  // Initialize sidebar state on page load
  document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('ytSidebar');
    if (sidebar && sidebar.classList.contains('collapsed')) {
      document.body.classList.add('sidebar-collapsed');
    }
  });

  // Toggle search filters dropdown
  window.toggleSearchFilters = function() {
    const dropdown = document.getElementById('searchFiltersDropdown');
    if (dropdown) {
      dropdown.style.display = dropdown.style.display === 'none' ? 'block' : 'none';
    }
  };

  // Apply sort filter
  window.applySort = function(sortBy) {
    const searchInputField = document.getElementById('navSearchInput');
    let url = '<?php echo $base; ?>/videos/explore.php';
    if (searchInputField && searchInputField.value.trim() !== '') {
      url += '?q=' + encodeURIComponent(searchInputField.value) + '&sort=' + sortBy;
    } else {
      url += '?sort=' + sortBy;
    }
    window.location.href = url;
  };

  // Close search filters when clicking outside
  document.addEventListener('click', function(e) {
    const searchContainer = document.querySelector('.search-container');
    const dropdown = document.getElementById('searchFiltersDropdown');
    const filterBtn = document.querySelector('.search-filter-btn');
    
    if (dropdown && searchContainer && !searchContainer.contains(e.target)) {
      dropdown.style.display = 'none';
    }
  });

  // Mobile: close sidebar when clicking outside
  document.addEventListener('click', function(e) {
    if (!document.body.classList.contains('sidebar-open')) return;
    const mobileMenu = document.querySelector('.rts-mobile-menu');
    const toggle = document.querySelector('.rts-mobile-toggle');
    if (!mobileMenu) return;
    if (toggle && toggle.contains(e.target)) return;
    if (!mobileMenu.contains(e.target)) {
      document.body.classList.remove('sidebar-open');
    }
  });

  // Close mobile menu on escape key
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
      document.body.classList.remove('sidebar-open');
    }
  });
  
  <?php if (isLoggedIn()): ?>

  var baseUrl = '<?php echo $base; ?>';
  var notifLoaded = false;
  var msgLoaded   = false;

  function loadNotifCount() {
    fetch(baseUrl + '/ajax/notification.php?action=count')
      .then(function(r){ return r.json(); })
      .then(function(data) {
        var b = document.getElementById('notifBadge');
        var count = parseInt(data.count || 0, 10);
        if (!b) return;
        if (count > 0) {
          b.textContent = count > 99 ? '99+' : count;
          b.style.display = 'flex';
        } else {
          b.style.display = 'none';
        }
      }).catch(function(){});
  }

  function refreshBadges() {
    fetch(baseUrl + '/ajax/notification.php?action=count')
      .then(function(r){ return r.json(); })
      .then(function(data) {
        var b = document.getElementById('notifBadge');
        var count = parseInt(data.count || 0, 10);
        if (!b) return;
        if (count > 0) {
          b.textContent = count > 99 ? '99+' : count;
          b.style.display = 'flex';
        } else {
          b.style.display = 'none';
        }
      }).catch(function(){});

    fetch(baseUrl + '/ajax/load_messages.php')
      .then(function(r){ return r.json(); })
      .then(function(data) {
        var total = (data.conversations || []).reduce(function(s, c) {
          return s + (c.unread || 0);
        }, 0);
        var b = document.getElementById('msgBadge');
        if (!b) return;
        if (total > 0) {
          b.textContent = total > 99 ? '99+' : total;
          b.style.display = 'flex';
        } else {
          b.style.display = 'none';
        }
      }).catch(function(){});
  }

  function markNotifsRead() {
    loadNotifList();
    fetch(baseUrl + '/ajax/notification.php?action=mark_read', {method:'POST'})
      .then(function(){ var b = document.getElementById('notifBadge'); if (b) b.style.display='none'; }).catch(function(){});
  }

  function loadNotifList() {
    if (notifLoaded) return; notifLoaded = true;
    fetch(baseUrl + '/ajax/notification.php?action=list')
      .then(function(r){ return r.json(); })
      .then(function(data) {
        var list = document.getElementById('notifList');
        if (!list) return;
        var notifs = data.notifications || [];
        if (!notifs.length) { list.innerHTML = '<div class="rts-notif-empty">No notifications yet.</div>'; return; }
        var icons  = {like:'fa-heart',comment:'fa-comment',follow:'fa-user-plus',message:'fa-envelope',system:'fa-bell'};
        var colors = {like:'#e74c3c',comment:'#3498db',follow:'#2ecc71',message:'#f39c12',system:'#ff0050'};
        var html = '';
        notifs.forEach(function(n) {
          var t = n.type || 'system';
          var ic = icons[t] || 'fa-bell'; var co = colors[t] || '#ff0050';
          var link = '#';
          if (t === 'follow' && n.from_user_id) {
            link = baseUrl + '/user/profile.php?user_id=' + n.from_user_id;
          } else if ((t === 'like' || t === 'comment') && n.video_id) {
            link = baseUrl + '/videos/watch.php?id=' + n.video_id;
          } else if (t === 'message' && n.from_user_id) {
            link = baseUrl + '/chat/messages.php?with=' + n.from_user_id;
          }
          html += '<a href="' + link + '" class="rts-notif-item' + (n.status==='unread'?' unread':'') + '">';
          html += '<div class="rts-notif-icon" style="background:' + co + '22;color:' + co + '"><i class="fa ' + ic + '"></i></div>';
          html += '<div class="rts-notif-text">' + escH(n.notification_text);
          if (n.created_at) html += '<div class="rts-notif-time">' + tAgo(n.created_at) + '</div>';
          html += '</div></a>';
        });
        list.innerHTML = html;
      }).catch(function(){ document.getElementById('notifList').innerHTML = '<div class="rts-notif-empty">Could not load.</div>'; });
  }

  function markNotifsRead() {
    loadNotifList();
    fetch(baseUrl + '/ajax/notification.php?action=mark_read', {method:'POST'})
      .then(function(){ var b = document.getElementById('notifBadge'); if (b) b.style.display='none'; }).catch(function(){});
  }

  function loadMessages() {
    if (msgLoaded) return; msgLoaded = true;
    fetch(baseUrl + '/ajax/load_messages.php')
      .then(function(r){ return r.json(); })
      .then(function(data) {
        var list = document.getElementById('msgList');
        if (!list) return;
        var convs = data.conversations || [];
        if (!convs.length) { list.innerHTML = '<div class="rts-notif-empty">No messages yet.</div>'; return; }
        var html = '';
        convs.forEach(function(c) {
          html += '<a href="' + baseUrl + '/chat/messages.php?with=' + c.user_id + '" class="rts-notif-item' + (c.unread>0?' unread':'') + '">';
          html += '<img src="' + baseUrl + '/assets/images/users/' + escH(c.profile_image||'default.png') + '" style="width:40px;height:40px;border-radius:10px;object-fit:cover;border:2px solid var(--primary);flex-shrink:0;" onerror="this.src=\'' + baseUrl + '/assets/images/default/avatar.png\'">';
          html += '<div class="rts-notif-text">';
          html += '<div style="display:flex;align-items:center;gap:6px;font-weight:' + (c.unread>0?'700':'600') + ';font-size:14px;">';
          html += escH(c.full_name);
          if (!c.has_conv) {
            html += '<span style="background:#22c55e;color:#fff;font-size:10px;padding:2px 8px;border-radius:8px;font-weight:700;">Follower</span>';
          }
          html += '</div>';
          html += '<div style="color:var(--text-muted);font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:220px;">' + escH(c.last_message||'') + '</div>';
          if (c.last_time) {
            html += '<div class="rts-notif-time">' + tAgo(c.last_time) + '</div>';
          }
          html += '</div>';
          if (c.unread>0) html += '<span style="background:var(--primary);color:#fff;border-radius:50%;width:18px;height:18px;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;flex-shrink:0;">' + c.unread + '</span>';
          html += '</a>';
        });
        list.innerHTML = html;
        var total = convs.reduce(function(s,c){ return s+(c.unread||0); }, 0);
        var b = document.getElementById('msgBadge');
        if (b && total > 0) { b.textContent = total > 99 ? '99+' : total; b.style.display = 'flex'; }
      }).catch(function(){ document.getElementById('msgList').innerHTML = '<div class="rts-notif-empty">Could not load.</div>'; });
  }

  function escH(s) { var d=document.createElement('div'); d.appendChild(document.createTextNode(s||'')); return d.innerHTML; }
  function tAgo(ds) {
    var now=new Date(), past=new Date((ds||'').replace(' ','T')), diff=Math.floor((now-past)/1000);
    if (diff<60) return 'Just now';
    if (diff<3600) return Math.floor(diff/60)+'m ago';
    if (diff<86400) return Math.floor(diff/3600)+'h ago';
    return Math.floor(diff/86400)+'d ago';
  }

  // Load notification count on page load
  loadNotifCount();
  
  // Refresh badges every 30 seconds
  setInterval(refreshBadges, 30000);
  
  <?php endif; ?>
  
})();
</script>
