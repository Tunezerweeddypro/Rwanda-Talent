<?php
require_once __DIR__ . '/../config/ai_config.php';
require_once __DIR__ . '/functions.php';

function translateText($text, $targetLang, $sourceLang = 'en') {
    global $pdo;
    $text = trim($text);
    if ($text === '') return '';

    $hash = hash('sha256', $text);
    // Check cache
    $stmt = $pdo->prepare('SELECT translated_text FROM translations WHERE original_hash = ? AND target_lang = ? LIMIT 1');
    $stmt->execute(array($hash, $targetLang));
    $row = $stmt->fetch();
    if ($row) return $row['translated_text'];

    // Try LibreTranslate
    $ltUrl = defined('TRANSLATE_API_URL') ? TRANSLATE_API_URL : '';
    $ltKey = defined('TRANSLATE_API_KEY') ? TRANSLATE_API_KEY : '';
    if ($ltUrl !== '') {
        $payload = http_build_query(array('q' => $text, 'source' => $sourceLang, 'target' => $targetLang, 'format' => 'text', 'api_key' => $ltKey));
        $opts = array('http' => array('method' => 'POST','header' => 'Content-Type: application/x-www-form-urlencoded','content' => $payload,'timeout' => 10));
        $context = stream_context_create($opts);
        $resp = @file_get_contents($ltUrl, false, $context);
        if ($resp !== false) {
            $j = json_decode($resp, true);
            if (is_array($j) && isset($j['translatedText'])) {
                $translated = $j['translatedText'];
                // Store
                try {
                    $ins = $pdo->prepare('INSERT INTO translations (original_hash, source_lang, target_lang, translated_text) VALUES (?, ?, ?, ?)');
                    $ins->execute(array($hash, $sourceLang, $targetLang, $translated));
                } catch (Exception $e) {}
                return $translated;
            }
        }
    }

    // Fallback to OpenAI
    if (!defined('OPENAI_API_KEY') || OPENAI_API_KEY === '' || OPENAI_API_KEY === 'your-openai-api-key') {
        return '';
    }

    $prompt = "Translate the following to $targetLang. Return only the translated text, no explanation:\n\n" . $text;
    $payload = json_encode(array('model' => OPENAI_MODEL, 'input' => $prompt, 'max_tokens' => 1000, 'temperature' => 0.0));
    $ch = curl_init('https://api.openai.com/v1/responses');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json', 'Authorization: Bearer ' . OPENAI_API_KEY));
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($resp === false || $code < 200 || $code >= 300) return '';
    $j = json_decode($resp, true);
    $textOut = null;
    if (isset($j['output']) && is_array($j['output'])) {
        foreach ($j['output'] as $o) {
            if (is_string($o)) { $textOut = $o; break; }
            if (isset($o['text'])) { $textOut = $o['text']; break; }
        }
    } elseif (isset($j['choices'][0]['text'])) {
        $textOut = $j['choices'][0]['text'];
    }
    if ($textOut === null) return '';

    $translated = trim($textOut);
    try {
        $ins = $pdo->prepare('INSERT INTO translations (original_hash, source_lang, target_lang, translated_text) VALUES (?, ?, ?, ?)');
        $ins->execute(array($hash, $sourceLang, $targetLang, $translated));
    } catch (Exception $e) {}
    return $translated;
}

?>
