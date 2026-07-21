<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    $stmt = $pdo->prepare('INSERT INTO audit_logs (user_id, action, ip_address) VALUES (?, ?, ?)');
    $stmt->execute(array($_SESSION['user_id'], 'logout', $ip));
    
    // Delete remember tokens for this user
    $pdo->prepare('DELETE FROM remember_tokens WHERE user_id=?')->execute(array($_SESSION['user_id']));
}

// Clear remember cookie
if (isset($_COOKIE['RTS_REMEMBER'])) {
    setcookie('RTS_REMEMBER', '', time() - 3600, '/');
}

session_destroy();
redirect('/index.php');
