<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/middleware.php';

requireAdmin();

$allowedStatuses = array('all', 'pending', 'approved', 'rejected');
$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : 'all';
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}

$where = '';
$params = array();
if ($statusFilter !== 'all') {
    $where = 'WHERE v.moderation_status = ?';
    $params[] = $statusFilter;
}

$sql = '
        SELECT v.video_id, v.title, v.thumbnail, v.moderation_status, v.views, v.visibility, v.created_at,
          v.ai_moderation_result,
           u.username, c.category_name
    FROM videos v
    LEFT JOIN users u ON v.user_id = u.user_id
    LEFT JOIN categories c ON v.category_id = c.category_id
    ' . $where . '
    ORDER BY v.created_at DESC
    LIMIT 50
';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$videos = $stmt->fetchAll();

$flash = getFlash();
$GLOBALS['_hide_catbar'] = true;
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Videos - Admin - impano yawe</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/premium-forms.css" rel="stylesheet">
<style>
.admin-wrap{display:flex;min-height:100vh;position:relative;}
.admin-sidebar{width:240px;background:rgba(15,15,15,0.95);border-right:1px solid rgba(255,255,255,0.1);display:flex;flex-direction:column;padding:20px 0;position:fixed;height:100vh;overflow-y:auto;z-index:900;transition:transform 0.28s ease;}
.admin-content{margin-left:240px;padding:30px;flex:1;min-width:0;}
.admin-nav-link{display:flex;align-items:center;gap:12px;padding:11px 20px;color:rgba(255,255,255,0.6);font-size:.9rem;transition:all 0.2s;text-decoration:none;border-left:3px solid transparent;}
.admin-nav-link:hover,.admin-nav-link.active{background:rgba(201,168,76,0.1);color:#C9A84C;border-left-color:#C9A84C;}
.admin-nav-link i{width:18px;text-align:center;}
.admin-section{margin-bottom:10px;padding:8px 20px 4px;font-size:.7rem;text-transform:uppercase;letter-spacing:1px;color:rgba(255,255,255,0.4);}
.status-badge{padding:3px 10px;border-radius:50px;font-size:.75rem;font-weight:600;}
.status-approved{background:rgba(46,204,113,.15);color:#2ecc71;}
.status-pending{background:rgba(243,156,18,.15);color:#f39c12;}
.status-rejected{background:rgba(231,76,60,.15);color:#e74c3c;}
.table-scroll{overflow-x:auto;-webkit-overflow-scrolling:touch;}
.rts-table{width:100%;border-collapse:collapse;min-width:700px;}
.rts-table th{padding:12px 16px;text-align:left;font-size:.8rem;text-transform:uppercase;letter-spacing:.5px;color:rgba(255,255,255,0.6);border-bottom:1px solid rgba(255,255,255,0.1);white-space:nowrap;}
.rts-table td{padding:12px 16px;border-bottom:1px solid rgba(255,255,255,0.1);font-size:.9rem;vertical-align:middle;}
.rts-table tr:hover td{background:rgba(255,255,255,0.05);}
.video-thumb-small{width:120px;height:68px;overflow:hidden;border-radius:8px;background:rgba(255,255,255,0.05);display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.video-thumb-small img{width:100%;height:100%;object-fit:cover;}
.filter-links a{margin-right:12px;text-decoration:none;color:rgba(255,255,255,0.6);padding:8px 16px;border-radius:20px;transition:all 0.2s;}
.filter-links a:hover{background:rgba(255,255,255,0.1);color:#fff;}
.filter-links a.active{background:linear-gradient(135deg, #C9A84C 0%, #E8D08A 100%);color:#0A0A0A;font-weight:600;}
@media(max-width:768px){
  .admin-sidebar{transform:translateX(-110%);position:fixed;z-index:1005;}
  body.sidebar-open .admin-sidebar{transform:translateX(0);}
  .admin-content{margin-left:0;padding:20px 12px;}
  body.sidebar-open::before{content:'';position:fixed;inset:0;background:rgba(0,0,0,0.6);z-index:1000;}
  .admin-toggle{display:flex!important;}
  .rts-table{min-width:600px;}
  .rts-table th,.rts-table td{padding:10px 12px;font-size:.82rem;}
}
@media(max-width:480px){
  .admin-content{padding:16px 10px;}
  .rts-table th,.rts-table td{padding:8px 8px;font-size:.78rem;}
}
.admin-toggle{display:none;position:fixed;top:12px;left:12px;z-index:1010;width:40px;height:40px;border-radius:10px;background:rgba(201,168,76,0.2);backdrop-filter:blur(10px);border:1px solid rgba(201,168,76,0.3);color:#C9A84C;font-size:1.2rem;align-items:center;justify-content:center;cursor:pointer;}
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
    <a href="dashboard.php" class="admin-nav-link"><i class="fa fa-gauge-high"></i>Dashboard</a>
    <a href="users.php" class="admin-nav-link"><i class="fa fa-users"></i>Users</a>
    <a href="videos.php" class="admin-nav-link active"><i class="fa fa-video"></i>Videos</a>
    <a href="categories.php" class="admin-nav-link"><i class="fa fa-tags"></i>Categories</a>
    <div class="admin-section">Moderation</div>
    <a href="reports.php" class="admin-nav-link"><i class="fa fa-flag"></i>Reports</a>
    <a href="comments.php" class="admin-nav-link"><i class="fa fa-comments"></i>Comments</a>
    <div class="admin-section">Platform</div>
    <a href="competitions.php" class="admin-nav-link"><i class="fa fa-trophy"></i>Competitions</a>
    <a href="sponsors.php" class="admin-nav-link"><i class="fa fa-handshake"></i>Sponsors</a>
    <a href="analytics.php" class="admin-nav-link"><i class="fa fa-chart-line"></i>Analytics</a>
    <a href="settings.php" class="admin-nav-link"><i class="fa fa-gear"></i>Settings</a>
    <a href="logs.php" class="admin-nav-link"><i class="fa fa-list-alt"></i>Logs</a>
    <div style="margin-top:auto;padding:12px 12px 0;border-top:1px solid var(--border);">
      <a href="../auth/logout.php" class="admin-nav-link" style="color:#e74c3c;"><i class="fa fa-sign-out-alt"></i>Logout</a>
    </div>
  </div>
  <div class="admin-content">
    <?php if ($flash): ?>
      <div class="flash-<?php echo $flash['type']; ?>"><?php echo sanitize($flash['msg']); ?></div>
    <?php endif; ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h2>Video Management<span style="color:var(--gold);">.</span></h2>
        <p style="color:var(--text-muted);">Filter and moderate uploaded videos.</p>
      </div>
    </div>
    <div class="filter-links mb-4">
      <?php foreach ($allowedStatuses as $statusOption): ?>
        <a href="videos.php?status=<?php echo $statusOption; ?>" class="<?php echo $statusFilter === $statusOption ? 'active' : ''; ?>">
          <?php echo ucfirst($statusOption); ?>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="table-scroll">
      <table class="rts-table">
        <thead>
          <tr>
            <th>Preview</th>
            <th>Title</th>
            <th>Creator</th>
            <th>Category</th>
            <th>Status</th>
            <th>Visibility</th>
            <th>Views</th>
            <th>Submitted</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($videos)): ?>
            <tr><td colspan="9" style="color:var(--text-muted);">No videos match this filter.</td></tr>
          <?php else: ?>
            <?php foreach ($videos as $video): ?>
              <tr>
                <td>
                  <div class="video-thumb-small">
                    <?php if ($video['thumbnail']): ?>
                      <img src="../<?php echo UPLOAD_THUMBNAILS . sanitize($video['thumbnail']); ?>" alt="">
                    <?php else: ?>
                      <i class="fa fa-film fa-lg" style="color:var(--text-dim);"></i>
                    <?php endif; ?>
                  </div>
                </td>
                <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                  <strong><?php echo sanitize($video['title']); ?></strong>
                  <?php if (!empty($video['ai_moderation_result'])):
                    $decoded = json_decode($video['ai_moderation_result'], true);
                    if (is_array($decoded)) {
                        $aiInfo = determineModerationStatusFromResult($decoded);
                    } else {
                        $aiInfo = null;
                    }
                  ?>
                    <?php if (!empty($aiInfo)): ?>
                      <div style="margin-top:6px;font-size:.8rem;color:var(--text-muted);">
                        AI score: <?php echo number_format(isset($aiInfo['max_score']) ? $aiInfo['max_score'] : 0, 2); ?>
                        <?php if (!empty($aiInfo['top_categories'])): 
                            $parts = array();
                            foreach ($aiInfo['top_categories'] as $k => $v) {
                                $parts[] = sanitize($k) . ' (' . number_format($v, 2) . ')';
                            }
                        ?>
                          &middot; Flagged: <?php echo implode(', ', $parts); ?>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                  <?php endif; ?>
                </td>
                <td>@<?php echo sanitize($video['username']); ?></td>
                <td><?php echo sanitize($video['category_name']); ?></td>
                <td><span class="status-badge status-<?php echo sanitize($video['moderation_status']); ?>"><?php echo sanitize(ucfirst($video['moderation_status'])); ?></span></td>
                <td><?php echo sanitize($video['visibility']); ?></td>
                <td><?php echo formatCount((int)$video['views']); ?></td>
                <td style="color:var(--text-muted);font-size:.85rem;"><?php echo date('M d', strtotime($video['created_at'])); ?></td>
                <td>
                  <?php if ($video['moderation_status'] === 'pending'): ?>
                    <form method="post" action="moderate_video.php" style="display:flex;gap:8px;flex-wrap:wrap;">
                      <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
                      <input type="hidden" name="video_id" value="<?php echo $video['video_id']; ?>">
                      <button type="submit" name="action" value="approve" class="premium-btn premium-btn-success" style="font-size:0.85rem;padding:6px 12px;">
                        <i class="fa fa-check"></i> Approve
                      </button>
                      <button type="submit" name="action" value="reject" class="premium-btn premium-btn-danger" style="font-size:0.85rem;padding:6px 12px;">
                        <i class="fa fa-times"></i> Reject
                      </button>
                    </form>
                  <?php else: ?>
                    <a href="../videos/watch.php?id=<?php echo $video['video_id']; ?>" class="premium-btn premium-btn-primary" style="font-size:0.85rem;padding:6px 12px;text-decoration:none;display:inline-block;">
                      <i class="fa fa-eye"></i> View
                    </a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="../assets/js/premium-forms.js"></script>
</body>
</html>
