<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/middleware.php';

requireAdmin();

$stats = array();
$queries = array(
    'total_users'    => 'SELECT COUNT(*) FROM users',
    'total_videos'   => 'SELECT COUNT(*) FROM videos',
    'total_views'    => 'SELECT COALESCE(SUM(views), 0) FROM videos',
    'total_likes'    => 'SELECT COALESCE(SUM(likes_count), 0) FROM videos',
    'pending_videos' => 'SELECT COUNT(*) FROM videos WHERE moderation_status = "pending"',
    'open_reports'   => 'SELECT COUNT(*) FROM reports WHERE status = "pending"',
    'active_comps'   => 'SELECT COUNT(*) FROM competitions WHERE status = "active"',
    'total_support'  => 'SELECT COALESCE(SUM(amount), 0) FROM supports',
);
foreach ($queries as $key => $sql) {
    try {
        $stats[$key] = $pdo->query($sql)->fetchColumn();
    } catch (PDOException $e) {
        $stats[$key] = 0;
    }
}

$recentUsers = $pdo->query('
    SELECT user_id, full_name, username, email, role, account_status, created_at
    FROM users ORDER BY created_at DESC LIMIT 8
')->fetchAll();

$recentVideos = $pdo->query('
    SELECT v.video_id, v.title, v.moderation_status, v.views, v.created_at, u.username
    FROM videos v JOIN users u ON v.user_id = u.user_id
    ORDER BY v.created_at DESC LIMIT 8
')->fetchAll();

$pendingVideos = $pdo->query('
    SELECT v.video_id, v.title, u.username, v.created_at
    FROM videos v JOIN users u ON v.user_id = u.user_id
    WHERE v.moderation_status = "pending"
    ORDER BY v.created_at ASC LIMIT 8
')->fetchAll();

$flash = getFlash();
$GLOBALS['_hide_catbar'] = true;
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - impano yawe</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<style>
.admin-wrap{display:flex;min-height:100vh;position:relative;}
.admin-sidebar{width:260px;background:var(--app-bg);border-right:none;display:flex;flex-direction:column;padding:24px 0;position:fixed;height:100vh;overflow-y:auto;z-index:900;box-shadow:none;transition:transform 0.28s ease;}
.admin-content{margin-left:260px;padding:32px;flex:1;min-width:0;background:var(--app-bg);}
.admin-nav-link{display:flex;align-items:center;gap:14px;padding:12px 24px;color:var(--text-muted);font-size:.9rem;transition:all 0.25s cubic-bezier(0.2,0.8,0.3,1);text-decoration:none;border-left:3px solid transparent;margin:2px 0;}
.admin-nav-link:hover,.admin-nav-link.active{background:rgba(254,44,85,0.08);color:var(--text);border-left-color:var(--primary);}
.admin-nav-link.active{background:linear-gradient(90deg, rgba(254,44,85,0.12), transparent);}
.admin-nav-link i{width:20px;text-align:center;font-size:1.1rem;}
.admin-section{margin-bottom:8px;padding:12px 24px 6px;font-size:.75rem;text-transform:uppercase;letter-spacing:1.2px;color:var(--text-dim);font-weight:700;}
.status-badge{padding:4px 12px;border-radius:50px;font-size:.75rem;font-weight:700;}
.status-approved{background:rgba(37,244,238,.15);color:#25F4EE;}
.status-pending{background:rgba(247,208,70,.15);color:#F7D046;}
.status-rejected{background:rgba(254,44,85,.15);color:#FE2C55;}
.status-active{background:rgba(37,244,238,.15);color:#25F4EE;}
.status-suspended{background:rgba(247,208,70,.15);color:#F7D046;}
.status-banned{background:rgba(254,44,85,.15);color:#FE2C55;}
.table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch;}
.rts-table{width:100%;border-collapse:collapse;min-width:600px;}
.rts-table th{padding:14px 16px;text-align:left;font-size:.78rem;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);border-bottom:1px solid var(--border);font-weight:800;white-space:nowrap;}
.rts-table td{padding:14px 16px;border-bottom:1px solid var(--border);font-size:.92rem;}
.rts-table tr:hover td{background:var(--bg3);}
.stat-card{
  background:linear-gradient(135deg, var(--card-bg), var(--bg3));
  border:1px solid var(--border);
  border-radius:var(--radius-lg);
  padding:24px;
  transition:all 0.3s ease;
  position:relative;
  overflow:hidden;
}
.stat-card::before{
  content:'';
  position:absolute;
  top:0;
  left:0;
  width:100%;
  height:4px;
  background:linear-gradient(90deg, var(--primary), var(--primary-2));
}
.stat-card:hover{
  box-shadow:var(--shadow-primary);
  border-color:rgba(254,44,85,0.3);
}
.stat-icon{
  width:50px;
  height:50px;
  background:linear-gradient(135deg, var(--primary), var(--primary-2));
  border-radius:14px;
  display:flex;
  align-items:center;
  justify-content:center;
  color:#fff;
  font-size:1.4rem;
  box-shadow:0 4px 16px rgba(254,44,85,0.3);
}
.stat-number{
  font-size:1.8rem;
  font-weight:900;
  margin:8px 0 4px;
  background:linear-gradient(135deg, var(--text), var(--primary-2));
  -webkit-background-clip:text;
  -webkit-text-fill-color:transparent;
  background-clip:text;
}
.stat-label{
  color:var(--text-muted);
  font-size:.85rem;
  font-weight:600;
  text-transform:uppercase;
  letter-spacing:.5px;
}
@media(max-width:768px){
  .admin-sidebar{transform:translateX(-110%);position:fixed;z-index:1005;}
  body.sidebar-open .admin-sidebar{transform:translateX(0);}
  .admin-content{margin-left:0;padding:20px 12px;}
  body.sidebar-open::before{content:'';position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:1000;}
  .admin-toggle{display:flex!important;}
  .stat-card{padding:16px;}
  .stat-number{font-size:1.4rem;}
  .rts-table{min-width:500px;}
  
  .admin-section {
    font-size: 0.7rem;
    padding: 10px 20px 4px;
  }
  
  .admin-nav-link {
    padding: 10px 20px;
    font-size: 0.85rem;
  }
}

@media(max-width:480px){
  .admin-content{padding:16px 10px;}
  .stat-card{padding:12px;}
  .stat-icon{width:40px;height:40px;font-size:1.1rem;}
  .stat-number{font-size:1.2rem;}
  .rts-table th,.rts-table td{padding:10px 10px;font-size:.82rem;}
  
  .admin-sidebar {
    width: 260px;
  }
  
  .admin-section {
    font-size: 0.65rem;
    padding: 8px 16px 4px;
  }
  
  .admin-nav-link {
    padding: 8px 16px;
    font-size: 0.8rem;
    gap: 10px;
  }
  
  .admin-nav-link i {
    font-size: 1rem;
    width: 18px;
  }
  
  .stat-card {
    border-radius: 8px;
  }
  
  .rts-card {
    border-radius: 8px;
    padding: 12px;
  }
}

@media(max-width:360px){
  .admin-content{padding:12px 8px;}
  .stat-card{padding:10px;}
  .stat-icon{width:36px;height:36px;font-size:1rem;}
  .stat-number{font-size:1.1rem;}
  .stat-label{font-size:0.75rem;}
  .rts-table th,.rts-table td{padding:8px 8px;font-size:.75rem;}
  .rts-table{min-width:400px;}
}
.admin-toggle{display:none;position:fixed;top:12px;left:12px;z-index:1010;width:40px;height:40px;border-radius:10px;background:rgba(255,255,255,0.08);backdrop-filter:blur(10px);border:none;color:#fff;font-size:1.2rem;align-items:center;justify-content:center;cursor:pointer;}
</style>
</head>
<body>
<button class="admin-toggle" onclick="document.body.classList.toggle('sidebar-open')"><i class="fa fa-bars"></i></button>
<div class="admin-wrap">

  <div class="admin-sidebar">
    <div style="padding:0 20px 20px;border-bottom:1px solid var(--border);">
      <div style="font-size:1.6rem;font-weight:900;color:var(--gold);">RTS Admin</div>
    </div>

    <div class="admin-section">Main</div>
    <a href="dashboard.php" class="admin-nav-link active"><i class="fa fa-gauge-high"></i>Dashboard</a>
    <a href="users.php"     class="admin-nav-link"><i class="fa fa-users"></i>Users</a>
    <a href="videos.php"    class="admin-nav-link"><i class="fa fa-video"></i>Videos</a>
    <a href="categories.php" class="admin-nav-link"><i class="fa fa-tags"></i>Categories</a>

    <div class="admin-section">Moderation</div>
    <a href="reports.php"  class="admin-nav-link"><i class="fa fa-flag"></i>Reports
      <?php if ($stats['open_reports'] > 0): ?>
        <span class="ms-auto badge-gold"><?php echo $stats['open_reports']; ?></span>
      <?php endif; ?>
    </a>
    <a href="comments.php" class="admin-nav-link"><i class="fa fa-comments"></i>Comments</a>

    <div class="admin-section">Platform</div>
    <a href="competitions.php" class="admin-nav-link"><i class="fa fa-trophy"></i>Competitions</a>
    <a href="sponsors.php"     class="admin-nav-link"><i class="fa fa-handshake"></i>Sponsors</a>
    <a href="analytics.php"    class="admin-nav-link"><i class="fa fa-chart-line"></i>Analytics</a>
    <a href="settings.php"     class="admin-nav-link"><i class="fa fa-gear"></i>Settings</a>
    <a href="logs.php"         class="admin-nav-link"><i class="fa fa-list-alt"></i>Logs</a>

    <div style="margin-top:auto;padding:12px 12px 0;border-top:1px solid var(--border);">
      <a href="../auth/logout.php" class="admin-nav-link" style="color:#e74c3c;">
        <i class="fa fa-sign-out-alt"></i>Logout
      </a>
    </div>
  </div>

  <div class="admin-content">

    <?php if ($flash): ?>
      <div class="flash-<?php echo $flash['type']; ?>"><?php echo sanitize($flash['msg']); ?></div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h2>Admin Dashboard<span style="color:var(--gold)">.</span></h2>
        <p style="color:var(--text-muted)">Platform overview &mdash; <?php echo date('l, F j, Y'); ?></p>
      </div>

    </div>

    <div class="row g-3 mb-4">
      <?php
      $statCards = array(
        array('fa-users',      'Total Users',    number_format($stats['total_users'])),
        array('fa-video',      'Total Videos',   number_format($stats['total_videos'])),
        array('fa-eye',        'Total Views',    formatCount($stats['total_views'])),
        array('fa-heart',      'Total Likes',    formatCount($stats['total_likes'])),
        array('fa-clock',      'Pending Videos', number_format($stats['pending_videos'])),
        array('fa-flag',       'Open Reports',   number_format($stats['open_reports'])),
        array('fa-trophy',     'Active Comps',   number_format($stats['active_comps'])),
        array('fa-money-bill', 'Total Support',  number_format($stats['total_support']) . ' RWF'),
      );
      foreach ($statCards as $sc):
      ?>
        <div class="col-6 col-md-3">
          <div class="stat-card">
            <div class="stat-icon mb-3"><i class="fa <?php echo $sc[0]; ?>"></i></div>
            <div class="stat-number"><?php echo $sc[2]; ?></div>
            <div class="stat-label"><?php echo $sc[1]; ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="row g-4">
      <div class="col-lg-6">
        <div class="rts-card p-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5>Recent Users</h5>
            <a href="users.php" style="color:var(--gold);font-size:.85rem;">View all</a>
          </div>
          <div class="table-scroll">
          <table class="rts-table">
            <thead>
              <tr><th>User</th><th>Role</th><th>Status</th><th>Joined</th></tr>
            </thead>
            <tbody>
              <?php foreach ($recentUsers as $u): ?>
                <tr>
                  <td>
                    <div style="font-weight:600;"><?php echo sanitize($u['full_name']); ?></div>
                    <div style="color:var(--text-muted);font-size:.8rem;">@<?php echo sanitize($u['username']); ?></div>
                  </td>
                  <td><span class="badge-gold"><?php echo sanitize($u['role']); ?></span></td>
                  <td><span class="status-badge status-<?php echo $u['account_status']; ?>"><?php echo $u['account_status']; ?></span></td>
                  <td style="color:var(--text-muted);font-size:.8rem;"><?php echo date('M d', strtotime($u['created_at'])); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="rts-card p-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h5>Recent Videos</h5>
            <a href="videos.php" style="color:var(--gold);font-size:.85rem;">View all</a>
          </div>
          <div class="table-scroll">
          <table class="rts-table">
            <thead>
              <tr><th>Title</th><th>Creator</th><th>Status</th><th>Views</th></tr>
            </thead>
            <tbody>
              <?php foreach ($recentVideos as $v): ?>
                <tr>
                  <td>
                    <div style="font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:160px;">
                      <?php echo sanitize($v['title']); ?>
                    </div>
                  </td>
                  <td style="color:var(--text-muted);font-size:.85rem;">@<?php echo sanitize($v['username']); ?></td>
                  <td><span class="status-badge status-<?php echo $v['moderation_status']; ?>"><?php echo $v['moderation_status']; ?></span></td>
                  <td style="color:var(--text-muted);"><?php echo formatCount((int)$v['views']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          </div>
        </div>
      </div>
    </div>

    <div class="rts-card p-4 mt-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5>Pending Video Reviews</h5>
        <a href="videos.php?status=pending" style="color:var(--gold);font-size:.85rem;">View all</a>
      </div>
      <div class="table-scroll">
      <table class="rts-table">
        <thead>
          <tr><th>Title</th><th>Creator</th><th>Submitted</th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php if (empty($pendingVideos)): ?>
            <tr><td colspan="4" style="color:var(--text-muted);">No videos are awaiting approval.</td></tr>
          <?php else: ?>
            <?php foreach ($pendingVideos as $pv): ?>
              <tr>
                <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                  <?php echo sanitize($pv['title']); ?>
                </td>
                <td style="color:var(--text-muted);font-size:.85rem;">@<?php echo sanitize($pv['username']); ?></td>
                <td style="color:var(--text-muted);font-size:.85rem;">
                  <?php echo date('M d', strtotime($pv['created_at'])); ?>
                </td>
                <td>
                  <form method="post" action="moderate_video.php" style="display:inline-flex;gap:6px;flex-wrap:wrap;">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
                    <input type="hidden" name="video_id" value="<?php echo $pv['video_id']; ?>">
                    <button type="submit" name="action" value="approve" class="btn btn-sm btn-success">Approve</button>
                    <button type="submit" name="action" value="reject" class="btn btn-sm btn-danger">Reject</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
      </div>
    </div>

  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
</body>
</html>
