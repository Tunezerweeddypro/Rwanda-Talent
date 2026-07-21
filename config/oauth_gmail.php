<?php
// Gmail API OAuth2 Credentials: prefer secrets from config/secrets.local.php or environment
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

if (!defined('GMAIL_CLIENT_ID'))     define('GMAIL_CLIENT_ID',     _cfg('GMAIL_CLIENT_ID', ''));
if (!defined('GMAIL_CLIENT_SECRET')) define('GMAIL_CLIENT_SECRET', _cfg('GMAIL_CLIENT_SECRET', ''));
if (!defined('GMAIL_REFRESH_TOKEN')) define('GMAIL_REFRESH_TOKEN', _cfg('GMAIL_REFRESH_TOKEN', ''));
