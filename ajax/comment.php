<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

// Initialize error logger
$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    if (!isLoggedIn()) {
        jsonResponse(array('status' => 'error', 'message' => 'Login required.'), 401);
    }

    $csrf_token  = isset($_POST['csrf_token'])   ? $_POST['csrf_token']   : '';
    if (!verifyCSRF($csrf_token)) {
        jsonResponse(array('status' => 'error', 'message' => 'Invalid request.'), 403);
    }

    // Rate limiting: max 10 writes per minute per session
    $rateKey = 'rate_comment';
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

    $videoId     = (int)(isset($_POST['video_id'])      ? $_POST['video_id']      : 0);
    $commentText = isset($_POST['comment_text']) ? trim($_POST['comment_text']) : '';
    $sanComment = sanitize($commentText);
    $parentId    = isset($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    $userId      = (int) $_SESSION['user_id'];

    if (!$videoId || empty($commentText)) {
        jsonResponse(array('status' => 'error', 'message' => 'Missing fields.'), 400);
    }
    if (mb_strlen($commentText) > 1000) {
        jsonResponse(array('status' => 'error', 'message' => 'Comment too long.'), 400);
    }

    // AI toxicity check
    $moderationResult = callOpenAIModeration(array($commentText));
    $commentStatus = 'visible';
    if ($moderationResult === null) {
        // No API; proceed as visible
        $commentStatus = 'visible';
    } else {
        // check harassment / hate scores
        $maxScore = 0.0;
        $categories = array();
        if (isset($moderationResult['category_scores']) && is_array($moderationResult['category_scores'])) {
            foreach ($moderationResult['category_scores'] as $k => $v) {
                $categories[$k] = (float)$v;
            }
        } elseif (isset($moderationResult['categories']) && is_array($moderationResult['categories'])) {
            foreach ($moderationResult['categories'] as $k => $v) {
                $categories[$k] = $v ? 1.0 : 0.0;
            }
        }
        $harass = isset($categories['harassment']) ? $categories['harassment'] : (isset($categories['hate']) ? $categories['hate'] : 0.0);
        $maxScore = max($harass, 0.0);

        if ($maxScore > 0.70) {
            jsonResponse(array('success' => false, 'error' => 'Comment violates community guidelines.'), 403);
        } elseif ($maxScore >= 0.40) {
            $commentStatus = 'pending';
        } else {
            $commentStatus = 'visible';
        }
    }

    // Start transaction for database operations
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('INSERT INTO comments (user_id, video_id, comment_text, status) VALUES (?, ?, ?, ?)');
        if (!$stmt) {
            throw new Exception('Failed to prepare comment insert statement');
        }
        
        if (!$stmt->execute(array($userId, $videoId, $sanComment, $commentStatus))) {
            throw new Exception('Failed to insert comment into database');
        }
        
        $commentId = $pdo->lastInsertId();

        if (!$parentId) {
            $updateStmt = $pdo->prepare('UPDATE videos SET comments_count = comments_count + 1 WHERE video_id = ?');
            if (!$updateStmt || !$updateStmt->execute(array($videoId))) {
                throw new Exception('Failed to update video comment count');
            }
        }

        // Notify video owner
        $ownerStmt = $pdo->prepare('SELECT user_id FROM videos WHERE video_id = ? LIMIT 1');
        if ($ownerStmt && $ownerStmt->execute(array($videoId))) {
            $owner = $ownerStmt->fetch();

            if ($owner && $owner['user_id'] !== $userId) {
                $notifText = sanitize($_SESSION['username']) . ' commented on your video.';
                $notifStmt = $pdo->prepare('INSERT INTO notifications (user_id, from_user_id, video_id, comment_id, notification_text, type) VALUES (?, ?, ?, ?, ?, "comment")');
                if ($notifStmt) {
                    $notifStmt->execute(array($owner['user_id'], $userId, $videoId, $commentId, $notifText));
                }
            }
        }

        $pdo->commit();

        $sess_image = isset($_SESSION['profile_image']) ? $_SESSION['profile_image'] : 'default.png';

        jsonResponse(array(
            'status'      => 'ok',
            'comment_id'  => $commentId,
            'parent_id'   => $parentId,
            'username'    => sanitize($_SESSION['username']),
            'avatar'      => UPLOAD_USERS . sanitize($sess_image),
            'comment_text'=> sanitize($commentText),
            'created_at'  => date('Y-m-d H:i:s'),
            'time_ago'    => timeAgo(date('Y-m-d H:i:s'))
        ));

    } catch (Exception $e) {
        $pdo->rollBack();
        $logger->error('Comment creation failed', [
            'video_id' => $videoId,
            'user_id' => $userId
        ], $e);
        jsonResponse(array('status' => 'error', 'message' => 'Failed to create comment. Please try again.'), 500);
    }

} catch (Exception $e) {
    $logger->error('Uncaught error in comment.php', [], $e);
    jsonResponse(array('status' => 'error', 'message' => 'An unexpected error occurred.'), 500);
}
