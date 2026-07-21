<?php
// ============================================================
// Rwanda Talent Show – Search Redirect
// Routes /search.php to /videos/explore.php
// ============================================================
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$query = isset($_GET['q']) ? $_GET['q'] : '';
$params = $_GET;
unset($params['q']);
unset($params['tab']);
unset($params['sort']);
unset($params['page']);

$url = '/videos/explore.php';
if ($query !== '') {
    $url .= '?q=' . urlencode($query);
    if (!empty($params)) {
        $url .= '&' . http_build_query($params);
    }
}

redirect($url);
