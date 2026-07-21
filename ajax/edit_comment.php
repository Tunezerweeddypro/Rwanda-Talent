<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    if (!isLoggedIn()) jsonResponse(array('status' => 'error', 'message' => 'Login required.'), 401);

$commentId   = (int)(isset($_POST['comment_id'])   ? $_POST['comment_id']   : 0);
$commentText = sanitize(isset($_POST['comment_text']) ? $_POST['comment_text'] : '');
$userId      = (int) $_SESSION['user_id'];

if (!$commentId || empty($commentText)) jsonResponse(array('status' => 'error', 'message' => 'Missing fields.'), 400);
if (mb_strlen($commentText) > 1000) jsonResponse(array('status' => 'error', 'message' => 'Comment too long.'), 400);

$stmt = $pdo->prepare('SELECT comment_id, user_id FROM comments WHERE comment_id = ? LIMIT 1');
$stmt->execute(array($commentId));
$comment = $stmt->fetch();

if (!$comment) jsonResponse(array('status' => 'error', 'message' => 'Comment not found.'), 404);
if ((int)$comment['user_id'] !== $userId) jsonResponse(array('status' => 'error', 'message' => 'Not allowed.'), 403);

$pdo->prepare('UPDATE comments SET comment_text = ? WHERE comment_id = ?')->execute(array($commentText, $commentId));

    jsonResponse(array('status' => 'ok'));
} catch (Exception $e) {
    $logger->error('Edit comment failed', ['comment_id' => $commentId ?? 0], $e);
    jsonResponse(array('status' => 'error', 'message' => 'Failed to edit comment. Please try again.'), 500);
}
?>