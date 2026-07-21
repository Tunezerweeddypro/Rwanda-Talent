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
    $playlistId = isset($_POST['playlist_id']) ? (int)$_POST['playlist_id'] : 0;
    $videoIds = isset($_POST['video_ids']) ? json_decode($_POST['video_ids'], true) : [];

    if (empty($playlistId) || empty($videoIds) || $userId === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit;
    }

    // Verify playlist belongs to user
    $stmt = $pdo->prepare('SELECT playlist_id FROM playlists WHERE playlist_id = ? AND user_id = ? LIMIT 1');
    $stmt->execute(array($playlistId, $userId));
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Playlist not found']);
        exit;
    }
    
    $added = 0;
    
    foreach ($videoIds as $videoId) {
        $videoId = (int)$videoId;
        
        // Check if video belongs to user
        $videoStmt = $pdo->prepare('SELECT video_id FROM videos WHERE video_id = ? AND user_id = ? LIMIT 1');
        $videoStmt->execute(array($videoId, $userId));
        if ($videoStmt->fetch()) {
            // Check if video is already in playlist
            $checkStmt = $pdo->prepare('SELECT playlist_video_id FROM playlist_videos WHERE playlist_id = ? AND video_id = ? LIMIT 1');
            $checkStmt->execute(array($playlistId, $videoId));
            
            if (!$checkStmt->fetch()) {
                // Add to playlist
                $insertStmt = $pdo->prepare('INSERT INTO playlist_videos (playlist_id, video_id) VALUES (?, ?)');
                $insertStmt->execute(array($playlistId, $videoId));
                $added += $insertStmt->rowCount();
            }
        }
    }
    
    echo json_encode(['success' => true, 'added' => $added]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
