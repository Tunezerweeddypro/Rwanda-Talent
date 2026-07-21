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
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';

    if (empty($name) || $userId === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit;
    }

    $stmt = $pdo->prepare('INSERT INTO playlists (user_id, playlist_name, created_at) VALUES (?, ?, NOW())');
    $stmt->execute(array($userId, $name));
    
    echo json_encode(['success' => true, 'playlist_id' => $pdo->lastInsertId()]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
