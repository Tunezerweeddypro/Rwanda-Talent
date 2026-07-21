<?php
/**
 * PHPUnit bootstrap.
 *
 * The application config chain (config/config.php) loads a machine-local
 * config file in "development" mode, which is not committed to the repo.
 * By presenting a non-localhost HTTP_HOST we make config.php resolve to the
 * committed config/config.production.php instead, so the pure helper
 * functions can be loaded without any local-only files or a database.
 */

error_reporting(E_ALL);

$_SERVER['HTTP_HOST']   = 'tests.rwandatalent.local';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REQUEST_URI'] = '/index.php';

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/helpers.php';

// The application registers global error/exception handlers on include.
// Restore PHPUnit's defaults so test assertions are not swallowed by them.
restore_error_handler();
restore_exception_handler();
