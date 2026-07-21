<?php
// ============================================================
// Rwanda Talent Show – Global Helper Functions
// ============================================================

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/constants.php';

function secureRandomBytes($length) {
    if (function_exists('random_bytes')) {
        return random_bytes($length);
    }
    if (function_exists('openssl_random_pseudo_bytes')) {
        return openssl_random_pseudo_bytes($length);
    }
    $bytes = '';
    for ($i = 0; $i < $length; $i++) {
        $bytes .= chr(mt_rand(0, 255));
    }
    return $bytes;
}

function secureRandomInt($min, $max) {
    if (function_exists('random_int')) {
        return random_int($min, $max);
    }
    if ($min >= $max) {
        return $min;
    }
    return mt_rand($min, $max);
}

// ── Sanitise input ──────────────────────────────────────────
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function isValidUrl($url) {
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }
    $parts = parse_url($url);
    return isset($parts['scheme'], $parts['host']) && in_array(strtolower($parts['scheme']), array('http', 'https'), true);
}

// ── Format numbers (28000 → 28K) ───────────────────────────
function formatCount($n) {
    if ($n >= 1000000) return round($n / 1000000, 1) . 'M';
    if ($n >= 1000)    return round($n / 1000,    1) . 'K';
    return (string) $n;
}

// ── Time-ago ────────────────────────────────────────────────
function timeAgo($datetime) {
    $now  = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);

    if ($diff->y > 0) return $diff->y . ' year'   . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month'  . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day'    . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour'   . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}

// ── CSRF token ──────────────────────────────────────────────
function generateCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(secureRandomBytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRF($token) {
    return isset($_SESSION['csrf_token']) &&
           hash_equals($_SESSION['csrf_token'], $token);
}

// ── Generate OTP ─────────────────────────────────────────────
function generateOTP($length = 6) {
    return str_pad((string) secureRandomInt(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
}

// ── Redirect ─────────────────────────────────────────────────
function redirect($url) {
    $url = trim(str_replace(array("\r", "\n", "\0"), '', $url));
    $url = filter_var($url, FILTER_SANITIZE_URL);
    if ($url === '') {
        return;
    }

    // Preserve project base path for relative URLs when running inside a subfolder.
    if (defined('SITE_URL') && strpos($url, 'http://') !== 0 && strpos($url, 'https://') !== 0 && strpos($url, '//') !== 0) {
        $base = rtrim(SITE_URL, '/');
        if (strpos($url, '/') === 0) {
            $url = $base . $url;
        } else {
            $url = $base . '/' . ltrim($url, '/');
        }
    }

    header("Location: $url");
    exit();
}

function safeRedirectUrl($url) {
    $url = trim(str_replace(array("\r", "\n", "\0"), '', $url));
    $url = filter_var($url, FILTER_SANITIZE_URL);
    if ($url === '') {
        return '';
    }

    $parts = parse_url($url);
    if ($parts === false) {
        return '';
    }

    // Relative paths are allowed
    if (!isset($parts['scheme']) && !isset($parts['host'])) {
        if (strpos($url, '//') === 0) {
            return '';
        }
        return $url;
    }

    // Allow absolute same-host URLs only. Prefer SITE_URL host when defined to avoid trusting HTTP_HOST.
    if (isset($parts['scheme'], $parts['host']) && in_array(strtolower($parts['scheme']), array('http', 'https'), true)) {
        $hostToCompare = defined('SITE_URL') ? parse_url(SITE_URL, PHP_URL_HOST) : (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '');
        if ($hostToCompare && strcasecmp($parts['host'], $hostToCompare) === 0) {
            $safeUrl = '';
            if (isset($parts['path'])) {
                $safeUrl .= $parts['path'];
            }
            if (isset($parts['query'])) {
                $safeUrl .= '?' . $parts['query'];
            }
            if (isset($parts['fragment'])) {
                $safeUrl .= '#' . $parts['fragment'];
            }
            return $safeUrl !== '' ? $safeUrl : '/';
        }
    }

    return '';
}

function getSiteBaseUrl() {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    $requestPath = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
    $segments = array_values(array_filter(explode('/', $requestPath)));
    $rootPath = count($segments) <= 2 ? dirname($requestPath) : dirname($requestPath, 2);
    if ($rootPath === '/' || $rootPath === '\\') {
        $rootPath = '';
    }
    $computedBase = rtrim($scheme . '://' . $host . $rootPath, '/');
    if (defined('SITE_URL') && SITE_URL) {
        $siteUrlPath = parse_url(SITE_URL, PHP_URL_PATH);
        if ($siteUrlPath && isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], $siteUrlPath) === 0) {
            return rtrim(SITE_URL, '/');
        }
    }
    return $computedBase;
}

// ── Auth check ───────────────────────────────────────────────
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) redirect('/auth/login.php');
}



function findExecutablePath($name) {
    if (!function_exists('shell_exec')) {
        return '';
    }

    // On Windows the `where` command fails when the program name is quoted,
    // so avoid quoting there. On Unix use escapeshellarg for safety.
    if (stripos(PHP_OS, 'WIN') === 0) {
        $cmd = "where " . $name . " 2>NUL";
    } else {
        $escaped = escapeshellarg($name);
        $cmd = "command -v $escaped 2>/dev/null";
    }

    $path = trim(@shell_exec($cmd) ?? '');
    if ($path === '') {
        return '';
    }

    $paths = preg_split('/\r?\n/', $path);
    return isset($paths[0]) ? trim($paths[0]) : '';
}

function createPlaceholderThumbnail($outputPath) {
    if (!function_exists('imagecreatetruecolor')) {
        return false;
    }

    $width  = 1280;
    $height = 720;
    $im = @imagecreatetruecolor($width, $height);
    if (!$im) {
        return false;
    }

    $bgColor      = imagecolorallocate($im, 34, 34, 34);
    $accentColor  = imagecolorallocate($im, 255, 204, 0);
    $textColor    = imagecolorallocate($im, 255, 255, 255);

    imagefilledrectangle($im, 0, 0, $width, $height, $bgColor);
    $triangle = array(
        (int)($width * 0.42), (int)($height * 0.30),
        (int)($width * 0.42), (int)($height * 0.70),
        (int)($width * 0.70), (int)($height * 0.50)
    );
    imagefilledpolygon($im, $triangle, 3, $accentColor);

    $text = 'Video preview';
    $font = 5;
    $textWidth = imagefontwidth($font) * strlen($text);
    $textX = (int)(($width - $textWidth) / 2);
    $textY = $height - 80;
    imagestring($im, $font, $textX, $textY, $text, $textColor);

    $success = imagejpeg($im, $outputPath, 85);
    imagedestroy($im);
    if ($success) {
        @chmod($outputPath, 0644);
    }
    return $success;
}

function generateVideoThumbnail($videoPath, $thumbDir) {
    if (!is_file($videoPath) || !is_dir($thumbDir) || !is_writable($thumbDir)) {
        return false;
    }

    $filename = time() . '_' . bin2hex(secureRandomBytes(8)) . '.jpg';
    $output = rtrim($thumbDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
    $ffmpeg = findExecutablePath('ffmpeg');

    if ($ffmpeg !== '') {
        $videoArg  = escapeshellarg($videoPath);
        $outputArg = escapeshellarg($output);
        $cmd = sprintf('"%s" -y -i %s -ss 00:00:10 -vframes 1 -q:v 5 %s 2>&1', $ffmpeg, $videoArg, $outputArg);
        @shell_exec($cmd);
        if (is_file($output) && filesize($output) > 0) {
            return $filename;
        }
    }

    if (createPlaceholderThumbnail($output)) {
        return $filename;
    }

    return false;
}

function callOpenAIModeration(array $inputs) {
    if (!defined('OPENAI_API_KEY') || OPENAI_API_KEY === '' || OPENAI_API_KEY === 'your-openai-api-key') {
        return null;
    }
    if (!function_exists('curl_init')) {
        return null;
    }

    $payload = json_encode(array(
        'model' => defined('OPENAI_MODERATION_MODEL') ? OPENAI_MODERATION_MODEL : 'omni-moderation-latest',
        'input' => $inputs,
    ));
    if ($payload === false) {
        return null;
    }

    $curl = curl_init('https://api.openai.com/v1/moderations');
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_POST, true);
    curl_setopt($curl, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($curl, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Authorization: Bearer ' . OPENAI_API_KEY,
    ));
    curl_setopt($curl, CURLOPT_TIMEOUT, 15);

    $response = curl_exec($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($response === false || $httpCode !== 200) {
        return null;
    }

    $result = json_decode($response, true);
    if (!is_array($result) || !isset($result['results'][0])) {
        return null;
    }

    return $result['results'][0];
}

function isContentAllowedByAI(array $inputs) {
    $result = callOpenAIModeration($inputs);
    if ($result === null) {
        return null;
    }

    if (isset($result['flagged']) && $result['flagged'] === true) {
        return false;
    }

    if (isset($result['categories']) && is_array($result['categories'])) {
        foreach ($result['categories'] as $category => $flagged) {
            if ($flagged === true) {
                return false;
            }
        }
    }

    return true;
}

/**
 * Determine moderation status from moderation API result.
 * Returns array: ['status'=>'approved'|'flagged'|'rejected','max_score'=>float,'top_categories'=>array]
 */
function determineModerationStatusFromResult(array $result) {
    $max = 0.0;
    $top = array();

    // Try category_scores first (OpenAI moderation returns "category_scores" or "categories")
    if (isset($result['category_scores']) && is_array($result['category_scores'])) {
        foreach ($result['category_scores'] as $cat => $score) {
            $s = (float)$score;
            if ($s > $max) $max = $s;
            if ($s >= 0.5) $top[$cat] = $s;
        }
    } elseif (isset($result['categories']) && is_array($result['categories'])) {
        // categories may be booleans; treat true as high score
        foreach ($result['categories'] as $cat => $flag) {
            $s = $flag ? 1.0 : 0.0;
            if ($s > $max) $max = $s;
            if ($s >= 0.5) $top[$cat] = $s;
        }
    }

    $status = 'approved';
    if ($max >= AI_MODERATION_THRESHOLD) {
        $status = 'rejected';
    } elseif ($max >= 0.5) {
        $status = 'flagged';
    }

    return array('status' => $status, 'max_score' => $max, 'top_categories' => $top);
}

function logAIModerationEvent($userId, $videoId, array $result, $status) {
    // Write a human-readable log in logs/ai_logs/ and insert into ai_logs table if possible
    $logDir = __DIR__ . '/../logs/ai_logs';
    if (!is_dir($logDir)) @mkdir($logDir, 0755, true);
    $file = $logDir . '/ai_moderation_' . date('Y-m-d') . '.log';
    $entry = array(
        'time' => date('c'),
        'user_id' => $userId,
        'video_id' => $videoId,
        'status' => $status,
        'result' => $result
    );
    @file_put_contents($file, json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL, FILE_APPEND | LOCK_EX);

    if (isset($GLOBALS['pdo'])) {
        try {
            $stmt = $GLOBALS['pdo']->prepare('INSERT INTO ai_logs (user_id, action_type, details) VALUES (?, ?, ?)');
            $stmt->execute(array($userId, 'ai_moderation_' . $status, json_encode($entry)));
        } catch (Exception $e) {
            // ignore DB logging failures
        }
    }
}

// ── Flash messages ───────────────────────────────────────────
function setFlash($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getReencodeQueuePath() {
    $dir = __DIR__ . '/../storage';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    return $dir . '/reencode_queue.json';
}

function enqueueReencodeJob($videoId, $videoPath) {
    $queueFile = getReencodeQueuePath();
    $jobs = array();
    if (is_file($queueFile)) {
        $data = file_get_contents($queueFile);
        $jobs = json_decode($data, true);
        if (!is_array($jobs)) $jobs = array();
    }

    $jobs[] = array(
        'video_id' => (int)$videoId,
        'path'     => (string)$videoPath,
        'created_at' => date('c')
    );

    file_put_contents($queueFile, json_encode($jobs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    return true;
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// ── File upload helper (Secure version) ───────────────────────
function getUploadedFileMimeType($tmpName) {
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = finfo_file($finfo, $tmpName);
            finfo_close($finfo);
            if ($mime !== false) {
                return $mime;
            }
        }
    }
    return mime_content_type($tmpName);
}

function getUploadExtensionForMime($mime) {
    static $map = array(
        'image/jpeg'      => 'jpg',
        'image/pjpeg'     => 'jpg',
        'image/png'       => 'png',
        'image/x-png'     => 'png',
        'video/mp4'       => 'mp4',
        'video/webm'      => 'webm',
        'video/quicktime' => 'mov'
    );
    return isset($map[$mime]) ? $map[$mime] : '';
}

function validateImageFile($tmpName) {
    $imageInfo = @getimagesize($tmpName);
    if ($imageInfo === false) {
        return false;
    }
    $allowedTypes = array(IMAGETYPE_JPEG, IMAGETYPE_PNG);
    if (!in_array($imageInfo[2], $allowedTypes)) {
        return false;
    }
    return true;
}

function validateVideoFile($tmpName, $mime) {
    $fileHeader = @file_get_contents($tmpName, false, null, 0, 16);
    if ($fileHeader === false || strlen($fileHeader) < 12) {
        return false;
    }

    if ($mime === 'video/mp4' || $mime === 'video/quicktime') {
        return strpos($fileHeader, 'ftyp') === 4 || strpos($fileHeader, 'ftyp') === 8;
    }

    if ($mime === 'video/webm') {
        return substr($fileHeader, 0, 4) === "\x1A\x45\xDF\xA3";
    }

    // Fallback: allow other video MIME types if the file header is non-empty and file extension was mapped.
    return (strpos($mime, 'video/') === 0);
}

function uploadFile($file, $dir, $allowedTypes, $maxSize, $isImage = false) {
    if (!isset($file['error'], $file['tmp_name'], $file['size'])) {
        return false;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    if ($file['size'] <= 0 || $file['size'] > $maxSize) {
        return false;
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return false;
    }
    if (!is_dir($dir) || !is_writable($dir)) {
        return false;
    }

    $mime = getUploadedFileMimeType($file['tmp_name']);
    if (!in_array($mime, $allowedTypes, true)) {
        return false;
    }

    $ext = getUploadExtensionForMime($mime);
    if ($ext === '') {
        return false;
    }

    if ($isImage && !validateImageFile($file['tmp_name'])) {
        return false;
    }

    if (!$isImage && strpos($mime, 'video/') === 0 && !validateVideoFile($file['tmp_name'], $mime)) {
        return false;
    }

    $filename = time() . '_' . bin2hex(secureRandomBytes(16)) . '.' . $ext;
    $dest     = rtrim($dir, '/') . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return false;
    }
    
    // Set secure permissions - prevent PHP execution
    @chmod($dest, 0644);
    
    // Prevent PHP execution in upload directories by creating .htaccess
    $htaccess = rtrim($dir, '/') . '/.htaccess';
    if (!is_file($htaccess)) {
        @file_put_contents($htaccess, "Order Deny,Allow\nDeny from all\n<FilesMatch '\.(jpg|jpeg|png|mp4|webm|mov)$'>\n  Order Allow,Deny\n  Allow from all\n</FilesMatch>");
    }
    
    return $filename;
}

// ── Truncate text ────────────────────────────────────────────
function truncate($text, $limit = 100) {
    return mb_strlen($text) > $limit
        ? mb_substr($text, 0, $limit) . '…'
        : $text;
}

// ── JSON response ────────────────────────────────────────────
function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

function successResponse(array $data = [], $code = 200) {
    return jsonResponse(array_merge(['success' => true], $data), $code);
}

function errorResponse($message, $code = 400, array $extra = []) {
    return jsonResponse(array_merge(['success' => false, 'message' => $message], $extra), $code);
}

// ── Translation ───────────────────────────────────────────────
function loadLanguage() {
    global $LANG;
    $lang = isset($_SESSION['language']) ? $_SESSION['language'] : 'en';
    $allowed = array('en', 'fr', 'rw', 'sw');
    if (!in_array($lang, $allowed)) $lang = 'en';
    $file = __DIR__ . "/../language/$lang.php";
    $LANG = file_exists($file) ? include $file : array();
    // Always fall back to English for missing keys
    if ($lang !== 'en') {
        $enFile = __DIR__ . '/../language/en.php';
        $LANG_EN = file_exists($enFile) ? include $enFile : array();
        $LANG = array_merge($LANG_EN, $LANG);
    }
}

function t($key, $default = '') {
    global $LANG;
    if (!isset($LANG)) loadLanguage();
    if (isset($LANG[$key])) return $LANG[$key];
    return $default !== '' ? $default : $key;
}

// Auto-load language on every include
loadLanguage();

// ============================================================
// SECURITY ENHANCEMENTS
// ============================================================

// ── Password Strength Validation ───────────────────────────────
function validatePasswordStrength($password) {
    $errors = array();
    
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number.';
    }
    if (!preg_match('/[!@#$%^&*(),.?":{}|<>]/', $password)) {
        $errors[] = 'Password must contain at least one special character (!@#$%^&*(),.?":{}|<>).';
    }
    
    return $errors;
}

// ── Login Rate Limiting (Brute Force Protection) ──────────────
function checkLoginRateLimit($identifier, $ipAddress) {
    global $pdo;

    // If DB is not available, allow attempts so login flow isn't blocked
    if (!isset($pdo) || !$pdo) return true;

    try {
        // Clear old attempts (older than 15 minutes)
        $cutoff = date('Y-m-d H:i:s', time() - 900);
        $pdo->prepare('DELETE FROM login_attempts WHERE last_attempt < ?')->execute(array($cutoff));

        // Check attempts for this identifier or IP
        $stmt = $pdo->prepare('SELECT attempts FROM login_attempts WHERE (identifier=? OR ip_address=?) AND last_attempt >= ? LIMIT 1');
        $stmt->execute(array($identifier, $ipAddress, $cutoff));
        $row = $stmt->fetch();

        $maxAttempts = 5;
        if ($row && $row['attempts'] >= $maxAttempts) {
            return false; // Too many attempts
        }

        return true;
    } catch (PDOException $e) {
        // If the table doesn't exist or DB errors occur, allow attempts to proceed
        error_log('checkLoginRateLimit DB error: ' . $e->getMessage());
        return true;
    }
}

function recordLoginAttempt($identifier, $ipAddress, $success = false) {
    global $pdo;

    // If DB is not available, skip recording attempts
    if (!isset($pdo) || !$pdo) return;

    try {
        if ($success) {
            // Clear attempts on successful login
            $pdo->prepare('DELETE FROM login_attempts WHERE identifier=? OR ip_address=?')->execute(array($identifier, $ipAddress));
            return;
        }

        // Increment or create attempt
        $stmt = $pdo->prepare('SELECT attempt_id, attempts FROM login_attempts WHERE (identifier=? OR ip_address=?) LIMIT 1');
        $stmt->execute(array($identifier, $ipAddress));
        $row = $stmt->fetch();

        if ($row) {
            $pdo->prepare('UPDATE login_attempts SET attempts=attempts+1, last_attempt=NOW() WHERE attempt_id=?')->execute(array($row['attempt_id']));
        } else {
            $pdo->prepare('INSERT INTO login_attempts (ip_address, identifier, attempts) VALUES (?, ?, 1)')->execute(array($ipAddress, $identifier));
        }
    } catch (PDOException $e) {
        // Ignore DB errors (table might not exist on fresh installs)
        error_log('recordLoginAttempt DB error: ' . $e->getMessage());
    }
}

function getLoginAttemptsRemaining($identifier, $ipAddress) {
    global $pdo;
    $maxAttempts = 5;

    if (!isset($pdo) || !$pdo) {
        // DB unavailable; return full allowance
        return $maxAttempts;
    }

    try {
        $cutoff = date('Y-m-d H:i:s', time() - 900);
        $stmt = $pdo->prepare('SELECT attempts FROM login_attempts WHERE (identifier=? OR ip_address=?) AND last_attempt >= ? LIMIT 1');
        $stmt->execute(array($identifier, $ipAddress, $cutoff));
        $row = $stmt->fetch();

        $used = $row ? $row['attempts'] : 0;
        return max(0, $maxAttempts - $used);
    } catch (PDOException $e) {
        error_log('getLoginAttemptsRemaining DB error: ' . $e->getMessage());
        // If DB unavailable, return full allowance
        return $maxAttempts;
    }
}

// ── Remember Me Functionality ─────────────────────────────────
function setRememberMeCookie($userId) {
    global $pdo;
    // If DB not available, don't attempt to set remember-me
    if (!isset($pdo) || !$pdo) return;

    $selector = bin2hex(secureRandomBytes(8));
    $token = bin2hex(secureRandomBytes(32));
    $expires = date('Y-m-d H:i:s', time() + (86400 * 30)); // 30 days
    
    $tokenHash = hash('sha256', $token);
    try {
        $pdo->prepare('INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, ?)')->execute(array($userId, $selector, $tokenHash, $expires));
        $cookieValue = $selector . ':' . $token;
        $secure = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on');
        if (PHP_VERSION_ID >= 70300) {
            setcookie('RTS_REMEMBER', $cookieValue, array(
                'expires' => time() + (86400 * 30),
                'path' => '/',
                'domain' => '',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax',
            ));
        } else {
            setcookie('RTS_REMEMBER', $cookieValue, time() + (86400 * 30), '/; samesite=Lax', '', $secure, true);
        }
    } catch (PDOException $e) {
        // ignore failures to write remember tokens
        error_log('setRememberMeCookie DB error: ' . $e->getMessage());
    }
}

function validateRememberMeCookie() {
    global $pdo;
    if (!isset($_COOKIE['RTS_REMEMBER'])) {
        return false;
    }
    
    list($selector, $token) = explode(':', $_COOKIE['RTS_REMEMBER'], 2);
    if (empty($selector) || empty($token)) {
        return false;
    }
    
    if (!isset($pdo) || !$pdo) return false;

    $stmt = $pdo->prepare('SELECT token_id, selector, token_hash, user_id, expires_at FROM remember_tokens WHERE selector=? LIMIT 1');
    $stmt->execute(array($selector));
    $row = $stmt->fetch();
    
    if (!$row || strtotime($row['expires_at']) < time()) {
        // Expired or invalid - delete
        if ($row) {
            try { $pdo->prepare('DELETE FROM remember_tokens WHERE token_id=?')->execute(array($row['token_id'])); } catch (Exception $e) {}
        }
        setcookie('RTS_REMEMBER', '', time() - 3600, '/; samesite=Lax', '', false, true);
        return false;
    }
    
    // Validate token
    if (hash_equals($row['token_hash'], hash('sha256', $token))) {
        // Valid token - log user in
        $userStmt = $pdo->prepare('SELECT user_id,username,full_name,role,profile_image FROM users WHERE user_id=? LIMIT 1');
        $userStmt->execute(array($row['user_id']));
        $user = $userStmt->fetch();
        
        if ($user) {
            // Regenerate token for security
            $newToken = bin2hex(secureRandomBytes(32));
            $newTokenHash = hash('sha256', $newToken);
            $newExpires = date('Y-m-d H:i:s', time() + (86400 * 30));
            
            try { $pdo->prepare('UPDATE remember_tokens SET token_hash=?, expires_at=? WHERE token_id=?')->execute(array($newTokenHash, $newExpires, $row['token_id'])); } catch (Exception $e) {}
            $cookieValue = $selector . ':' . $newToken;
            $secure = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on');
            if (PHP_VERSION_ID >= 70300) {
                setcookie('RTS_REMEMBER', $cookieValue, array(
                    'expires' => time() + (86400 * 30),
                    'path' => '/',
                    'domain' => '',
                    'secure' => $secure,
                    'httponly' => true,
                    'samesite' => 'Lax',
                ));
            } else {
                setcookie('RTS_REMEMBER', $cookieValue, time() + (86400 * 30), '/; samesite=Lax', '', $secure, true);
            }
            
            return $user;
        }
    }
    
    return false;
}

// ── Update User Login Info ─────────────────────────────────────
function updateUserLoginInfo($userId, $ipAddress) {
    global $pdo;
    try {
        $pdo->prepare('UPDATE users SET last_login_at=NOW(), last_login_ip=? WHERE user_id=?')->execute(array($ipAddress, $userId));
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Unknown column') !== false || strpos($e->getMessage(), '1054') !== false) {
            // Login tracking columns are missing in the current database schema.
            // Ignore the update so that login still succeeds.
            return;
        }
        throw $e;
    }
}

// ── Auto-create minimal missing tables for fresh installs (non-destructive)
function ensureMinimalSchema() {
    global $pdo;
    if (!isset($pdo)) return;

    try {
        // login_attempts
        $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
            attempt_id INT AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45) DEFAULT NULL,
            identifier VARCHAR(255) DEFAULT NULL,
            attempts INT NOT NULL DEFAULT 0,
            last_attempt DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // remember_tokens
        $pdo->exec("CREATE TABLE IF NOT EXISTS remember_tokens (
            token_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            selector VARCHAR(32) NOT NULL,
            token_hash VARCHAR(128) NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // translations (minimal)
        $pdo->exec("CREATE TABLE IF NOT EXISTS translations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            original_hash VARCHAR(64) NOT NULL,
            source_lang VARCHAR(8) NOT NULL,
            target_lang VARCHAR(8) NOT NULL,
            translated_text TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY ux_original_target (original_hash, target_lang)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // recommendations_cache (minimal)
        $pdo->exec("CREATE TABLE IF NOT EXISTS recommendations_cache (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            recommended_ids TEXT NOT NULL,
            expires_at DATETIME NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Ensure users has last_login_at column (add if missing) — safe ALTER
        $res = $pdo->query("SHOW COLUMNS FROM users LIKE 'last_login_at'");
        if ($res && $res->rowCount() === 0) {
            try {
                $pdo->exec("ALTER TABLE users ADD COLUMN last_login_at DATETIME NULL, ADD COLUMN last_login_ip VARCHAR(45) NULL;");
            } catch (Exception $e) {
                // ignore
            }
        }

        // Ensure videos has file_hash column
        $res = $pdo->query("SHOW COLUMNS FROM videos LIKE 'file_hash'");
        if ($res && $res->rowCount() === 0) {
            try {
                $pdo->exec("ALTER TABLE videos ADD COLUMN file_hash VARCHAR(255) DEFAULT NULL, ADD INDEX idx_file_hash (file_hash);");
            } catch (Exception $e) {
                // ignore
            }
        }

        // video_dislikes – referenced by ajax/like.php, ajax/dislike.php
        $pdo->exec("CREATE TABLE IF NOT EXISTS video_dislikes (
            dislike_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            video_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_dislike (user_id, video_id),
            FOREIGN KEY (user_id)  REFERENCES users(user_id)  ON DELETE CASCADE,
            FOREIGN KEY (video_id) REFERENCES videos(video_id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // search_logs – for search suggestions
        $pdo->exec("CREATE TABLE IF NOT EXISTS search_logs (
            log_id INT AUTO_INCREMENT PRIMARY KEY,
            query_text VARCHAR(255) NOT NULL,
            user_id INT NULL,
            result_count INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_query (query_text),
            INDEX idx_created_at (created_at),
            INDEX idx_user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // FULLTEXT index for video search (if not exists)
        $res = $pdo->query("SHOW INDEX FROM videos WHERE Key_name = 'ft_videos_search'");
        if ($res && $res->rowCount() === 0) {
            try {
                $pdo->exec("ALTER TABLE videos ADD FULLTEXT INDEX ft_videos_search (title, description, hashtags);");
            } catch (Exception $e) {
                // ignore if table structure doesn't support FULLTEXT
            }
        }
    } catch (Exception $e) {
        // If DB user lacks privileges or DB is unavailable, swallow errors to avoid breaking pages
        error_log('ensureMinimalSchema failed: ' . $e->getMessage());
    }
}

// Run schema check once when helpers are included
ensureMinimalSchema();
?>
