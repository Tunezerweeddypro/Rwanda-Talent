<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$userId  = (int) $_SESSION['user_id'];
$videoId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$videoId) redirect('/user/dashboard.php');

$stmt = $pdo->prepare('SELECT video_id, user_id, category_id, title, description, video_file, thumbnail, duration, hashtags, language, province, views, likes_count, comments_count, shares_count, saves_count, support_amount, moderation_status, ai_moderation_result, visibility, created_at FROM videos WHERE video_id=? AND user_id=? LIMIT 1');
$stmt->execute(array($videoId, $userId));
$video = $stmt->fetch();
if (!$video) redirect('/user/dashboard.php');

$categories = $pdo->query('SELECT category_id, category_name, description, category_image, created_at FROM categories ORDER BY category_name')->fetchAll();
$errors  = array();
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!verifyCSRF($csrf_token)) {
        $errors[] = 'Invalid request.';
    } else {
        $title       = sanitize(isset($_POST['title'])       ? $_POST['title']       : '');
        $description = sanitize(isset($_POST['description']) ? $_POST['description'] : '');
        $categoryId  = (int)(isset($_POST['category_id'])    ? $_POST['category_id'] : 0);
        $hashtags    = sanitize(isset($_POST['hashtags'])     ? $_POST['hashtags']    : '');
        $vis_raw     = isset($_POST['visibility']) ? $_POST['visibility'] : 'public';
        $visibility  = in_array($vis_raw, array('public','private')) ? $vis_raw : 'public';

        if (empty($title)) $errors[] = 'Title is required.';
        if ($categoryId < 1) $errors[] = 'Please select a category.';

        if (empty($errors)) {
            $catStmt = $pdo->prepare('SELECT category_id FROM categories WHERE category_id = ? LIMIT 1');
            $catStmt->execute(array($categoryId));
            if (!$catStmt->fetch()) {
                $errors[] = 'Invalid category.';
            }
        }

        if (empty($errors)) {
            $thumbnail = $video['thumbnail'];
            if (!empty($_FILES['thumbnail']['name'])) {
                $up = uploadFile($_FILES['thumbnail'], __DIR__ . '/../' . UPLOAD_THUMBNAILS,
                    array('image/jpeg','image/pjpeg','image/png','image/x-png'), MAX_IMAGE_SIZE, true);
                if ($up) {
                    $thumbnail = $up;
                } else {
                    $errors[] = 'Invalid thumbnail image. Allowed: JPEG, PNG only.';
                }
            }
        }

        if (empty($errors)) {
            $pdo->prepare('UPDATE videos SET title=?,description=?,category_id=?,hashtags=?,visibility=?,thumbnail=?, moderation_status="pending" WHERE video_id=? AND user_id=?')
                ->execute(array($title,$description,$categoryId,$hashtags,$visibility,$thumbnail,$videoId,$userId));
            $success = 'Video updated successfully!';
            $stmt = $pdo->prepare('SELECT video_id, user_id, category_id, title, description, video_file, thumbnail, duration, hashtags, language, province, views, likes_count, comments_count, shares_count, saves_count, support_amount, moderation_status, ai_moderation_result, visibility, created_at FROM videos WHERE video_id=? AND user_id=? LIMIT 1');
            $stmt->execute(array($videoId, $userId));
            $video = $stmt->fetch();
        }
    }
}

$csrf = generateCSRF();
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Video - impano yawe</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
<link href="../assets/css/modern-ui.css" rel="stylesheet">
<style>.page-wrap{display:flex;min-height:100vh;flex-direction:column;}.page-content{flex:1;padding:16px 24px;padding-bottom:170px;margin-top:0;}@media(max-width:600px){.page-content{padding:16px!important;}}</style>
</head>
<body>
<div class="page-wrap">
  <div class="page-content">
    <div style="max-width:700px;">
      <h2 style="margin-bottom:4px;">Edit Video<span style="color:var(--gold)">.</span></h2>
      <p style="color:var(--text-muted);margin-bottom:24px;">Update your video details.</p>

      <?php foreach ($errors as $e): ?><div class="flash-error"><?php echo sanitize($e); ?></div><?php endforeach; ?>
      <?php if ($success): ?><div class="flash-success"><?php echo sanitize($success); ?></div><?php endif; ?>

      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
        <div class="rts-card p-4">
          <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" value="<?php echo sanitize($video['title']); ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Description</label>
            <textarea name="description" class="form-control" rows="4"><?php echo sanitize($video['description']); ?></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-select">
              <option value="">Select...</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat['category_id']; ?>" <?php echo $video['category_id']==$cat['category_id'] ? 'selected':''; ?>>
                  <?php echo sanitize($cat['category_name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Hashtags</label>
            <input type="text" name="hashtags" class="form-control" value="<?php echo sanitize($video['hashtags']); ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Visibility</label>
            <select name="visibility" class="form-select">
              <option value="public"  <?php echo $video['visibility']==='public'  ? 'selected':''; ?>>Public</option>
              <option value="private" <?php echo $video['visibility']==='private' ? 'selected':''; ?>>Private</option>
            </select>
          </div>
          <div class="mb-4">
            <label class="form-label">Replace Thumbnail (optional)</label>
            <input type="file" name="thumbnail" class="form-control" accept="image/*">
            <?php if ($video['thumbnail']): ?>
              <img src="../<?php echo UPLOAD_THUMBNAILS . sanitize($video['thumbnail']); ?>" class="mt-2" style="height:80px;max-width:100%;width:auto;border-radius:8px;" alt="">
            <?php endif; ?>
          </div>
          <div class="d-flex gap-3 flex-wrap">
            <button type="submit" class="btn-gold"><i class="fa fa-save me-1"></i>Save Changes</button>
            <a href="../videos/watch.php?id=<?php echo $videoId; ?>" class="btn-outline-gold">View Video</a>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js"></script>
</body>
</html>
