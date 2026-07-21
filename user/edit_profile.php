<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$userId = (int) $_SESSION['user_id'];
$stmt   = $pdo->prepare('SELECT user_id, full_name, username, email, phone, profile_image, cover_image, bio, gender, province, district, support_phone, website_link, facebook_link, instagram_link, youtube_link, tiktok_link, followers_count, following_count, total_likes, account_status, role, language, created_at FROM users WHERE user_id = ? LIMIT 1');
$stmt->execute(array($userId));
$user   = $stmt->fetch();

$errors  = array();
$success = '';
$GLOBALS['_hide_catbar'] = true;

// Get section from URL
$section = isset($_GET['section']) ? sanitize($_GET['section']) : '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!verifyCSRF($csrf_token)) {
        $errors[] = 'Invalid request.';
    } else {
        $action = isset($_POST['action']) ? sanitize($_POST['action']) : '';
        
        if ($action === 'basic') {
            // Update basic info only
            $full_name = sanitize(isset($_POST['full_name']) ? $_POST['full_name'] : '');
            $username  = sanitize(isset($_POST['username']) ? $_POST['username'] : '');
            $bio       = sanitize(isset($_POST['bio']) ? $_POST['bio'] : '');
            $province  = sanitize(isset($_POST['province']) ? $_POST['province'] : '');
            $gender    = sanitize(isset($_POST['gender']) ? $_POST['gender'] : '');
            $support_phone = sanitize(isset($_POST['support_phone']) ? $_POST['support_phone'] : '');
            $website_link_raw = isset($_POST['website_link']) ? trim($_POST['website_link']) : '';
            $website_link  = sanitize($website_link_raw);

            if (empty($full_name)) $errors[] = 'Full name is required.';
            if (empty($username))  $errors[] = 'Username is required.';
            if ($website_link_raw !== '' && !filter_var($website_link_raw, FILTER_VALIDATE_URL)) {
                $errors[] = 'Website URL is not valid.';
            }
            if ($gender !== '' && !in_array($gender, array('male','female','other'), true)) {
                $gender = '';
            }
            if ($province !== '' && isset($PROVINCES) && is_array($PROVINCES) && !in_array($province, $PROVINCES, true)) {
                $province = '';
            }

            if (empty($errors)) {
                $chk = $pdo->prepare('SELECT user_id FROM users WHERE username = ? AND user_id != ? LIMIT 1');
                $chk->execute(array($username, $userId));
                if ($chk->fetch()) $errors[] = 'Username already taken.';
            }

            if (empty($errors)) {
                $pdo->prepare('UPDATE users SET full_name=?,username=?,bio=?,province=?,gender=?,support_phone=?,website_link=? WHERE user_id=?')
                    ->execute(array($full_name,$username,$bio,$province,$gender,$support_phone,$website_link,$userId));
                
                $_SESSION['username'] = $username;
                $_SESSION['full_name'] = $full_name;
                $success = 'Basic info updated successfully!';
                $stmt->execute(array($userId));
                $user = $stmt->fetch();
            }
        } elseif ($action === 'avatar') {
            // Update avatar only
            $profile_image = $user['profile_image'];
            if (!empty($_FILES['profile_image']['name'])) {
                $up = uploadFile($_FILES['profile_image'], __DIR__ . '/../' . UPLOAD_USERS,
                    array('image/jpeg','image/pjpeg','image/png','image/x-png'), MAX_IMAGE_SIZE, true);
                if ($up) {
                    $profile_image = $up;
                    $pdo->prepare('UPDATE users SET profile_image=? WHERE user_id=?')
                        ->execute(array($profile_image, $userId));
                    $_SESSION['profile_image'] = $profile_image;
                    $success = 'Profile picture updated successfully!';
                    $stmt->execute(array($userId));
                    $user = $stmt->fetch();
                } else {
                    $errors[] = 'Invalid profile image. Allowed: JPEG, PNG only.';
                }
            }
        } elseif ($action === 'cover') {
            // Update cover only
            $cover_image = $user['cover_image'];
            if (!empty($_FILES['cover_image']['name'])) {
                $up2 = uploadFile($_FILES['cover_image'], __DIR__ . '/../assets/images/covers/',
                    array('image/jpeg','image/pjpeg','image/png','image/x-png'), MAX_IMAGE_SIZE, true);
                if ($up2) {
                    $cover_image = $up2;
                    $pdo->prepare('UPDATE users SET cover_image=? WHERE user_id=?')
                        ->execute(array($cover_image, $userId));
                    $success = 'Cover image updated successfully!';
                    $stmt->execute(array($userId));
                    $user = $stmt->fetch();
                } else {
                    $errors[] = 'Invalid cover image.';
                }
            }
        } elseif ($action === 'social') {
            // Update social links only
            $facebook_link_raw = isset($_POST['facebook_link']) ? trim($_POST['facebook_link']) : '';
            $instagram_link_raw= isset($_POST['instagram_link']) ? trim($_POST['instagram_link']) : '';
            $youtube_link_raw  = isset($_POST['youtube_link']) ? trim($_POST['youtube_link']) : '';
            $tiktok_link_raw   = isset($_POST['tiktok_link']) ? trim($_POST['tiktok_link']) : '';

            if ($facebook_link_raw !== '' && !isValidUrl($facebook_link_raw)) {
                $errors[] = 'Facebook link is not a valid URL.';
            }
            if ($instagram_link_raw !== '' && !isValidUrl($instagram_link_raw)) {
                $errors[] = 'Instagram link is not a valid URL.';
            }
            if ($youtube_link_raw !== '' && !isValidUrl($youtube_link_raw)) {
                $errors[] = 'YouTube link is not a valid URL.';
            }
            if ($tiktok_link_raw !== '' && !isValidUrl($tiktok_link_raw)) {
                $errors[] = 'TikTok link is not a valid URL.';
            }

            if (empty($errors)) {
                $facebook_link  = sanitize($facebook_link_raw);
                $instagram_link = sanitize($instagram_link_raw);
                $youtube_link   = sanitize($youtube_link_raw);
                $tiktok_link    = sanitize($tiktok_link_raw);

                $pdo->prepare('UPDATE users SET facebook_link=?,instagram_link=?,youtube_link=?,tiktok_link=? WHERE user_id=?')
                    ->execute(array($facebook_link,$instagram_link,$youtube_link,$tiktok_link,$userId));
                
                $success = 'Social links updated successfully!';
                $stmt->execute(array($userId));
                $user = $stmt->fetch();
            }
        }
    }
}

$csrf = generateCSRF();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Profile - impano yawe</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/premium-forms.css" rel="stylesheet">
<style>
.page-wrap {
  display: flex;
  min-height: 100vh;
  background: var(--app-bg);
}
.page-content {
  margin-left: 0;
  flex: 1;
  padding: 32px 24px 170px;
  overflow-y: auto;
  max-width: 800px;
  margin-left: auto;
  margin-right: auto;
  width: 100%;
}

.nav-tabs {
  display: flex;
  gap: 8px;
  margin-bottom: 24px;
  flex-wrap: wrap;
}
.nav-tab {
  padding: 10px 20px;
  border-radius: 20px;
  border: 1px solid rgba(255,255,255,0.1);
  background: rgba(255,255,255,0.05);
  color: rgba(255,255,255,0.6);
  text-decoration: none;
  font-weight: 600;
  font-size: 0.85rem;
  cursor: pointer;
  transition: all 0.2s;
}
.nav-tab:hover {
  background: rgba(255,255,255,0.1);
  color: #fff;
}
.nav-tab.active {
  background: linear-gradient(135deg, #C9A84C 0%, #E8D08A 100%);
  color: #0A0A0A;
  border-color: #C9A84C;
}

.section-card {
  background: var(--card-bg);
  border: none;
  border-radius: 12px;
  padding: 24px;
  margin-bottom: 24px;
  transition: all 0.2s;
  box-shadow: none;
}
.section-card.active {
  border-color: rgba(201,168,76,0.3);
  box-shadow: 0 0 30px rgba(201,168,76,0.1);
}

.row {
  display: grid;
  grid-template-columns: repeat(12, 1fr);
  gap: 16px;
}
.col-md-6 {
  grid-column: span 6;
}
.col-12 {
  grid-column: span 12;
}

@media(max-width:768px) {
  .col-md-6 {
    grid-column: span 12;
  }
  .page-content {
    padding: 24px 16px 170px;
  }
}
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
    <div style="max-width:800px;">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
        <div>
          <h2 style="margin-bottom:0;font-size:1.6rem;">Edit Profile<span style="color:var(--gold)">.</span></h2>
          <p style="color:var(--text-muted);margin:4px 0 0 0;font-size:.9rem;">Update your profile information.</p>
        </div>
        <a href="profile.php?id=<?php echo $userId; ?>" style="color:var(--gold);text-decoration:none;font-weight:600;font-size:.9rem;">
          <i class="fa fa-arrow-left me-1"></i>Back to Profile
        </a>
      </div>

      <?php foreach ($errors as $e): ?>
        <div class="premium-form-message error">
          <i class="fa fa-exclamation-circle"></i>
          <?php echo sanitize($e); ?>
        </div>
      <?php endforeach; ?>
      
      <?php if ($success): ?>
        <div class="premium-form-message success">
          <i class="fa fa-check-circle"></i>
          <?php echo sanitize($success); ?>
        </div>
      <?php endif; ?>

      <!-- Navigation Tabs -->
      <div class="nav-tabs">
        <a href="?section=basic" class="nav-tab <?php echo $section===''||$section==='basic'?'active':''; ?>">
          <i class="fa fa-user-circle me-1"></i>Basic Info
        </a>
        <a href="?section=avatar" class="nav-tab <?php echo $section==='avatar'?'active':''; ?>">
          <i class="fa fa-user me-1"></i>Profile Picture
        </a>
        <a href="?section=cover" class="nav-tab <?php echo $section==='cover'?'active':''; ?>">
          <i class="fa fa-image me-1"></i>Cover Image
        </a>
        <a href="?section=social" class="nav-tab <?php echo $section==='social'?'active':''; ?>">
          <i class="fa fa-share-alt me-1"></i>Social Links
        </a>
      </div>

      <!-- Basic Info Section -->
      <div class="section-card <?php echo $section===''||$section==='basic'?'active':''; ?>" 
           style="display:<?php echo $section===''||$section==='basic'?'block':'none'; ?>;">
        <h3 style="margin-bottom: 24px; color: #fff;"><i class="fa fa-user-circle me-2" style="color:#C9A84C"></i>Basic Information</h3>
        <form method="POST" data-validate>
          <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
          <input type="hidden" name="action" value="basic">
          
          <div class="row">
            <div class="col-md-6">
              <div class="premium-form-group">
                <label for="full_name" class="premium-form-label required">Full Name</label>
                <div class="premium-input-wrapper">
                  <i class="premium-input-icon fa fa-user"></i>
                  <input type="text" id="full_name" name="full_name" class="premium-form-input" value="<?php echo sanitize($user['full_name']); ?>" required data-validate="required">
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="premium-form-group">
                <label for="username" class="premium-form-label required">Username</label>
                <div class="premium-input-wrapper">
                  <i class="premium-input-icon fa fa-at"></i>
                  <input type="text" id="username" name="username" class="premium-form-input" value="<?php echo sanitize($user['username']); ?>" required data-validate="required">
                </div>
              </div>
            </div>
            <div class="col-12">
              <div class="premium-form-group">
                <label for="bio" class="premium-form-label">Bio</label>
                <textarea id="bio" name="bio" class="premium-form-textarea" rows="3"><?php echo sanitize($user['bio']); ?></textarea>
              </div>
            </div>
            <div class="col-md-6">
              <div class="premium-form-group">
                <label for="gender" class="premium-form-label">Gender</label>
                <select id="gender" name="gender" class="premium-form-select">
                  <option value="">Select...</option>
                  <option value="Male"   <?php echo $user['gender']==='Male'   ? 'selected':''; ?>>Male</option>
                  <option value="Female" <?php echo $user['gender']==='Female' ? 'selected':''; ?>>Female</option>
                  <option value="Other"  <?php echo $user['gender']==='Other'  ? 'selected':''; ?>>Other</option>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="premium-form-group">
                <label for="province" class="premium-form-label">Province</label>
                <select id="province" name="province" class="premium-form-select">
                  <option value="">Select...</option>
                  <?php foreach ($PROVINCES as $p): ?>
                    <option value="<?php echo $p; ?>" <?php echo $user['province']===$p ? 'selected':''; ?>><?php echo $p; ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="premium-form-group">
                <label for="support_phone" class="premium-form-label">Support Phone (MoMo)</label>
                <div class="premium-input-wrapper">
                  <i class="premium-input-icon fa fa-phone"></i>
                  <input type="text" id="support_phone" name="support_phone" class="premium-form-input" value="<?php echo sanitize($user['support_phone']); ?>" placeholder="07XXXXXXXX" data-validate="phone">
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="premium-form-group">
                <label for="website_link" class="premium-form-label">Website</label>
                <div class="premium-input-wrapper">
                  <i class="premium-input-icon fa fa-globe"></i>
                  <input type="url" id="website_link" name="website_link" class="premium-form-input" value="<?php echo sanitize($user['website_link']); ?>" placeholder="https://..." data-validate="url">
                </div>
              </div>
            </div>
          </div>
          
          <button type="submit" class="premium-btn premium-btn-primary">
            <i class="fa fa-save"></i>
            Save Basic Info
          </button>
        </form>
      </div>

      <!-- Profile Picture Section -->
      <div class="section-card <?php echo $section==='avatar'?'active':''; ?>"
           style="display:<?php echo $section==='avatar'?'block':'none'; ?>;">
        <h3 style="margin-bottom: 24px; color: #fff;"><i class="fa fa-user me-2" style="color:#C9A84C"></i>Profile Picture</h3>
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
          <input type="hidden" name="action" value="avatar">
          
          <?php if ($user['profile_image'] && $user['profile_image'] !== 'default.png'): ?>
            <div style="margin-bottom: 16px;">
              <img src="../<?php echo UPLOAD_USERS . sanitize($user['profile_image']); ?>" 
                   alt="Current profile" 
                   style="width:120px;height:120px;border-radius:50%;object-fit:cover;border:3px solid rgba(201,168,76,0.3);">
            </div>
          <?php endif; ?>
          
          <div class="premium-form-group">
            <label class="premium-form-label">Upload New Profile Picture</label>
            <div class="premium-file-upload">
              <input type="file" name="profile_image" class="premium-file-input" accept="image/*" required data-preview>
              <div class="premium-file-upload-icon">
                <i class="fa fa-user"></i>
              </div>
              <div class="premium-file-upload-title">
                Upload profile picture
              </div>
              <div class="premium-file-upload-subtitle">
                Recommended: Square image, at least 400x400 pixels
              </div>
              <button type="button" class="premium-file-upload-btn">
                <i class="fa fa-folder-open"></i>
                Select Image
              </button>
            </div>
          </div>
          
          <button type="submit" class="premium-btn premium-btn-primary">
            <i class="fa fa-upload"></i>
            Upload Profile Picture
          </button>
        </form>
      </div>

      <!-- Cover Image Section -->
      <div class="section-card <?php echo $section==='cover'?'active':''; ?>"
           style="display:<?php echo $section==='cover'?'block':'none'; ?>;">
        <h3 style="margin-bottom: 24px; color: #fff;"><i class="fa fa-image me-2" style="color:#C9A84C"></i>Cover Image</h3>
        <form method="POST" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
          <input type="hidden" name="action" value="cover">
          
          <?php if ($user['cover_image']): ?>
            <div style="margin-bottom: 16px;">
              <img src="../assets/images/covers/<?php echo sanitize($user['cover_image']); ?>" 
                     alt="Current cover" 
                     style="width:100%;height:100px;object-fit:cover;border-radius:10px;">
              </div>
            <?php endif; ?>
          <div class="premium-form-group">
            <label class="premium-form-label">Upload New Cover Image</label>
            <div class="premium-file-upload">
              <input type="file" name="cover_image" class="premium-file-input" accept="image/*" required data-preview>
              <div class="premium-file-upload-icon">
                <i class="fa fa-image"></i>
              </div>
              <div class="premium-file-upload-title">
                Upload cover image
              </div>
              <div class="premium-file-upload-subtitle">
                Recommended: 2560x1440 pixels (16:9 ratio)
              </div>
              <button type="button" class="premium-file-upload-btn">
                <i class="fa fa-folder-open"></i>
                Select Image
              </button>
            </div>
          </div>
          <button type="submit" class="premium-btn premium-btn-primary">
            <i class="fa fa-upload"></i>
            Upload Cover Image
          </button>
        </form>
      </div>

      <!-- Social Links Section -->
      <div class="section-card <?php echo $section==='social'?'active':''; ?>"
           style="display:<?php echo $section==='social'?'block':'none'; ?>;">
        <h3 style="margin-bottom: 24px; color: #fff;"><i class="fa fa-share-alt me-2" style="color:#C9A84C"></i>Social Links</h3>
        <form method="POST" data-validate>
          <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
          <input type="hidden" name="action" value="social">
          
          <div class="premium-form-group">
            <label for="facebook_link" class="premium-form-label">Facebook</label>
            <div class="premium-input-wrapper">
              <i class="premium-input-icon fab fa-facebook-f"></i>
              <input type="url" id="facebook_link" name="facebook_link" class="premium-form-input" value="<?php echo sanitize($user['facebook_link']); ?>" placeholder="https://facebook.com/..." data-validate="url">
            </div>
          </div>
          
          <div class="premium-form-group">
            <label for="instagram_link" class="premium-form-label">Instagram</label>
            <div class="premium-input-wrapper">
              <i class="premium-input-icon fab fa-instagram"></i>
              <input type="url" id="instagram_link" name="instagram_link" class="premium-form-input" value="<?php echo sanitize($user['instagram_link']); ?>" placeholder="https://instagram.com/..." data-validate="url">
            </div>
          </div>
          
          <div class="premium-form-group">
            <label for="youtube_link" class="premium-form-label">YouTube</label>
            <div class="premium-input-wrapper">
              <i class="premium-input-icon fab fa-youtube"></i>
              <input type="url" id="youtube_link" name="youtube_link" class="premium-form-input" value="<?php echo sanitize($user['youtube_link']); ?>" placeholder="https://youtube.com/..." data-validate="url">
            </div>
          </div>
          
          <div class="premium-form-group">
            <label for="tiktok_link" class="premium-form-label">TikTok</label>
            <div class="premium-input-wrapper">
              <i class="premium-input-icon fab fa-tiktok"></i>
              <input type="url" id="tiktok_link" name="tiktok_link" class="premium-form-input" value="<?php echo sanitize($user['tiktok_link']); ?>" placeholder="https://tiktok.com/..." data-validate="url">
            </div>
          </div>
          
          <button type="submit" class="premium-btn premium-btn-primary">
            <i class="fa fa-save"></i>
            Save Social Links
          </button>
        </form>
      </div>

    </div>
  </div>
</div>
</div><!-- /page-content -->
</div><!-- /page-wrap -->
</div><!-- /studio-main -->
</div><!-- /studio-container -->

<?php include __DIR__ . '/../includes/footer.php'; ?>
<script src="../assets/js/premium-forms.js"></script>
</body>
</html>
