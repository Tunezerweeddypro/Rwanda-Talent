<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';

echo "<h2>Applying Message Deletion Columns Migration...</h2>";

try {
    $sqlFile = __DIR__ . '/database/migrations/add_message_deletion_columns.sql';
    if (!file_exists($sqlFile)) {
        die("<p style='color: red;'>✗ Migration SQL file not found!</p>");
    }

    $sql = file_get_contents($sqlFile);
    
    // Split by semicolon to execute each statement
    $statements = explode(';', $sql);
    $success = 0;
    
    foreach ($statements as $stmt) {
        $stmt = trim($stmt);
        if (!empty($stmt)) {
            try {
                $pdo->exec($stmt);
                $success++;
            } catch (PDOException $e) {
                // Skip duplicate errors (column already exists, etc.)
                if (!str_contains($e->getMessage(), 'already exists') && !str_contains($e->getMessage(), 'Duplicate')) {
                    echo "<p style='color: orange;'>⚠️ " . $e->getMessage() . "</p>";
                }
            }
        }
    }
    
    echo "<p style='color: green;'>✓ Message deletion columns migration applied successfully!</p>";
    echo "<p><a href='index.php'>Click here to go to homepage</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}
?>
