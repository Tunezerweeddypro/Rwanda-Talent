<?php
/**
 * Rwanda Talent Show – File-based Cache Layer
 * Falls back gracefully when APCu/Redis are unavailable.
 * Designed for YouTube-like performance on localhost/XAMPP.
 */

class RTSCache {
    private static $cacheDir;
    private static $defaultTTL = 900;

    public static function init() {
        self::$cacheDir = __DIR__ . '/../storage/cache';
        if (!is_dir(self::$cacheDir)) {
            @mkdir(self::$cacheDir, 0755, true);
        }
    }

    private static function ensureDir() {
        if (!self::$cacheDir) self::init();
    }

    private static function key($namespace, $key) {
        $safe = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
        return self::$cacheDir . '/' . $namespace . '_' . $safe . '.json';
    }

    /**
     * Get cached value. Returns false on miss.
     */
    public static function get($namespace, $key) {
        self::ensureDir();
        $file = self::key($namespace, $key);
        if (!is_file($file)) return false;
        if (filemtime($file) < time() - self::$defaultTTL) {
            @unlink($file);
            return false;
        }
        $data = @json_decode(file_get_contents($file), true);
        return is_array($data) ? $data : false;
    }

    /**
     * Store value with optional TTL (seconds).
     */
    public static function set($namespace, $key, $value, $ttl = null) {
        self::ensureDir();
        if ($ttl === null) $ttl = self::$defaultTTL;
        $file = self::key($namespace, $key);
        @file_put_contents($file, json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
        @touch($file, time() + $ttl);
    }

    /**
     * Delete a cached key.
     */
    public static function delete($namespace, $key) {
        self::ensureDir();
        $file = self::key($namespace, $key);
        if (is_file($file)) @unlink($file);
    }

    /**
     * Clear all keys in a namespace.
     */
    public static function clear($namespace) {
        self::ensureDir();
        $glob = glob(self::$cacheDir . '/' . $namespace . '_*.json');
        if (is_array($glob)) {
            foreach ($glob as $f) @unlink($f);
        }
    }

    /**
     * Stale-while-revalidate: return stale data immediately, refresh in background.
     * Returns [data, needsRefresh].
     */
    public static function swr($namespace, $key, $ttl = null, $staleTTL = null) {
        self::ensureDir();
        if ($ttl === null) $ttl = self::$defaultTTL;
        if ($staleTTL === null) $staleTTL = $ttl * 3;
        $file = self::key($namespace, $key);
        if (!is_file($file)) return [null, true];
        $mtime = filemtime($file);
        $age = time() - $mtime;
        $data = @json_decode(file_get_contents($file), true);
        if (!is_array($data)) return [null, true];
        if ($age > $staleTTL) {
            @unlink($file);
            return [null, true];
        }
        return [$data, $age > $ttl];
    }

    /**
     * Warm up a cache key with fresh data.
     */
    public static function warm($namespace, $key, $callback, $ttl = null) {
        [$data, $needsRefresh] = self::swr($namespace, $key, $ttl);
        if ($needsRefresh && is_callable($callback)) {
            $fresh = $callback();
            if ($fresh !== false && $fresh !== null) {
                self::set($namespace, $key, $fresh, $ttl);
                return $fresh;
            }
        }
        return $data;
    }

    /**
     * Lock mechanism to prevent thundering herd on cold cache.
     * Returns true if this process should regenerate, false if another is already doing it.
     */
    public static function acquireLock($namespace, $key, $lockTTL = 30) {
        self::ensureDir();
        $lockFile = self::$cacheDir . '/.lock_' . $namespace . '_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
        if (is_file($lockFile) && (time() - filemtime($lockFile)) < $lockTTL) {
            return false;
        }
        @file_put_contents($lockFile, getmypid(), LOCK_EX);
        return true;
    }

    public static function releaseLock($namespace, $key) {
        self::ensureDir();
        $lockFile = self::$cacheDir . '/.lock_' . $namespace . '_' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
        if (is_file($lockFile)) @unlink($lockFile);
    }
}

// Auto-initialize
RTSCache::init();
?>