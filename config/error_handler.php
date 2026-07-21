<?php
// Load error logger
require_once __DIR__ . '/../includes/ErrorLogger.php';

function handleError($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }

    $errorTypes = [
        E_ERROR             => 'Fatal Error',
        E_WARNING           => 'Warning',
        E_PARSE             => 'Parse Error',
        E_NOTICE            => 'Notice',
        E_CORE_ERROR        => 'Core Error',
        E_CORE_WARNING      => 'Core Warning',
        E_COMPILE_ERROR     => 'Compile Error',
        E_COMPILE_WARNING   => 'Compile Warning',
        E_USER_ERROR        => 'User Error',
        E_USER_WARNING      => 'User Warning',
        E_USER_NOTICE       => 'User Notice',
        E_STRICT            => 'Strict Notice',
        E_RECOVERABLE_ERROR => 'Recoverable Error',
        E_DEPRECATED        => 'Deprecated',
        E_USER_DEPRECATED   => 'User Deprecated'
    ];

    $type = isset($errorTypes[$errno]) ? $errorTypes[$errno] : 'Unknown Error';
    $errorMessage = sprintf(
        "[%s] %s in %s on line %d",
        $type,
        $errstr,
        $errfile,
        $errline
    );

    logError($errorMessage, $errno, $errfile, $errline);

    // Log to ErrorLogger if available
    try {
        $logger = ErrorLogger::getInstance();
        $logger->error($errorMessage, [
            'errno' => $errno,
            'type' => $type
        ]);
    } catch (Exception $e) {
        // Ignore if logger fails
    }

    if (defined('APP_ENV') && APP_ENV === 'development') {
        displayError($type, $errstr, $errfile, $errline);
    } else {
        displayGenericError();
    }

    return true;
}

function handleException($exception) {
    $errorMessage = sprintf(
        "[Uncaught Exception] %s in %s on line %d\nStack trace:\n%s",
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine(),
        $exception->getTraceAsString()
    );

    logError($errorMessage, E_ERROR, $exception->getFile(), $exception->getLine());

    // Log to ErrorLogger if available
    try {
        $logger = ErrorLogger::getInstance();
        $logger->error($errorMessage, [], $exception);
    } catch (Exception $e) {
        // Ignore if logger fails
    }

    if (defined('APP_ENV') && APP_ENV === 'development') {
        displayException($exception);
    } else {
        displayGenericError();
    }
}

function handleShutdown() {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        handleError($error['type'], $error['message'], $error['file'], $error['line']);
    }
}

function logError($message, $errno, $errfile, $errline) {
    $logDir = __DIR__ . '/../storage/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }

    $logFile = $logDir . '/error_' . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[{$timestamp}] {$message}" . PHP_EOL;

    @file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

function displayError($type, $message, $file, $line) {
    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html lang="en" data-theme="dark">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error - <?php echo htmlspecialchars($type); ?></title>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
        <link href="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/assets/css/style.css" rel="stylesheet">
        <style>
            body { padding: 40px 20px; }
            .error-container { max-width: 900px; margin: 0 auto; }
            .error-type { color: #ff6b35; font-size: 2rem; font-weight: 700; margin-bottom: 20px; }
            .error-details { background: #1a1a1a; border: 1px solid #333; border-radius: 8px; padding: 20px; margin: 20px 0; }
            .file-path { color: #c9a84c; font-family: monospace; }
            pre { white-space: pre-wrap; word-wrap: break-word; }
        </style>
    </head>
    <body>
        <div class="error-container">
            <a href="index.php" class="btn-gold mb-4"><i class="fa fa-arrow-left me-2"></i>Go Back</a>
            <div class="error-type"><i class="fa fa-exclamation-triangle me-2"></i><?php echo htmlspecialchars($type); ?></div>
            <h2 class="mb-3"><?php echo htmlspecialchars($message); ?></h2>
            <div class="error-details">
                <p><strong>File:</strong> <span class="file-path"><?php echo htmlspecialchars($file); ?></span></p>
                <p><strong>Line:</strong> <?php echo $line; ?></p>
            </div>
            <?php if (function_exists('debug_backtrace')): ?>
                <h4 class="mt-4">Stack Trace:</h4>
                <div class="error-details">
                    <pre><?php
                        $trace = debug_backtrace();
                        array_shift($trace);
                        foreach ($trace as $i => $t) {
                            echo "#{$i} ";
                            if (isset($t['file'])) echo htmlspecialchars($t['file']) . ":";
                            if (isset($t['line'])) echo $t['line'];
                            if (isset($t['function'])) echo " - " . htmlspecialchars($t['function']);
                            echo "\n";
                        }
                    ?></pre>
                </div>
            <?php endif; ?>
        </div>
    </body>
    </html>
    <?php
    exit();
}

function displayException($exception) {
    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html lang="en" data-theme="dark">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Exception - <?php echo htmlspecialchars(get_class($exception)); ?></title>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
        <link href="<?php echo (defined('SITE_URL') ? SITE_URL : ''); ?>/assets/css/style.css" rel="stylesheet">
        <style>
            body { padding: 40px 20px; }
            .error-container { max-width: 900px; margin: 0 auto; }
            .error-type { color: #ff6b35; font-size: 2rem; font-weight: 700; margin-bottom: 20px; }
            .error-details { background: #1a1a1a; border: 1px solid #333; border-radius: 8px; padding: 20px; margin: 20px 0; }
            .file-path { color: #c9a84c; font-family: monospace; }
            pre { white-space: pre-wrap; word-wrap: break-word; }
        </style>
    </head>
    <body>
        <div class="error-container">
            <a href="index.php" class="btn-gold mb-4"><i class="fa fa-arrow-left me-2"></i>Go Back</a>
            <div class="error-type"><i class="fa fa-bug me-2"></i><?php echo htmlspecialchars(get_class($exception)); ?></div>
            <h2 class="mb-3"><?php echo htmlspecialchars($exception->getMessage()); ?></h2>
            <div class="error-details">
                <p><strong>File:</strong> <span class="file-path"><?php echo htmlspecialchars($exception->getFile()); ?></span></p>
                <p><strong>Line:</strong> <?php echo $exception->getLine(); ?></p>
            </div>
            <h4 class="mt-4">Stack Trace:</h4>
            <div class="error-details">
                <pre><?php echo htmlspecialchars($exception->getTraceAsString()); ?></pre>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

function displayGenericError() {
    http_response_code(500);
    require_once __DIR__ . '/../errors/500.php';
    exit();
}

set_error_handler('handleError');
set_exception_handler('handleException');
register_shutdown_function('handleShutdown');
?>
