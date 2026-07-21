<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    if (!isLoggedIn()) {
        jsonResponse(array('messages' => array(), 'my_id' => 0));
    }

$myId = (int) $_SESSION['user_id'];
$userId = (int)(isset($_GET['user_id']) ? $_GET['user_id'] : 0);
$lastMsgId = isset($_GET['last_id']) ? (int)$_GET['last_id'] : 0;

if (!$userId || $userId === $myId) {
    jsonResponse(array('messages' => array(), 'my_id' => $myId));
}

if ($lastMsgId > 0) {
    $stmt = $pdo->prepare('
        SELECT m.message_id, m.sender_id, m.receiver_id, m.message, m.media_file, m.is_seen, m.created_at
        FROM messages m
        WHERE ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
        AND ((m.sender_id = ? AND m.deleted_by_sender = 0) OR (m.receiver_id = ? AND m.deleted_by_receiver = 0))
        AND m.message_id > ?
        ORDER BY m.created_at ASC
    ');
    $stmt->execute(array($myId, $userId, $userId, $myId, $myId, $myId, $lastMsgId));
    $messages = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare('
        SELECT m.message_id, m.sender_id, m.receiver_id, m.message, m.media_file, m.is_seen, m.created_at
        FROM messages m
        WHERE ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
        AND ((m.sender_id = ? AND m.deleted_by_sender = 0) OR (m.receiver_id = ? AND m.deleted_by_receiver = 0))
        ORDER BY m.created_at ASC
        LIMIT 100
    ');
    $stmt->execute(array($myId, $userId, $userId, $myId, $myId, $myId));
    $messages = $stmt->fetchAll();
}

// Mark as read
$pdo->prepare('UPDATE messages SET is_seen = 1 WHERE sender_id = ? AND receiver_id = ? AND is_seen = 0')
    ->execute(array($userId, $myId));

jsonResponse(array('messages' => $messages, 'my_id' => $myId));
} catch (Exception $e) {
    $logger->error('get_chat_messages failed', ['user_id' => $userId ?? 0], $e);
    jsonResponse(array('messages' => array(), 'my_id' => $myId ?? 0, 'error' => 'Failed to load messages'), 500);
}
?>
