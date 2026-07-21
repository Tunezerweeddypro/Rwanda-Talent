<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    if (!isLoggedIn()) {
        jsonResponse(array('status' => 'error', 'message' => 'Login required.'), 401);
    }

    $csrf = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!verifyCSRF($csrf)) {
        jsonResponse(array('status' => 'error', 'message' => 'Invalid request.'), 403);
    }

    // Rate limiting: max 10 writes per minute per session
    $rateKey = 'rate_like';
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

    if (!$videoId) {
        jsonResponse(array('status' => 'error', 'message' => 'Invalid video.'), 400);
    }

    // Ensure video_dislikes table exists
    $pdo->exec('CREATE TABLE IF NOT EXISTS video_dislikes (
        dislike_id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        video_id INT NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_dislike (user_id, video_id),
        FOREIGN KEY (user_id)  REFERENCES users(user_id)  ON DELETE CASCADE,
        FOREIGN KEY (video_id) REFERENCES videos(video_id) ON DELETE CASCADE
    ) ENGINE=InnoDB');

    $pdo->beginTransaction();

try {
    $stmt = $pdo->prepare('SELECT like_id FROM likes WHERE user_id = ? AND video_id = ? LIMIT 1');
    $stmt->execute(array($userId, $videoId));
    $existing = $stmt->fetch();

    if ($existing) {
        $pdo->prepare('DELETE FROM likes WHERE user_id = ? AND video_id = ?')->execute(array($userId, $videoId));
        $pdo->prepare('UPDATE videos SET likes_count = GREATEST(likes_count - 1, 0) WHERE video_id = ?')->execute(array($videoId));
        $status = 'unliked';
    } else {
        $dislikeCheck = $pdo->prepare('SELECT dislike_id FROM video_dislikes WHERE user_id = ? AND video_id = ? LIMIT 1');
        $dislikeCheck->execute(array($userId, $videoId));
        $wasDisliked = (bool) $dislikeCheck->fetch();
        if ($wasDisliked) {
            $pdo->prepare('DELETE FROM video_dislikes WHERE user_id = ? AND video_id = ?')->execute(array($userId, $videoId));
        }

        $pdo->prepare('INSERT INTO likes (user_id, video_id) VALUES (?, ?)')->execute(array($userId, $videoId));
        $pdo->prepare('UPDATE videos SET likes_count = likes_count + 1 WHERE video_id = ?')->execute(array($videoId));
        $status = 'liked';
    }

    // Get updated counts
    $countStmt = $pdo->prepare('SELECT likes_count FROM videos WHERE video_id = ? LIMIT 1');
    $countStmt->execute(array($videoId));
    $count = (int) $countStmt->fetchColumn();

    $dislikeCountStmt = $pdo->prepare('SELECT COUNT(*) FROM video_dislikes WHERE video_id = ?');
    $dislikeCountStmt->execute(array($videoId));
    $dislikeCount = (int) $dislikeCountStmt->fetchColumn();

    if ($status === 'liked') {
        $ownerStmt = $pdo->prepare('SELECT user_id FROM videos WHERE video_id = ? LIMIT 1');
        $ownerStmt->execute(array($videoId));
        $owner = $ownerStmt->fetch();
        
        if ($owner && $owner['user_id'] !== $userId) {
            $notifText = sanitize($_SESSION['username']) . ' liked your video.';
            $pdo->prepare('INSERT INTO notifications (user_id, from_user_id, video_id, notification_text, type) VALUES (?, ?, ?, ?, "like")')
                ->execute(array($owner['user_id'], $userId, $videoId, $notifText));
        }
    }

    $pdo->commit();
    jsonResponse(array('status' => $status, 'count' => $count, 'dislike_count' => $dislikeCount));
    } catch (Exception $e) {
        $pdo->rollBack();
        $logger->error('Like operation failed', [
            'video_id' => $videoId,
            'user_id' => $userId
        ], $e);
        jsonResponse(array('status' => 'error', 'message' => 'Failed to process like. Please try again.'), 500);
    }
} catch (Exception $e) {
    $logger->error('Uncaught error in like.php', [], $e);
    jsonResponse(array('status' => 'error', 'message' => 'An unexpected error occurred.'), 500);
}
?>
