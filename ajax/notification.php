<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    if (!isLoggedIn()) jsonResponse(array('count' => 0));

$action = sanitize(isset($_GET['action']) ? $_GET['action'] : (isset($_POST['action']) ? $_POST['action'] : 'count'));
$userId = (int) $_SESSION['user_id'];

if ($action === 'count') {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND status = "unread"');
    $stmt->execute(array($userId));
    jsonResponse(array('count' => (int) $stmt->fetchColumn()));
}

if ($action === 'list') {
    $stmt = $pdo->prepare('
        SELECT notification_id, notification_text, type, status, created_at, from_user_id, video_id, comment_id
        FROM notifications WHERE user_id = ?
        ORDER BY created_at DESC LIMIT 20
    ');
    $stmt->execute(array($userId));
    jsonResponse(array('notifications' => $stmt->fetchAll()));
}

if ($action === 'mark_read') {
    $stmt = $pdo->prepare('UPDATE notifications SET status = "read" WHERE user_id = ?');
    $stmt->execute(array($userId));
    jsonResponse(array('status' => 'ok'));
}

jsonResponse(array('status' => 'error', 'message' => 'Unknown action.'), 400);
} catch (Exception $e) {
    $logger->error('Notification failed', ['action' => $action ?? 'unknown'], $e);
    jsonResponse(array('status' => 'error', 'message' => 'Failed to process notification.'), 500);
}
?>
