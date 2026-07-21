<?php
// Diagnostic test file to identify HTTP 500 error
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Rwanda Talent Show - Diagnostic Test</h1>";
echo "<h2>Testing required files and configurations...</h2>";

$tests = [];

// Test 1: Check required config files
echo "<h3>1. Checking Config Files</h3>";
$files = [
    'config/session.php',
    'config/database.php',
    'config/config.php',
    'config/constants.php',
    'config/error_handler.php',
    'config/ai_config.php',
];

foreach ($files as $file) {
    $path = __DIR__ . '/' . $file;
    $exists = file_exists($path);
    $tests[$file] = $exists;
    echo "<p>" . $file . ": " . ($exists ? "<span style='color:green'>✓ EXISTS</span>" : "<span style='color:red'>✗ MISSING</span>") . "</p>";
}

// Test 2: Check local config files
echo "<h3>2. Checking Local Config Files</h3>";
$localFiles = [
    'config/database.local.php',
    'config/config.local.php',
];

foreach ($localFiles as $file) {
    $path = __DIR__ . '/' . $file;
    $exists = file_exists($path);
    $tests[$file] = $exists;
    echo "<p>" . $file . ": " . ($exists ? "<span style='color:green'>✓ EXISTS</span>" : "<span style='color:red'>✗ MISSING (CRITICAL)</span>") . "</p>";
}

// Test 3: Check include files
echo "<h3>3. Checking Include Files</h3>";
$includeFiles = [
    'includes/cache.php',
    'includes/functions.php',
    'includes/navbar.php',
    'includes/footer.php',
];

foreach ($includeFiles as $file) {
    $path = __DIR__ . '/' . $file;
    $exists = file_exists($path);
    $tests[$file] = $exists;
    echo "<p>" . $file . ": " . ($exists ? "<span style='color:green'>✓ EXISTS</span>" : "<span style='color:red'>✗ MISSING</span>") . "</p>";
}

// Test 4: Check storage directories
echo "<h3>4. Checking Storage Directories</h3>";
$dirs = [
    'storage/sessions',
    'storage/cache',
    'storage/logs',
];

foreach ($dirs as $dir) {
    $path = __DIR__ . '/' . $dir;
    $exists = is_dir($path);
    $writable = $exists && is_writable($path);
    $tests[$dir] = $exists && $writable;
    echo "<p>" . $dir . ": " . ($exists ? "<span style='color:green'>✓ EXISTS</span>" : "<span style='color:red'>✗ MISSING</span>") . " - " . ($writable ? "<span style='color:green'>WRITABLE</span>" : "<span style='color:red'>NOT WRITABLE</span>") . "</p>";
}

// Test 5: Try to load config
echo "<h3>5. Testing Config Loading</h3>";
try {
    require_once __DIR__ . '/config/session.php';
    echo "<p>session.php: <span style='color:green'>✓ LOADED</span></p>";
} catch (Exception $e) {
    echo "<p>session.php: <span style='color:red'>✗ ERROR: " . htmlspecialchars($e->getMessage()) . "</span></p>";
}

try {
    require_once __DIR__ . '/config/config.php';
    echo "<p>config.php: <span style='color:green'>✓ LOADED</span></p>";
    echo "<p>SITE_NAME defined: " . (defined('SITE_NAME') ? "<span style='color:green'>✓ " . htmlspecialchars(SITE_NAME) . "</span>" : "<span style='color:red'>✗ NOT DEFINED</span>") . "</p>";
    echo "<p>SITE_URL defined: " . (defined('SITE_URL') ? "<span style='color:green'>✓ " . htmlspecialchars(SITE_URL) . "</span>" : "<span style='color:red'>✗ NOT DEFINED</span>") . "</p>";
} catch (Exception $e) {
    echo "<p>config.php: <span style='color:red'>✗ ERROR: " . htmlspecialchars($e->getMessage()) . "</span></p>";
}

// Test 6: Try database connection
echo "<h3>6. Testing Database Connection</h3>";
try {
    require_once __DIR__ . '/config/database.php';
    echo "<p>database.php: <span style='color:green'>✓ LOADED</span></p>";
    if (isset($pdo)) {
        echo "<p>PDO connection: <span style='color:green'>✓ ESTABLISHED</span></p>";
        try {
            $stmt = $pdo->query("SELECT 1");
            echo "<p>Database query: <span style='color:green'>✓ WORKING</span></p>";
        } catch (PDOException $e) {
            echo "<p>Database query: <span style='color:red'>✗ ERROR: " . htmlspecialchars($e->getMessage()) . "</span></p>";
        }
    } else {
        echo "<p>PDO connection: <span style='color:red'>✗ NOT ESTABLISHED</span></p>";
    }
} catch (Exception $e) {
    echo "<p>database.php: <span style='color:red'>✗ ERROR: " . htmlspecialchars($e->getMessage()) . "</span></p>";
}

// Test 7: Check required tables
echo "<h3>7. Checking Required Database Tables</h3>";
if (isset($pdo)) {
    $requiredTables = ['users', 'videos', 'categories'];
    foreach ($requiredTables as $table) {
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            $exists = $stmt->rowCount() > 0;
            echo "<p>" . $table . ": " . ($exists ? "<span style='color:green'>✓ EXISTS</span>" : "<span style='color:red'>✗ MISSING</span>") . "</p>";
        } catch (PDOException $e) {
            echo "<p>" . $table . ": <span style='color:red'>✗ ERROR CHECKING</span></p>";
        }
    }
} else {
    echo "<p>Cannot check tables - no database connection</p>";
}

// Summary
echo "<h2>Summary</h2>";
$failed = array_filter($tests, function($v) { return !$v; });
if (empty($failed)) {
    echo "<p style='color:green; font-size:18px;'>All basic checks passed! The error may be in the actual index.php logic.</p>";
} else {
    echo "<p style='color:red; font-size:18px;'>Failed checks:</p>";
    echo "<ul>";
    foreach (array_keys($failed) as $item) {
        echo "<li>" . htmlspecialchars($item) . "</li>";
    }
    echo "</ul>";
}

echo "<h2>Next Steps</h2>";
echo "<p>If database.local.php or config.local.php are missing, create them based on the .example files in the config directory.</p>";
echo "<p><a href='index.php'>Try loading index.php</a></p>";
