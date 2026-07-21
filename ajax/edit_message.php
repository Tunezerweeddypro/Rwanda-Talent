<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    if (!isLoggedIn()) {
        jsonResponse(array('status' => 'error', 'message' => 'Please login first'));
    }

$myId = (int)$_SESSION['user_id'];
$msgId = isset($_POST['message_id']) ? (int)$_POST['message_id'] : 0;
$newMessage = isset($_POST['message']) ? sanitize(trim($_POST['message'])) : '';

if (!$msgId || empty($newMessage)) {
    jsonResponse(array('status' => 'error', 'message' => 'Missing required fields'));
}

// Check if we own this message
$checkStmt = $pdo->prepare('SELECT sender_id FROM messages WHERE message_id = ? LIMIT 1');
$checkStmt->execute(array($msgId));
$msg = $checkStmt->fetch();

if (!$msg) {
    jsonResponse(array('status' => 'error', 'message' => 'Message not found'));
}

if ($msg['sender_id'] !== $myId) {
    jsonResponse(array('status' => 'error', 'message' => 'Not authorized to edit this message'));
}

// Update the message
$updateStmt = $pdo->prepare('UPDATE messages SET message = ? WHERE message_id = ?');
$updateStmt->execute(array($newMessage, $msgId));

    jsonResponse(array('status' => 'ok', 'message' => 'Message updated'));
} catch (Exception $e) {
    $logger->error('Edit message failed', ['message_id' => $msgId ?? 0], $e);
    jsonResponse(array('status' => 'error', 'message' => 'Failed to edit message. Please try again.'), 500);
}
?>