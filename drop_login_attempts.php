<?php
// Script to drop the login_attempts table to undo migration
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/config.php';

try {
    $pdo->exec('DROP TABLE IF EXISTS login_attempts');
    echo "✓ login_attempts table dropped successfully.\n";
} catch (PDOException $e) {
    echo "✗ Error dropping table: " . $e->getMessage() . "\n";
}
?>
