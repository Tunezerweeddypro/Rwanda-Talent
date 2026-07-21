<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth_check.php';

header('Content-Type: application/json');

$videoId = isset($_GET['video_id']) ? (int)$_GET['video_id'] : 0;
$userId = isLoggedIn() ? (int)$_SESSION['user_id'] : 0;

if ($videoId > 0 && $userId > 0) {
    try {
        $stmt = $pdo->prepare('SELECT views FROM videos WHERE video_id = ? AND user_id = ? LIMIT 1');
        $stmt->execute(array($videoId, $userId));
        $video = $stmt->fetch();
        
        if ($video) {
            echo json_encode(['views' => (int)$video['views']]);
        } else {
            echo json_encode(['views' => 0]);
        }
    } catch (Exception $e) {
        echo json_encode(['views' => 0]);
    }
} else {
    echo json_encode(['views' => 0]);
}
