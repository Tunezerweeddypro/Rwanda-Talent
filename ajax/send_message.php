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

    // Require CSRF token for state-changing requests
    $csrfToken = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!verifyCSRF($csrfToken)) {
        jsonResponse(array('status' => 'error', 'message' => 'Invalid CSRF'), 403);
    }

    // Handle both field names
    $toUserId = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : (isset($_POST['to_user_id']) ? (int)$_POST['to_user_id'] : 0);
    $message = isset($_POST['message']) ? sanitize(trim($_POST['message'])) : '';

    if (!$toUserId || !$message) {
        jsonResponse(array('status' => 'error', 'message' => 'Missing fields'));
    }

    if (mb_strlen($message) > 5000) {
        jsonResponse(array('status' => 'error', 'message' => 'Message too long'));
    }

    $myId = (int) $_SESSION['user_id'];

    // Prevent sending messages to self
    if ($myId === $toUserId) {
        jsonResponse(array('status' => 'error', 'message' => 'Cannot send message to yourself'));
    }

    try {
        $checkStmt = $pdo->prepare('SELECT user_id FROM users WHERE user_id = ? AND account_status = "active" LIMIT 1');
        if (!$checkStmt) {
            throw new Exception('Failed to prepare user check statement');
        }
        
        if (!$checkStmt->execute(array($toUserId))) {
            throw new Exception('Failed to check recipient user');
        }
        
        if (!$checkStmt->fetch()) {
            jsonResponse(array('status' => 'error', 'message' => 'User not found or inactive'));
        }

        $insertStmt = $pdo->prepare('
            INSERT INTO messages (sender_id, receiver_id, message)
            VALUES (?, ?, ?)
        ');
        if (!$insertStmt) {
            throw new Exception('Failed to prepare message insert statement');
        }
        
        if (!$insertStmt->execute(array($myId, $toUserId, $message))) {
            throw new Exception('Failed to insert message into database');
        }

        $msgId = $pdo->lastInsertId();

        // Send notification
        try {
            $notifText = sanitize($_SESSION['username']) . ' sent you a message.';
            $notifStmt = $pdo->prepare('INSERT INTO notifications (user_id, from_user_id, notification_text, type) VALUES (?, ?, ?, "message")');
            if ($notifStmt) {
                $notifStmt->execute(array($toUserId, $myId, $notifText));
            }
        } catch (Exception $notifError) {
            $logger->warning('Failed to create notification for message', [
                'sender_id' => $myId,
                'receiver_id' => $toUserId
            ]);
            // Don't fail the message send due to notification failure
        }

        jsonResponse(array(
            'status' => 'ok',
            'message_id' => $msgId,
            'message' => 'Message sent'
        ));

    } catch (Exception $e) {
        $logger->error('Message sending failed', [
            'sender_id' => $myId,
            'receiver_id' => $toUserId
        ], $e);
        jsonResponse(array('status' => 'error', 'message' => 'Failed to send message. Please try again.'), 500);
    }

} catch (Exception $e) {
    $logger->error('Uncaught error in send_message.php', [], $e);
    jsonResponse(array('status' => 'error', 'message' => 'An unexpected error occurred.'), 500);
}
