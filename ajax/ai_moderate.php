<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(array('success' => false, 'error' => 'Invalid method.'), 405);

    $csrf = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!verifyCSRF($csrf)) jsonResponse(array('success' => false, 'error' => 'Invalid CSRF.'), 403);

    if (!isLoggedIn() || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        jsonResponse(array('success' => false, 'error' => 'Unauthorized.'), 403);
    }

    $videoId = isset($_POST['video_id']) ? (int)$_POST['video_id'] : 0;
    if ($videoId <= 0) jsonResponse(array('success' => false, 'error' => 'Missing video_id.'), 400);

    $stmt = $pdo->prepare('SELECT video_id, title, description, user_id FROM videos WHERE video_id = ? LIMIT 1');
    $stmt->execute(array($videoId));
    $video = $stmt->fetch();
    if (!$video) jsonResponse(array('success' => false, 'error' => 'Video not found.'), 404);

    $inputs = array($video['title']);
    if ($video['description'] !== null && trim($video['description']) !== '') $inputs[] = $video['description'];

    $result = callOpenAIModeration($inputs);
    $aiJson = null;
    $status = 'pending';
    if ($result === null) {
        $status = 'approved';
    } else {
        $aiJson = json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $decision = determineModerationStatusFromResult($result);
        $status = $decision['status'];
        logAIModerationEvent($video['user_id'], $videoId, $result, $status);
    }

    $u = $pdo->prepare('UPDATE videos SET moderation_status = ?, ai_moderation_result = ? WHERE video_id = ?');
    $u->execute(array($status, $aiJson, $videoId));

    jsonResponse(array('success' => true, 'video_id' => $videoId, 'moderation_status' => $status));

} catch (Exception $e) {
    $logger->error('AI moderation failed', ['video_id' => $videoId ?? 0], $e);
    jsonResponse(array('success' => false, 'error' => 'Failed to moderate video. Please try again.'), 500);
}
?>
