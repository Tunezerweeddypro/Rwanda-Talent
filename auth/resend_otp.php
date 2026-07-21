<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';

if (empty($_SESSION['pending_user_id'])) {
    redirect('auth/register.php');
}

$userId = (int) $_SESSION['pending_user_id'];
$otp    = generateOTP(6);
$expiry = date('Y-m-d H:i:s', time() + OTP_EXPIRY * 60);

$pdo->prepare('UPDATE users SET otp_code = ?, otp_expiry = ? WHERE user_id = ?')
    ->execute(array($otp, $expiry, $userId));

// Get user details
$stmt = $pdo->prepare('SELECT full_name, email FROM users WHERE user_id = ? LIMIT 1');
$stmt->execute(array($userId));
$user = $stmt->fetch();

if ($user) {
    $mailer = new RtsMailer();
    $sent = $mailer->sendOTP($user['email'], $user['full_name'], $otp, OTP_EXPIRY);
    
    // Store OTP in session for localhost development
    $_SESSION['otp_fallback'] = $otp;
    
    if ($sent) {
        setFlash('success', 'A new verification code has been sent to ' . $user['email']);
    } else {
        setFlash('info', 'A new verification code has been generated! Use the code shown below.');
    }
} else {
    setFlash('error', 'User not found.');
}

redirect('auth/verify_otp.php');
