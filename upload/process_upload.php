<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

header('Content-Type: application/json');

$csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!verifyCSRF($csrf_token)) jsonResponse(array('status' => 'error', 'message' => 'Invalid request.'), 403);

$userId      = (int) $_SESSION['user_id'];
$title       = sanitize(isset($_POST['title'])       ? $_POST['title']       : '');
$description = sanitize(isset($_POST['description']) ? $_POST['description'] : '');
$categoryId  = (int)(isset($_POST['category_id'])    ? $_POST['category_id'] : 0);
$hashtags    = sanitize(isset($_POST['hashtags'])     ? $_POST['hashtags']    : '');
$province    = sanitize(isset($_POST['province'])     ? $_POST['province']    : '');
$vis_raw     = isset($_POST['visibility']) ? $_POST['visibility'] : 'public';
$visibility  = in_array($vis_raw, array('public','private')) ? $vis_raw : 'public';

if (empty($title))      jsonResponse(array('status' => 'error', 'message' => 'Title is required.'));
if ($categoryId < 1)    jsonResponse(array('status' => 'error', 'message' => 'Please select a category.'));
if (empty($_POST['content_confirmation']) || $_POST['content_confirmation'] !== 'on') {
    jsonResponse(array('status' => 'error', 'message' => 'You must confirm that your video follows copyright and violence rules.'));
}

$catStmt = $pdo->prepare('SELECT category_id FROM categories WHERE category_id = ? LIMIT 1');
$catStmt->execute(array($categoryId));
if (!$catStmt->fetch()) jsonResponse(array('status' => 'error', 'message' => 'Invalid category.'));

if (empty($_FILES['video_file']['name'])) jsonResponse(array('status' => 'error', 'message' => 'No video file provided.'));

$videoDir = __DIR__ . '/../' . UPLOAD_VIDEOS;
if (!is_dir($videoDir)) mkdir($videoDir, 0755, true);

// Simple per-IP upload rate limit (max 5 uploads per hour)
$uploaderIp = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
$rateDir = __DIR__ . '/../storage/upload_rate';
if (!is_dir($rateDir)) @mkdir($rateDir, 0755, true);
$rateFile = $rateDir . '/' . preg_replace('/[^a-z0-9_.-]/i', '_', $uploaderIp) . '.json';
$rateData = array('count' => 0, 'reset' => time());
if (is_file($rateFile)) {
    $d = @json_decode(@file_get_contents($rateFile), true);
    if (is_array($d)) $rateData = $d;
}
$now = time();
if ($now > ($rateData['reset'] + 3600)) {
    $rateData = array('count' => 0, 'reset' => $now);
}
if ($rateData['count'] >= 5) {
    jsonResponse(array('status' => 'error', 'message' => 'Upload rate limit exceeded. Try again later.'), 429);
}

$videoFile = uploadFile(
    $_FILES['video_file'],
    $videoDir,
    array('video/mp4', 'video/webm', 'video/quicktime'),
    MAX_VIDEO_SIZE,
    false
);

if (!$videoFile) jsonResponse(array('status' => 'error', 'message' => 'Invalid video file. Allowed: MP4, WebM, MOV.'), 400);

// Increment rate counter on successful preliminary upload save
$rateData['count']++;
file_put_contents($rateFile, json_encode($rateData));

// Duplicate file detection
$videoPath = $videoDir . $videoFile;
$fileHash = hash_file('sha256', $videoPath);

$checkStmt = $pdo->prepare('SELECT video_id, title, user_id FROM videos WHERE file_hash = ? LIMIT 1');
$checkStmt->execute(array($fileHash));
$duplicate = $checkStmt->fetch();

if ($duplicate) {
    // Check if user is owner of duplicate
    if ($duplicate['user_id'] === $userId) {
        // Allow re-upload for same user, delete old file
        unlink($videoPath);
        jsonResponse(array(
            'status' => 'duplicate',
            'message' => 'You already uploaded this video!',
            'video_id' => $duplicate['video_id'],
            'title' => $duplicate['title']
        ));
    } else {
        unlink($videoPath);
        jsonResponse(array(
            'status' => 'error',
            'message' => 'This video already exists on the platform!'
        ));
    }
}

// If ffprobe exists, perform a lightweight probe to ensure the file is a valid MP4
$ffprobe = findExecutablePath('ffprobe');
if ($ffprobe !== '') {
    $videoArg = escapeshellarg($videoPath);
    $probeCmd = sprintf('%s -v error -select_streams v:0 -show_entries stream=codec_name -of default=nokey=1:noprint_wrappers=1 %s 2>&1', escapeshellarg($ffprobe), $videoArg);
    $probeOut = @shell_exec($probeCmd);
    if ($probeOut === null || trim($probeOut) === '') {
        // Invalid video according to ffprobe — remove file and return error
        @unlink($videoPath);
        jsonResponse(array('status' => 'error', 'message' => 'Uploaded video failed validation.'), 400);
    }
}

$thumbnail = null;
$thumbDir = __DIR__ . '/../' . UPLOAD_THUMBNAILS;
if (!is_dir($thumbDir)) mkdir($thumbDir, 0755, true);
if (!empty($_FILES['thumbnail']['name'])) {
    $thumbnail = uploadFile(
        $_FILES['thumbnail'],
        $thumbDir,
        array('image/jpeg', 'image/pjpeg', 'image/png', 'image/x-png'),
        MAX_IMAGE_SIZE,
        true
    );
    if (!$thumbnail) {
        jsonResponse(array('status' => 'error', 'message' => 'Invalid thumbnail image. Allowed: JPEG, PNG only.'));
    }
} else {
    $videoPath = $videoDir . $videoFile;
    $generatedThumbnail = generateVideoThumbnail($videoPath, $thumbDir);
    if ($generatedThumbnail) {
        $thumbnail = $generatedThumbnail;
    }
}

$aiInputs = array($title);
if ($description !== '') {
    $aiInputs[] = $description;
}
if ($hashtags !== '') {
    $aiInputs[] = $hashtags;
}

// Call AI moderation and store raw JSON. Decision: rejected / flagged / approved
$moderationResult = callOpenAIModeration($aiInputs);
$aiModerationJson = null;
$moderationStatus = 'pending';
if ($moderationResult === null) {
    // If API not available or key missing, default to approved to avoid blocking uploads
    $moderationStatus = 'approved';
} else {
    $aiModerationJson = json_encode($moderationResult, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $decision = determineModerationStatusFromResult($moderationResult);
    $moderationStatus = $decision['status'];
    // Log event; video_id is not yet known so pass null for now
    logAIModerationEvent($userId, null, $moderationResult, $moderationStatus);
}

$stmt = $pdo->prepare(
    'INSERT INTO videos
        (user_id, category_id, title, description, video_file, thumbnail,
         hashtags, province, visibility, moderation_status, file_hash, ai_moderation_result, created_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
);
$stmt->execute(array($userId, $categoryId, $title, $description, $videoFile, $thumbnail, $hashtags, $province, $visibility, $moderationStatus, $fileHash, $aiModerationJson));

$videoId = (int) $pdo->lastInsertId();
    // If ffmpeg is available, enqueue a background re-encode job to ensure browser-friendly codecs
    if (function_exists('findExecutablePath') && findExecutablePath('ffmpeg') !== '') {
        // Use the queue so a worker can re-encode in background
        enqueueReencodeJob($videoId, $videoDir . $videoFile);
    }
jsonResponse(array('status' => 'ok', 'video_id' => $videoId));
