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
    $field = isset($_POST['field']) ? trim($_POST['field']) : '';
    $value = isset($_POST['value']) ? trim($_POST['value']) : '';
    $videoIds = isset($_POST['video_ids']) ? json_decode($_POST['video_ids'], true) : [];

    if (empty($field) || empty($videoIds) || $userId === 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
        exit;
    }

    // Map field names to database columns
    $fieldMap = [
        'title' => 'title',
        'description' => 'description',
        'tags' => 'tags',
        'visibility' => 'visibility',
        'ai_use' => 'ai_use',
        'audience' => 'audience',
        'category' => 'category',
        'comments' => 'allow_comments',
        'shorts_remixing' => 'allow_shorts_remixing',
        'video_language' => 'video_language'
    ];

    $dbField = isset($fieldMap[$field]) ? $fieldMap[$field] : null;

    if (!$dbField) {
        echo json_encode(['success' => false, 'message' => 'Invalid field']);
        exit;
    }

    // Build the update query
    $placeholders = implode(',', array_fill(0, count($videoIds), '?'));
    
    $sql = "UPDATE videos SET $dbField = ? WHERE video_id IN ($placeholders) AND user_id = ?";
    $params = array_merge([$value], $videoIds, [$userId]);
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $updated = $stmt->rowCount();
    
    echo json_encode(['success' => true, 'updated' => $updated]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
