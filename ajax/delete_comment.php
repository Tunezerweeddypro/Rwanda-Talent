<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    if (!isLoggedIn()) jsonResponse(array('status' => 'error', 'message' => 'Login required.'), 401);

$commentId = (int)(isset($_POST['comment_id']) ? $_POST['comment_id'] : 0);
$userId    = (int) $_SESSION['user_id'];

if (!$commentId) jsonResponse(array('status' => 'error', 'message' => 'Invalid comment.'), 400);

$stmt = $pdo->prepare('SELECT comment_id, user_id, video_id FROM comments WHERE comment_id = ? LIMIT 1');
$stmt->execute(array($commentId));
$comment = $stmt->fetch();

if (!$comment) jsonResponse(array('status' => 'error', 'message' => 'Comment not found.'), 404);

if ((int)$comment['user_id'] !== $userId) jsonResponse(array('status' => 'error', 'message' => 'Not allowed.'), 403);

$pdo->prepare('DELETE FROM comments WHERE comment_id = ?')->execute(array($commentId));

$pdo->prepare('UPDATE videos SET comments_count = GREATEST(comments_count - 1, 0) WHERE video_id = ?')->execute(array($comment['video_id']));

    jsonResponse(array('status' => 'ok'));
} catch (Exception $e) {
    $logger->error('Delete comment failed', ['comment_id' => $commentId ?? 0], $e);
    jsonResponse(array('status' => 'error', 'message' => 'Failed to delete comment. Please try again.'), 500);
}
?>