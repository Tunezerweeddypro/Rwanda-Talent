<?php
// ============================================================
// Rwanda Talent Show – Global Config
// ============================================================

// ==========================================
// ENVIRONMENT MODE
// Prefer APP_ENV or .env values, fall back to host detection
// ==========================================
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        if (strpos($line, '=') === false) {
            continue;
        }
        list($name, $value) = array_map('trim', explode('=', $line, 2));
        if ($name === '' || $value === '') {
            continue;
        }
        if (!getenv($name)) {
            putenv($name . '=' . $value);
        }
        if (!defined($name)) {
            define($name, $value);
        }
    }
}

if (defined('APP_ENV')) {
    $appEnv = strtolower(trim(APP_ENV));
} else {
    $httpHost = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
    if (empty($httpHost) || strpos($httpHost, 'localhost') !== false || strpos($httpHost, '127.0.0.1') !== false) {
        $appEnv = 'development';
    } else {
        $appEnv = 'production';
    }
}

if ($appEnv === 'production') {
    require_once __DIR__ . '/config.production.php';
} else {
    require_once __DIR__ . '/config.local.php';
}
require_once __DIR__ . '/ai_config.php';
require_once __DIR__ . '/error_handler.php';

define('SITE_EMAIL',   'noreply@rwandatalentshow.rw');
define('CURRENCY',     'RWF');

// Upload paths (relative to project root)
define('UPLOAD_VIDEOS',     'assets/videos/uploads/');
define('UPLOAD_THUMBNAILS', 'assets/images/thumbnails/');
define('UPLOAD_USERS',      'assets/images/users/');
define('UPLOAD_COVERS',     'assets/images/covers/');

// Max file sizes (bytes)
define('MAX_VIDEO_SIZE',  200 * 1024 * 1024); // 200 MB
define('MAX_IMAGE_SIZE',   10 * 1024 * 1024); //  10 MB

// Pagination
define('VIDEOS_PER_PAGE', 12);
define('USERS_PER_PAGE',  20);

// OTP expiry (minutes)
define('OTP_EXPIRY', 10);

// MTN MoMo: prefer secrets from config/secrets.local.php or environment
$secrets = __DIR__ . '/secrets.local.php';
if (file_exists($secrets)) require_once $secrets;

if (!function_exists('_cfg')) {
    function _cfg($name, $default = null) {
        if (defined($name)) return constant($name);
        $env = getenv($name);
        if ($env !== false) return $env;
        return $default;
    }
}

if (!defined('MOMO_USE_MOCK')) define('MOMO_USE_MOCK',    filter_var(_cfg('MOMO_USE_MOCK', true), FILTER_VALIDATE_BOOLEAN));
if (!defined('MOMO_BASE_URL')) define('MOMO_BASE_URL',    _cfg('MOMO_BASE_URL', 'https://sandbox.momodeveloper.mtn.com'));
if (!defined('MOMO_API_USER')) define('MOMO_API_USER',    _cfg('MOMO_API_USER', ''));
if (!defined('MOMO_API_KEY')) define('MOMO_API_KEY',     _cfg('MOMO_API_KEY', ''));
if (!defined('MOMO_SUBSCRIPTION_KEY')) define('MOMO_SUBSCRIPTION_KEY', _cfg('MOMO_SUBSCRIPTION_KEY', ''));

// Google OAuth Configuration
if (!defined('GOOGLE_CLIENT_ID')) define('GOOGLE_CLIENT_ID', _cfg('GOOGLE_CLIENT_ID', ''));
if (!defined('GOOGLE_CLIENT_SECRET')) define('GOOGLE_CLIENT_SECRET', _cfg('GOOGLE_CLIENT_SECRET', ''));
if (!defined('GOOGLE_REDIRECT_URI')) define('GOOGLE_REDIRECT_URI', _cfg('GOOGLE_REDIRECT_URI', SITE_URL . '/auth/google_callback.php'));

// Facebook OAuth Configuration
if (!defined('FACEBOOK_APP_ID')) define('FACEBOOK_APP_ID', _cfg('FACEBOOK_APP_ID', ''));
if (!defined('FACEBOOK_APP_SECRET')) define('FACEBOOK_APP_SECRET', _cfg('FACEBOOK_APP_SECRET', ''));
if (!defined('FACEBOOK_REDIRECT_URI')) define('FACEBOOK_REDIRECT_URI', _cfg('FACEBOOK_REDIRECT_URI', SITE_URL . '/auth/facebook_callback.php'));
if (!defined('FACEBOOK_GRAPH_VERSION')) define('FACEBOOK_GRAPH_VERSION', _cfg('FACEBOOK_GRAPH_VERSION', 'v18.0'));

// Callback URL for MoMo to notify payment results (absolute)
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
// Prefer SITE_URL when available to avoid trusting the Host header
if (defined('SITE_URL') && SITE_URL !== '') {
    // Ensure SITE_URL has scheme
    $siteUrl = SITE_URL;
    if (strpos($siteUrl, 'http') !== 0) {
        $siteUrl = $scheme . '://' . $siteUrl;
    }
    // Trim trailing slash
    $siteUrl = rtrim($siteUrl, '/');
    define('MOMO_CALLBACK_URL', $siteUrl . '/payments/webhook.php');
} else {
    define('MOMO_CALLBACK_URL', $scheme . '://' . $_SERVER['HTTP_HOST'] . '/payments/webhook.php');
}

// Supported languages
$LANGUAGES = ['en' => 'English', 'rw' => 'Kinyarwanda', 'sw' => 'Swahili', 'fr' => 'French'];
?>
