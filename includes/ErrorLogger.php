<?php
/**
 * Error Logger Class
 * Comprehensive backend error logging and handling
 */

class ErrorLogger {
    private static $instance = null;
    private $logDir;
    private $db;

    public function __construct($logDir = null, $db = null) {
        $this->logDir = $logDir ?: __DIR__ . '/../logs';
        $this->db = $db;
        $this->ensureLogDir();
    }

    /**
     * Singleton instance
     */
    public static function getInstance($logDir = null, $db = null) {
        if (self::$instance === null) {
            self::$instance = new self($logDir, $db);
        }
        return self::$instance;
    }

    /**
     * Ensure logs directory exists
     */
    private function ensureLogDir() {
        if (!is_dir($this->logDir)) {
            @mkdir($this->logDir, 0755, true);
        }
    }

    /**
     * Log an error
     */
    public function error($message, $context = array(), $exception = null) {
        $this->log('ERROR', $message, $context, $exception);
    }

    /**
     * Log a warning
     */
    public function warning($message, $context = array()) {
        $this->log('WARNING', $message, $context);
    }

    /**
     * Log info
     */
    public function info($message, $context = array()) {
        $this->log('INFO', $message, $context);
    }

    /**
     * Log debug info
     */
    public function debug($message, $context = array()) {
        if (!defined('APP_ENV') || APP_ENV !== 'production') {
            $this->log('DEBUG', $message, $context);
        }
    }

    /**
     * Core logging function
     */
    private function log($level, $message, $context = array(), $exception = null) {
        $entry = array(
            'timestamp' => date('Y-m-d H:i:s'),
            'level' => $level,
            'message' => $message,
            'ip' => $this->getClientIP(),
            'user_id' => $this->getUserID(),
            'url' => $this->getCurrentURL(),
            'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
        );

        if (!empty($context)) {
            $entry['context'] = $context;
        }

        if ($exception instanceof Exception) {
            $entry['exception'] = array(
                'class' => get_class($exception),
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            );
        }

        // Write to file
        $this->writeToFile($level, $entry);

        // Write to database (if available)
        if ($this->db && $level === 'ERROR') {
            $this->writeToDB($entry);
        }

        // Send to syslog in production
        if (defined('APP_ENV') && APP_ENV === 'production') {
            $this->writeToSyslog($level, $message);
        }
    }

    /**
     * Write to log file
     */
    private function writeToFile($level, $entry) {
        $file = $this->logDir . '/' . strtolower($level) . '.log';
        $line = json_encode($entry) . PHP_EOL;

        if (@file_put_contents($file, $line, FILE_APPEND | LOCK_EX) === false) {
            error_log('Failed to write to log file: ' . $file);
        }
    }

    /**
     * Write to database
     */
    private function writeToDB($entry) {
        try {
            $sql = "
                INSERT INTO error_logs 
                (timestamp, level, message, ip, user_id, url, user_agent, context, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ";

            $stmt = $this->db->prepare($sql);
            if ($stmt) {
                $stmt->execute(array(
                    $entry['timestamp'],
                    $entry['level'],
                    $entry['message'],
                    $entry['ip'],
                    $entry['user_id'] ?: null,
                    $entry['url'],
                    $entry['user_agent'],
                    json_encode($entry),
                ));
            }
        } catch (Exception $e) {
            error_log('Failed to log to database: ' . $e->getMessage());
        }
    }

    /**
     * Write to syslog
     */
    private function writeToSyslog($level, $message) {
        $priority = match($level) {
            'ERROR' => LOG_ERR,
            'WARNING' => LOG_WARNING,
            'INFO' => LOG_INFO,
            default => LOG_DEBUG,
        };

        @syslog($priority, '[Rwanda Talent] ' . $message);
    }

    /**
     * Get client IP
     */
    private function getClientIP() {
        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            return $_SERVER['HTTP_CF_CONNECTING_IP'];
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            return trim($ips[0]);
        }
        return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    }

    /**
     * Get user ID from session
     */
    private function getUserID() {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Get current URL
     */
    private function getCurrentURL() {
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
        return $protocol . '://' . ($_SERVER['HTTP_HOST'] ?? 'unknown') . ($_SERVER['REQUEST_URI'] ?? '');
    }

    /**
     * Get logs for a specific level
     */
    public function getLogs($level = 'ERROR', $limit = 100) {
        $file = $this->logDir . '/' . strtolower($level) . '.log';
        
        if (!file_exists($file)) {
            return array();
        }

        $lines = array_reverse(file($file));
        $logs = array();

        foreach (array_slice($lines, 0, $limit) as $line) {
            if (trim($line)) {
                $log = json_decode(trim($line), true);
                if ($log) {
                    $logs[] = $log;
                }
            }
        }

        return $logs;
    }

    /**
     * Clear logs older than X days
     */
    public function clearOldLogs($days = 30) {
        $cutoffTime = time() - ($days * 24 * 60 * 60);
        $iterator = new RecursiveDirectoryIterator($this->logDir);

        foreach ($iterator as $file) {
            if ($file->isFile() && filemtime($file->getPathname()) < $cutoffTime) {
                @unlink($file->getPathname());
            }
        }
    }

    /**
     * Create safe error response for API
     */
    public static function apiError($message, $code = 'INTERNAL_ERROR', $httpStatus = 500) {
        return array(
            'status' => 'error',
            'code' => $code,
            'message' => $message,
            'timestamp' => date('Y-m-d H:i:s'),
        );
    }
}

// Create table if needed
function ensureErrorLogTable($pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS error_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                timestamp VARCHAR(19),
                level VARCHAR(20),
                message TEXT,
                ip VARCHAR(45),
                user_id INT,
                url TEXT,
                user_agent VARCHAR(255),
                context JSON,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX (timestamp),
                INDEX (level),
                INDEX (user_id),
                INDEX (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    } catch (Exception $e) {
        error_log('Failed to create error_logs table: ' . $e->getMessage());
    }
}
