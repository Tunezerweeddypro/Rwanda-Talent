<?php
require_once __DIR__ . '/../config/session.php';
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../config/database.php';
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
        exit;
    }

    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        exit;
    }

    $userId = (int)$_SESSION['user_id'];
    $videoIds = isset($_POST['video_ids']) ? json_decode($_POST['video_ids'], true) : [];

    if (empty($videoIds) || $userId === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit;
    }

    $deleted = 0;
    
    foreach ($videoIds as $videoId) {
        $videoId = (int)$videoId;
        
        // Get video file paths before deletion
        $stmt = $pdo->prepare('SELECT video_file, thumbnail FROM videos WHERE video_id = ? AND user_id = ? LIMIT 1');
        $stmt->execute(array($videoId, $userId));
        $video = $stmt->fetch();
        
        if ($video) {
            // Delete video file
            if (!empty($video['video_file']) && file_exists(__DIR__ . '/../uploads/videos/' . $video['video_file'])) {
                unlink(__DIR__ . '/../uploads/videos/' . $video['video_file']);
            }
            
            // Delete thumbnail
            if (!empty($video['thumbnail']) && file_exists(__DIR__ . '/../assets/images/thumbnails/' . $video['thumbnail'])) {
                unlink(__DIR__ . '/../assets/images/thumbnails/' . $video['thumbnail']);
            }
            
            // Delete from database
            $deleteStmt = $pdo->prepare('DELETE FROM videos WHERE video_id = ? AND user_id = ?');
            $deleteStmt->execute(array($videoId, $userId));
            $deleted += $deleteStmt->rowCount();
        }
    }
    
    echo json_encode(['success' => true, 'deleted' => $deleted]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
