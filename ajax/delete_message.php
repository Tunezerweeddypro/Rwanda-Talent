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
$deleteForEveryone = isset($_POST['delete_for_everyone']) ? (bool)$_POST['delete_for_everyone'] : false;

if (!$msgId) {
    jsonResponse(array('status' => 'error', 'message' => 'Missing message ID'));
}

// Check if we own this message
$checkStmt = $pdo->prepare('SELECT sender_id, receiver_id FROM messages WHERE message_id = ? LIMIT 1');
$checkStmt->execute(array($msgId));
$msg = $checkStmt->fetch();

if (!$msg) {
    jsonResponse(array('status' => 'error', 'message' => 'Message not found'));
}

if ($deleteForEveryone && $msg['sender_id'] === $myId) {
    // Delete for everyone (sender is owner)
    $pdo->prepare('DELETE FROM messages WHERE message_id = ?')->execute(array($msgId));
    jsonResponse(array('status' => 'ok', 'message' => 'Deleted for everyone'));
} elseif (!$deleteForEveryone && ($msg['sender_id'] === $myId || $msg['receiver_id'] === $myId)) {
    // Delete just for me using soft delete columns
    if ($msg['sender_id'] === $myId) {
        $pdo->prepare('UPDATE messages SET deleted_by_sender = 1 WHERE message_id = ?')->execute(array($msgId));
    } else {
        $pdo->prepare('UPDATE messages SET deleted_by_receiver = 1 WHERE message_id = ?')->execute(array($msgId));
    }
    jsonResponse(array('status' => 'ok', 'message' => 'Deleted for you'));
} else {
        jsonResponse(array('status' => 'error', 'message' => 'Not authorized'));
    }
} catch (Exception $e) {
    $logger->error('Delete message failed', ['message_id' => $msgId ?? 0], $e);
    jsonResponse(array('status' => 'error', 'message' => 'Failed to delete message. Please try again.'), 500);
}
?>