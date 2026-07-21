<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    // Only allow GET for quick client-side calls
    $userId = isLoggedIn() ? (int)$_SESSION['user_id'] : 0;
$currentVideoId = isset($_GET['current_video_id']) ? (int)$_GET['current_video_id'] : 0;

// If guest, return top trending by views
if ($userId === 0) {
    $stmt = $pdo->prepare('SELECT video_id FROM videos WHERE moderation_status = ? AND visibility = ? ORDER BY views DESC LIMIT ?');
    $stmt->execute(array('approved', 'public', AI_RECOMMEND_LIMIT));
    $rows = $stmt->fetchAll();
    $ids = array_map(function($r){return (int)$r['video_id'];}, $rows);
    echo json_encode(array('success' => true, 'ids' => $ids));
    exit();
}

// Check cache
$cacheStmt = $pdo->prepare('SELECT recommended_ids, expires_at FROM recommendations_cache WHERE user_id = ? ORDER BY created_at DESC LIMIT 1');
$cacheStmt->execute(array($userId));
$cache = $cacheStmt->fetch();
if ($cache && strtotime($cache['expires_at']) > time()) {
    $ids = json_decode($cache['recommended_ids'], true);
    if (is_array($ids)) {
        echo json_encode(array('success' => true, 'ids' => $ids, 'cached' => true));
        exit();
    }
}

// Build user preference lists
$likesStmt = $pdo->prepare('SELECT v.category_id FROM likes l JOIN videos v ON l.video_id=v.video_id WHERE l.user_id = ? ORDER BY l.created_at DESC LIMIT 10');
$likesStmt->execute(array($userId));
$likedCats = array();
while ($r = $likesStmt->fetch()) {
    if ($r['category_id']) $likedCats[] = $r['category_id'];
}

$followsStmt = $pdo->prepare('SELECT following_id FROM followers WHERE follower_id = ? ORDER BY created_at DESC LIMIT 20');
$followsStmt->execute(array($userId));
$followedCreators = array();
while ($r = $followsStmt->fetch()) {
    $followedCreators[] = (int)$r['following_id'];
}

// Candidate videos - reduced from 200 to 50 for better performance
$candidatesStmt = $pdo->prepare('SELECT video_id, title, description, category_id, user_id, views, likes_count FROM videos WHERE moderation_status = ? AND visibility = ? AND user_id != ? ORDER BY created_at DESC LIMIT 50');
$candidatesStmt->execute(array('approved', 'public', $userId));
$candidates = $candidatesStmt->fetchAll();

$candidatePayload = array();
foreach ($candidates as $c) {
    $candidatePayload[] = array(
        'video_id' => (int)$c['video_id'],
        'title' => $c['title'],
        'description' => $c['description'],
        'category_id' => (int)$c['category_id'],
        'user_id' => (int)$c['user_id'],
        'views' => (int)$c['views'],
        'likes_count' => (int)$c['likes_count']
    );
}

$prompt = "User watches categories: " . json_encode(array_values($likedCats)) . ". User follows creators: " . json_encode(array_values($followedCreators)) . ". From these video items: " . json_encode($candidatePayload) . "\nReturn a JSON array of the top " . AI_RECOMMEND_LIMIT . " video_id integers ranked by predicted interest.";

// Call OpenAI Responses API
if (!defined('OPENAI_API_KEY') || OPENAI_API_KEY === '' || OPENAI_API_KEY === 'your-openai-api-key') {
    // Fallback to trending
    $stmt = $pdo->prepare('SELECT video_id FROM videos WHERE moderation_status = ? AND visibility = ? ORDER BY views DESC LIMIT ?');
    $stmt->execute(array('approved', 'public', AI_RECOMMEND_LIMIT));
    $rows = $stmt->fetchAll();
    $ids = array_map(function($r){return (int)$r['video_id'];}, $rows);
    echo json_encode(array('success' => true, 'ids' => $ids, 'fallback' => true));
    exit();
}

$payload = json_encode(array(
    'model' => OPENAI_MODEL,
    'input' => $prompt,
    'max_tokens' => 512,
    'temperature' => 0.2
));

$ch = curl_init('https://api.openai.com/v1/responses');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_HTTPHEADER, array(
    'Content-Type: application/json',
    'Authorization: Bearer ' . OPENAI_API_KEY,
));
curl_setopt($ch, CURLOPT_TIMEOUT, 20);

$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$ids = array();
if ($resp !== false && $code >= 200 && $code < 300) {
    $j = json_decode($resp, true);
    // Try to extract text output; support multiple response formats
    $text = null;
    if (isset($j['output']) && is_array($j['output'])) {
        // responses API
        foreach ($j['output'] as $o) {
            if (is_string($o)) { $text = $o; break; }
            if (isset($o['text'])) { $text = $o['text']; break; }
            if (isset($o['content']) && is_array($o['content'])) {
                foreach ($o['content'] as $c) {
                    if (isset($c['text'])) { $text = $c['text']; break 2; }
                }
            }
        }
    } elseif (isset($j['choices'][0]['text'])) {
        $text = $j['choices'][0]['text'];
    }

    if ($text !== null) {
        // Attempt to find JSON array in text
        $trim = trim($text);
        $first = strpos($trim, '[');
        $last = strrpos($trim, ']');
        if ($first !== false && $last !== false && $last > $first) {
            $jsonPart = substr($trim, $first, $last - $first + 1);
            $cand = json_decode($jsonPart, true);
            if (is_array($cand)) {
                // ensure ints and limit
                foreach ($cand as $val) {
                    $ids[] = (int)$val;
                    if (count($ids) >= AI_RECOMMEND_LIMIT) break;
                }
            }
        }
    }
}

// If parsing failed, fallback to simple heuristic
if (empty($ids)) {
    // pick candidates from same categories first
    $ids = array();
    foreach ($candidatePayload as $c) {
        if (in_array($c['category_id'], $likedCats)) {
            $ids[] = $c['video_id'];
            if (count($ids) >= AI_RECOMMEND_LIMIT) break;
        }
    }
    if (empty($ids)) {
        // fallback trending
        $stmt = $pdo->prepare('SELECT video_id FROM videos WHERE moderation_status = ? AND visibility = ? ORDER BY views DESC LIMIT ?');
        $stmt->execute(array('approved', 'public', AI_RECOMMEND_LIMIT));
        $rows = $stmt->fetchAll();
        $ids = array_map(function($r){return (int)$r['video_id'];}, $rows);
    }
}

// Cache the result for 30 minutes
$expires = date('Y-m-d H:i:s', time() + 1800);
$ins = $pdo->prepare('INSERT INTO recommendations_cache (user_id, recommended_ids, expires_at) VALUES (?, ?, ?)');
$ins->execute(array($userId, json_encode($ids), $expires));

echo json_encode(array('success' => true, 'ids' => $ids));
} catch (Exception $e) {
    $logger->error('Recommendations failed', ['user_id' => $userId ?? 0], $e);
    echo json_encode(array('success' => false, 'error' => 'Failed to get recommendations'));
}
?>
