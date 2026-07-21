<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';

echo "<h2>Applying Upload System Migration...</h2>";

try {
    $sqlFile = __DIR__ . '/database/migration_upload_2026.sql';
    if (!file_exists($sqlFile)) {
        die("<p style='color: red;'>✗ Migration SQL file not found!</p>");
    }

    $sql = file_get_contents($sqlFile);
    $statements = explode(';', $sql);
    
    foreach ($statements as $stmt) {
        $stmt = trim($stmt);
        if (!empty($stmt)) {
            try {
                $pdo->exec($stmt);
            } catch (PDOException $e) {
                if (!str_contains($e->getMessage(), 'Duplicate column name')) {
                    echo "<p style='color: orange;'>⚠️ " . $e->getMessage() . "</p>";
                }
            }
        }
    }
    
    echo "<p style='color: green;'>✓ Upload system migration applied!</p>";
    echo "<p><a href='index.php'>Home</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}
?>
