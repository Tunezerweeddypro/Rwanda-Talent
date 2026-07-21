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
if (!verifyCSRF($csrf)) jsonResponse(array('status' => 'error', 'message' => 'Invalid request.'), 403);

$rateKey = 'rate_dislike';
if (!isset($_SESSION[$rateKey])) {
    $_SESSION[$rateKey] = array('count' => 0, 'start' => time());
}
$rate = &$_SESSION[$rateKey];
if (time() - $rate['start'] <= 60) {
    if ($rate['count'] >= 10) {
        jsonResponse(array('status' => 'error', 'message' => 'Too many requests. Please wait.'), 429);
    }
    $rate['count']++;
} else {
    $rate['start'] = time();
    $rate['count'] = 1;
}

$videoId = (int)(isset($_POST['video_id']) ? $_POST['video_id'] : 0);
$userId  = (int) $_SESSION['user_id'];

if (!$videoId) jsonResponse(array('status' => 'error', 'message' => 'Invalid video.'), 400);

// Ensure video_dislikes table exists
$pdo->exec('CREATE TABLE IF NOT EXISTS video_dislikes (
    dislike_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    video_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_dislike (user_id, video_id),
    FOREIGN KEY (user_id)  REFERENCES users(user_id)  ON DELETE CASCADE,
    FOREIGN KEY (video_id) REFERENCES videos(video_id) ON DELETE CASCADE
) ENGINE=InnoDB');

$pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT dislike_id FROM video_dislikes WHERE user_id = ? AND video_id = ? LIMIT 1');
    $stmt->execute(array($userId, $videoId));
    $existing = $stmt->fetch();

    // Remove opposite like if it exists
    $likeCheck = $pdo->prepare('SELECT like_id FROM likes WHERE user_id = ? AND video_id = ? LIMIT 1');
    $likeCheck->execute(array($userId, $videoId));
    $wasLiked = (bool) $likeCheck->fetch();
    if ($wasLiked) {
        $pdo->prepare('DELETE FROM likes WHERE user_id = ? AND video_id = ?')->execute(array($userId, $videoId));
        $pdo->prepare('UPDATE videos SET likes_count = GREATEST(likes_count - 1, 0) WHERE video_id = ?')->execute(array($videoId));
    }

    if ($existing) {
        $pdo->prepare('DELETE FROM video_dislikes WHERE user_id = ? AND video_id = ?')->execute(array($userId, $videoId));
        $status = 'undisliked';
    } else {
        $pdo->prepare('INSERT INTO video_dislikes (user_id, video_id) VALUES (?, ?)')->execute(array($userId, $videoId));
        $status = 'disliked';
    }

    // Get updated counts
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM video_dislikes WHERE video_id = ?');
    $countStmt->execute(array($videoId));
    $dislikeCount = (int) $countStmt->fetchColumn();

    $likesCountStmt = $pdo->prepare('SELECT likes_count FROM videos WHERE video_id = ? LIMIT 1');
    $likesCountStmt->execute(array($videoId));
    $likeCount = (int) $likesCountStmt->fetchColumn();

    $pdo->commit();
    jsonResponse(array(
        'status' => $status,
        'dislike_count' => $dislikeCount,
        'like_count' => $likeCount
    ));
} catch (Exception $e) {
    $pdo->rollBack();
    $logger->error('Dislike operation failed', ['video_id' => $videoId ?? 0], $e);
    jsonResponse(array('status' => 'error', 'message' => 'Failed to process dislike. Please try again.'), 500);
}
?>