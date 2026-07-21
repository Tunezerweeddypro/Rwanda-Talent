<?php
require_once __DIR__ . '/../config/session.php';
// Use require_once to avoid redeclaration when middleware is included multiple times
require_once __DIR__ . '/functions.php';

if (!function_exists('preventSessionHijacking')) {
    function preventSessionHijacking() {
        $userAgent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
        
        if (!isset($_SESSION['_user_agent'])) {
            $_SESSION['_user_agent'] = hash('sha256', $userAgent);
        }
        
        if ($_SESSION['_user_agent'] !== hash('sha256', $userAgent)) {
            session_unset();
            session_destroy();
            setFlash('error', 'Session expired due to security reasons.');
            redirect('/auth/login.php');
        }
    }
}

if (!function_exists('requireAuth')) {
    function requireAuth() {
        preventSessionHijacking();
        
        if (!isLoggedIn()) {
            setFlash('error', 'Please log in to continue.');
            redirect('/auth/login.php');
        }
    }
}

if (!function_exists('requireRole')) {
    function requireRole($requiredRole) {
        requireAuth();
        
        $userRole = isset($_SESSION['role']) ? $_SESSION['role'] : '';
        
        if ($userRole !== $requiredRole) {
            setFlash('error', 'You do not have permission to access this page.');
            redirect('/index.php');
        }
    }
}

if (!function_exists('requireAdmin')) {
    function requireAdmin() {
        requireRole('admin');
    }
}
?>
