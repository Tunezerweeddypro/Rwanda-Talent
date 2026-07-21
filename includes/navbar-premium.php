<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../config/config.php';

if (!isset($_SESSION['language'])) $_SESSION['language'] = 'en';
$lang_session = $_SESSION['language'];
$base = getSiteBaseUrl();

// Determine current page/section for active state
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

<!-- Premium Navigation Bar -->
<nav class="premium-nav" id="premiumNav">
  <!-- Left Section -->
  <div class="premium-nav-left">
    <button class="premium-menu-toggle" id="premiumMenuToggle" aria-label="Toggle menu">
      <i class="fa fa-bars"></i>
    </button>
    <a href="<?php echo $base; ?>/index.php" class="premium-logo">
      <div class="premium-logo-icon">
        <i class="fa fa-play"></i>
      </div>
      <span class="premium-logo-text">Rwanda Talent</span>
    </a>
  </div>

  <!-- Center Section -->
  <div class="premium-nav-center">
    <div class="premium-search-container">
      <i class="fa fa-search premium-search-icon"></i>
      <input type="text" class="premium-search-input" placeholder="Search videos, creators..." id="premiumSearchInput">
      <button class="premium-search-clear" id="premiumSearchClear">
        <i class="fa fa-times"></i>
      </button>
    </div>
    <div class="premium-language-selector">
      <select onchange="this.form.submit()">
        <option value="en" <?php echo $lang_session === 'en' ? 'selected' : ''; ?>>EN</option>
        <option value="rw" <?php echo $lang_session === 'rw' ? 'selected' : ''; ?>>RW</option>
        <option value="fr" <?php echo $lang_session === 'fr' ? 'selected' : ''; ?>>FR</option>
      </select>
      <i class="fa fa-chevron-down"></i>
    </div>
  </div>

  <!-- Right Section -->
  <div class="premium-nav-right">
    <?php if (isLoggedIn()):
      $nav_img = isset($_SESSION['profile_image']) ? $_SESSION['profile_image'] : 'default.png';
    ?>
      <button class="premium-upload-btn premium-ripple" onclick="window.location.href='<?php echo $base; ?>/upload/upload_video.php'">
        <i class="fa fa-video"></i>
        <span>Upload</span>
      </button>
      <button class="premium-notification-btn" onclick="window.location.href='<?php echo $base; ?>/user/notifications.php'">
        <i class="fa fa-bell"></i>
        <span class="premium-notification-badge" id="notifBadge"></span>
      </button>
      <div class="premium-user-profile">
        <button class="premium-user-avatar-btn" id="premiumUserAvatarBtn">
          <img src="<?php echo $base; ?>/assets/images/users/<?php echo sanitize($nav_img); ?>" class="premium-user-avatar" alt="" onerror="this.src='<?php echo $base; ?>/assets/images/default/avatar.png'">
          <span class="premium-user-name"><?php echo sanitize(isset($_SESSION['username']) ? $_SESSION['username'] : ''); ?></span>
          <i class="fa fa-chevron-down premium-dropdown-arrow"></i>
        </button>
        <div class="premium-dropdown-menu" id="premiumDropdownMenu">
          <a href="<?php echo $base; ?>/user/profile.php" class="premium-dropdown-item">
            <i class="fa fa-user"></i>
            <span>Profile</span>
          </a>
          <a href="<?php echo $base; ?>/user/dashboard.php" class="premium-dropdown-item">
            <i class="fa fa-tachometer-alt"></i>
            <span>Dashboard</span>
          </a>
          <a href="<?php echo $base; ?>/user/analytics.php" class="premium-dropdown-item">
            <i class="fa fa-chart-line"></i>
            <span>Analytics</span>
          </a>
          <a href="<?php echo $base; ?>/user/saved_videos.php" class="premium-dropdown-item">
            <i class="fa fa-bookmark"></i>
            <span>Saved Videos</span>
          </a>
          <a href="<?php echo $base; ?>/user/achievements.php" class="premium-dropdown-item">
            <i class="fa fa-trophy"></i>
            <span>Achievements</span>
          </a>
          <a href="<?php echo $base; ?>/user/settings.php" class="premium-dropdown-item">
            <i class="fa fa-cog"></i>
            <span>Settings</span>
          </a>
          <div class="premium-dropdown-divider"></div>
          <a href="<?php echo $base; ?>/auth/logout.php" class="premium-dropdown-item">
            <i class="fa fa-sign-out-alt"></i>
            <span>Logout</span>
          </a>
        </div>
      </div>
    <?php else: ?>
      <a href="<?php echo $base; ?>/auth/login.php" class="premium-upload-btn premium-ripple">
        <i class="fa fa-sign-in-alt"></i>
        <span>Sign In</span>
      </a>
      <a href="<?php echo $base; ?>/auth/register.php" class="premium-upload-btn premium-ripple" style="background: var(--gradient-secondary);">
        <i class="fa fa-user-plus"></i>
        <span>Sign Up</span>
      </a>
    <?php endif; ?>
  </div>
</nav>

<!-- Mobile Sidebar Overlay -->
<div class="premium-mobile-sidebar-overlay" id="premiumSidebarOverlay"></div>

<!-- Mobile Sidebar -->
<div class="premium-mobile-sidebar" id="premiumMobileSidebar">
  <div class="premium-sidebar-header">
    <a href="<?php echo $base; ?>/index.php" class="premium-logo">
      <div class="premium-logo-icon">
        <i class="fa fa-play"></i>
      </div>
      <span class="premium-logo-text">Rwanda Talent</span>
    </a>
    <button class="premium-sidebar-close" id="premiumSidebarClose">
      <i class="fa fa-times"></i>
    </button>
  </div>
  <nav class="premium-sidebar-nav">
    <a href="<?php echo $base; ?>/index.php" class="premium-sidebar-link <?php echo $navActiveHome; ?>">
      <i class="fa fa-home"></i>
      <span>Home</span>
    </a>
    <a href="<?php echo $base; ?>/videos/explore.php" class="premium-sidebar-link <?php echo $navActiveExplore; ?>">
      <i class="fa fa-compass"></i>
      <span>Explore</span>
    </a>
    <a href="<?php echo $base; ?>/competitions/competitions.php" class="premium-sidebar-link <?php echo $navActiveCompetitions; ?>">
      <i class="fa fa-trophy"></i>
      <span>Competitions</span>
    </a>
    <a href="<?php echo $base; ?>/trending_talents.php" class="premium-sidebar-link">
      <i class="fa fa-fire"></i>
      <span>Trending</span>
    </a>
    <?php if (isLoggedIn()): ?>
      <a href="<?php echo $base; ?>/upload/upload_video.php" class="premium-sidebar-link <?php echo $navActiveUpload; ?>">
        <i class="fa fa-video"></i>
        <span>Upload</span>
      </a>
      <a href="<?php echo $base; ?>/user/profile.php" class="premium-sidebar-link <?php echo $navActiveProfile; ?>">
        <i class="fa fa-user"></i>
        <span>Profile</span>
      </a>
      <a href="<?php echo $base; ?>/user/notifications.php" class="premium-sidebar-link">
        <i class="fa fa-bell"></i>
        <span>Notifications</span>
      </a>
      <a href="<?php echo $base; ?>/chat/messages.php" class="premium-sidebar-link">
        <i class="fa fa-comment-dots"></i>
        <span>Messages</span>
      </a>
    <?php else: ?>
      <a href="<?php echo $base; ?>/auth/login.php" class="premium-sidebar-link">
        <i class="fa fa-sign-in-alt"></i>
        <span>Sign In</span>
      </a>
      <a href="<?php echo $base; ?>/auth/register.php" class="premium-sidebar-link">
        <i class="fa fa-user-plus"></i>
        <span>Sign Up</span>
      </a>
    <?php endif; ?>
  </nav>
</div>

<!-- Mobile Bottom Navigation -->
<nav class="premium-mobile-nav">
  <div class="premium-mobile-nav-items">
    <a href="<?php echo $base; ?>/index.php" class="premium-mobile-nav-item <?php echo $navActiveHome; ?>">
      <i class="fa fa-home"></i>
      <span>Home</span>
    </a>
    <a href="<?php echo $base; ?>/videos/explore.php" class="premium-mobile-nav-item <?php echo $navActiveExplore; ?>">
      <i class="fa fa-compass"></i>
      <span>Explore</span>
    </a>
    <?php if (isLoggedIn()): ?>
      <a href="<?php echo $base; ?>/upload/upload_video.php" class="premium-mobile-nav-item <?php echo $navActiveUpload; ?>">
        <i class="fa fa-plus-circle"></i>
        <span>Upload</span>
      </a>
    <?php else: ?>
      <a href="<?php echo $base; ?>/auth/login.php" class="premium-mobile-nav-item">
        <i class="fa fa-plus-circle"></i>
        <span>Upload</span>
      </a>
    <?php endif; ?>
    <a href="<?php echo $base; ?>/user/profile.php" class="premium-mobile-nav-item <?php echo $navActiveProfile; ?>">
      <i class="fa fa-user"></i>
      <span>Profile</span>
    </a>
  </div>
</nav>

<script>
// Premium Navigation JavaScript
document.addEventListener('DOMContentLoaded', function() {
  // Sticky Navigation
  const premiumNav = document.getElementById('premiumNav');
  window.addEventListener('scroll', function() {
    if (window.scrollY > 50) {
      premiumNav.classList.add('scrolled');
    } else {
      premiumNav.classList.remove('scrolled');
    }
  });

  // Mobile Menu Toggle
  const menuToggle = document.getElementById('premiumMenuToggle');
  const mobileSidebar = document.getElementById('premiumMobileSidebar');
  const sidebarOverlay = document.getElementById('premiumSidebarOverlay');
  const sidebarClose = document.getElementById('premiumSidebarClose');

  function openSidebar() {
    mobileSidebar.classList.add('show');
    sidebarOverlay.classList.add('show');
    document.body.style.overflow = 'hidden';
  }

  function closeSidebar() {
    mobileSidebar.classList.remove('show');
    sidebarOverlay.classList.remove('show');
    document.body.style.overflow = '';
  }

  if (menuToggle) {
    menuToggle.addEventListener('click', openSidebar);
  }

  if (sidebarClose) {
    sidebarClose.addEventListener('click', closeSidebar);
  }

  if (sidebarOverlay) {
    sidebarOverlay.addEventListener('click', closeSidebar);
  }

  // User Dropdown Toggle
  const userAvatarBtn = document.getElementById('premiumUserAvatarBtn');
  const dropdownMenu = document.getElementById('premiumDropdownMenu');

  if (userAvatarBtn && dropdownMenu) {
    userAvatarBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      userAvatarBtn.classList.toggle('active');
      dropdownMenu.classList.toggle('show');
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
      if (!userAvatarBtn.contains(e.target) && !dropdownMenu.contains(e.target)) {
        userAvatarBtn.classList.remove('active');
        dropdownMenu.classList.remove('show');
      }
    });
  }

  // Search Input Clear Button
  const searchInput = document.getElementById('premiumSearchInput');
  const searchClear = document.getElementById('premiumSearchClear');

  if (searchInput && searchClear) {
    searchInput.addEventListener('input', function() {
      if (this.value.length > 0) {
        searchClear.classList.add('show');
      } else {
        searchClear.classList.remove('show');
      }
    });

    searchClear.addEventListener('click', function() {
      searchInput.value = '';
      searchInput.focus();
      searchClear.classList.remove('show');
    });
  }

  <?php if (isLoggedIn()): ?>
  // Load notification count
  var baseUrl = '<?php echo $base; ?>';
  
  function loadNotifCount() {
    fetch(baseUrl + '/ajax/notification.php?action=count')
      .then(function(r){ return r.json(); })
      .then(function(data) {
        var b = document.getElementById('notifBadge');
        var count = parseInt(data.count || 0, 10);
        if (!b) return;
        if (count > 0) {
          b.textContent = count > 99 ? '99+' : count;
          b.classList.add('show');
        } else {
          b.classList.remove('show');
        }
      }).catch(function(){});
  }

  loadNotifCount();
  setInterval(loadNotifCount, 30000);
  <?php endif; ?>
});
</script>
