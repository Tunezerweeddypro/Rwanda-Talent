<?php
/**
 * Frontend Error Logging Endpoint
 * Receives JavaScript errors and logs them
 */

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
    exit;
}

// Extract error info
$errorInfo = array(
    'type' => $input['type'] ?? 'unknown',
    'message' => $input['message'] ?? 'No message',
    'filename' => $input['filename'] ?? '',
    'lineno' => $input['lineno'] ?? 0,
    'stack' => substr($input['stack'] ?? '', 0, 1000),
    'url' => $input['url'] ?? '',
);

// Get or create logger
$logger = ErrorLogger::getInstance(__DIR__ . '/../logs', $pdo);

// Log the error
$logger->warning('Frontend JavaScript Error', $errorInfo);

// Respond with success
http_response_code(200);
echo json_encode([
    'status' => 'success',
    'message' => 'Error logged',
    'timestamp' => date('Y-m-d H:i:s')
]);
