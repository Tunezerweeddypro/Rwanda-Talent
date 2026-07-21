<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/constants.php';

$allowed = array_keys($LANGUAGES);
$lang    = isset($_POST['lang']) ? $_POST['lang'] : 'en';

if (in_array($lang, $allowed, true)) {
    $_SESSION['language'] = $lang;
}

$ref = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '';
$defaultRedirect = SITE_URL . '/index.php';

if (!empty($ref)) {
    $parsed = parse_url($ref);
    $hostToCompare = defined('SITE_URL') ? parse_url(SITE_URL, PHP_URL_HOST) : (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '');
    if (!isset($parsed['host']) || ($hostToCompare && $parsed['host'] === $hostToCompare)) {
        $safePath = isset($parsed['path']) ? $parsed['path'] : '/index.php';
        $safeQuery = isset($parsed['query']) ? '?' . $parsed['query'] : '';
        $ref = $safePath . $safeQuery;
    } else {
        $ref = $defaultRedirect;
    }
} else {
    $ref = $defaultRedirect;
}

header('Location: ' . $ref);
exit();
