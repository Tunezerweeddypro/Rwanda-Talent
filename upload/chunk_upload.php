<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth_check.php';

header('Content-Type: application/json');

$csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!verifyCSRF($csrf_token)) jsonResponse(array('status' => 'error', 'message' => 'Invalid request.'), 403);

$userId = (int)$_SESSION['user_id'];

// Chunk info
$chunkIndex = isset($_POST['chunk_index']) ? (int)$_POST['chunk_index'] : 0;
$totalChunks = isset($_POST['total_chunks']) ? (int)$_POST['total_chunks'] : 1;
$fileName = isset($_POST['file_name']) ? sanitize($_POST['file_name']) : '';
$fileHash = isset($_POST['file_hash']) ? sanitize($_POST['file_hash']) : '';

if (empty($fileName)) jsonResponse(array('status' => 'error', 'message' => 'Invalid file name.'));

// Create temporary directory for chunks
$tempDir = __DIR__ . '/../temp/chunks/' . $userId . '_' . $fileHash . '/';
if (!is_dir($tempDir)) {
    mkdir($tempDir, 0755, true);
}

// Save chunk
$chunkFile = $tempDir . $chunkIndex;
if (!move_uploaded_file($_FILES['chunk']['tmp_name'], $chunkFile)) {
    jsonResponse(array('status' => 'error', 'message' => 'Failed to save chunk.'));
}

// Check if all chunks uploaded
$allChunksUploaded = true;
for ($i = 0; $i < $totalChunks; $i++) {
    if (!file_exists($tempDir . $i)) {
        $allChunksUploaded = false;
        break;
    }
}

if ($allChunksUploaded) {
    // Combine chunks
    $finalFileName = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $fileName);
    $videoDir = __DIR__ . '/../' . UPLOAD_VIDEOS;
    if (!is_dir($videoDir)) mkdir($videoDir, 0755, true);
    $finalPath = $videoDir . $finalFileName;

    $out = fopen($finalPath, 'wb');
    for ($i = 0; $i < $totalChunks; $i++) {
        $chunk = fopen($tempDir . $i, 'rb');
        stream_copy_to_stream($chunk, $out);
        fclose($chunk);
        unlink($tempDir . $i); // Clean up
    }
    fclose($out);
    rmdir($tempDir); // Clean up temp dir

    // Verify file is valid MP4
    $mime = getUploadedFileMimeType($finalPath);
    if ($mime !== 'video/mp4') {
        unlink($finalPath);
        jsonResponse(array('status' => 'error', 'message' => 'Invalid file type. Only MP4 allowed.'));
    }

    // Check file size
    if (filesize($finalPath) > MAX_VIDEO_SIZE) {
        unlink($finalPath);
        jsonResponse(array('status' => 'error', 'message' => 'File too large.'));
    }

    jsonResponse(array(
        'status' => 'complete',
        'file_name' => $finalFileName
    ));
} else {
    jsonResponse(array(
        'status' => 'ok',
        'chunk_index' => $chunkIndex
    ));
}
?>
