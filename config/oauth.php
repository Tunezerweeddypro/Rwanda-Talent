<?php
// OAuth configuration: prefers secrets from config/secrets.local.php or environment
$secrets = __DIR__ . '/secrets.local.php';
if (file_exists($secrets)) require_once $secrets;

if (!function_exists('_cfg')) {
	function _cfg($name, $default = null) {
		if (defined($name)) return constant($name);
		$env = getenv($name);
		if ($env !== false) return $env;
		return $default;
	}
}

if (!defined('GOOGLE_CLIENT_ID'))     define('GOOGLE_CLIENT_ID',     _cfg('GOOGLE_CLIENT_ID', ''));
if (!defined('GOOGLE_CLIENT_SECRET')) define('GOOGLE_CLIENT_SECRET', _cfg('GOOGLE_CLIENT_SECRET', ''));
if (!defined('GOOGLE_REDIRECT_URI'))  define('GOOGLE_REDIRECT_URI',  _cfg('GOOGLE_REDIRECT_URI', 'http://localhost/rwanda%20talent/auth/google_callback.php'));

// Facebook OAuth has been disabled - login/signup with Facebook removed
