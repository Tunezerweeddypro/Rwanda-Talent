<?php
// ============================================================
// Rwanda Talent Show – Live Stream Page
// ============================================================

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$userId = (int) $_SESSION['user_id'];
$csrf   = generateCSRF();
$base   = SITE_URL;
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Go Live – impano yawe</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<link href="../assets/css/dashboard.css" rel="stylesheet">
<link href="../assets/css/modern-ui.css" rel="stylesheet">
<style>
body { background: #0f0f0f; padding-top: 56px !important; margin: 0 !important; }
.studio-container { display: flex; min-height: 100vh; margin: 0 !important; }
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
.studio-sidebar.active {
  width: 72px;
}
.studio-sidebar.active .studio-nav-item span {
  display: none;
}
.studio-sidebar.active .studio-nav-item {
  justify-content: center;
  padding: 12px;
}
.studio-sidebar.active .studio-nav-item i {
  width: auto;
}
.studio-main {
  margin-left: 240px;
  flex: 1;
  padding: 20px 24px;
  transition: margin-left 0.3s ease;
  width: calc(100% - 240px);
}
.studio-main.expanded {
  margin-left: 72px;
  width: calc(100% - 72px);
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
.studio-nav-item.active { color: #C9A84C; }
.studio-nav-item.active i { color: #C9A84C; }

@media (max-width: 1200px) {
  .studio-sidebar { width: 72px; }
  .studio-main { margin-left: 72px; width: calc(100% - 72px); }
  .studio-nav-item span { display: none; }
  .studio-nav-item { justify-content: center; padding: 12px; }
  .studio-nav-item i { width: auto; }
}
@media (max-width: 768px) {
  .studio-sidebar { display: none; }
  .studio-main { margin-left: 0; width: 100%; }
}

.page-wrap { margin: 0 !important; padding: 0 !important; }
.page-content { margin: 0 !important; padding: 0 !important; max-width: none !important; }

/* Hide navbar sidebar elements on live page */
.mobile-sidebar { display: none !important; }
.mobile-menu-overlay { display: none !important; }

.live-preview {
  background:#000; border-radius:var(--radius-lg); overflow:hidden;
  aspect-ratio:16/9; display:flex; align-items:center; justify-content:center;
  position:relative;
}
.live-badge {
  position:absolute; top:16px; left:16px;
  background:var(--danger); color:#fff; font-weight:700;
  padding:4px 12px; border-radius:50px; font-size:.85rem;
  display:none;
}
.live-badge.active { display:block; animation:pulse 1.5s infinite; }
@keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.6} }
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
  <div class="studio-main">
    <div class="page-wrap">
      <div class="page-content">
        <div class="mb-4">
          <h2>Go Live<span style="color:var(--gold)">.</span></h2>
          <p style="color:var(--text-muted)">Broadcast your talent to your fans in real time.</p>
        </div>

        <div class="row g-4">
          <div class="col-lg-8">
            <div class="live-preview" id="livePreview">
              <video id="localVideo" autoplay muted playsinline style="width:100%;height:100%;object-fit:cover;display:none;"></video>
              <div id="previewPlaceholder" style="text-align:center;color:var(--text-muted);">
                <i class="fa fa-video fa-3x mb-3" style="color:var(--text-dim)"></i>
                <p>Camera preview will appear here</p>
              </div>
              <span class="live-badge" id="liveBadge">● LIVE</span>
            </div>

            <div class="d-flex gap-3 mt-3">
              <button class="btn-gold" id="startBtn" onclick="startLive()">
                <i class="fa fa-broadcast-tower me-2"></i>Start Live
              </button>
              <button class="btn-outline-gold d-none" id="stopBtn" onclick="stopLive()">
                <i class="fa fa-stop me-2"></i>End Stream
              </button>
            </div>
          </div>

          <div class="col-lg-4">
            <div class="rts-card p-4">
              <h6 class="mb-3">Stream Settings</h6>
              <div class="mb-3">
                <label class="form-label">Stream Title</label>
                <input type="text" class="form-control" id="streamTitle" placeholder="What are you performing?">
              </div>
              <div class="mb-3">
                <label class="form-label">Category</label>
                <select class="form-select" id="streamCategory">
                  <option value="">Select…</option>
                  <option>Music</option>
                  <option>Dance</option>
                  <option>Comedy</option>
                  <option>Poetry</option>
                </select>
              </div>
              <div class="flash-info" style="font-size:.85rem;">
                <i class="fa fa-info-circle me-1"></i>
                Live streaming requires a stable internet connection. Minimum 2 Mbps upload speed recommended.
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<script>
// Let navbar handle the sidebar toggle since we now use yt-studio-sidebar class
document.addEventListener('DOMContentLoaded', function() {
  const sidebar = document.getElementById('studioSidebar');
  const main = document.querySelector('.studio-main');

  // Watch for sidebar active class changes and update main content
  if (sidebar && main) {
    const observer = new MutationObserver(function(mutations) {
      mutations.forEach(function(mutation) {
        if (mutation.attributeName === 'class') {
          if (sidebar.classList.contains('active')) {
            main.classList.add('expanded');
          } else {
            main.classList.remove('expanded');
          }
        }
      });
    });
    observer.observe(sidebar, { attributes: true });
  }
});

let stream = null;

async function startLive() {
  try {
    stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
    const video = document.getElementById('localVideo');
    video.srcObject = stream;
    video.style.display = 'block';
    document.getElementById('previewPlaceholder').style.display = 'none';
    document.getElementById('liveBadge').classList.add('active');
    document.getElementById('startBtn').classList.add('d-none');
    document.getElementById('stopBtn').classList.remove('d-none');
    showFlashMessage('success', 'Live stream started!');
  } catch (err) {
    showFlashMessage('error', 'Camera/microphone access denied. Please allow permissions.');
  }
}

function showFlashMessage(type, msg) {
  var d = document.createElement('div');
  d.className = 'flash-' + type + ' flash-message';
  d.textContent = msg;
  d.style.cssText = 'position:fixed;top:80px;left:50%;transform:translateX(-50%);z-index:99999;padding:12px 24px;border-radius:12px;background:' + (type==='success'?'#1a8a3f':'#cc0030') + ';color:#fff;font-weight:600;box-shadow:0 8px 24px rgba(0,0,0,0.3);';
  document.body.appendChild(d);
  setTimeout(function(){ d.remove(); }, 4000);
}

function stopLive() {
  if (stream) {
    stream.getTracks().forEach(t => t.stop());
    stream = null;
  }
  document.getElementById('localVideo').style.display = 'none';
  document.getElementById('previewPlaceholder').style.display = 'block';
  document.getElementById('liveBadge').classList.remove('active');
  document.getElementById('startBtn').classList.remove('d-none');
  document.getElementById('stopBtn').classList.add('d-none');
  showFlashMessage('info', 'Live stream ended.');
}
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
