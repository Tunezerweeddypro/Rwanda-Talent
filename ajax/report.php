<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(array('status' => 'error', 'message' => 'Invalid method'), 405);
}

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    if (!isLoggedIn()) {
        jsonResponse(array('status' => 'error', 'message' => 'Login required'), 401);
    }

$csrf = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!verifyCSRF($csrf)) {
    jsonResponse(array('status' => 'error', 'message' => 'Invalid request.'), 403);
}

$videoId        = isset($_POST['video_id'])          ? (int)$_POST['video_id']          : 0;
$reportedUserId = isset($_POST['reported_user_id'])  ? (int)$_POST['reported_user_id']  : 0;
$reason         = sanitize(isset($_POST['reason'])   ? $_POST['reason']                 : '');

if (!$videoId) {
    jsonResponse(array('status' => 'error', 'message' => 'Missing video ID'), 400);
}

try {
    $stmt = $pdo->prepare('
        INSERT INTO reports (reporter_id, video_id, reason, status, created_at)
        VALUES (?, ?, ?, "pending", NOW())
    ');
    $stmt->execute(array(
        $_SESSION['user_id'],
        $videoId,
        $reason ? $reason : 'No reason provided'
    ));
    jsonResponse(array('status' => 'ok', 'message' => 'Report submitted.'));
} catch (PDOException $e) {
    $logger->error('Report submission failed (PDO)', ['video_id' => $videoId ?? 0], $e);
    jsonResponse(array('status' => 'error', 'message' => 'Could not submit report.'), 500);
}
} catch (Exception $e) {
    $logger->error('Report submission failed', ['video_id' => $videoId ?? 0], $e);
    jsonResponse(array('status' => 'error', 'message' => 'Could not submit report.'), 500);
}
?>
