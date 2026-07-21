<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

$videoId = isset($_GET['video_id']) ? (int)$_GET['video_id'] : 0;
$userId = isLoggedIn() ? (int)$_SESSION['user_id'] : 0;

if ($videoId === 0 || $userId === 0) {
    die('Invalid request');
}

try {
    // Get video info
    $stmt = $pdo->prepare('SELECT video_file, title FROM videos WHERE video_id = ? AND user_id = ? LIMIT 1');
    $stmt->execute(array($videoId, $userId));
    $video = $stmt->fetch();
    
    if (!$video) {
        die('Video not found');
    }
    
    // Try multiple possible paths
    $possiblePaths = [
        __DIR__ . '/../assets/videos/uploads/' . $video['video_file'],
        __DIR__ . '/../uploads/videos/' . $video['video_file'],
        __DIR__ . '/../uploads/' . $video['video_file'],
        __DIR__ . '/../../assets/videos/uploads/' . $video['video_file'],
        __DIR__ . '/../../uploads/videos/' . $video['video_file'],
        __DIR__ . '/../../uploads/' . $video['video_file'],
    ];
    
    $videoPath = null;
    foreach ($possiblePaths as $path) {
        if (file_exists($path)) {
            $videoPath = $path;
            break;
        }
    }
    
    if (!$videoPath) {
        die('Video file not found. Path: ' . $video['video_file']);
    }
    
    // Set headers for download
    header('Content-Type: video/mp4');
    header('Content-Disposition: attachment; filename="' . sanitize($video['title']) . '.mp4"');
    header('Content-Length: ' . filesize($videoPath));
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    
    // Output file
    readfile($videoPath);
    exit;
    
} catch (Exception $e) {
    die('Error: ' . $e->getMessage());
}
