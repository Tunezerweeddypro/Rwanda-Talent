<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/user/dashboard.php');
}

$csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!verifyCSRF($csrf_token)) {
    setFlash('error', 'Invalid request.');
    redirect('/user/dashboard.php');
}

$videoId = isset($_POST['video_id']) ? (int) $_POST['video_id'] : 0;
if ($videoId < 1) {
    setFlash('error', 'Invalid video.');
    redirect('/user/dashboard.php');
}

$stmt = $pdo->prepare('SELECT video_file, thumbnail, user_id FROM videos WHERE video_id = ? LIMIT 1');
$stmt->execute(array($videoId));
$video = $stmt->fetch();
if (!$video || $video['user_id'] !== $_SESSION['user_id']) {
    setFlash('error', 'You cannot delete this video.');
    redirect('/user/dashboard.php');
}

$videoPath = __DIR__ . '/../' . UPLOAD_VIDEOS . $video['video_file'];
if (!empty($video['video_file']) && is_file($videoPath)) {
    @unlink($videoPath);
}

$thumbPath = __DIR__ . '/../' . UPLOAD_THUMBNAILS . $video['thumbnail'];
if (!empty($video['thumbnail']) && is_file($thumbPath)) {
    @unlink($thumbPath);
}

$deleteStmt = $pdo->prepare('DELETE FROM videos WHERE video_id = ? AND user_id = ?');
$deleteStmt->execute(array($videoId, $_SESSION['user_id']));

setFlash('success', 'Video deleted successfully.');
redirect('/user/dashboard.php');
