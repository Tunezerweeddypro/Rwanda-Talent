<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';

$stmt = $pdo->query('SELECT video_id, user_id, category_id, title, description, video_file, thumbnail, duration, hashtags, language, province, views, likes_count, comments_count, shares_count, saves_count, support_amount, moderation_status, ai_moderation_result, visibility, created_at FROM videos LIMIT 1');
$video = $stmt->fetch();

echo "<h1>Minimal Video Test</h1>";
if ($video) {
    echo "<h2>Video found: " . htmlspecialchars($video['title']) . "</h2>";
    $src = UPLOAD_VIDEOS . htmlspecialchars($video['video_file'], ENT_QUOTES);
    echo "<p>Video path: $src</p>";
    echo "<p>Full path: " . __DIR__ . '/' . $src . "</p>";
    
    if (file_exists(__DIR__ . '/' . $src)) {
        echo "<p style='color:green;'>✓ File exists!</p>";
    } else {
        echo "<p style='color:red;'>✗ File does NOT exist!</p>";
    }
    
    echo "<video controls width='800'>
            <source src='$src' type='video/mp4'>
          </video>";
} else {
    echo "<h2>No videos found in database!</h2>";
}
?>
