<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$user = 'root';
$pass = '';

echo "<h2>Setting up Rwanda Talent Database...</h2>";

try {
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p style='color: green;'>✓ Connected to MySQL server successfully!</p>";

    $sqlFile = __DIR__ . '/database/rwanda_talent_show.sql';
    if (!file_exists($sqlFile)) {
        die("<p style='color: red;'>✗ Database SQL file not found!</p>");
    }

    $sql = file_get_contents($sqlFile);
    $pdo->exec($sql);
    echo "<p style='color: green;'>✓ Database and tables created successfully!</p>";
    echo "<p style='color: green;'><strong>Setup complete!</strong></p>";
    echo "<p><a href='index.php'>Click here to go to the homepage</a></p>";

} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}
?>