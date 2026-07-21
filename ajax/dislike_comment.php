<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    if (!isLoggedIn()) {
        jsonResponse(array('status' => 'error', 'message' => 'Login required.'), 401);
    }

$commentId = (int)(isset($_POST['comment_id']) ? $_POST['comment_id'] : 0);
$myId = (int) $_SESSION['user_id'];

if (!$commentId) {
    jsonResponse(array('status' => 'error', 'message' => 'Invalid comment.'), 400);
}

$stmt = $pdo->prepare('SELECT comment_id, dislikes FROM comments WHERE comment_id = ? LIMIT 1');
$stmt->execute(array($commentId));
$comment = $stmt->fetch();

if (!$comment) {
    jsonResponse(array('status' => 'error', 'message' => 'Comment not found.'), 404);
}

$checkStmt = $pdo->prepare('SELECT comment_dislike_id FROM comment_dislikes WHERE user_id = ? AND comment_id = ? LIMIT 1');
$checkStmt->execute(array($myId, $commentId));
$existing = $checkStmt->fetch();

if ($existing) {
    $pdo->prepare('DELETE FROM comment_dislikes WHERE user_id = ? AND comment_id = ?')->execute(array($myId, $commentId));
    
    $pdo->prepare('UPDATE comments SET dislikes = GREATEST(dislikes - 1, 0) WHERE comment_id = ?')->execute(array($commentId));
    
    $countStmt = $pdo->prepare('SELECT dislikes FROM comments WHERE comment_id = ? LIMIT 1');
    $countStmt->execute(array($commentId));
    $count = (int) $countStmt->fetchColumn();
    
    jsonResponse(array('status' => 'undisliked', 'count' => $count));
} else {
    $pdo->prepare('INSERT INTO comment_dislikes (user_id, comment_id) VALUES (?, ?)')->execute(array($myId, $commentId));
    
    $pdo->prepare('UPDATE comments SET dislikes = dislikes + 1 WHERE comment_id = ?')->execute(array($commentId));
    
    $countStmt = $pdo->prepare('SELECT dislikes FROM comments WHERE comment_id = ? LIMIT 1');
    $countStmt->execute(array($commentId));
    $count = (int) $countStmt->fetchColumn();
    
    jsonResponse(array('status' => 'disliked', 'count' => $count));
} catch (Exception $e) {
    $logger->error('Dislike comment failed', ['comment_id' => $commentId ?? 0], $e);
    jsonResponse(array('status' => 'error', 'message' => 'Failed to process dislike. Please try again.'), 500);
}
?>
