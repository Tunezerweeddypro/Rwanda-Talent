<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/../config/config.php';

$currentPage = basename($_SERVER['PHP_SELF']);
$sess_image  = isset($_SESSION['profile_image']) ? $_SESSION['profile_image'] : 'default.png';
$sess_name   = isset($_SESSION['full_name'])     ? $_SESSION['full_name']     : 'User';
$sess_user   = isset($_SESSION['username'])      ? $_SESSION['username']      : '';
$sess_role   = isset($_SESSION['role'])          ? $_SESSION['role']          : 'user';
$base        = SITE_URL;

// Check if this is dashboard page and set collapsed by default
$isDashboard = ($currentPage === 'dashboard.php');
$sidebarClass = $isDashboard ? 'rts-sidebar collapsed' : 'rts-sidebar';

function sidebarLink($href, $icon, $label, $current) {
    $page   = basename($href);
    $active = ($page === $current) ? 'active' : '';
    return "<a href='$href' class='sb-link $active'>
              <i class='$icon'></i>
              <span>$label</span>
            </a>";
}
?>
<aside class="<?php echo $sidebarClass; ?>">

  <!-- Brand -->
  <div class="sb-brand"><?php echo sanitize(SITE_NAME); ?></div>

  <!-- User card -->
  <div class="sb-user">
    <img src="<?php echo $base; ?>/assets/images/users/<?php echo sanitize($sess_image); ?>"
         class="sb-avatar" alt=""
         onerror="this.src='<?php echo $base; ?>/assets/images/default/avatar.png'">
    <div class="sb-user-info">
      <div class="sb-name"><?php echo sanitize($sess_name); ?></div>
      <div class="sb-role"><?php echo ucfirst(sanitize($sess_role)); ?></div>
    </div>
  </div>

  <!-- Nav links -->
  <?php
    $showProfileLink = true;
    if ($currentPage === 'profile.php') {
        $showProfileLink = true;
        if (isset($_GET['id']) && isLoggedIn() && (int)$_GET['id'] !== (int)$_SESSION['user_id']) {
            $showProfileLink = false;
        }
        if ($showProfileLink && isset($_GET['username']) && isLoggedIn() && sanitize($_GET['username']) !== $_SESSION['username']) {
            $showProfileLink = false;
        }
    }
  ?>
  <nav class="sb-nav">
    <?php echo sidebarLink($base.'/user/dashboard.php',           'fa-solid fa-gauge-high',   'Dashboard',    $currentPage); ?>
    <?php echo sidebarLink($base.'/user/analytics.php',           'fa-solid fa-chart-line',   'Analytics',    $currentPage); ?>
    <?php if (!in_array($currentPage, array('dashboard.php','competitions.php','saved_videos.php','achievements.php','settings.php','analytics.php'))): ?>
      <?php if ($showProfileLink): ?>
        <?php echo sidebarLink($base.'/user/profile.php',             'fa-regular fa-user',       'Profile',      $currentPage); ?>
      <?php endif; ?>
      <?php echo sidebarLink($base.'/upload/upload_video.php',      'fa-solid fa-upload',       'Upload Video', $currentPage); ?>
    <?php endif; ?>
    <?php echo sidebarLink($base.'/competitions/competitions.php','fa-solid fa-trophy',       'Competitions', $currentPage); ?>
    <?php echo sidebarLink($base.'/user/saved_videos.php',        'fa-regular fa-bookmark',   'Save',         $currentPage); ?>
    <?php echo sidebarLink($base.'/user/achievements.php',        'fa-solid fa-medal',        'Achievements', $currentPage); ?>
    <?php echo sidebarLink($base.'/user/settings.php',            'fa-solid fa-gear',         'Settings',     $currentPage); ?>
  </nav>

  <!-- Logout pinned to bottom -->
  <div class="sb-footer">
    <a href="<?php echo $base; ?>/auth/logout.php" class="sb-link sb-logout">
      <i class="fa-solid fa-right-from-bracket"></i>
      <span>Logout</span>
    </a>
  </div>

</aside>

<style>
/* ── Sidebar ─────────────────────────────────────────────── */
.rts-sidebar {
  width: 240px;
  min-height: 100vh;
  height: 100%;
  position: fixed;
  left: 0; top: 64px;
  background: #111111;
  display: flex;
  flex-direction: column;
  z-index: 900;
  overflow-y: auto;
  border-right: 1px solid rgba(255,255,255,0.06);
}

.sb-brand {
  font-size: 1.8rem;
  font-weight: 900;
  color: #C9A84C;
  padding: 22px 20px 18px;
  letter-spacing: -1px;
}

.sb-user {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 20px 18px;
  border-bottom: 1px solid rgba(255,255,255,0.06);
  margin-bottom: 8px;
}

.sb-avatar {
  width: 42px;
  height: 42px;
  border-radius: 50%;
  object-fit: cover;
  border: 2px solid #C9A84C;
  flex-shrink: 0;
}

.sb-user-info { min-width: 0; }

.sb-name {
  font-weight: 700;
  font-size: 0.88rem;
  color: #f0f0f0;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.sb-role {
  font-size: 0.75rem;
  color: #C9A84C;
  text-transform: capitalize;
  margin-top: 1px;
}

.sb-nav {
  flex: 1;
  padding: 4px 10px;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.sb-link {
  display: flex;
  align-items: center;
  gap: 13px;
  padding: 11px 12px;
  border-radius: 8px;
  color: #888;
  font-size: 0.88rem;
  font-weight: 500;
  text-decoration: none;
  transition: all 0.18s ease;
  white-space: nowrap;
}

.sb-link i {
  width: 18px;
  text-align: center;
  font-size: 0.9rem;
  flex-shrink: 0;
}

.sb-link:hover {
  background: rgba(201,168,76,0.10);
  color: #f0f0f0;
}

.sb-link.active {
  background: rgba(201,168,76,0.15);
  color: #C9A84C;
  font-weight: 600;
}

.sb-link.active i { color: #C9A84C; }

.sb-footer {
  padding: 10px;
  border-top: 1px solid rgba(255,255,255,0.06);
  margin-top: auto;
}

.sb-logout {
  color: #e74c3c !important;
}

.sb-logout:hover {
  background: rgba(231,76,60,0.10) !important;
  color: #e74c3c !important;
}

/* Pages that use sidebar push content right */
.page-wrap { display: flex; min-height: 100vh; }
.page-content { margin-left: 220px; flex: 1; padding: 16px 24px; overflow-y: auto; }

/* Collapsed sidebar state - icons only */
.rts-sidebar.collapsed {
  width: 72px;
}

.rts-sidebar.collapsed .sb-brand,
.rts-sidebar.collapsed .sb-user-info {
  display: none;
}

.rts-sidebar.collapsed .sb-user {
  justify-content: center;
  padding: 14px 0;
}

.rts-sidebar.collapsed .sb-avatar {
  margin: 0;
}

.rts-sidebar.collapsed .sb-link {
  justify-content: center;
  padding: 11px 0;
}

.rts-sidebar.collapsed .sb-link span {
  display: none;
}

.rts-sidebar.collapsed ~ .page-content {
  margin-left: 72px;
}

@media (max-width: 991px) {
  .rts-sidebar { transform: translateX(-100%); transition: transform 0.3s ease; }
  .rts-sidebar.open { transform: translateX(0); }
  .page-content { margin-left: 0; }
}
</style>
