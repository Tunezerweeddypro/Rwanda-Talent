<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$userId = (int) $_SESSION['user_id'];
$GLOBALS['_hide_catbar'] = true;

// Check if viewing specific video analytics
$videoId = isset($_GET['video_id']) ? (int)$_GET['video_id'] : 0;
$selectedVideo = null;

if ($videoId > 0) {
  $videoStmt = $pdo->prepare('SELECT video_id, title, views, likes_count, comments_count, created_at FROM videos WHERE video_id = ? AND user_id = ? LIMIT 1');
  $videoStmt->execute(array($videoId, $userId));
  $selectedVideo = $videoStmt->fetch();
}

if ($selectedVideo) {
  // Get per-video analytics
  $stmt = $pdo->prepare('SELECT 
      v.video_id, v.title, v.views, v.likes_count, v.comments_count, v.created_at,
      COALESCE(SUM(CASE WHEN vl.source_type = "search" THEN 1 ELSE 0 END), 0) AS search_views,
      COALESCE(SUM(CASE WHEN vl.source_type = "recommendation" THEN 1 ELSE 0 END), 0) AS recommendation_views,
      COALESCE(SUM(CASE WHEN vl.source_type = "direct" THEN 1 ELSE 0 END), 0) AS direct_views
    FROM videos v
    LEFT JOIN video_view_logs vl ON vl.video_id = v.video_id
    WHERE v.video_id = ? AND v.user_id = ?
    GROUP BY v.video_id
  ');
  $stmt->execute(array($videoId, $userId));
  $summary = $stmt->fetch();
  $sourceCounts = [
    'search' => $summary['search_views'] ?? 0,
    'recommendation' => $summary['recommendation_views'] ?? 0,
    'direct' => $summary['direct_views'] ?? 0
  ];
  $countryStats = [];
  $top = [];
} else {
  // Overall analytics
  $stmt = $pdo->prepare('SELECT 
      COUNT(*) AS total_videos,
      COALESCE(SUM(views), 0) AS total_views,
      COALESCE(SUM(likes_count), 0) AS total_likes,
      COALESCE(SUM(comments_count), 0) AS total_comments
    FROM videos WHERE user_id = ?');
  $stmt->execute(array($userId));
  $summary = $stmt->fetch();

  $sourceCounts = ['search' => 0, 'recommendation' => 0, 'direct' => 0];
  $countryStats = [];
  $top = [];

  // Add caching for analytics data (5 minute cache)
  $cacheDir = __DIR__ . '/../storage/cache';
  if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
  $cacheFile = $cacheDir . '/analytics_' . $userId . '.json';

  if (is_file($cacheFile) && filemtime($cacheFile) > time() - 300) {
      $cached = json_decode(file_get_contents($cacheFile), true);
      if ($cached) {
          $sourceCounts = $cached['sourceCounts'];
          $countryStats = $cached['countryStats'];
          $top = $cached['top'];
      }
  } else {
      try {
          $viewSourceStmt = $pdo->prepare('SELECT source_type, COUNT(*) AS total
            FROM video_view_logs vl
            JOIN videos v ON vl.video_id = v.video_id
            WHERE v.user_id = ?
            GROUP BY source_type
          ');
          $viewSourceStmt->execute(array($userId));
          while ($row = $viewSourceStmt->fetch()) {
              $type = $row['source_type'] ?: 'direct';
              if (!isset($sourceCounts[$type])) {
                  $type = 'direct';
              }
              $sourceCounts[$type] = (int) $row['total'];
          }

          $countryStatsStmt = $pdo->prepare('SELECT COALESCE(country, "Unknown") AS country, COUNT(*) AS total
            FROM video_view_logs vl
            JOIN videos v ON vl.video_id = v.video_id
            WHERE v.user_id = ?
            GROUP BY country
            ORDER BY total DESC
            LIMIT 5
          ');
          $countryStatsStmt->execute(array($userId));
          $countryStats = $countryStatsStmt->fetchAll();

          $topVideos = $pdo->prepare('
              SELECT v.video_id, v.title, v.views, v.likes_count, v.comments_count, v.created_at,
                COALESCE(SUM(CASE WHEN vl.source_type = "search" THEN 1 ELSE 0 END), 0) AS search_views,
                COALESCE(SUM(CASE WHEN vl.source_type = "recommendation" THEN 1 ELSE 0 END), 0) AS recommendation_views,
                COALESCE(SUM(CASE WHEN vl.source_type = "direct" THEN 1 ELSE 0 END), 0) AS direct_views
              FROM videos v
              LEFT JOIN video_view_logs vl ON vl.video_id = v.video_id
              WHERE v.user_id = ?
              GROUP BY v.video_id
              ORDER BY v.views DESC
              LIMIT 10
          ');
          $topVideos->execute(array($userId));
          $top = $topVideos->fetchAll();

          // Cache the results
          @file_put_contents($cacheFile, json_encode([
              'sourceCounts' => $sourceCounts,
              'countryStats' => $countryStats,
              'top' => $top
          ]));
      } catch (PDOException $e) {
          // Analytics data is optional; user can still view dashboard without the log table.
      }
  }

  if (empty($top)) {
    $fallbackTopStmt = $pdo->prepare('SELECT video_id, title, views, likes_count, comments_count, created_at, 0 AS search_views, 0 AS recommendation_views, 0 AS direct_views FROM videos WHERE user_id = ? ORDER BY views DESC LIMIT 10');
    $fallbackTopStmt->execute(array($userId));
    $top = $fallbackTopStmt->fetchAll();
  }
}

$pageTitle = 'Analytics';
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
/* Dashboard Sidebar Styles */
body { background: #0f0f0f; padding: 56px 0 0 0 !important; margin: 0 !important; }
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
.studio-nav-item.active { color: #3ea6ff; }
.studio-nav-item.active i { color: #3ea6ff; }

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
    .stat-card-large {
      background: linear-gradient(135deg, var(--card-bg) 0%, var(--bg3) 100%);
      border: 1px solid var(--border);
      border-radius: var(--radius-lg);
      padding: 28px;
      text-align: center;
    }
    .stat-card-large .stat-icon {
      font-size: 2.5rem;
      color: var(--gold);
      margin-bottom: 12px;
    }
    .stat-card-large .stat-number {
      font-size: 2.2rem;
      font-weight: 900;
      margin-bottom: 4px;
      color: #FFFFFF;
    }
    .stat-card-large .stat-label {
      color: #FFFFFF;
      font-size: 0.9rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .analytics-table {
      background: var(--card-bg);
      color: var(--text);
    }
    .analytics-table th {
      background: var(--card-bg);
      color: #FFFFFF;
      font-size: 0.8rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      border-bottom: 1px solid var(--border);
    }
    .analytics-table td {
      background: var(--card-bg);
      vertical-align: middle;
      border-top: 1px solid var(--border);
      color: #FFFFFF;
    }
    .analytics-table tr:hover td {
      background: var(--card-hover);
    }
    .page-wrap { margin: 0 !important; padding: 0 !important; }
    .page-content { margin: 0 !important; padding: 0 !important; max-width: none !important; }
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
    <a href="<?php echo $base; ?>/user/analytics.php" class="studio-nav-item active">
      <i class="fa fa-chart-line"></i>
      <span>Analytics</span>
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
    <?php if ($selectedVideo): ?>
      <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;">
        <a href="analytics.php" style="color:var(--gold);text-decoration:none;font-weight:600;font-size:14px;">
          <i class="fa fa-arrow-left"></i> Back to Overall
        </a>
      </div>
      
      <!-- YouTube-style Video Analytics Layout -->
      <div style="background:#0f0f0f;padding:24px;border-radius:12px;margin-bottom:20px;">
        <!-- Video Info Row -->
        <div style="display:flex;gap:20px;margin-bottom:24px;padding-bottom:24px;border-bottom:1px solid rgba(255,255,255,0.1);">
          <div style="width:180px;height:101px;background:#000;border-radius:8px;overflow:hidden;flex-shrink:0;">
            <img src="../assets/images/thumbnails/<?php echo sanitize($selectedVideo['thumbnail'] ?? 'default.jpg'); ?>" 
                 style="width:100%;height:100%;object-fit:cover;" 
                 onerror="this.src='../assets/images/default/thumbnail.jpg'">
          </div>
          <div style="flex:1;">
            <h2 style="margin:0 0 8px 0;color:#fff;font-size:20px;font-weight:600;"><?php echo sanitize($selectedVideo['title']); ?></h2>
            <p style="margin:0;color:#aaa;font-size:14px;">
              Published on <?php echo date('F j, Y', strtotime($selectedVideo['created_at'])); ?>
            </p>
          </div>
        </div>

        <!-- Key Metrics - Horizontal Cards -->
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px;">
          <div style="background:#1a1a1a;padding:16px;border-radius:8px;">
            <div style="color:#aaa;font-size:13px;margin-bottom:4px;">Views</div>
            <div style="color:#fff;font-size:24px;font-weight:600;"><?php echo formatCount($selectedVideo['views']); ?></div>
          </div>
          <div style="background:#1a1a1a;padding:16px;border-radius:8px;">
            <div style="color:#aaa;font-size:13px;margin-bottom:4px;">Likes</div>
            <div style="color:#fff;font-size:24px;font-weight:600;"><?php echo formatCount($selectedVideo['likes_count']); ?></div>
          </div>
          <div style="background:#1a1a1a;padding:16px;border-radius:8px;">
            <div style="color:#aaa;font-size:13px;margin-bottom:4px;">Comments</div>
            <div style="color:#fff;font-size:24px;font-weight:600;"><?php echo formatCount($selectedVideo['comments_count']); ?></div>
          </div>
          <div style="background:#1a1a1a;padding:16px;border-radius:8px;">
            <div style="color:#aaa;font-size:13px;margin-bottom:4px;">Engagement Rate</div>
            <?php
              $engagementRate = $selectedVideo['views'] > 0
                ? round((($selectedVideo['likes_count'] + $selectedVideo['comments_count']) / $selectedVideo['views']) * 100, 1)
                : 0;
            ?>
            <div style="color:#fff;font-size:24px;font-weight:600;"><?php echo $engagementRate; ?>%</div>
          </div>
        </div>

        <!-- Live Impressions -->
        <div style="margin-bottom:24px;">
          <h3 style="color:#fff;font-size:16px;margin:0 0 16px 0;display:flex;align-items:center;gap:8px;">
            <span style="width:8px;height:8px;background:#4CAF50;border-radius:50%;display:inline-block;animation:pulse 2s infinite;"></span>
            Live Impressions
          </h3>
          <div style="background:#1a1a1a;padding:16px;border-radius:8px;">
            <div style="display:flex;align-items:center;justify-content-between;margin-bottom:12px;">
              <div>
                <div style="color:#aaa;font-size:13px;margin-bottom:4px;">Current Views (Live)</div>
                <div style="color:#fff;font-size:28px;font-weight:600;" id="liveViewCount"><?php echo formatCount($selectedVideo['views']); ?></div>
              </div>
              <div style="text-align:right;">
                <div style="color:#aaa;font-size:13px;margin-bottom:4px;">Views Today</div>
                <?php
                  $viewsToday = 0;
                  try {
                    $todayViews = $pdo->prepare('SELECT COUNT(*) FROM video_view_logs WHERE video_id = ? AND DATE(viewed_at) = CURDATE()');
                    $todayViews->execute(array($videoId));
                    $viewsToday = $todayViews->fetchColumn();
                  } catch (Exception $e) {
                    $viewsToday = 0;
                  }
                ?>
                <div style="color:#4CAF50;font-size:20px;font-weight:600;">+<?php echo formatCount($viewsToday); ?></div>
              </div>
            </div>
            <div style="height:4px;background:#2a2a2a;border-radius:2px;overflow:hidden;">
              <div style="height:100%;background:linear-gradient(90deg,#C9A84C,#4CAF50);width:<?php echo min(100, ($viewsToday / max(1, $selectedVideo['views'])) * 100); ?>%;transition:width 0.5s ease;"></div>
            </div>
            <div style="color:#aaa;font-size:12px;margin-top:8px;">Views are updated in real-time as users watch your video</div>
          </div>
        </div>

        <style>
          @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
          }
        </style>

        <!-- Traffic Sources -->
        <div style="margin-bottom:24px;">
          <h3 style="color:#fff;font-size:16px;margin:0 0 16px 0;">Traffic Sources</h3>
          <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;">
            <div style="background:#1a1a1a;padding:16px;border-radius:8px;display:flex;align-items:center;gap:12px;">
              <div style="width:40px;height:40px;background:#2a2a2a;border-radius:50%;display:flex;align-items:center;justify-content:center;">
                <i class="fa fa-search" style="color:#C9A84C;"></i>
              </div>
              <div>
                <div style="color:#fff;font-size:18px;font-weight:600;"><?php echo formatCount($sourceCounts['search']); ?></div>
                <div style="color:#aaa;font-size:12px;">Search</div>
              </div>
            </div>
            <div style="background:#1a1a1a;padding:16px;border-radius:8px;display:flex;align-items:center;gap:12px;">
              <div style="width:40px;height:40px;background:#2a2a2a;border-radius:50%;display:flex;align-items:center;justify-content:center;">
                <i class="fa fa-lightbulb" style="color:#C9A84C;"></i>
              </div>
              <div>
                <div style="color:#fff;font-size:18px;font-weight:600;"><?php echo formatCount($sourceCounts['recommendation']); ?></div>
                <div style="color:#aaa;font-size:12px;">Suggested</div>
              </div>
            </div>
            <div style="background:#1a1a1a;padding:16px;border-radius:8px;display:flex;align-items:center;gap:12px;">
              <div style="width:40px;height:40px;background:#2a2a2a;border-radius:50%;display:flex;align-items:center;justify-content:center;">
                <i class="fa fa-link" style="color:#C9A84C;"></i>
              </div>
              <div>
                <div style="color:#fff;font-size:18px;font-weight:600;"><?php echo formatCount($sourceCounts['direct']); ?></div>
                <div style="color:#aaa;font-size:12px;">Direct</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Performance Timeline -->
        <div>
          <h3 style="color:#fff;font-size:16px;margin:0 0 16px 0;">Performance Timeline</h3>
          <div style="background:#1a1a1a;padding:20px;border-radius:8px;">
            <div style="height:180px;display:flex;align-items:center;justify-content:center;border:1px dashed rgba(255,255,255,0.2);">
              <span style="color:#aaa;font-size:14px;">Chart showing views over time will appear here</span>
            </div>
          </div>
        </div>
      </div>
    <?php else: ?>
      <h2 style="margin-bottom:4px;">Analytics<span style="color:var(--gold)">.</span></h2>
      <p style="color:var(--text-muted);margin-bottom:24px;">Track your performance and growth</p>

    <div class="rts-card p-4">
      <h5 style="margin-bottom: 20px;">
        <i class="fa fa-map-marker-alt me-2" style="color:#FF6B35;"></i>Viewer Location Breakdown
      </h5>
      <?php if (empty($countryStats)): ?>
        <p style="color:var(--text-muted);">No location analytics yet. Viewer location will appear here once viewers start watching your videos.</p>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($countryStats as $country): ?>
            <div class="col-sm-6 col-lg-4">
              <div class="stat-card-large">
                <div class="stat-icon"><i class="fa fa-flag"></i></div>
                <div class="stat-number"><?php echo formatCount($country['total']); ?></div>
                <div class="stat-label"><?php echo sanitize($country['country']); ?></div>
              </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

    <div class="rts-card p-4">
      <h5 style="margin-bottom: 20px;">
        <i class="fa fa-fire me-2" style="color:#FF6B35;"></i>Top Performing Videos
      </h5>
      <?php if (empty($top)): ?>
        <div class="text-center p-5">
          <i class="fa fa-chart-bar fa-3x" style="color:var(--text-dim);margin-bottom:16px;"></i>
          <h5>No analytics yet</h5>
          <p style="color:var(--text-muted);">Upload your first video to start tracking your performance!</p>
        </div>
      <?php else: ?>
        <table class="table analytics-table" style="width:100%;table-layout:fixed;">
          <thead>
            <tr>
              <th style="width:5%;">#</th>
              <th style="width:35%;">Title</th>
              <th style="width:8%;" class="text-center">Views</th>
              <th style="width:7%;" class="text-center">Likes</th>
              <th style="width:7%;" class="text-center">Comments</th>
              <th style="width:7%;" class="text-center">Search</th>
              <th style="width:8%;" class="text-center">Rec</th>
              <th style="width:7%;" class="text-center">Direct</th>
              <th style="width:10%;" class="text-center">Date</th>
              <th style="width:6%;" class="text-center">Analytics</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($top as $i => $v): ?>
              <tr>
                <td style="font-weight:700;color:var(--gold);"><?php echo $i + 1; ?></td>
                <td style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                  <a href="../videos/watch.php?id=<?php echo $v['video_id']; ?>" class="text-decoration-none" style="color:var(--text);">
                    <?php echo sanitize($v['title']); ?>
                  </a>
                </td>
                <td class="text-center"><?php echo formatCount($v['views']); ?></td>
                <td class="text-center"><?php echo formatCount($v['likes_count']); ?></td>
                <td class="text-center"><?php echo formatCount($v['comments_count']); ?></td>
                <td class="text-center"><?php echo formatCount($v['search_views']); ?></td>
                <td class="text-center"><?php echo formatCount($v['recommendation_views']); ?></td>
                <td class="text-center"><?php echo formatCount($v['direct_views']); ?></td>
                <td class="text-center" style="color:var(--text-muted);font-size:.75rem;"><?php echo date('M d', strtotime($v['created_at'])); ?></td>
                <td class="text-center">
                  <a href="analytics.php?video_id=<?php echo $v['video_id']; ?>" class="btn btn-sm" style="background:var(--gold);color:#000;text-decoration:none;font-weight:600;padding:2px 6px;border-radius:6px;font-size:.7rem;">
                    View
                  </a>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
</div><!-- /page-content -->
</div><!-- /page-wrap -->
</div><!-- /studio-main -->
</div><!-- /studio-container -->

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
<?php if ($selectedVideo): ?>
<script>
// Live view count update
setInterval(function() {
  fetch('get_live_views.php?video_id=<?php echo $videoId; ?>')
    .then(response => response.json())
    .then(data => {
      if (data.views !== undefined) {
        document.getElementById('liveViewCount').textContent = formatCount(data.views);
      }
    })
    .catch(err => console.log('Error fetching live views:', err));
}, 5000);

function formatCount(num) {
  if (num >= 1000000) return (num / 1000000).toFixed(1) + 'M';
  if (num >= 1000) return (num / 1000).toFixed(1) + 'K';
  return num.toString();
}
</script>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
