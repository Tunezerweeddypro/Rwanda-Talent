<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$userId = isLoggedIn() ? (int) $_SESSION['user_id'] : 0;
$GLOBALS['_hide_catbar'] = true;

$stmt = $pdo->prepare('
    SELECT v.video_id, v.title, v.thumbnail, v.video_file, v.views, v.likes_count, v.comments_count, v.duration, v.created_at, v.visibility
    FROM videos v
    WHERE v.user_id = ?
    ORDER BY v.created_at DESC
    LIMIT 50
');
$stmt->execute(array($userId));
$videos = $stmt->fetchAll();
$csrfToken = generateCSRF();

$totalVideos = count($videos);
$totalViews = 0;
$totalLikes = 0;
$totalComments = 0;
foreach ($videos as $video) {
    $totalViews += (int) $video['views'];
    $totalLikes += (int) $video['likes_count'];
    $totalComments += (int) $video['comments_count'];
}

$pageTitle = t('dashboard_title') ? t('dashboard_title') : 'Dashboard';
$base = getSiteBaseUrl();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo sanitize($pageTitle); ?> - impano yawe</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="../assets/css/style.css" rel="stylesheet">
  <link href="../assets/css/dashboard.css" rel="stylesheet">
  <link href="../assets/css/modern-ui.css" rel="stylesheet">
  <style>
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
    .studio-header { margin-bottom: 24px; }
    .studio-header h1 { font-size: 24px; font-weight: 600; color: #fff; margin-bottom: 4px; }
    .studio-header p { color: #aaa; font-size: 14px; }
    .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 32px; }
    .stat-card {
      background: #1a1a1a;
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 12px;
      padding: 20px;
    }
    .stat-label { color: #aaa; font-size: 13px; margin-bottom: 8px; }
    .stat-value { color: #fff; font-size: 28px; font-weight: 600; }
    .video-table { background: #1a1a1a; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; overflow: hidden; }
    .video-table-header {
      display: grid;
      grid-template-columns: 40px 1fr 120px 120px 140px 100px 100px 120px;
      padding: 12px 16px;
      background: #252525;
      border-bottom: 1px solid rgba(255,255,255,0.1);
      font-size: 13px;
      font-weight: 500;
      color: #aaa;
    }
    .video-row {
      display: grid;
      grid-template-columns: 40px 1fr 120px 120px 140px 100px 100px 120px;
      padding: 16px;
      border-bottom: 1px solid rgba(255,255,255,0.05);
      align-items: center;
    }
    .video-row:hover { background: rgba(255,255,255,0.02); }
    .video-title { color: #fff; font-size: 14px; font-weight: 500; }
    .video-meta { color: #aaa; font-size: 12px; }
    .video-visibility { color: #aaa; font-size: 13px; }
    .video-visibility i { margin-right: 4px; }
    .video-stat { color: #fff; font-size: 13px; }
    .video-actions { display: flex; gap: 8px; }
    .action-btn {
      width: 32px;
      height: 32px;
      border: none;
      background: transparent;
      color: #aaa;
      border-radius: 50%;
      cursor: pointer;
      transition: all 0.2s;
    }
    .action-btn:hover { background: rgba(255,255,255,0.1); color: #fff; }
    .rts-dropdown .dropdown-item { color: #000 !important; }
    .rts-dropdown { background: #fff !important; }
    @media (max-width: 1200px) {
      .stats-grid { grid-template-columns: repeat(2, 1fr); }
      .studio-sidebar { width: 72px; }
      .studio-main { margin-left: 72px; }
      .studio-nav-item span { display: none; }
      .studio-nav-item { justify-content: center; padding: 12px; }
      .studio-nav-item i { width: auto; }
    }
    @media (max-width: 768px) {
      .studio-sidebar { display: none; }
      .studio-main { margin-left: 0; }
      .stats-grid { grid-template-columns: 1fr; }
      .video-table-header, .video-row { grid-template-columns: 40px 1fr 100px; }
      .video-table-header > div:nth-child(n+4), .video-row > div:nth-child(n+4) { display: none; }
    }
  </style>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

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
    <a href="<?php echo $base; ?>/user/dashboard.php" class="studio-nav-item active">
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
    <div class="studio-header">
      <h1>Channel Dashboard</h1>
      <p>Overview of your channel performance</p>
    </div>

    <!-- Stats Grid -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-label">Videos</div>
        <div class="stat-value"><?php echo formatCount($totalVideos); ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total Views</div>
        <div class="stat-value"><?php echo formatCount($totalViews); ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Likes</div>
        <div class="stat-value"><?php echo formatCount($totalLikes); ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Comments</div>
        <div class="stat-value"><?php echo formatCount($totalComments); ?></div>
      </div>
    </div>

    <!-- Video Table -->
    <?php if (empty($videos)): ?>
      <div class="stat-card text-center" style="padding: 60px 20px;">
        <i class="fa fa-video-slash" style="font-size: 48px; color: #aaa; margin-bottom: 16px;"></i>
        <h3 style="color: #fff; margin-bottom: 8px;">No videos yet</h3>
        <p style="color: #aaa; margin-bottom: 24px;">Upload your first video to get started</p>
        <a href="<?php echo $base; ?>/upload/upload_video.php" class="btn-gold" style="padding: 12px 24px;">
          <i class="fa fa-plus me-2"></i>Upload Video
        </a>
      </div>
    <?php else: ?>
      <!-- Selection Bar (Hidden by default) -->
      <div id="selectionBar" style="display:none;background:#1a1a1a;padding:16px 24px;border-radius:8px;margin-bottom:16px;align-items:center;justify-content:space-between;position:relative;z-index:100;">
        <div style="display:flex;align-items:center;gap:16px;">
          <span id="selectedCount" style="color:#fff;font-weight:600;">0 selected</span>
          <div style="display:flex;gap:8px;position:relative;">
            <div style="position:relative;">
              <button id="editDropdownBtn" style="background:transparent;border:1px solid rgba(255,255,255,0.3);color:#fff;padding:8px 16px;border-radius:18px;cursor:pointer;font-size:14px;display:flex;align-items:center;gap:6px;">
                Edit <i class="fa fa-chevron-down" style="font-size:10px;"></i>
              </button>
              <div id="editDropdownMenu" style="display:none;position:absolute;top:calc(100% + 8px);left:0;background:#2a2a2a;border:1px solid rgba(255,255,255,0.1);border-radius:8px;min-width:200px;padding:8px 0;z-index:1000;box-shadow:0 4px 20px rgba(0,0,0,0.3);">
                <a href="#" class="edit-dropdown-item" data-field="title" style="display:block;padding:10px 16px;color:#fff;text-decoration:none;font-size:14px;transition:background 0.2s;">Title</a>
                <a href="#" class="edit-dropdown-item" data-field="description" style="display:block;padding:10px 16px;color:#fff;text-decoration:none;font-size:14px;transition:background 0.2s;">Description</a>
                <a href="#" class="edit-dropdown-item" data-field="tags" style="display:block;padding:10px 16px;color:#fff;text-decoration:none;font-size:14px;transition:background 0.2s;">Tags</a>
                <a href="#" class="edit-dropdown-item" data-field="visibility" style="display:block;padding:10px 16px;color:#fff;text-decoration:none;font-size:14px;transition:background 0.2s;">Visibility</a>
                <a href="#" class="edit-dropdown-item" data-field="ai_use" style="display:block;padding:10px 16px;color:#fff;text-decoration:none;font-size:14px;transition:background 0.2s;">AI use</a>
                <a href="#" class="edit-dropdown-item" data-field="audience" style="display:block;padding:10px 16px;color:#fff;text-decoration:none;font-size:14px;transition:background 0.2s;">Audience</a>
                <a href="#" class="edit-dropdown-item" data-field="category" style="display:block;padding:10px 16px;color:#fff;text-decoration:none;font-size:14px;transition:background 0.2s;">Category</a>
                <a href="#" class="edit-dropdown-item" data-field="comments" style="display:block;padding:10px 16px;color:#fff;text-decoration:none;font-size:14px;transition:background 0.2s;">Comments</a>
                <a href="#" class="edit-dropdown-item" data-field="shorts_remixing" style="display:block;padding:10px 16px;color:#fff;text-decoration:none;font-size:14px;transition:background 0.2s;">Shorts remixing</a>
                <a href="#" class="edit-dropdown-item" data-field="video_language" style="display:block;padding:10px 16px;color:#fff;text-decoration:none;font-size:14px;transition:background 0.2s;">Video language</a>
              </div>
            </div>
            <div style="position:relative;">
              <button id="addToPlaylistBtn" style="background:transparent;border:1px solid rgba(255,255,255,0.3);color:#fff;padding:8px 16px;border-radius:18px;cursor:pointer;font-size:14px;display:flex;align-items:center;gap:6px;">
                Add to playlist <i class="fa fa-chevron-down" style="font-size:10px;"></i>
              </button>
              <div id="addToPlaylistMenu" style="display:none;position:absolute;top:calc(100% + 8px);left:0;background:#2a2a2a;border:1px solid rgba(255,255,255,0.1);border-radius:8px;min-width:200px;padding:8px 0;z-index:1000;box-shadow:0 4px 20px rgba(0,0,0,0.3);">
                <div id="playlistList" style="max-height:300px;overflow-y:auto;">
                  <!-- Playlists will be loaded here -->
                </div>
                <div style="border-top:1px solid rgba(255,255,255,0.1);margin-top:8px;padding-top:8px;">
                  <a href="#" id="createNewPlaylist" style="display:block;padding:10px 16px;color:#C9A84C;text-decoration:none;font-size:14px;transition:background 0.2s;">
                    <i class="fa fa-plus"></i> Create new playlist
                  </a>
                </div>
              </div>
            </div>
            <div style="position:relative;">
              <button id="moreActionsBtn" style="background:transparent;border:1px solid rgba(255,255,255,0.3);color:#fff;padding:8px 16px;border-radius:18px;cursor:pointer;font-size:14px;display:flex;align-items:center;gap:6px;">
                More actions <i class="fa fa-chevron-down" style="font-size:10px;"></i>
              </button>
              <div id="moreActionsMenu" style="display:none;position:absolute;top:calc(100% + 8px);right:0;background:#2a2a2a;border:1px solid rgba(255,255,255,0.1);border-radius:8px;min-width:180px;padding:8px 0;z-index:1000;box-shadow:0 4px 20px rgba(0,0,0,0.3);">
                <a href="#" class="more-actions-item" data-action="download" style="display:block;padding:10px 16px;color:#fff;text-decoration:none;font-size:14px;transition:background 0.2s;">Download</a>
                <a href="#" class="more-actions-item" data-action="delete" style="display:block;padding:10px 16px;color:#ff4444;text-decoration:none;font-size:14px;transition:background 0.2s;">Delete video</a>
              </div>
            </div>
          </div>
        </div>
        <div style="display:flex;gap:24px;color:#aaa;font-size:13px;">
          <span><strong style="color:#fff;" id="selectedVideos">0</strong> Videos</span>
          <span><strong style="color:#fff;" id="selectedViews">0</strong> Total Views</span>
          <span><strong style="color:#fff;" id="selectedLikes">0</strong> Likes</span>
          <span><strong style="color:#fff;" id="selectedComments">0</strong> Comments</span>
        </div>
      </div>

      <div class="video-table">
        <div class="video-table-header">
          <div>
            <input type="checkbox" id="selectAll" style="accent-color: #3ea6ff;">
          </div>
          <div>Video</div>
          <div>Visibility</div>
          <div>Restrictions</div>
          <div>Date</div>
          <div>Views</div>
          <div>Comments</div>
          <div>Likes</div>
        </div>
        <?php foreach ($videos as $v): ?>
          <div class="video-row" data-video-id="<?php echo $v['video_id']; ?>" data-views="<?php echo (int)$v['views']; ?>" data-likes="<?php echo (int)$v['likes_count']; ?>" data-comments="<?php echo isset($v['comments_count']) ? (int)$v['comments_count'] : 0; ?>" data-title="<?php echo htmlspecialchars($v['title']); ?>" data-description="<?php echo htmlspecialchars($v['description'] ?? ''); ?>" data-tags="<?php echo htmlspecialchars($v['tags'] ?? ''); ?>" data-visibility="<?php echo htmlspecialchars($v['visibility'] ?? 'public'); ?>" data-ai-use="<?php echo htmlspecialchars($v['ai_use'] ?? ''); ?>" data-audience="<?php echo htmlspecialchars($v['audience'] ?? ''); ?>" data-category="<?php echo htmlspecialchars($v['category'] ?? ''); ?>" data-comments-allowed="<?php echo (int)($v['allow_comments'] ?? 1); ?>" data-shorts-remixing="<?php echo (int)($v['allow_shorts_remixing'] ?? 1); ?>" data-video-language="<?php echo htmlspecialchars($v['video_language'] ?? 'en'); ?>">
            <div>
              <input type="checkbox" class="video-checkbox" style="accent-color: #3ea6ff;">
            </div>
            <div>
              <div class="video-title"><?php echo sanitize($v['title']); ?></div>
              <div class="video-meta"><?php echo $v['duration']; ?></div>
            </div>
            <div class="video-visibility">
              <i class="fa fa-globe"></i> <?php echo ucfirst($v['visibility']); ?>
            </div>
            <div class="video-visibility">
              <?php echo (!empty($v['moderation_status']) && $v['moderation_status'] !== 'approved') ? sanitize($v['moderation_status']) : 'None'; ?>
            </div>
            <div class="video-meta">
              <?php echo date('M d, Y', strtotime($v['created_at'])); ?>
            </div>
            <div class="video-stat"><?php echo formatCount((int)$v['views']); ?></div>
            <div class="video-stat"><?php echo isset($v['comments_count']) ? (int)$v['comments_count'] : 0; ?></div>
            <div class="video-stat">
              <?php
                $likes = (int)$v['likes_count'];
                $views = max(0, (int)$v['views']);
                $like_pct = $views > 0 ? round(($likes / $views) * 100, 1) : 0;
              ?>
              <?php echo $like_pct; ?>%
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Bulk Edit Modal -->
<div id="bulkEditModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);z-index:2000;align-items:center;justify-content:center;">
  <div style="background:#1a1a1a;border-radius:12px;padding:24px;max-width:500px;width:90%;max-height:80vh;overflow-y:auto;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
      <h3 id="modalTitle" style="color:#fff;margin:0;font-size:18px;">Bulk Edit</h3>
      <button id="closeModal" style="background:none;border:none;color:#fff;font-size:24px;cursor:pointer;">&times;</button>
    </div>
    <div id="modalContent">
      <!-- Dynamic form content will be inserted here -->
    </div>
  </div>
</div>

<!-- Create Playlist Modal -->
<div id="createPlaylistModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);z-index:2000;align-items:center;justify-content:center;">
  <div style="background:#1a1a1a;border-radius:12px;padding:24px;max-width:400px;width:90%;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
      <h3 style="color:#fff;margin:0;font-size:18px;">Create New Playlist</h3>
      <button id="closePlaylistModal" style="background:none;border:none;color:#fff;font-size:24px;cursor:pointer;">&times;</button>
    </div>
    <div style="margin-bottom:16px;">
      <label style="color:#fff;display:block;margin-bottom:8px;">Playlist Name</label>
      <input type="text" id="playlistNameInput" style="width:100%;padding:12px;background:#2a2a2a;border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;" placeholder="Enter playlist name">
    </div>
    <div style="display:flex;gap:12px;justify-content:flex-end;">
      <button id="cancelPlaylist" style="background:transparent;border:1px solid rgba(255,255,255,0.3);color:#fff;padding:10px 20px;border-radius:8px;cursor:pointer;">Cancel</button>
      <button id="savePlaylist" style="background:#C9A84C;border:none;color:#000;padding:10px 20px;border-radius:8px;cursor:pointer;font-weight:600;">Create</button>
    </div>
  </div>
</div>

<!-- Toast Notifications -->
<div id="toastContainer" style="position:fixed;bottom:24px;right:24px;z-index:3000;display:flex;flex-direction:column;gap:12px;"></div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<script>
// Toast notification function
function showToast(message, type = 'success', top = false) {
  const toastContainer = document.getElementById('toastContainer');
  if (!toastContainer) return;

  const toast = document.createElement('div');
  const bgColor = type === 'success' ? '#4CAF50' : type === 'error' ? '#f44336' : '#2196F3';
  const icon = type === 'success' ? '✓' : type === 'error' ? '✕' : 'ℹ';
  
  // Update container position based on top parameter
  if (top) {
    toastContainer.style.top = '50%';
    toastContainer.style.left = '50%';
    toastContainer.style.transform = 'translate(-50%, -50%)';
    toastContainer.style.bottom = 'auto';
    toastContainer.style.right = 'auto';
  } else {
    toastContainer.style.bottom = '24px';
    toastContainer.style.top = 'auto';
    toastContainer.style.left = 'auto';
    toastContainer.style.transform = 'none';
    toastContainer.style.right = '24px';
  }
  
  toast.style.cssText = `
    background: ${bgColor};
    color: #fff;
    padding: 16px 20px;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 300px;
    animation: slideIn 0.3s ease;
    font-size: 14px;
  `;
  
  toast.innerHTML = `<span style="font-weight:600;font-size:18px;">${icon}</span><span>${message}</span>`;
  
  toastContainer.appendChild(toast);
  
  setTimeout(() => {
    toast.style.animation = 'slideOut 0.3s ease';
    setTimeout(() => toast.remove(), 300);
  }, 3000);
}

// Add toast animations
const style = document.createElement('style');
style.textContent = `
  @keyframes slideIn {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
  }
  @keyframes slideOut {
    from { transform: translateX(0); opacity: 1; }
    to { transform: translateX(100%); opacity: 0; }
  }
`;
document.head.appendChild(style);

  // Video selection functionality
  const selectAll = document.getElementById('selectAll');
  const selectionBar = document.getElementById('selectionBar');
  const selectedCount = document.getElementById('selectedCount');
  const selectedVideos = document.getElementById('selectedVideos');
  const selectedViews = document.getElementById('selectedViews');
  const selectedLikes = document.getElementById('selectedLikes');
  const selectedComments = document.getElementById('selectedComments');

  function updateSelection() {
    const videoCheckboxes = document.querySelectorAll('.video-checkbox');
    const checked = document.querySelectorAll('.video-checkbox:checked');
    const count = checked.length;

    console.log('Selection update:', count, 'videos selected');
    console.log('Selection bar element:', selectionBar);

    if (count > 0) {
      selectionBar.style.display = 'flex';
      selectedCount.textContent = count + ' selected';

      let totalViews = 0;
      let totalLikes = 0;
      let totalComments = 0;

      checked.forEach(checkbox => {
        const row = checkbox.closest('.video-row');
        totalViews += parseInt(row.dataset.views) || 0;
        totalLikes += parseInt(row.dataset.likes) || 0;
        totalComments += parseInt(row.dataset.comments) || 0;
      });

      selectedVideos.textContent = count;
      selectedViews.textContent = formatCount(totalViews);
      selectedLikes.textContent = formatCount(totalLikes);
      selectedComments.textContent = formatCount(totalComments);
    } else {
      selectionBar.style.display = 'none';
    }

    if (selectAll) {
      selectAll.checked = count === videoCheckboxes.length && count > 0;
    }
  }

  function formatCount(num) {
    if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
    if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
    return num.toString();
  }

  // Attach event listeners dynamically
  function attachCheckboxListeners() {
    const videoCheckboxes = document.querySelectorAll('.video-checkbox');
    console.log('Found', videoCheckboxes.length, 'video checkboxes');

    videoCheckboxes.forEach(checkbox => {
      checkbox.removeEventListener('change', updateSelection);
      checkbox.addEventListener('change', updateSelection);
    });

    if (selectAll) {
      selectAll.removeEventListener('change', handleSelectAll);
      selectAll.addEventListener('change', handleSelectAll);
    }
  }

  function handleSelectAll() {
    const videoCheckboxes = document.querySelectorAll('.video-checkbox');
    videoCheckboxes.forEach(checkbox => {
      checkbox.checked = this.checked;
    });
    updateSelection();
  }

  // Initial attachment
  attachCheckboxListeners();

  // Add to playlist dropdown functionality
  const addToPlaylistBtn = document.getElementById('addToPlaylistBtn');
  const addToPlaylistMenu = document.getElementById('addToPlaylistMenu');
  const playlistList = document.getElementById('playlistList');
  const createNewPlaylist = document.getElementById('createNewPlaylist');

  if (addToPlaylistBtn && addToPlaylistMenu) {
    addToPlaylistBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      addToPlaylistMenu.style.display = addToPlaylistMenu.style.display === 'block' ? 'none' : 'block';
      
      // Load playlists when opening dropdown
      if (addToPlaylistMenu.style.display === 'block') {
        loadPlaylists();
      }
    });

    document.addEventListener('click', function() {
      addToPlaylistMenu.style.display = 'none';
    });

    addToPlaylistMenu.addEventListener('click', function(e) {
      e.stopPropagation();
    });

    createNewPlaylist.addEventListener('click', function(e) {
      e.preventDefault();
      showCreatePlaylistModal();
    });
  }

  function loadPlaylists() {
    fetch('get_user_playlists.php')
      .then(response => response.json())
      .then(data => {
        if (data.success && data.playlists.length > 0) {
          playlistList.innerHTML = data.playlists.map(playlist => `
            <a href="#" class="playlist-item" data-playlist-id="${playlist.playlist_id}" style="display:block;padding:10px 16px;color:#fff;text-decoration:none;font-size:14px;transition:background 0.2s;">
              ${sanitize(playlist.name)}
            </a>
          `).join('');

          // Add click handlers to playlist items
          document.querySelectorAll('.playlist-item').forEach(item => {
            item.addEventListener('click', function(e) {
              e.preventDefault();
              const playlistId = this.dataset.playlistId;
              const checked = document.querySelectorAll('.video-checkbox:checked');
              const videoIds = Array.from(checked).map(cb => cb.closest('.video-row').dataset.videoId);
              
              if (videoIds.length > 0) {
                addToPlaylist(playlistId, videoIds);
              }
              addToPlaylistMenu.style.display = 'none';
            });

            item.addEventListener('mouseenter', function() {
              this.style.background = 'rgba(255,255,255,0.1)';
            });

            item.addEventListener('mouseleave', function() {
              this.style.background = 'transparent';
            });
          });
        } else {
          playlistList.innerHTML = '<div style="padding:16px;color:#aaa;font-size:13px;">No playlists yet</div>';
        }
      })
      .catch(err => {
        console.error('Error loading playlists:', err);
        playlistList.innerHTML = '<div style="padding:16px;color:#aaa;font-size:13px;">Error loading playlists</div>';
      });
  }

  function addToPlaylist(playlistId, videoIds) {
    const formData = new FormData();
    formData.append('playlist_id', playlistId);
    formData.append('video_ids', JSON.stringify(videoIds));

    fetch('add_to_playlist.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        showToast('Successfully added ' + data.added + ' video(s) to playlist', 'success');
      } else {
        showToast('Error: ' + data.message, 'error');
      }
    })
    .catch(err => {
      showToast('Error adding to playlist', 'error');
      console.error(err);
    });
  }

  function showCreatePlaylistModal() {
    const createPlaylistModal = document.getElementById('createPlaylistModal');
    const playlistNameInput = document.getElementById('playlistNameInput');
    
    console.log('Opening playlist modal');
    
    if (createPlaylistModal && playlistNameInput) {
      playlistNameInput.value = '';
      createPlaylistModal.style.display = 'flex';
      playlistNameInput.focus();
    } else {
      console.error('Modal elements not found');
    }
  }

  function hideCreatePlaylistModal() {
    const createPlaylistModal = document.getElementById('createPlaylistModal');
    if (createPlaylistModal) {
      createPlaylistModal.style.display = 'none';
    }
  }

  // Create playlist modal event listeners
  const closePlaylistModal = document.getElementById('closePlaylistModal');
  const cancelPlaylist = document.getElementById('cancelPlaylist');
  const savePlaylist = document.getElementById('savePlaylist');
  const createPlaylistModal = document.getElementById('createPlaylistModal');
  const playlistNameInput = document.getElementById('playlistNameInput');

  console.log('Playlist modal elements:', { closePlaylistModal, cancelPlaylist, savePlaylist, createPlaylistModal, playlistNameInput });

  if (closePlaylistModal) {
    closePlaylistModal.addEventListener('click', hideCreatePlaylistModal);
  }
  
  if (cancelPlaylist) {
    cancelPlaylist.addEventListener('click', hideCreatePlaylistModal);
  }
  
  if (savePlaylist) {
    savePlaylist.addEventListener('click', function() {
      const playlistName = playlistNameInput ? playlistNameInput.value.trim() : '';
      
      console.log('Saving playlist:', playlistName);
      
      if (playlistName) {
        const formData = new FormData();
        formData.append('name', playlistName);

        fetch('create_playlist.php', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            showToast('Playlist created successfully', 'success');
            hideCreatePlaylistModal();
            // Reload playlists
            loadPlaylists();
          } else {
            showToast('Error: ' + data.message, 'error');
          }
        })
        .catch(err => {
          showToast('Error creating playlist', 'error');
          console.error(err);
        });
      } else {
        showToast('Please enter a playlist name', 'error');
      }
    });
  }

  // Close modal when clicking outside
  if (createPlaylistModal) {
    createPlaylistModal.addEventListener('click', function(e) {
      if (e.target === this) {
        hideCreatePlaylistModal();
      }
    });
  }

  // Allow Enter key to submit
  if (playlistNameInput) {
    playlistNameInput.addEventListener('keypress', function(e) {
      if (e.key === 'Enter') {
        if (savePlaylist) savePlaylist.click();
      }
    });
  }

  function sanitize(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  // More actions dropdown functionality
  const moreActionsBtn = document.getElementById('moreActionsBtn');
  const moreActionsMenu = document.getElementById('moreActionsMenu');
  const moreActionsItems = document.querySelectorAll('.more-actions-item');

  if (moreActionsBtn && moreActionsMenu) {
    moreActionsBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      moreActionsMenu.style.display = moreActionsMenu.style.display === 'block' ? 'none' : 'block';
    });

    moreActionsItems.forEach(item => {
      item.addEventListener('click', function(e) {
        e.preventDefault();
        const action = this.dataset.action;
        const checked = document.querySelectorAll('.video-checkbox:checked');
        const videoIds = Array.from(checked).map(cb => cb.closest('.video-row').dataset.videoId);
        
        if (videoIds.length > 0) {
          handleMoreAction(action, videoIds);
        }
        moreActionsMenu.style.display = 'none';
      });

      item.addEventListener('mouseenter', function() {
        this.style.background = 'rgba(255,255,255,0.1)';
      });

      item.addEventListener('mouseleave', function() {
        this.style.background = 'transparent';
      });
    });

    document.addEventListener('click', function() {
      moreActionsMenu.style.display = 'none';
    });

    moreActionsMenu.addEventListener('click', function(e) {
      e.stopPropagation();
    });
  }

  function handleMoreAction(action, videoIds) {
    if (action === 'download') {
      // Download videos
      if (videoIds.length === 1) {
        window.open('download_video.php?video_id=' + videoIds[0], '_blank');
      } else {
        showToast('Bulk download not yet implemented. Please download videos individually.', 'info');
      }
    } else if (action === 'delete') {
      // Delete videos
      if (confirm('Are you sure you want to delete ' + videoIds.length + ' video(s)? This action cannot be undone.')) {
        const formData = new FormData();
        formData.append('video_ids', JSON.stringify(videoIds));

        fetch('delete_videos.php', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            showToast('Successfully deleted ' + data.deleted + ' video(s)', 'success', true);
            location.reload();
          } else {
            showToast('Error: ' + data.message, 'error', true);
          }
        })
        .catch(err => {
          showToast('Error deleting videos', 'error', true);
          console.error(err);
        });
      }
    }
  }

  // Edit dropdown functionality
  const editDropdownBtn = document.getElementById('editDropdownBtn');
  const editDropdownMenu = document.getElementById('editDropdownMenu');
  const editDropdownItems = document.querySelectorAll('.edit-dropdown-item');

  if (editDropdownBtn && editDropdownMenu) {
    editDropdownBtn.addEventListener('click', function(e) {
      e.stopPropagation();
      editDropdownMenu.style.display = editDropdownMenu.style.display === 'block' ? 'none' : 'block';
    });

    editDropdownItems.forEach(item => {
      item.addEventListener('click', function(e) {
        e.preventDefault();
        const field = this.dataset.field;
        const checked = document.querySelectorAll('.video-checkbox:checked');
        const videoIds = Array.from(checked).map(cb => cb.closest('.video-row').dataset.videoId);
        
        if (videoIds.length > 0) {
          showBulkEditModal(field, videoIds);
        }
        editDropdownMenu.style.display = 'none';
      });

      item.addEventListener('mouseenter', function() {
        this.style.background = 'rgba(255,255,255,0.1)';
      });

      item.addEventListener('mouseleave', function() {
        this.style.background = 'transparent';
      });
    });

    document.addEventListener('click', function() {
      editDropdownMenu.style.display = 'none';
    });

    editDropdownMenu.addEventListener('click', function(e) {
      e.stopPropagation();
    });
  }

  // Modal functionality
  const bulkEditModal = document.getElementById('bulkEditModal');
  const modalTitle = document.getElementById('modalTitle');
  const modalContent = document.getElementById('modalContent');
  const closeModal = document.getElementById('closeModal');

  function showBulkEditModal(field, videoIds) {
    const fieldLabels = {
      'title': 'Title',
      'description': 'Description',
      'tags': 'Tags',
      'visibility': 'Visibility',
      'ai_use': 'AI Use',
      'audience': 'Audience',
      'category': 'Category',
      'comments': 'Comments',
      'shorts_remixing': 'Shorts Remixing',
      'video_language': 'Video Language'
    };

    // Get first selected video's data for pre-filling
    const firstVideoRow = document.querySelector(`.video-row[data-video-id="${videoIds[0]}"]`);
    let currentValue = '';
    
    if (firstVideoRow) {
      const dataAttrMap = {
        'title': 'data-title',
        'description': 'data-description',
        'tags': 'data-tags',
        'visibility': 'data-visibility',
        'ai_use': 'data-ai-use',
        'audience': 'data-audience',
        'category': 'data-category',
        'comments': 'data-comments-allowed',
        'shorts_remixing': 'data-shorts-remixing',
        'video_language': 'data-video-language'
      };
      currentValue = firstVideoRow.getAttribute(dataAttrMap[field]) || '';
    }

    modalTitle.textContent = 'Bulk Edit: ' + fieldLabels[field];
    
    let formHTML = '<p style="color:#aaa;margin-bottom:16px;">Editing ' + videoIds.length + ' video(s)</p>';
    
    switch(field) {
      case 'title':
        formHTML += `
          <div style="margin-bottom:16px;">
            <label style="color:#fff;display:block;margin-bottom:8px;">New Title</label>
            <input type="text" id="bulkEditValue" style="width:100%;padding:12px;background:#2a2a2a;border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;" placeholder="Enter new title" value="${currentValue}">
          </div>
        `;
        break;
      case 'description':
        formHTML += `
          <div style="margin-bottom:16px;">
            <label style="color:#fff;display:block;margin-bottom:8px;">New Description</label>
            <textarea id="bulkEditValue" rows="4" style="width:100%;padding:12px;background:#2a2a2a;border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;resize:vertical;" placeholder="Enter new description">${currentValue}</textarea>
          </div>
        `;
        break;
      case 'tags':
        formHTML += `
          <div style="margin-bottom:16px;">
            <label style="color:#fff;display:block;margin-bottom:8px;">Tags (comma separated)</label>
            <input type="text" id="bulkEditValue" style="width:100%;padding:12px;background:#2a2a2a;border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;" placeholder="tag1, tag2, tag3" value="${currentValue}">
          </div>
        `;
        break;
      case 'visibility':
        formHTML += `
          <div style="margin-bottom:16px;">
            <label style="color:#fff;display:block;margin-bottom:8px;">Visibility</label>
            <select id="bulkEditValue" style="width:100%;padding:12px;background:#2a2a2a;border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;">
              <option value="public" ${currentValue === 'public' ? 'selected' : ''}>Public</option>
              <option value="private" ${currentValue === 'private' ? 'selected' : ''}>Private</option>
              <option value="unlisted" ${currentValue === 'unlisted' ? 'selected' : ''}>Unlisted</option>
            </select>
          </div>
        `;
        break;
      case 'ai_use':
        formHTML += `
          <div style="margin-bottom:16px;">
            <label style="color:#fff;display:block;margin-bottom:8px;">AI Use</label>
            <select id="bulkEditValue" style="width:100%;padding:12px;background:#2a2a2a;border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;">
              <option value="yes" ${currentValue === 'yes' ? 'selected' : ''}>Yes</option>
              <option value="no" ${currentValue === 'no' ? 'selected' : ''}>No</option>
            </select>
          </div>
        `;
        break;
      case 'audience':
        formHTML += `
          <div style="margin-bottom:16px;">
            <label style="color:#fff;display:block;margin-bottom:8px;">Audience</label>
            <select id="bulkEditValue" style="width:100%;padding:12px;background:#2a2a2a;border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;">
              <option value="everyone" ${currentValue === 'everyone' ? 'selected' : ''}>Everyone</option>
              <option value="adults" ${currentValue === 'adults' ? 'selected' : ''}>Adults</option>
              <option value="kids" ${currentValue === 'kids' ? 'selected' : ''}>Kids</option>
            </select>
          </div>
        `;
        break;
      case 'category':
        formHTML += `
          <div style="margin-bottom:16px;">
            <label style="color:#fff;display:block;margin-bottom:8px;">Category</label>
            <select id="bulkEditValue" style="width:100%;padding:12px;background:#2a2a2a;border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;">
              <option value="music" ${currentValue === 'music' ? 'selected' : ''}>Music</option>
              <option value="dance" ${currentValue === 'dance' ? 'selected' : ''}>Dance</option>
              <option value="comedy" ${currentValue === 'comedy' ? 'selected' : ''}>Comedy</option>
              <option value="poetry" ${currentValue === 'poetry' ? 'selected' : ''}>Poetry</option>
              <option value="drama" ${currentValue === 'drama' ? 'selected' : ''}>Drama</option>
              <option value="sports" ${currentValue === 'sports' ? 'selected' : ''}>Sports</option>
            </select>
          </div>
        `;
        break;
      case 'comments':
        formHTML += `
          <div style="margin-bottom:16px;">
            <label style="color:#fff;display:block;margin-bottom:8px;">Allow Comments</label>
            <select id="bulkEditValue" style="width:100%;padding:12px;background:#2a2a2a;border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;">
              <option value="1" ${currentValue === '1' ? 'selected' : ''}>Yes</option>
              <option value="0" ${currentValue === '0' ? 'selected' : ''}>No</option>
            </select>
          </div>
        `;
        break;
      case 'shorts_remixing':
        formHTML += `
          <div style="margin-bottom:16px;">
            <label style="color:#fff;display:block;margin-bottom:8px;">Allow Shorts Remixing</label>
            <select id="bulkEditValue" style="width:100%;padding:12px;background:#2a2a2a;border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;">
              <option value="1" ${currentValue === '1' ? 'selected' : ''}>Yes</option>
              <option value="0" ${currentValue === '0' ? 'selected' : ''}>No</option>
            </select>
          </div>
        `;
        break;
      case 'video_language':
        formHTML += `
          <div style="margin-bottom:16px;">
            <label style="color:#fff;display:block;margin-bottom:8px;">Video Language</label>
            <select id="bulkEditValue" style="width:100%;padding:12px;background:#2a2a2a;border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;">
              <option value="en" ${currentValue === 'en' ? 'selected' : ''}>English</option>
              <option value="fr" ${currentValue === 'fr' ? 'selected' : ''}>French</option>
              <option value="rw" ${currentValue === 'rw' ? 'selected' : ''}>Kinyarwanda</option>
              <option value="sw" ${currentValue === 'sw' ? 'selected' : ''}>Swahili</option>
            </select>
          </div>
        `;
        break;
      default:
        formHTML += `
          <div style="margin-bottom:16px;">
            <label style="color:#fff;display:block;margin-bottom:8px;">Value</label>
            <input type="text" id="bulkEditValue" style="width:100%;padding:12px;background:#2a2a2a;border:1px solid rgba(255,255,255,0.1);border-radius:8px;color:#fff;" placeholder="Enter value" value="${currentValue}">
          </div>
        `;
    }

    formHTML += `
      <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:20px;">
        <button id="cancelBulkEdit" style="background:transparent;border:1px solid rgba(255,255,255,0.3);color:#fff;padding:10px 20px;border-radius:8px;cursor:pointer;">Cancel</button>
        <button id="saveBulkEdit" style="background:#C9A84C;border:none;color:#000;padding:10px 20px;border-radius:8px;cursor:pointer;font-weight:600;">Save Changes</button>
      </div>
    `;

    modalContent.innerHTML = formHTML;
    bulkEditModal.style.display = 'flex';

    // Store current field and video IDs
    bulkEditModal.dataset.field = field;
    bulkEditModal.dataset.videoIds = JSON.stringify(videoIds);

    // Attach event listeners
    document.getElementById('cancelBulkEdit').addEventListener('click', hideBulkEditModal);
    document.getElementById('saveBulkEdit').addEventListener('click', function() {
      saveBulkEdit(field, videoIds);
    });
  }

  function hideBulkEditModal() {
    bulkEditModal.style.display = 'none';
  }

  function saveBulkEdit(field, videoIds) {
    const value = document.getElementById('bulkEditValue').value;
    
    // Send AJAX request to update videos
    const formData = new FormData();
    formData.append('field', field);
    formData.append('value', value);
    formData.append('video_ids', JSON.stringify(videoIds));

    fetch('bulk_edit_videos.php', {
      method: 'POST',
      body: formData
    })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        showToast('Successfully updated ' + data.updated + ' video(s)', 'success');
        hideBulkEditModal();
        location.reload();
      } else {
        showToast('Error: ' + data.message, 'error');
      }
    })
    .catch(err => {
      showToast('Error updating videos', 'error');
      console.error(err);
    });
  }

  if (closeModal) {
    closeModal.addEventListener('click', hideBulkEditModal);
  }

  bulkEditModal.addEventListener('click', function(e) {
    if (e.target === bulkEditModal) {
      hideBulkEditModal();
    }
  });
});
</script>
</body>
</html>
