<?php
// Re-encode worker: processes jobs from storage/reencode_queue.json
// Run with: php tools/reencode_worker.php

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$queueFile = getReencodeQueuePath();
if (!is_file($queueFile)) {
    echo "Queue file not found: $queueFile\n";
    exit(0);
}

$data = file_get_contents($queueFile);
$jobs = json_decode($data, true);
if (!is_array($jobs) || empty($jobs)) {
    echo "No jobs in queue.\n";
    exit(0);
}

$ffmpeg = findExecutablePath('ffmpeg');
if ($ffmpeg === '') {
    echo "ffmpeg not found in PATH.\n";
    exit(1);
}

$remaining = array();
foreach ($jobs as $job) {
    $videoId = isset($job['video_id']) ? (int)$job['video_id'] : 0;
    $path = isset($job['path']) ? $job['path'] : '';
    echo "Processing job for video_id={$videoId}, path={$path}\n";

    if ($videoId < 1 || $path === '' || !is_file($path)) {
        echo "  -> Skipping: invalid job or missing file.\n";
        continue;
    }

    $dir = dirname($path);
    $tmp = $dir . DIRECTORY_SEPARATOR . 'tmp_' . basename($path);

    $input = escapeshellarg($path);
    $output = escapeshellarg($tmp);

    $cmd = sprintf('"%s" -y -i %s -c:v libx264 -preset fast -crf 23 -c:a aac -b:a 128k %s 2>&1', $ffmpeg, $input, $output);
    echo "  -> Running: $cmd\n";
    $out = array();
    exec($cmd, $out, $rc);
    if ($rc !== 0) {
        echo "  -> ffmpeg failed (exit $rc).\n";
        echo implode("\n", $out) . "\n";
        // keep job for retry later
        $remaining[] = $job;
        continue;
    }

    // Replace the original file atomically
    if (is_file($tmp) && filesize($tmp) > 0) {
        // backup original
        $bak = $dir . DIRECTORY_SEPARATOR . 'bak_' . basename($path) . '.' . time();
        @rename($path, $bak);
        if (!@rename($tmp, $path)) {
            echo "  -> Failed to move transcoded file into place. Restoring backup.\n";
            @rename($bak, $path);
            $remaining[] = $job;
            continue;
        }
        @unlink($bak);

        // regenerate thumbnail
        $thumbDir = __DIR__ . '/../' . UPLOAD_THUMBNAILS;
        if (!is_dir($thumbDir)) @mkdir($thumbDir, 0755, true);
        $newThumb = generateVideoThumbnail($path, $thumbDir);
        if ($newThumb) {
            // update DB thumbnail if missing
            $stmt = $pdo->prepare('SELECT thumbnail FROM videos WHERE video_id = ? LIMIT 1');
            $stmt->execute(array($videoId));
            $v = $stmt->fetch();
            if ($v && empty($v['thumbnail'])) {
                $pdo->prepare('UPDATE videos SET thumbnail = ? WHERE video_id = ?')->execute(array($newThumb, $videoId));
            }
        }

        echo "  -> Success: file re-encoded and thumbnail updated.\n";
    } else {
        echo "  -> Transcoded file missing or empty.\n";
        $remaining[] = $job;
    }
}

// Write remaining jobs back to queue
file_put_contents($queueFile, json_encode(array_values($remaining), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo "Worker finished. Remaining jobs: " . count($remaining) . "\n";
