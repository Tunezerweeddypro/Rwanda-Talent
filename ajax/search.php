<?php
// ============================================================
// Rwanda Talent Show – AJAX Search Suggestions
// Returns JSON suggestions for live search dropdown
// ============================================================

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/search.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    // Only accept GET requests
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        exit;
    }

    // Rate limiting: 30 requests per minute per session
    $rateKey = 'rate_search';
    if (!isset($_SESSION[$rateKey])) {
        $_SESSION[$rateKey] = ['count' => 0, 'start' => time()];
    }
    $rate = &$_SESSION[$rateKey];
    if (time() - $rate['start'] <= 60) {
        if ($rate['count'] >= 30) {
            http_response_code(429);
            echo json_encode(['success' => false, 'error' => 'Too many requests. Slow down.']);
            exit;
        }
        $rate['count']++;
    } else {
        $rate = ['count' => 1, 'start' => time()];
    }

    $query = isset($_GET['q']) ? trim($_GET['q']) : '';

// Return empty if query is too short
$rtsSearch = new RTSSearch($pdo);

if (mb_strlen($query) < 2) {
    echo json_encode([
        'success'     => true,
        'suggestions' => [],
        'query'       => $query,
    ]);
    exit;
}

// Get live suggestions
$suggestions = $rtsSearch->getSuggestions($query, 8);

echo json_encode([
    'success'     => true,
    'suggestions' => $suggestions,
    'query'       => $query,
]);
} catch (Exception $e) {
    $logger->error('Search failed', ['query' => $query ?? ''], $e);
    echo json_encode(['success' => false, 'error' => 'Search failed. Please try again.']);
}
?>
