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

// Rate limiting: max 10 writes per minute per session
$rateKey = 'rate_follow';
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

$targetId = (int)(isset($_POST['user_id']) ? $_POST['user_id'] : 0);
$myId     = (int) $_SESSION['user_id'];

if (!$targetId || $targetId === $myId) jsonResponse(array('status' => 'error', 'message' => 'Invalid user.'), 400);

$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare('SELECT follow_id FROM followers WHERE follower_id = ? AND following_id = ? LIMIT 1');
    $stmt->execute(array($myId, $targetId));
    $existing = $stmt->fetch();

    if ($existing) {
        $pdo->prepare('DELETE FROM followers WHERE follower_id = ? AND following_id = ?')->execute(array($myId, $targetId));
        
        $pdo->prepare('UPDATE users SET followers_count = GREATEST(followers_count - 1, 0) WHERE user_id = ?')->execute(array($targetId));
        $pdo->prepare('UPDATE users SET following_count = GREATEST(following_count - 1, 0) WHERE user_id = ?')->execute(array($myId));
        
        $countStmt = $pdo->prepare('SELECT followers_count FROM users WHERE user_id = ? LIMIT 1');
        $countStmt->execute(array($targetId));
        $count = (int) $countStmt->fetchColumn();
        
        $response = array('status' => 'unfollowed', 'following' => false, 'count' => $count);
    } else {
        $pdo->prepare('INSERT INTO followers (follower_id, following_id) VALUES (?, ?)')->execute(array($myId, $targetId));
        
        $pdo->prepare('UPDATE users SET followers_count = followers_count + 1 WHERE user_id = ?')->execute(array($targetId));
        $pdo->prepare('UPDATE users SET following_count = following_count + 1 WHERE user_id = ?')->execute(array($myId));
        
        $notifText = sanitize($_SESSION['username']) . ' started following you.';
        $pdo->prepare('INSERT INTO notifications (user_id, from_user_id, notification_text, type) VALUES (?, ?, ?, "follow")')
            ->execute(array($targetId, $myId, $notifText));
        
        $countStmt = $pdo->prepare('SELECT followers_count FROM users WHERE user_id = ? LIMIT 1');
        $countStmt->execute(array($targetId));
        $count = (int) $countStmt->fetchColumn();
        
        $response = array('status' => 'followed', 'following' => true, 'count' => $count);
    }

    $pdo->commit();
    jsonResponse($response);
} catch (Exception $e) {
    $pdo->rollBack();
    $logger->error('Follow operation failed', ['target_id' => $targetId ?? 0], $e);
    jsonResponse(array('status' => 'error', 'message' => 'Failed to process follow. Please try again.'), 500);
}
?>
