<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';

echo "<h2>Applying Security Enhancements Migration...</h2>";

try {
    $sqlFile = __DIR__ . '/database/migration_security_2026.sql';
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
                // Skip duplicate errors (table already exists, etc.)
                if (!str_contains($e->getMessage(), 'already exists') && !str_contains($e->getMessage(), 'Duplicate')) {
                    echo "<p style='color: orange;'>⚠️ " . $e->getMessage() . "</p>";
                }
            }
        }
    }
    
    echo "<p style='color: green;'>✓ Security migration applied successfully!</p>";
    echo "<p><a href='index.php'>Click here to go to homepage</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}
?>
