<?php
// ============================================================
// Rwanda Talent Show – Session Config
// ============================================================

if (session_status() === PHP_SESSION_NONE) {

    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

        $isSecureRequest = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (defined('APP_ENV') && APP_ENV === 'production');
        if ($isSecureRequest) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    // Use project-local session storage to avoid permission issues
    $sessionPath = __DIR__ . '/../storage/sessions';
    if (!is_dir($sessionPath)) {
        @mkdir($sessionPath, 0755, true);
    }
    if (is_dir($sessionPath) && is_writable($sessionPath)) {
        session_save_path($sessionPath);
    }

    $sessionTimeout = 1800; // 30 minutes idle timeout

    ini_set('session.cookie_httponly', 1);
    // Set secure flag when running over HTTPS in production
    if (!ini_get('session.cookie_secure')) {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (defined('APP_ENV') && APP_ENV === 'production');
        ini_set('session.cookie_secure', $secure ? 1 : 0);
    }
    // SameSite=Lax for sessions (prevents CSRF from external sites)
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_strict_mode', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.use_trans_sid', 0);
    ini_set('session.gc_maxlifetime', $sessionTimeout);
    ini_set('session.cookie_lifetime', 0);

    session_name('RTS_SESSION');

    @session_start();

    // Regenerate session ID every 30 minutes
    if (!isset($_SESSION['last_regeneration'])) {
        $_SESSION['last_regeneration'] = time();
    } elseif (time() - $_SESSION['last_regeneration'] > 1800) {
        @session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }

    // Session timeout check
    if (isset($_SESSION['user_id'])) {
        if (!isset($_SESSION['last_activity'])) {
            $_SESSION['last_activity'] = time();
        } elseif (time() - $_SESSION['last_activity'] > $sessionTimeout) {
            session_unset();
            @session_destroy();
        } else {
            $_SESSION['last_activity'] = time();
        }
    }
}
