<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    if (!isLoggedIn()) jsonResponse(array('status' => 'error', 'message' => 'Login required.'), 401);

$csrf = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!verifyCSRF($csrf)) jsonResponse(array('status' => 'error', 'message' => 'Invalid CSRF.'), 403);

$videoId = (int)(isset($_POST['video_id']) ? $_POST['video_id'] : 0);
$userId  = (int) $_SESSION['user_id'];

if (!$videoId) jsonResponse(array('status' => 'error', 'message' => 'Invalid video.'), 400);

$stmt = $pdo->prepare('SELECT save_id FROM saved_videos WHERE user_id = ? AND video_id = ? LIMIT 1');
$stmt->execute(array($userId, $videoId));
$existing = $stmt->fetch();

if ($existing) {
    $pdo->prepare('DELETE FROM saved_videos WHERE user_id = ? AND video_id = ?')->execute(array($userId, $videoId));
    $pdo->prepare('UPDATE videos SET saves_count = GREATEST(saves_count - 1, 0) WHERE video_id = ?')->execute(array($videoId));
    jsonResponse(array('status' => 'unsaved'));
} else {
    $pdo->prepare('INSERT INTO saved_videos (user_id, video_id) VALUES (?, ?)')->execute(array($userId, $videoId));
    $pdo->prepare('UPDATE videos SET saves_count = saves_count + 1 WHERE video_id = ?')->execute(array($videoId));
    jsonResponse(array('status' => 'saved'));
}
} catch (Exception $e) {
    $logger->error('Save video failed', ['video_id' => $videoId ?? 0], $e);
    jsonResponse(array('status' => 'error', 'message' => 'Failed to save video. Please try again.'), 500);
}
?>
