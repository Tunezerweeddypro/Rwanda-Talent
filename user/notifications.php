<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$userId = (int) $_SESSION['user_id'];

// Mark all as read
$GLOBALS['_hide_catbar'] = true;
$pdo->prepare('UPDATE notifications SET status="read" WHERE user_id=?')->execute(array($userId));

$stmt = $pdo->prepare('
    SELECT n.notification_id, n.user_id, n.from_user_id, n.video_id, n.comment_id, n.notification_text, n.type, n.link, n.status, n.created_at, u.username, u.full_name, u.profile_image
    FROM notifications n
    LEFT JOIN users u ON n.from_user_id = u.user_id
    WHERE n.user_id=?
    ORDER BY n.created_at DESC
    LIMIT 50
');
$stmt->execute(array($userId));
$notifs = $stmt->fetchAll();

$icons = array(
    'like'    => array('fa-heart',       '#e74c3c'),
    'comment' => array('fa-comment',     '#3498db'),
    'follow'  => array('fa-user-plus',   '#2ecc71'),
    'message' => array('fa-envelope',    '#f39c12'),
    'system'  => array('fa-bell',        '#D4AF37'),
);
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Notifications - impano yawe</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<link href="../assets/css/modern-ui.css" rel="stylesheet">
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
.page-wrap{display:flex;min-height:100vh;flex-direction:column;}.page-content{margin-left:0;flex:1;padding:16px 24px;padding-bottom:170px;overflow-y:auto;margin-top:0;max-width:1400px;margin-left:auto;margin-right:auto;width:100%;}.sb-brand{display:none!important;}.rts-navbar{margin-left:0;}@media(max-width:991px){.page-content{margin-left:0;margin-top:0;}.rts-navbar{margin-left:0;}}
.notif-item{display:flex;align-items:center;gap:16px;padding:16px;border-bottom:1px solid var(--border);transition:var(--transition);}
.notif-item:hover{background:var(--bg3);}
.notif-icon{width:44px;height:44px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1rem;}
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
    <a href="<?php echo $base; ?>/user/notifications.php" class="studio-nav-item active">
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
    <h2 style="margin-bottom:4px;">Notifications<span style="color:var(--gold)">.</span></h2>
    <p style="color:var(--text-muted);margin-bottom:24px;">Your recent activity and updates.</p>

    <div class="rts-card">
      <?php if (empty($notifs)): ?>
        <div class="text-center py-5" style="color:var(--text-muted);">
          <i class="fa fa-bell-slash fa-3x mb-3" style="color:var(--text-dim)"></i>
          <p>No notifications yet.</p>
        </div>
      <?php else: ?>
        <?php foreach ($notifs as $n):
          $type = isset($n['type']) ? $n['type'] : 'system';
          $ico  = isset($icons[$type]) ? $icons[$type] : $icons['system'];
          
          $isFollowNotif = ($type === 'follow' && !empty($n['from_user_id']));
          $followerId = $isFollowNotif ? (int)$n['from_user_id'] : 0;
          
          $isFollowing = false;
          if ($isFollowNotif) {
              $checkFollow = $pdo->prepare('SELECT follow_id FROM followers WHERE follower_id = ? AND following_id = ? LIMIT 1');
              $checkFollow->execute([$userId, $followerId]);
              $isFollowing = (bool)$checkFollow->fetch();
          }
        ?>
          <?php
          $notifLink = '#';
          $isClickable = false;
          
          if ($type === 'comment' && !empty($n['video_id'])) {
              $notifLink = '../videos/watch.php?id=' . $n['video_id'];
              $isClickable = true;
          } elseif ($type === 'like' && !empty($n['video_id'])) {
              $notifLink = '../videos/watch.php?id=' . $n['video_id'];
              $isClickable = true;
          } elseif ($type === 'follow' && !empty($n['from_user_id'])) {
              $notifLink = '../user/profile.php?id=' . (int)$n['from_user_id'];
              $isClickable = true;
          }
          
          if ($isClickable):
          ?>
            <a href="<?php echo $notifLink; ?>" class="notif-item" style="text-decoration:none;">
          <?php else: ?>
            <div class="notif-item">
          <?php endif; ?>
          
            <?php if ($isFollowNotif && !empty($n['profile_image'])): ?>
              <img src="../<?php echo UPLOAD_USERS . sanitize($n['profile_image']); ?>"
                   style="width:44px;height:44px;border-radius:50%;object-fit:cover;" alt="">
            <?php else: ?>
              <div class="notif-icon" style="background:<?php echo $ico[1]; ?>22;color:<?php echo $ico[1]; ?>;">
                <i class="fa <?php echo $ico[0]; ?>"></i>
              </div>
            <?php endif; ?>
            
            <div style="flex:1;min-width:0;">
              <div style="font-size:.9rem;color:<?php echo $isClickable ? '#f1f1f1' : 'inherit'; ?>;word-break:break-word;overflow-wrap:break-word;"><?php echo sanitize($n['notification_text']); ?></div>
              <div style="color:var(--text-muted);font-size:.8rem;margin-top:3px;"><?php echo timeAgo($n['created_at']); ?></div>
            </div>
            
            <?php if ($isFollowNotif): ?>
              <button class="btn-subscribe" 
                      style="padding:8px 20px;border-radius:20px;font-size:.85rem;"
                      id="followBtn-<?php echo $followerId; ?>"
                      onclick="event.stopPropagation(); followUserFromNotif(<?php echo $followerId; ?>, this)">
                <?php echo $isFollowing ? 'Following' : 'Follow back'; ?>
              </button>
            <?php else: ?>
              <span class="badge-gold" style="font-size:.7rem;"><?php echo sanitize($type); ?></span>
            <?php endif; ?>
          
          <?php if ($isClickable): ?>
            </a>
          <?php else: ?>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
<script>
function followUserFromNotif(userId, btn) {
    fetch('../ajax/follow.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'user_id=' + userId + '&csrf_token=<?php echo generateCSRF(); ?>'
    })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'error' && (data.message.includes('Login') || data.message.includes('login'))) {
            window.location.href = '../auth/login.php';
            return;
        }
        if (data.status === 'followed') {
            btn.textContent = 'Following';
            btn.classList.add('btn-subscribed');
        } else if (data.status === 'unfollowed') {
            btn.textContent = 'Follow back';
            btn.classList.remove('btn-subscribed');
        }
    });
}
</script>
</div><!-- /page-content -->
</div><!-- /page-wrap -->
</div><!-- /studio-main -->
</div><!-- /studio-container -->

</body>
</html>
