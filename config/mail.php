<?php
// Mail configuration: prefer local secrets file or environment variables.
$secrets = __DIR__ . '/secrets.local.php';
if (file_exists($secrets)) require_once $secrets; // require_once to avoid double incl

if (!function_exists('_cfg')) {
	function _cfg($name, $default = null) {
		if (defined($name)) return constant($name);
		$env = getenv($name);
		if ($env !== false) return $env;
		return $default;
	}
}

if (!defined('MAIL_HOST'))       define('MAIL_HOST',       _cfg('MAIL_HOST', 'smtp.gmail.com'));
if (!defined('MAIL_PORT'))       define('MAIL_PORT',       (int)_cfg('MAIL_PORT', 587));
if (!defined('MAIL_USERNAME'))   define('MAIL_USERNAME',   _cfg('MAIL_USERNAME', ''));
if (!defined('MAIL_PASSWORD'))   define('MAIL_PASSWORD',   _cfg('MAIL_PASSWORD', ''));
if (!defined('MAIL_FROM_NAME'))  define('MAIL_FROM_NAME',  _cfg('MAIL_FROM_NAME', 'impano yawe'));
if (!defined('MAIL_FROM_EMAIL')) define('MAIL_FROM_EMAIL', _cfg('MAIL_FROM_EMAIL', _cfg('MAIL_USERNAME', '')));
