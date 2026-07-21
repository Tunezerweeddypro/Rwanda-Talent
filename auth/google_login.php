<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/oauth.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if real credentials have been set
if (empty(GOOGLE_CLIENT_ID) || empty(GOOGLE_CLIENT_SECRET)) {
    setFlash('info', 'Google login is not configured yet. Please use email/password login.');
    redirect('auth/login.php');
}

$state = bin2hex(openssl_random_pseudo_bytes(16));
$_SESSION['oauth_state'] = $state;

$params = array(
    'client_id'     => GOOGLE_CLIENT_ID,
    'redirect_uri'  => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope'         => 'openid email profile',
    'state'         => $state,
    'access_type'   => 'online',
);

header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
exit();
