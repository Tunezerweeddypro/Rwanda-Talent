<?php
// ============================================================
// Rwanda Talent Show – Trending Analytics
// ============================================================

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

// Top videos by views in last 7 days
$stmt = $pdo->query('
    SELECT v.video_id, v.title, v.views, v.likes_count, v.comments_count,
           u.username, c.category_name
    FROM videos v
    JOIN users u ON v.user_id = u.user_id
    LEFT JOIN categories c ON v.category_id = c.category_id
    WHERE v.moderation_status = "approved"
      AND v.visibility = "public"
      AND v.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ORDER BY v.views DESC
    LIMIT 20
');

$trending = $stmt->fetchAll();

// Top categories
$catStmt = $pdo->query('
    SELECT c.category_name, COUNT(v.video_id) AS video_count, COALESCE(SUM(v.views), 0) AS total_views
    FROM categories c
    LEFT JOIN videos v ON c.category_id = v.category_id AND v.moderation_status = "approved"
    GROUP BY c.category_id
    ORDER BY total_views DESC
    LIMIT 10
');

$categories = $catStmt->fetchAll();

jsonResponse([
    'status'     => 'ok',
    'trending'   => $trending,
    'categories' => $categories,
    'generated'  => date('Y-m-d H:i:s'),
]);
