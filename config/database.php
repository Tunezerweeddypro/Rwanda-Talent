<?php
// ============================================================
// Rwanda Talent Show – Database Connection (PDO)
// ============================================================

// Prefer APP_ENV if defined, otherwise fall back to HTTP_HOST detection
if (defined('APP_ENV')) {
    $isLocal = (APP_ENV === 'development' || APP_ENV === 'local');
} else {
    $httpHost = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
    $isLocal = (empty($httpHost) || strpos($httpHost, 'localhost') !== false || strpos($httpHost, '127.0.0.1') !== false);
}

if ($isLocal) {
    require_once __DIR__ . '/database.local.php';
} else {
    require_once __DIR__ . '/database.production.php';
}

try {
    if (!isset($pdo)) {
        $pdo = new PDO(
            "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
            $dbuser,
            $dbpass
        );
        $pdo->setAttribute(PDO::ATTR_ERRMODE,            PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES,   false);
    }

} catch (PDOException $e) {
    throw new Exception('Database connection failed: ' . $e->getMessage(), 0, $e);
}
?>
