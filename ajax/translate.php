<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/translator.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(array('success' => false, 'error' => 'Invalid method.'), 405);

$videoId = isset($_POST['video_id']) ? (int)$_POST['video_id'] : 0;
$lang = isset($_POST['lang']) ? trim($_POST['lang']) : 'en';
$csrf = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!verifyCSRF($csrf)) jsonResponse(array('success' => false, 'error' => 'Invalid CSRF.'), 403);

if ($videoId <= 0) jsonResponse(array('success' => false, 'error' => 'Missing video_id'), 400);

$stmt = $pdo->prepare('SELECT description FROM videos WHERE video_id = ? LIMIT 1');
$stmt->execute(array($videoId));
$row = $stmt->fetch();
if (!$row) jsonResponse(array('success' => false, 'error' => 'Video not found'), 404);

$original = trim($row['description']);
if ($original === '') jsonResponse(array('success' => true, 'translated' => ''));

$translated = translateText($original, $lang, 'en');
if ($translated === '') jsonResponse(array('success' => false, 'error' => 'Translation failed'), 502);

jsonResponse(array('success' => true, 'translated' => $translated));
} catch (Exception $e) {
    $logger->error('Translation failed', ['video_id' => $videoId ?? 0, 'lang' => $lang ?? 'en'], $e);
    jsonResponse(array('success' => false, 'error' => 'Translation failed. Please try again.'), 500);
}
?>
