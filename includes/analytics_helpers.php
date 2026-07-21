<?php

function getRequestIp() {
    $keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    foreach ($keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = trim(explode(',', $_SERVER[$key])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    return '';
}

function getViewerCountry($ip) {
    if (empty($ip)) {
        return 'Unknown';
    }

    if (in_array($ip, ['127.0.0.1', '::1'], true) || preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[0-1])\.)/', $ip)) {
        return 'Local';
    }

    $cacheDir = __DIR__ . '/../storage/cache';
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0755, true);
    }

    $cacheFile = $cacheDir . '/geoip_' . md5($ip) . '.json';
    if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < 86400) {
        $cached = json_decode(file_get_contents($cacheFile), true);
        if (!empty($cached['country'])) {
            return $cached['country'];
        }
    }

    $country = '';
    if (!empty($_SERVER['HTTP_CF_IPCOUNTRY'])) {
        $country = $_SERVER['HTTP_CF_IPCOUNTRY'];
    }

    if (empty($country)) {
        $endpoint = 'http://ip-api.com/json/' . urlencode($ip) . '?fields=status,country';
        $response = @file_get_contents($endpoint);
        if ($response) {
            $data = json_decode($response, true);
            if (!empty($data['status']) && $data['status'] === 'success' && !empty($data['country'])) {
                $country = $data['country'];
            }
        }
    }

    if (empty($country)) {
        $country = 'Unknown';
    }

    @file_put_contents($cacheFile, json_encode(['country' => $country, 'updated_at' => time()]));
    return $country;
}

function getViewerSourceType($source = '', $searchQuery = '', $referer = '') {
    $source = strtolower(trim($source));
    if (!in_array($source, ['direct', 'search', 'recommendation'], true)) {
        $source = 'direct';
    }

    if (!empty($searchQuery)) {
        return 'search';
    }

    if (!empty($referer)) {
        $refPath = parse_url($referer, PHP_URL_PATH);
        $refQuery = parse_url($referer, PHP_URL_QUERY);
        if ($refPath !== false) {
            if (strpos($refPath, 'explore.php') !== false) {
                if (!empty($refQuery) && stripos($refQuery, 'q=') !== false) {
                    return 'search';
                }
            }
            if (strpos($refPath, 'watch.php') !== false || strpos($referer, 'recommendation') !== false) {
                return 'recommendation';
            }
        }
    }

    return $source;
}
