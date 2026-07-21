<?php
// ============================================================
// Rwanda Talent Show – Social Login Handler (Demo Mode)
// Works without OAuth credentials by using email directly
// ============================================================

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(array('status' => 'error', 'message' => 'Invalid request.'), 405);
}

$provider  = sanitize(isset($_POST['provider'])  ? $_POST['provider']  : '');
$email     = sanitize(isset($_POST['email'])     ? $_POST['email']     : '');
$full_name = sanitize(isset($_POST['full_name']) ? $_POST['full_name'] : '');
$avatar    = sanitize(isset($_POST['avatar'])    ? $_POST['avatar']    : '');

if (!in_array($provider, array('google', 'facebook'))) {
    jsonResponse(array('status' => 'error', 'message' => 'Invalid provider.'), 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(array('status' => 'error', 'message' => 'Invalid email address.'), 400);
}

if (empty($full_name)) {
    $full_name = explode('@', $email)[0];
}

// Find or create user
$stmt = $pdo->prepare('SELECT user_id, username, email, full_name, profile_image, role, verified, account_status FROM users WHERE email = ? LIMIT 1');
$stmt->execute(array($email));
$user = $stmt->fetch();

if (!$user) {
    // Download avatar if provided
    $profile_image = 'default.png';
    if (!empty($avatar)) {
        $imgData = @file_get_contents($avatar);
        if ($imgData) {
            $imgName = $provider . '_' . md5($email) . '.jpg';
            $imgPath = __DIR__ . '/../' . UPLOAD_USERS . $imgName;
            if (!is_dir(dirname($imgPath))) mkdir(dirname($imgPath), 0755, true);
            if (file_put_contents($imgPath, $imgData)) {
                $profile_image = $imgName;
            }
        }
    }

    // Generate unique username
    $base    = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode('@', $email)[0]));
    $username = $base;
    $i = 1;
    while (true) {
        $chk = $pdo->prepare('SELECT user_id FROM users WHERE username = ? LIMIT 1');
        $chk->execute(array($username));
        if (!$chk->fetch()) break;
        $username = $base . $i++;
    }

    $hash = password_hash(bin2hex(openssl_random_pseudo_bytes(16)), PASSWORD_BCRYPT);

    $pdo->prepare('
        INSERT INTO users (full_name, username, email, phone, password, profile_image, verified, role, account_status)
        VALUES (?, ?, ?, "", ?, ?, 1, "user", "active")
    ')->execute(array($full_name, $username, $email, $hash, $profile_image));

    $stmt->execute(array($email));
    $user = $stmt->fetch();
}

if (!$user) {
    jsonResponse(array('status' => 'error', 'message' => 'Could not create account.'), 500);
}

if ($user['account_status'] === 'banned' || $user['account_status'] === 'suspended') {
    jsonResponse(array('status' => 'error', 'message' => 'Your account has been suspended.'), 403);
}

// Log in
session_regenerate_id(true);
$_SESSION['user_id']       = $user['user_id'];
$_SESSION['username']      = $user['username'];
$_SESSION['full_name']     = $user['full_name'];
$_SESSION['role']          = $user['role'];
$_SESSION['profile_image'] = $user['profile_image'];

$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
$pdo->prepare('INSERT INTO audit_logs (user_id, action, ip_address) VALUES (?, ?, ?)')
    ->execute(array($user['user_id'], 'login_' . $provider, $ip));

$redirect = $user['role'] === 'admin' ? '../admin/dashboard.php' : '../user/dashboard.php';
jsonResponse(array('status' => 'ok', 'redirect' => $redirect));
