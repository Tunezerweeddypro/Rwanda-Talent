<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(array('success' => false, 'error' => 'Invalid method'), 405);
    $csrf = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!verifyCSRF($csrf)) jsonResponse(array('success' => false, 'error' => 'Invalid CSRF'), 403);

$message = isset($_POST['message']) ? trim($_POST['message']) : '';
if ($message === '') jsonResponse(array('success' => false, 'error' => 'Empty message'), 400);

if (!isset($_SESSION['ai_chat_history']) || !is_array($_SESSION['ai_chat_history'])) $_SESSION['ai_chat_history'] = array();

$lang = isset($_SESSION['language']) ? $_SESSION['language'] : 'en';
$system = "You are a helpful assistant for impano yawe, a Rwandan talent video platform. Help users discover videos, understand features, and support creators. Answer in the user's current language: $lang.";

$messages = array(array('role' => 'system', 'content' => $system));
foreach ($_SESSION['ai_chat_history'] as $h) {
    $messages[] = array('role' => $h['role'], 'content' => $h['content']);
}
$messages[] = array('role' => 'user', 'content' => $message);

if (!defined('OPENAI_API_KEY') || OPENAI_API_KEY === '' || OPENAI_API_KEY === 'your-openai-api-key') {
    jsonResponse(array('success' => false, 'error' => 'AI not configured'), 503);
}

$payload = json_encode(array(
    'model' => OPENAI_MODEL,
    'messages' => $messages,
    'max_tokens' => 400,
    'temperature' => 0.6
));
$ch = curl_init('https://api.openai.com/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json', 'Authorization: Bearer ' . OPENAI_API_KEY));
curl_setopt($ch, CURLOPT_TIMEOUT, 20);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
if ($resp === false || $code < 200 || $code >= 300) {
    jsonResponse(array('success' => false, 'error' => 'AI error'), 502);
}

$j = json_decode($resp, true);
$text = null;
if (isset($j['choices'][0]['message']['content'])) {
    $text = $j['choices'][0]['message']['content'];
} elseif (isset($j['choices'][0]['text'])) {
    $text = $j['choices'][0]['text'];
} elseif (isset($j['output']) && is_array($j['output'])) {
    foreach ($j['output'] as $o) {
        if (is_string($o)) { $text = $o; break; }
        if (isset($o['text'])) { $text = $o['text']; break; }
    }
}

if ($text === null) jsonResponse(array('success' => false, 'error' => 'No reply from AI'), 502);

$reply = trim($text);
// Save to session history
$_SESSION['ai_chat_history'][] = array('role' => 'user', 'content' => $message);
$_SESSION['ai_chat_history'][] = array('role' => 'assistant', 'content' => $reply);

jsonResponse(array('success' => true, 'reply' => $reply));

} catch (Exception $e) {
    $logger->error('AI chat failed', [], $e);
    jsonResponse(array('success' => false, 'error' => 'Failed to process request. Please try again.'), 500);
}
?>
