<?php
// ============================================================
// Enhanced Backend Utilities - Security & Performance
// ============================================================

require_once __DIR__ . '/functions.php';

/**
 * Rate Limiting Helper
 * Prevents brute force attacks on login, registration, etc.
 */
class RateLimiter {
    private $pdo;
    private $tableName = 'rate_limit_log';

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->ensureTable();
    }

    private function ensureTable() {
        $sql = "
            CREATE TABLE IF NOT EXISTS `{$this->tableName}` (
                id INT AUTO_INCREMENT PRIMARY KEY,
                identifier VARCHAR(255) NOT NULL,
                action VARCHAR(100) NOT NULL,
                attempt_count INT DEFAULT 1,
                last_attempt DATETIME DEFAULT CURRENT_TIMESTAMP,
                KEY (identifier, action),
                KEY (last_attempt)
            ) ENGINE=InnoDB
        ";
        
        try {
            $this->pdo->exec($sql);
        } catch (PDOException $e) {
            // Table might already exist
            error_log('Rate limit table creation: ' . $e->getMessage());
        }
    }

    /**
     * Check if action is allowed based on rate limits
     * 
     * @param string $identifier User ID, IP, etc.
     * @param string $action Action type (login, register, upload, etc.)
     * @param int $maxAttempts Maximum attempts allowed
     * @param int $windowSeconds Time window in seconds
     * @return bool True if action is allowed
     */
    public function checkLimit($identifier, $action, $maxAttempts = 5, $windowSeconds = 300) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT attempt_count, last_attempt FROM {$this->tableName}
                WHERE identifier = ? AND action = ?
                LIMIT 1
            ");
            $stmt->execute([$identifier, $action]);
            $record = $stmt->fetch();

            if (!$record) {
                // No record, create one
                $this->pdo->prepare("
                    INSERT INTO {$this->tableName} (identifier, action, attempt_count, last_attempt)
                    VALUES (?, ?, 1, NOW())
                ")->execute([$identifier, $action]);
                return true;
            }

            $lastAttempt = strtotime($record['last_attempt']);
            $now = time();
            $timePassed = $now - $lastAttempt;

            if ($timePassed > $windowSeconds) {
                // Time window passed, reset counter
                $this->pdo->prepare("
                    UPDATE {$this->tableName}
                    SET attempt_count = 1, last_attempt = NOW()
                    WHERE identifier = ? AND action = ?
                ")->execute([$identifier, $action]);
                return true;
            }

            // Still in time window
            if ($record['attempt_count'] >= $maxAttempts) {
                return false; // Limit exceeded
            }

            // Increment counter
            $this->pdo->prepare("
                UPDATE {$this->tableName}
                SET attempt_count = attempt_count + 1
                WHERE identifier = ? AND action = ?
            ")->execute([$identifier, $action]);

            return true;
        } catch (PDOException $e) {
            error_log('Rate limiter error: ' . $e->getMessage());
            return true; // Allow on error to prevent blocking users
        }
    }

    /**
     * Reset rate limit for identifier
     */
    public function resetLimit($identifier, $action = null) {
        try {
            if ($action) {
                $this->pdo->prepare("
                    DELETE FROM {$this->tableName}
                    WHERE identifier = ? AND action = ?
                ")->execute([$identifier, $action]);
            } else {
                $this->pdo->prepare("
                    DELETE FROM {$this->tableName}
                    WHERE identifier = ?
                ")->execute([$identifier]);
            }
        } catch (PDOException $e) {
            error_log('Rate limiter reset error: ' . $e->getMessage());
        }
    }
}

/**
 * Input Validation Helper
 */
class InputValidator {
    /**
     * Validate and sanitize string
     */
    public static function validateString($value, $minLength = 1, $maxLength = 255) {
        $value = trim(isset($value) ? $value : '');
        
        if (strlen($value) < $minLength) {
            return ['valid' => false, 'error' => "Minimum length is {$minLength} characters"];
        }
        
        if (strlen($value) > $maxLength) {
            return ['valid' => false, 'error' => "Maximum length is {$maxLength} characters"];
        }
        
        return ['valid' => true, 'value' => $value];
    }

    /**
     * Validate integer
     */
    public static function validateInteger($value) {
        if (!is_numeric($value)) {
            return ['valid' => false, 'error' => 'Must be a number'];
        }
        
        $int = (int)$value;
        if ((string)$int !== (string)$value) {
            return ['valid' => false, 'error' => 'Must be a whole number'];
        }
        
        return ['valid' => true, 'value' => $int];
    }

    /**
     * Validate email
     */
    public static function validateEmail($email) {
        $email = trim(strtolower(isset($email) ? $email : ''));
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['valid' => false, 'error' => 'Invalid email format'];
        }
        
        return ['valid' => true, 'value' => $email];
    }

    /**
     * Validate URL
     */
    public static function validateUrl($url) {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return ['valid' => false, 'error' => 'Invalid URL'];
        }
        
        return ['valid' => true, 'value' => $url];
    }

    /**
     * Validate enum (select from allowed values)
     */
    public static function validateEnum($value, $allowedValues) {
        if (!in_array($value, $allowedValues, true)) {
            return ['valid' => false, 'error' => 'Invalid selection'];
        }
        
        return ['valid' => true, 'value' => $value];
    }

    /**
     * Validate array contains required keys
     */
    public static function validateArrayKeys($array, $requiredKeys) {
        $missing = array_diff($requiredKeys, array_keys($array));
        
        if (!empty($missing)) {
            return ['valid' => false, 'error' => 'Missing fields: ' . implode(', ', $missing)];
        }
        
        return ['valid' => true];
    }
}

/**
 * Response Helper for JSON APIs
 */
class ApiResponse {
    /**
     * Send success response
     */
    public static function success($data = null, $message = 'Success', $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);
        exit;
    }

    /**
     * Send error response
     */
    public static function error($message = 'An error occurred', $statusCode = 400, $data = null) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        
        echo json_encode([
            'success' => false,
            'error' => $message,
            'data' => $data
        ]);
        exit;
    }

    /**
     * Send paginated response
     */
    public static function paginated($items, $total, $page, $perPage, $message = 'Success') {
        $totalPages = ceil($total / $perPage);
        
        http_response_code(200);
        header('Content-Type: application/json');
        
        echo json_encode([
            'success' => true,
            'message' => $message,
            'data' => $items,
            'pagination' => [
                'page' => (int)$page,
                'per_page' => (int)$perPage,
                'total' => (int)$total,
                'total_pages' => (int)$totalPages
            ]
        ]);
        exit;
    }
}

/**
 * Database Helper with Query Optimization
 */
class DatabaseHelper {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Get paginated results
     */
    public function paginate($query, $params, $page, $perPage) {
        try {
            // Get total count
            $countQuery = preg_replace('/^SELECT .* FROM/i', 'SELECT COUNT(*) as total FROM', $query);
            $countQuery = preg_replace('/LIMIT .*/i', '', $countQuery);
            
            $stmt = $this->pdo->prepare($countQuery);
            $stmt->execute($params);
            $total = (int)$stmt->fetch()['total'];

            // Get paginated results
            $offset = ($page - 1) * $perPage;
            $query .= " LIMIT ? OFFSET ?";
            $params[] = $perPage;
            $params[] = $offset;

            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            $items = $stmt->fetchAll();

            return [
                'items' => $items,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage
            ];
        } catch (PDOException $e) {
            error_log('Database pagination error: ' . $e->getMessage());
            return ['items' => [], 'total' => 0, 'page' => $page, 'per_page' => $perPage];
        }
    }

    /**
     * Get single record safely
     */
    public function fetchOne($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log('Database fetch error: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get multiple records safely
     */
    public function fetchAll($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log('Database fetch error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Execute query (insert, update, delete)
     */
    public function execute($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log('Database execution error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get last inserted ID
     */
    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }
}

/**
 * File Upload Helper
 */
class FileUploadHelper {
    /**
     * Validate and move uploaded file
     */
    public static function processUpload($file, $destinationDir, $allowedMimes = [], $maxSize = 10485760) {
        // Validate file exists
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return ['success' => false, 'error' => 'Invalid file upload'];
        }

        // Validate file size
        if ($file['size'] > $maxSize) {
            return ['success' => false, 'error' => 'File size exceeds maximum allowed'];
        }

        // Validate MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!empty($allowedMimes) && !in_array($mimeType, $allowedMimes)) {
            return ['success' => false, 'error' => 'File type not allowed'];
        }

        // Generate unique filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('file_', true) . '.' . $extension;
        $filepath = $destinationDir . $filename;

        // Ensure directory exists
        if (!is_dir($destinationDir)) {
            mkdir($destinationDir, 0755, true);
        }

        // Move file
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            return ['success' => false, 'error' => 'Failed to save file'];
        }

        return ['success' => true, 'filename' => $filename, 'path' => $filepath];
    }

    /**
     * Delete file safely
     */
    public static function deleteFile($filepath) {
        if (!file_exists($filepath)) {
            return ['success' => false, 'error' => 'File not found'];
        }

        if (!is_file($filepath)) {
            return ['success' => false, 'error' => 'Not a valid file'];
        }

        if (unlink($filepath)) {
            return ['success' => true];
        }

        return ['success' => false, 'error' => 'Failed to delete file'];
    }

    /**
     * Get file size in human readable format
     */
    public static function formatFileSize($bytes) {
        if ($bytes === 0) return '0 Bytes';
        
        $k = 1024;
        $sizes = ['Bytes', 'KB', 'MB', 'GB'];
        $i = floor(log($bytes, $k));
        
        return round($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
    }
}

/**
 * Cache Helper (Simple file-based cache)
 */
class CacheHelper {
    private $cacheDir;

    public function __construct($cacheDir = __DIR__ . '/../cache') {
        $this->cacheDir = $cacheDir;
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
    }

    /**
     * Get cached value
     */
    public function get($key) {
        $filepath = $this->getCachePath($key);
        
        if (!file_exists($filepath)) {
            return null;
        }

        $data = unserialize(file_get_contents($filepath));
        
        // Check if expired
        if (isset($data['expires']) && $data['expires'] < time()) {
            unlink($filepath);
            return null;
        }

        return isset($data['value']) ? $data['value'] : null;
    }

    /**
     * Set cached value
     */
    public function set($key, $value, $ttl = 3600) {
        $filepath = $this->getCachePath($key);
        $data = [
            'value' => $value,
            'expires' => time() + $ttl
        ];

        file_put_contents($filepath, serialize($data), LOCK_EX);
    }

    /**
     * Delete cached value
     */
    public function delete($key) {
        $filepath = $this->getCachePath($key);
        if (file_exists($filepath)) {
            unlink($filepath);
        }
    }

    /**
     * Clear all cache
     */
    public function clear() {
        array_map('unlink', glob($this->cacheDir . '/*.cache'));
    }

    private function getCachePath($key) {
        return $this->cacheDir . '/' . md5($key) . '.cache';
    }
}

?>
