<?php
// ============================================================
// Rwanda Talent Show – Gmail OAuth2 Setup
// Run this ONCE to get your refresh token
// DELETE this file after setup is complete
// ============================================================

require_once __DIR__ . '/config/session.php';

// ── STEP 1: Put your Google credentials here ────────────────
$clientId     = 'YOUR_GOOGLE_CLIENT_ID';
$clientSecret = 'YOUR_GOOGLE_CLIENT_SECRET';

$redirectUri  = defined('SITE_URL') ? rtrim(SITE_URL, '/') . '/setup_gmail.php' : 'http://localhost/rwanda-talent/setup_gmail.php';

// ── STEP 2: Handle callback ─────────────────────────────────
if (isset($_GET['code'])) {

    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($ch, array(
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_POSTFIELDS     => http_build_query(array(
            'code'          => $_GET['code'],
            'client_id'     => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri'  => $redirectUri,
            'grant_type'    => 'authorization_code',
        )),
    ));
    $resp = curl_exec($ch);
    curl_close($ch);
    $data = json_decode($resp, true);

    echo '<!DOCTYPE html><html><head><meta charset="UTF-8">
    <style>body{font-family:Arial;background:#0d0d0d;color:#eee;padding:40px;}
    .box{background:#141414;border:1px solid #333;border-radius:12px;padding:30px;max-width:700px;}
    .token{background:#1a1a1a;border:1px solid #D4AF37;border-radius:8px;padding:16px;word-break:break-all;color:#D4AF37;font-family:monospace;font-size:.9rem;}
    h2{color:#D4AF37;}</style></head><body><div class="box">';

    if (!empty($data['refresh_token'])) {
        echo '<h2>&#10003; Success! Copy your Refresh Token:</h2>';
        echo '<div class="token">' . htmlspecialchars($data['refresh_token']) . '</div>';
        echo '<br><p style="color:#888;">Now open <code>config/oauth_gmail.php</code> and paste it as <code>GMAIL_REFRESH_TOKEN</code>.</p>';
        echo '<p style="color:#888;">Also set <code>GMAIL_CLIENT_ID</code> and <code>GMAIL_CLIENT_SECRET</code>.</p>';
        echo '<p style="color:red;margin-top:20px;"><strong>DELETE this file (setup_gmail.php) after you are done!</strong></p>';
    } else {
        echo '<h2 style="color:red;">&#10007; Failed</h2>';
        echo '<pre>' . htmlspecialchars(print_r($data, true)) . '</pre>';
    }
    echo '</div></body></html>';
    exit();
}

// ── STEP 3: Redirect to Google consent ─────────────────────
$params = array(
    'client_id'     => $clientId,
    'redirect_uri'  => $redirectUri,
    'response_type' => 'code',
    'scope'         => 'https://www.googleapis.com/auth/gmail.send',
    'access_type'   => 'offline',
    'prompt'        => 'consent',
);

$url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8">
<style>
body{font-family:Arial;background:#0d0d0d;color:#eee;padding:40px;}
.box{background:#141414;border:1px solid #333;border-radius:12px;padding:30px;max-width:600px;}
h2{color:#D4AF37;}
.step{background:#1a1a1a;border-left:3px solid #D4AF37;padding:14px 18px;margin:12px 0;border-radius:0 8px 8px 0;}
.btn{display:inline-block;background:#D4AF37;color:#fff;font-weight:700;padding:14px 32px;border-radius:50px;text-decoration:none;font-size:1rem;margin-top:20px;}
code{background:#222;padding:2px 8px;border-radius:4px;color:#D4AF37;}
</style>
</head>
<body>
<div class="box">
  <h2>Gmail API Setup</h2>
  <p style="color:#888;">Follow these steps to enable real email sending:</p>

  <div class="step"><strong>Step 1:</strong> Edit this file and replace <code>YOUR_GOOGLE_CLIENT_ID</code> and <code>YOUR_GOOGLE_CLIENT_SECRET</code> with your real values from Google Console.</div>
  <div class="step"><strong>Step 2:</strong> Make sure your Google OAuth app has the scope: <code>gmail.send</code> and redirect URI: <code>/setup_gmail.php</code></div>
  <div class="step"><strong>Step 3:</strong> Click the button below to authorize.</div>

  <a href="<?php echo htmlspecialchars($url); ?>" class="btn">
    Authorize with Google
  </a>
</div>
</body>
</html>
