<?php
// ============================================================
// Rwanda Talent Show – Real-time Notifications (SSE)
// ============================================================

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit();
}

// Server-Sent Events headers
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('X-Accel-Buffering: no');

$userId    = (int) $_SESSION['user_id'];
$lastCheck = time();

// Send initial ping
echo "event: ping\n";
echo "data: connected\n\n";
ob_flush();
flush();

// Poll for new notifications (max 30 seconds)
$maxTime = time() + 30;

while (time() < $maxTime) {

    $stmt = $pdo->prepare('
        SELECT notification_id, notification_text, type, created_at
        FROM notifications
        WHERE user_id = ? AND status = "unread"
        ORDER BY created_at DESC
        LIMIT 5
    ');
    $stmt->execute([$userId]);
    $notifs = $stmt->fetchAll();

    if (!empty($notifs)) {
        echo "event: notification\n";
        echo "data: " . json_encode($notifs) . "\n\n";
        ob_flush();
        flush();
    }

    sleep(5);

    if (connection_aborted()) break;
}

echo "event: close\n";
echo "data: timeout\n\n";
ob_flush();
flush();
