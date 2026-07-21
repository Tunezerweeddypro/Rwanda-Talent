<?php
require_once __DIR__ . '/../config/database.php';
// Safety: only allow running from CLI or local host
if (PHP_SAPI !== 'cli') {
    $remoteAddr = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    if (php_sapi_name() !== 'cli' && $remoteAddr !== '127.0.0.1') {
        die('Migration can only be run from CLI or localhost.');
    }
}

try {
    $check = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'likes' AND COLUMN_NAME = 'created_at'");
    $exists = (bool) $check->fetchColumn();
    if ($exists) {
        echo "Column 'created_at' already exists on 'likes'. No action taken.\n";
        exit(0);
    }

    echo "Adding 'created_at' column to 'likes'...\n";
    $pdo->exec("ALTER TABLE likes ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER video_id");
    echo "Done.\n";
} catch (PDOException $e) {
    echo "Migration error: " . $e->getMessage() . "\n";
    exit(1);
}
