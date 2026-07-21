<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/middleware.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/dashboard.php');
}

$csrf_token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
if (!verifyCSRF($csrf_token)) {
    setFlash('error', 'Invalid request.');
    redirect('/admin/dashboard.php');
}

$videoId = isset($_POST['video_id']) ? (int) $_POST['video_id'] : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';
if ($videoId < 1 || !in_array($action, array('approve', 'reject'), true)) {
    setFlash('error', 'Invalid moderation request.');
    redirect('/admin/dashboard.php');
}

$status = $action === 'approve' ? 'approved' : 'rejected';
$stmt = $pdo->prepare('UPDATE videos SET moderation_status = ? WHERE video_id = ?');
$stmt->execute(array($status, $videoId));

setFlash('success', 'Video has been ' . ($status === 'approved' ? 'approved' : 'rejected') . '.');
redirect('/admin/dashboard.php');
