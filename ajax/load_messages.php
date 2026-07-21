<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    if (!isLoggedIn()) {
        jsonResponse(array('conversations' => array()));
    }

    $userId = (int) $_SESSION['user_id'];

    $stmt = $pdo->prepare('
        SELECT 
            m.sender_id,
            m.receiver_id,
            u.username,
            u.profile_image,
            m.message,
            m.created_at,
            m.is_seen,
            CASE 
                WHEN m.sender_id = ? THEN m.receiver_id 
                ELSE m.sender_id 
            END as other_user_id
        FROM messages m
        JOIN users u ON (CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END) = u.user_id
        WHERE (m.sender_id = ? OR m.receiver_id = ?)
        AND m.message_id = (
            SELECT MAX(message_id) 
            FROM messages m2 
            WHERE (m2.sender_id = m.sender_id AND m2.receiver_id = m.receiver_id)
               OR (m2.sender_id = m.receiver_id AND m2.receiver_id = m.sender_id)
        )
        ORDER BY m.created_at DESC
    ');
    $stmt->execute(array($userId, $userId, $userId, $userId));
    $conversations = $stmt->fetchAll();

    jsonResponse(array('conversations' => $conversations));
} catch (Exception $e) {
    $logger->error('Load messages failed', [], $e);
    jsonResponse(array('conversations' => array()));
}
?>NoNewline
