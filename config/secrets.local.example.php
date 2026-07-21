<?php
// ============================================================
// OAuth Configuration Template
// Copy this file to secrets.local.php and fill in your credentials
// ============================================================

// Google OAuth Credentials
// Get these from: https://console.cloud.google.com/
define('GOOGLE_CLIENT_ID', 'your-google-client-id-here');
define('GOOGLE_CLIENT_SECRET', 'your-google-client-secret-here');
define('GOOGLE_REDIRECT_URI', SITE_URL . '/auth/google_callback.php');

// Facebook OAuth Credentials
// Get these from: https://developers.facebook.com/
define('FACEBOOK_APP_ID', 'your-facebook-app-id-here');
define('FACEBOOK_APP_SECRET', 'your-facebook-app-secret-here');
define('FACEBOOK_REDIRECT_URI', SITE_URL . '/auth/facebook_callback.php');
define('FACEBOOK_GRAPH_VERSION', 'v18.0');

// MTN MoMo Configuration (if needed)
define('MOMO_USE_MOCK', true);
define('MOMO_BASE_URL', 'https://sandbox.momodeveloper.mtn.com');
define('MOMO_API_USER', '');
define('MOMO_API_KEY', '');
define('MOMO_SUBSCRIPTION_KEY', '');
