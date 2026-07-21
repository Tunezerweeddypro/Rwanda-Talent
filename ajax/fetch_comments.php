<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    $video_id = isset($_GET['video_id']) ? intval($_GET['video_id']) : 0;
    if (!$video_id) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid video ID']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM comments WHERE video_id = ? AND status = 'visible'");
    $stmt->execute([$video_id]);
    $result = $stmt->fetch();

    echo json_encode([
        'status' => 'ok',
        'count' => intval($result['count'])
    ]);
} catch (Exception $e) {
    $logger->error('Fetch comments failed', ['video_id' => $video_id ?? 0], $e);
    echo json_encode(['status' => 'error', 'message' => 'Failed to fetch comments. Please try again.']);
}
?>