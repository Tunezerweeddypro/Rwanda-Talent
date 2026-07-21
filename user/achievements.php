<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$userId = (int) $_SESSION['user_id'];

$GLOBALS['_hide_catbar'] = true;

// Get user badges
$badgesStmt = $pdo->prepare('
    SELECT b.badge_id, b.badge_name, b.description AS badge_description, b.badge_icon, b.created_at, ub.awarded_at FROM user_badges ub
    JOIN badges b ON ub.badge_id = b.badge_id
    WHERE ub.user_id = ? ORDER BY ub.awarded_at DESC
');
$badgesStmt->execute(array($userId));
$myBadges = $badgesStmt->fetchAll();

// All available badges
$allBadges = $pdo->query('SELECT badge_id, badge_name, description, badge_icon FROM badges ORDER BY badge_id')->fetchAll();

// User stats for progress
$statsStmt = $pdo->prepare('SELECT COALESCE(SUM(views),0) AS views, COALESCE(SUM(likes_count),0) AS likes, COUNT(*) AS videos FROM videos WHERE user_id=?');
$statsStmt->execute(array($userId));
$stats = $statsStmt->fetch();

$earnedIds = array();
foreach ($myBadges as $b) $earnedIds[] = $b['badge_id'];
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Achievements - impano yawe</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<link href="../assets/css/modern-ui.css" rel="stylesheet">
<style>
.page-wrap{display:flex;min-height:100vh;flex-direction:column;}.page-content{margin-left:0;flex:1;padding:16px 24px;padding-bottom:170px;overflow-y:auto;margin-top:0;max-width:1400px;margin-left:auto;margin-right:auto;width:100%;}.sb-brand{display:none!important;}.rts-navbar{margin-left:0;}@media(max-width:991px){.page-content{margin-left:0;margin-top:0;}.rts-navbar{margin-left:0;}}@media(max-width:600px){.stat-card{padding:16px!important;}.stat-icon{width:40px!important;height:40px!important;font-size:1.1rem!important;}.stat-number{font-size:1.4rem!important;}}
.badge-card{background:var(--card-bg);border:1px solid var(--border);border-radius:var(--radius-md);padding:24px;text-align:center;transition:var(--transition);}
.badge-card.earned{border-color:var(--gold-border);background:var(--gold-dim);}
.badge-card.locked{opacity:.5;}
.badge-icon{font-size:2.5rem;margin-bottom:12px;}
</style>
</head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="page-wrap">
  <div class="page-content">
    <h2 style="margin-bottom:4px;">Achievements<span style="color:var(--gold)">.</span></h2>
    <p style="color:var(--text-muted);margin-bottom:24px;">You've earned <?php echo count($myBadges); ?> of <?php echo count($allBadges); ?> badges.</p>

    <!-- Stats -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-md-4"><div class="stat-card"><div class="stat-icon mb-2"><i class="fa fa-eye"></i></div><div class="stat-number"><?php echo formatCount((int)$stats['views']); ?></div><div class="stat-label">Total Views</div></div></div>
      <div class="col-6 col-md-4"><div class="stat-card"><div class="stat-icon mb-2"><i class="fa fa-heart"></i></div><div class="stat-number"><?php echo formatCount((int)$stats['likes']); ?></div><div class="stat-label">Total Likes</div></div></div>
      <div class="col-6 col-md-4"><div class="stat-card"><div class="stat-icon mb-2"><i class="fa fa-video"></i></div><div class="stat-number"><?php echo (int)$stats['videos']; ?></div><div class="stat-label">Videos</div></div></div>
    </div>

    <div class="row g-3">
      <?php foreach ($allBadges as $badge):
        $earned = in_array($badge['badge_id'], $earnedIds);
      ?>
        <div class="col-6 col-md-4 col-lg-3">
          <div class="badge-card <?php echo $earned ? 'earned' : 'locked'; ?>">
            <div class="badge-icon"><?php echo $earned ? '&#127942;' : '&#128274;'; ?></div>
            <h6><?php echo sanitize($badge['badge_name']); ?></h6>
            <p style="color:var(--text-muted);font-size:.8rem;margin:0;"><?php echo sanitize($badge['description']); ?></p>
            <?php if ($earned): ?>
              <div class="badge-gold mt-2" style="font-size:.7rem;">Earned</div>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (empty($allBadges)): ?>
        <div class="col-12 text-center py-4" style="color:var(--text-muted);">No badges available yet.</div>
      <?php endif; ?>
    </div>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
