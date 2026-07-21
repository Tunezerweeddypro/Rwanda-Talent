<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$GLOBALS['_hide_catbar'] = true;
$base = getSiteBaseUrl();
$categories = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetchAll();
$flash = getFlash();
$csrf  = generateCSRF();
?>
<!DOCTYPE html>
<html lang="<?php echo isset($_SESSION['language']) ? $_SESSION['language'] : 'en'; ?>" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Upload Video - impano yawe</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/upload.css" rel="stylesheet">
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
    <a href="<?php echo $base; ?>/upload/upload_video.php" class="studio-nav-item active">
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
  <div class="container-fluid">

    <!-- Studio Header -->
    <div class="studio-header">
      <h1><i class="fa fa-video me-2 icon-muted"></i>Upload videos</h1>
      <div class="studio-header-actions">
        <button class="btn btn-outline-light btn-sm btn-help"><i class="fa fa-question-circle me-1"></i>Help</button>
      </div>
    </div>
    <div class="studio-content">
      <div class="upload-container">

        <?php if ($flash): ?>
          <div class="flash-<?php echo $flash['type']; ?> mb-4 flash-message"><?php echo sanitize($flash['msg']); ?></div>
        <?php endif; ?>

        <form id="uploadForm" action="process_upload.php" method="POST" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">

          <div class="upload-grid">

            <!-- LEFT: Upload Area -->
            <div class="upload-area">

              <!-- Video Drop Zone -->
              <div class="video-drop-zone" id="videoZone">
                <input type="file" name="video_file" id="videoFile" accept="video/*" style="display:none;" required>
                <div class="drop-icon">
                  <i class="fa fa-cloud-upload-alt"></i>
                </div>
                <div class="drop-title">
                  Drag and drop video files to upload
                </div>
                <div class="drop-subtitle">
                  Your videos will be private until you publish them. MP4, WebM, MOV up to 200MB
                </div>
                <button type="button" class="drop-badge">
                  Select File
                </button>
              </div>

              <!-- Upload Progress -->
              <div class="upload-progress" id="progressWrap">
                <div class="progress-bar-wrap">
                  <div class="progress-bar-fill" id="progressFill"></div>
                </div>
                <div class="progress-info">
                  <span id="progressStatus">Uploading...</span>
                  <span id="progressPct">0%</span>
                </div>
              </div>

              <!-- Thumbnail Section -->
              <div class="thumbnail-section">
                <div class="section-title">
                  <i class="fa fa-image"></i>
                  Thumbnail
                </div>
                <div class="thumbnail-options">
                  <div class="thumb-option" id="thumbUploadBtn">
                    <input type="file" name="thumbnail" id="thumbFile" accept="image/*" style="display:none;">
                    <i class="fa fa-plus"></i>
                    <span>Upload</span>
                  </div>
                </div>
              </div>

            </div>

            <!-- RIGHT: Details Form -->
            <div class="details-panel">

              <!-- Title -->
              <div class="form-group">
                <label for="videoTitle" class="form-label">Title <span class="req">*</span></label>
                <input 
                  type="text" 
                  id="videoTitle" 
                  name="title" 
                  class="form-input" 
                  placeholder="Add a title that describes your video" 
                  required 
                  maxlength="100"
                >
              </div>

              <!-- Description -->
              <div class="form-group">
                <label for="description" class="form-label">Description</label>
                <textarea 
                  id="description" 
                  name="description" 
                  class="form-input" 
                  placeholder="Tell viewers about your video (type @ to mention a channel)"
                  rows="4"
                ></textarea>
              </div>

              <!-- Category -->
              <div class="form-group">
                <label for="category_id" class="form-label">Category <span class="req">*</span></label>
                <select id="category_id" name="category_id" class="form-input" required>
                  <option value="">Select a category</option>
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['category_id']; ?>"><?php echo sanitize($cat['category_name']); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <!-- Hashtags -->
              <div class="form-group">
                <label for="hashtags" class="form-label">Hashtags</label>
                <input 
                  type="text" 
                  id="hashtags" 
                  name="hashtags" 
                  class="form-input" 
                  placeholder="#music #dance #rwanda"
                >
                <div class="hashtag-hint">Add relevant hashtags to make it easier for people to find your video.</div>
              </div>

              <!-- Province -->
              <div class="form-group">
                <label for="province" class="form-label">Province</label>
                <select id="province" name="province" class="form-input">
                  <option value="">Select province...</option>
                  <?php foreach ($PROVINCES as $p): ?>
                    <option value="<?php echo $p; ?>"><?php echo $p; ?></option>
                  <?php endforeach; ?>
                </select>
              </div>

              <!-- Visibility -->
              <div class="form-group">
                <label class="form-label">Visibility</label>
                <div class="visibility-options">
                  <label class="visibility-option selected">
                    <input type="radio" name="visibility" value="public" checked style="display:none;">
                    <div class="visibility-icon">
                      <i class="fa fa-globe"></i>
                    </div>
                    <div class="visibility-text">
                      <div class="visibility-title">Public</div>
                      <div class="visibility-desc">Anyone can search for and view this video</div>
                    </div>
                  </label>
                  <label class="visibility-option">
                    <input type="radio" name="visibility" value="private" style="display:none;">
                    <div class="visibility-icon">
                      <i class="fa fa-lock"></i>
                    </div>
                    <div class="visibility-text">
                      <div class="visibility-title">Private</div>
                      <div class="visibility-desc">Only you can view this video</div>
                    </div>
                  </label>
                </div>
              </div>

              <!-- Content Rules -->
              <div class="form-group">
                <label style="display: flex; align-items: flex-start; gap: 12px; cursor: pointer;">
                  <input type="checkbox" name="content_confirmation" id="contentConfirmation" required style="margin-top: 4px;">
                  <span style="font-size: 0.9rem; color: #fff; line-height: 1.5;">I confirm this video does not violate violence or copyright rules and I own the rights to publish it.</span>
                </label>
                <div class="hashtag-hint">AI will screen your title, description, and hashtags for copyright or violent content before publishing.</div>
              </div>

              <!-- Submit -->
              <button type="submit" class="btn-upload" id="submitBtn">
                <i class="fa fa-upload"></i>
                Upload Video
              </button>

            </div>
          </div>
        </form>

      </div>
    </div>
  </div>
</div>
</div><!-- /main-content -->
</div><!-- /studio-main -->
</div><!-- /studio-container -->

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script src="../assets/js/premium-forms.js"></script>
<script src="../assets/js/upload-video.js"></script>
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
