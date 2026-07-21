<?php
// ============================================================
// Rwanda Talent Show – Google OAuth Callback
// ============================================================

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/oauth.php';
require_once __DIR__ . '/../includes/functions.php';

// Verify state to prevent CSRF
$state = isset($_GET['state']) ? $_GET['state'] : '';
if (empty($state) || !isset($_SESSION['oauth_state']) || $state !== $_SESSION['oauth_state']) {
    setFlash('error', 'Invalid OAuth state. Please try again.');
    redirect('auth/login.php');
}
unset($_SESSION['oauth_state']);

// Check for error from Google
if (isset($_GET['error'])) {
    setFlash('error', 'Google login was cancelled.');
    redirect('auth/login.php');
}

$code = isset($_GET['code']) ? $_GET['code'] : '';
if (empty($code)) {
    setFlash('error', 'No authorization code received.');
    redirect('auth/login.php');
}

// Exchange code for access token
$tokenData = array(
    'code'          => $code,
    'client_id'     => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri'  => GOOGLE_REDIRECT_URI,
    'grant_type'    => 'authorization_code',
);

$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, array(
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query($tokenData),
    CURLOPT_HTTPHEADER     => array('Content-Type: application/x-www-form-urlencoded'),
    CURLOPT_SSL_VERIFYPEER => true,
));
$tokenResponse = curl_exec($ch);
$httpCode      = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    setFlash('error', 'Failed to get access token from Google.');
    redirect('auth/login.php');
}

$tokenJson   = json_decode($tokenResponse, true);
$accessToken = isset($tokenJson['access_token']) ? $tokenJson['access_token'] : '';

if (empty($accessToken)) {
    setFlash('error', 'Invalid token response from Google.');
    redirect('auth/login.php');
}

// Get user info from Google
$ch = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
curl_setopt_array($ch, array(
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => array('Authorization: Bearer ' . $accessToken),
    CURLOPT_SSL_VERIFYPEER => true,
));
$userResponse = curl_exec($ch);
curl_close($ch);

$googleUser = json_decode($userResponse, true);

if (empty($googleUser['email'])) {
    setFlash('error', 'Could not retrieve your Google account info.');
    redirect('auth/login.php');
}

$email      = sanitize($googleUser['email']);
$full_name  = sanitize(isset($googleUser['name'])    ? $googleUser['name']    : $email);
$googleId   = sanitize(isset($googleUser['id'])      ? $googleUser['id']      : '');
$avatar_url = isset($googleUser['picture'])          ? $googleUser['picture'] : '';

// Find or create user
$stmt = $pdo->prepare('SELECT user_id, username, email, full_name, profile_image, role, verified, account_status FROM users WHERE email = ? LIMIT 1');
$stmt->execute(array($email));
$user = $stmt->fetch();

if (!$user) {
    // Download Google avatar
    $profile_image = 'default.png';
    if (!empty($avatar_url)) {
        $imgData = @file_get_contents($avatar_url);
        if ($imgData) {
            $imgName = 'google_' . md5($email) . '.jpg';
            $imgPath = __DIR__ . '/../' . UPLOAD_USERS . $imgName;
            if (!is_dir(dirname($imgPath))) mkdir(dirname($imgPath), 0755, true);
            file_put_contents($imgPath, $imgData);
            $profile_image = $imgName;
        }
    }

    // Generate unique username from email
    $baseUsername = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', explode('@', $email)[0]));
    $username     = $baseUsername;
    $counter      = 1;
    while (true) {
        $chk = $pdo->prepare('SELECT user_id FROM users WHERE username = ? LIMIT 1');
        $chk->execute(array($username));
        if (!$chk->fetch()) break;
        $username = $baseUsername . $counter;
        $counter++;
    }

    // Create account (pre-verified via Google)
    $randomPass = password_hash(bin2hex(openssl_random_pseudo_bytes(16)), PASSWORD_BCRYPT);
    $phone      = ''; // Google doesn't provide phone

    $pdo->prepare('
        INSERT INTO users (full_name, username, email, phone, password, profile_image, verified, role, account_status)
        VALUES (?, ?, ?, ?, ?, ?, 1, "user", "active")
    ')->execute(array($full_name, $username, $email, $phone, $randomPass, $profile_image));

    $userId = (int) $pdo->lastInsertId();

    // Re-fetch
    $stmt->execute(array($email));
    $user = $stmt->fetch();
}

// Check account status
if ($user['account_status'] === 'banned' || $user['account_status'] === 'suspended') {
    setFlash('error', 'Your account has been suspended. Contact support.');
    redirect('auth/login.php');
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
    ->execute(array($user['user_id'], 'login_google', $ip));

redirect($user['role'] === 'admin' ? '/admin/dashboard.php' : '/user/dashboard.php');
