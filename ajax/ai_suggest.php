<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ErrorLogger.php';

header('Content-Type: application/json');

$logger = ErrorLogger::getInstance(__DIR__ . '/../logs');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(array('success' => false, 'error' => 'Invalid method.'), 405);
    $csrf = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!verifyCSRF($csrf)) jsonResponse(array('success' => false, 'error' => 'Invalid CSRF.'), 403);

    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $description = isset($_POST['description']) ? trim($_POST['description']) : '';
    if ($title === '' && $description === '') jsonResponse(array('success' => false, 'error' => 'Missing input.'), 400);

if (!defined('OPENAI_API_KEY') || OPENAI_API_KEY === '' || OPENAI_API_KEY === 'your-openai-api-key') {
    jsonResponse(array('success' => false, 'error' => 'AI not configured.'), 503);
}

$prompt = "Given this video title and description for a talent platform in Rwanda, return JSON exactly in this format:\n{" . '"suggested_tags": ["tag1","tag2"], "suggested_category": "Music", "improved_title": "..."}' . "\nTitle: " . $title . "\nDescription: " . $description . "\nReturn only the JSON object with these keys and nothing else.";

$messages = array(
    array('role' => 'system', 'content' => 'You are a helpful assistant for impano yawe. Return valid JSON only, without explanation.'),
    array('role' => 'user', 'content' => $prompt)
);

$payload = json_encode(array(
    'model' => OPENAI_MODEL,
    'messages' => $messages,
    'max_tokens' => 200,
    'temperature' => 0.3
));

$ch = curl_init('https://api.openai.com/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json', 'Authorization: Bearer ' . OPENAI_API_KEY));
curl_setopt($ch, CURLOPT_TIMEOUT, 15);

$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($resp === false || $code < 200 || $code >= 300) {
    jsonResponse(array('success' => false, 'error' => 'AI service failure.'), 502);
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

if ($text === null) jsonResponse(array('success' => false, 'error' => 'No AI output.'), 502);

$trim = trim($text);
$first = strpos($trim, '{');
$last = strrpos($trim, '}');
if ($first === false || $last === false || $last <= $first) jsonResponse(array('success' => false, 'error' => 'Malformed AI output.'), 502);

$jsonPart = substr($trim, $first, $last - $first + 1);
$out = json_decode($jsonPart, true);
if (!is_array($out)) jsonResponse(array('success' => false, 'error' => 'Could not parse AI JSON.'), 502);

jsonResponse(array('success' => true, 'data' => $out));

} catch (Exception $e) {
    $logger->error('AI suggestion failed', [], $e);
    jsonResponse(array('success' => false, 'error' => 'Failed to generate suggestions. Please try again.'), 500);
}
?>
