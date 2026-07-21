<?php
require_once __DIR__ . '/../config/session.php';
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../config/database.php';
    
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        exit;
    }

    $userId = (int)$_SESSION['user_id'];

    $stmt = $pdo->prepare('SELECT playlist_id, playlist_name as name, created_at FROM playlists WHERE user_id = ? ORDER BY playlist_name ASC');
    $stmt->execute(array($userId));
    $playlists = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'playlists' => $playlists]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
