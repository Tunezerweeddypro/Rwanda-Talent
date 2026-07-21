<?php
// MTN MoMo webhook receiver
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Expect POST with JSON body and X-Reference-Id header
$refHeader = isset($_SERVER['HTTP_X_REFERENCE_ID']) ? $_SERVER['HTTP_X_REFERENCE_ID'] : (isset($_SERVER['HTTP_X_REFERENCE-ID']) ? $_SERVER['HTTP_X_REFERENCE-ID'] : '');
if (empty($refHeader)) {
    errorResponse('Missing reference header', 400);
}

$body = file_get_contents('php://input');
if (empty($body)) {
    errorResponse('Empty body', 400);
}

$data = json_decode($body, true);
if (!is_array($data)) {
    errorResponse('Invalid JSON', 400);
}

$secret = _cfg('MOMO_WEBHOOK_SECRET', '');
if ($secret !== '') {
    $signature = isset($_SERVER['HTTP_X_SIGNATURE']) ? $_SERVER['HTTP_X_SIGNATURE'] : (isset($_SERVER['HTTP_X_WEBHOOK_SIGNATURE']) ? $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] : '');
    if (empty($signature) || !hash_equals(hash_hmac('sha256', $body, $secret), $signature)) {
        errorResponse('Invalid webhook signature', 403);
    }
}

$logDir = __DIR__ . '/../storage/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}
@file_put_contents($logDir . '/payment_webhook.log', '[' . date('c') . '] ' . $refHeader . ' ' . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);

// Find payment by reference
$stmt = $pdo->prepare('SELECT payment_id, user_id, status FROM payments WHERE reference_id = ? LIMIT 1');
$stmt->execute(array($refHeader));
$payment = $stmt->fetch();
if (!$payment) {
    errorResponse('Payment not found', 404);
}

$newStatus = 'failed';
// Determine status from payload (provider-specific)
if (isset($data['status']) && strtolower($data['status']) === 'successful') {
    $newStatus = 'successful';
}

try {
    $u = $pdo->prepare('UPDATE payments SET status = ?, momo_status = ?, updated_at = NOW() WHERE payment_id = ?');
    $u->execute(array($newStatus, json_encode($data), $payment['payment_id']));
} catch (Exception $e) {
    errorResponse('Database update failed', 500);
}

// If successful, unlock feature (example: award badge)
if ($newStatus === 'successful') {
    try {
        // Example: award 'Supporter' badge (ensure badge exists)
        $badge = $pdo->prepare('SELECT badge_id FROM badges WHERE badge_name = ? LIMIT 1');
        $badge->execute(array('Supporter'));
        $b = $badge->fetch();
        if ($b) {
            $pdo->prepare('INSERT IGNORE INTO user_badges (user_id, badge_id) VALUES (?, ?)')->execute(array($payment['user_id'], $b['badge_id']));
        }
    } catch (Exception $e) {
        // ignore
    }
}

successResponse();

?>
