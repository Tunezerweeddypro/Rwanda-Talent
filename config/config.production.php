<?php
define('APP_ENV', 'production');
define('SITE_NAME',    'impano yawe');
// Be sure to set SITE_URL in the environment or update this default to your real production domain.
define('SITE_URL',     getenv('SITE_URL') ?: 'https://impano-yawe.rw');

error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../storage/logs/php_errors.log');
?>
