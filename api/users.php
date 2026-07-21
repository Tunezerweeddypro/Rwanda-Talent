<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$action = sanitize(isset($_GET['action']) ? $_GET['action'] : 'list');

if ($action === 'list') {
    $page   = max(1, (int)(isset($_GET['page'])  ? $_GET['page']  : 1));
    $limit  = min(50, max(1, (int)(isset($_GET['limit']) ? $_GET['limit'] : 20)));
    $offset = ($page - 1) * $limit;
    $search = sanitize(isset($_GET['q']) ? $_GET['q'] : '');

    $where  = array();
    $params = array();

    if ($search) {
        $where[]  = '(username LIKE ? OR full_name LIKE ?)';
        $like     = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
    }

    $whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    $params[] = $limit;
    $params[] = $offset;

    $stmt = $pdo->prepare("
        SELECT user_id, full_name, username, profile_image,
               followers_count, following_count, total_likes, role, created_at
        FROM users $whereSQL
        ORDER BY followers_count DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute($params);
    jsonResponse(array('status' => 'ok', 'users' => $stmt->fetchAll(), 'page' => $page));
}

if ($action === 'profile') {
    $userId = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
    if (!$userId) jsonResponse(array('status' => 'error', 'message' => 'User ID required.'), 400);

    $stmt = $pdo->prepare('
        SELECT user_id, full_name, username, bio, profile_image, cover_image,
               province, followers_count, following_count, total_likes, role, created_at
        FROM users WHERE user_id = ? LIMIT 1
    ');
    $stmt->execute(array($userId));
    $user = $stmt->fetch();
    if (!$user) jsonResponse(array('status' => 'error', 'message' => 'User not found.'), 404);

    $vc = $pdo->prepare('SELECT COUNT(*) FROM videos WHERE user_id=? AND moderation_status="approved"');
    $vc->execute(array($userId));
    $user['video_count'] = (int) $vc->fetchColumn();

    jsonResponse(array('status' => 'ok', 'user' => $user));
}

jsonResponse(array('status' => 'error', 'message' => 'Unknown action.'), 400);
