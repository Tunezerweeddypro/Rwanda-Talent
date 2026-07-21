<?php 
require_once __DIR__ . '/../config/session.php'; 
require_once __DIR__ . '/../config/database.php'; 
require_once __DIR__ . '/../config/config.php'; 
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/analytics_helpers.php';

$videoId = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
if (!$videoId) redirect('/videos/explore.php');


$stmt = $pdo->prepare('
    SELECT v.video_id, v.title, v.thumbnail, v.video_file, v.views, v.likes_count, v.duration, v.created_at, v.user_id, v.visibility, v.description, v.hashtags, u.user_id AS creator_id, u.username, u.full_name, 
           u.profile_image, u.bio, u.followers_count, c.category_name 
    FROM videos v 
    JOIN users u ON v.user_id = u.user_id 
    LEFT JOIN categories c ON v.category_id = c.category_id 
    WHERE v.video_id = ? AND v.moderation_status = "approved" 
    LIMIT 1 
'); 
$stmt->execute(array($videoId)); 
$video = $stmt->fetch(); 

if (!$video) redirect('/videos/explore.php'); 

// Handle direct download requests (dashboard links use watch.php?id=...&download=1)
if (isset($_GET['download']) && $_GET['download'] == '1') {
    // Determine server path to the video file
    $videoFile = isset($video['video_file']) ? $video['video_file'] : '';
    $filePath = __DIR__ . '/../' . UPLOAD_VIDEOS . $videoFile;

    // Basic permission check: allow if public or owner or admin
    $allowed = true;
    if (isset($video['visibility']) && $video['visibility'] === 'private') {
        $allowed = (isLoggedIn() && isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] === (int)$video['creator_id']);
        if (!$allowed && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') $allowed = true;
    }

    if (!$allowed) {
        http_response_code(403);
        echo 'Permission denied.';
        exit;
    }

    if (empty($videoFile) || !is_file($filePath)) {
        http_response_code(404);
        echo 'File not found.';
        exit;
    }

    // Send download headers and stream file
    $basename = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($videoFile));
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $basename . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($filePath));
    readfile($filePath);
    exit;
}

$searchQuery = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$sourceType = getViewerSourceType(isset($_GET['source']) ? sanitize($_GET['source']) : '', $searchQuery, isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '');

$viewKey = 'viewed_' . $videoId;
if (empty($_SESSION[$viewKey])) {
    $pdo->prepare('UPDATE videos SET views = views + 1 WHERE video_id = ?')->execute(array($videoId));
    try {
        $viewerIp = getRequestIp();
        $viewerCountry = getViewerCountry($viewerIp);
        $insertStmt = $pdo->prepare('INSERT INTO video_view_logs (video_id, user_id, session_id, ip_address, country, source_type, search_query, referrer) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $insertStmt->execute(array(
            $videoId,
            isLoggedIn() ? $_SESSION['user_id'] : null,
            session_id(),
            $viewerIp,
            $viewerCountry,
            $sourceType,
            $searchQuery ?: null,
            isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : null
        ));
    } catch (PDOException $e) {
        // Ignore analytics insert if the table is not available yet.
    }
    $_SESSION[$viewKey] = true;
}

$isLiked = false;
$isDisliked = false;
$dislikesCount = 0;
if (isLoggedIn()) { 
    $likeStmt = $pdo->prepare('SELECT like_id FROM likes WHERE user_id = ? AND video_id = ? LIMIT 1'); 
    $likeStmt->execute(array($_SESSION['user_id'], $videoId)); 
    $isLiked = (bool) $likeStmt->fetch(); 

    try {
        $dislikeStmt = $pdo->prepare('SELECT dislike_id FROM video_dislikes WHERE user_id = ? AND video_id = ? LIMIT 1');
        $dislikeStmt->execute(array($_SESSION['user_id'], $videoId));
        $isDisliked = (bool) $dislikeStmt->fetch();

        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM video_dislikes WHERE video_id = ?');
        $countStmt->execute(array($videoId));
        $dislikesCount = (int) $countStmt->fetchColumn();
    } catch (PDOException $e) {
        $isDisliked = false;
        $dislikesCount = 0;
    }
} 

$isFollowing = false;
if (isLoggedIn() && $_SESSION['user_id'] !== $video['creator_id']) {
    $followStmt = $pdo->prepare('SELECT follow_id FROM followers WHERE follower_id = ? AND following_id = ? LIMIT 1');
    $followStmt->execute(array($_SESSION['user_id'], $video['creator_id']));
    $isFollowing = (bool) $followStmt->fetch();
}

$isSaved = false;
if (isLoggedIn()) {
    $saveStmt = $pdo->prepare('SELECT save_id FROM saved_videos WHERE user_id = ? AND video_id = ? LIMIT 1');
    $saveStmt->execute(array($_SESSION['user_id'], $videoId));
    $isSaved = (bool) $saveStmt->fetch();
} 

$commentsStmt = $pdo->prepare(' 
    SELECT c.comment_id, c.user_id, c.video_id, c.comment_text, c.status, c.likes, c.dislikes, c.created_at, u.username, u.profile_image 
    FROM comments c 
    JOIN users u ON c.user_id = u.user_id 
    WHERE c.video_id = ? AND c.status = "visible" 
    ORDER BY c.created_at DESC 
'); 
$commentsStmt->execute(array($videoId)); 
$allComments = $commentsStmt->fetchAll();

// Ensure safe defaults for comment counts when the database schema is missing likes/dislikes columns.
$allComments = array_map(function($comment) {
    return array_merge(array(
        'likes' => 0,
        'dislikes' => 0
    ), $comment);
}, $allComments);

$nestedComments = array();
$repliesByParent = array();
foreach ($allComments as $comment) {
    // Since parent_id column doesn't exist, treat all as top-level comments
    $nestedComments[] = $comment;
}

$showAnalytics = isset($_GET['tab']) && $_GET['tab'] === 'analytics';

function renderComment($comment, $repliesByParent, $sess_profile, $csrf, $videoId, $isReply = false) {
    $commentId = $comment['comment_id'];
    $isOwnComment = isLoggedIn() && (int)$comment['user_id'] === (int)$_SESSION['user_id'];
    ?>
    <div class="comment<?php echo $isReply ? ' reply' : ''; ?>" id="comment-<?php echo $commentId; ?>">
        <img src="../<?php echo UPLOAD_USERS . sanitize($comment['profile_image'] ?: 'default.png'); ?>" class="user-avatar">
        <div class="comment-content">
            <div class="comment-header">
                <div class="comment-header-left">
                    <div>
                        <span class="username">@<?php echo sanitize($comment['username']); ?></span>
                        <span class="time"><?php echo timeAgo($comment['created_at']); ?></span>
                    </div>
                    <span class="comment-likes-meta"><i class="fa fa-thumbs-up"></i> <?php echo formatCount((int)(isset($comment['likes']) ? $comment['likes'] : 0)); ?></span>
                </div>
                <?php if ($isOwnComment): ?>
                    <div style="position:relative;">
                        <button class="comment-action-btn" onclick="toggleCommentMenu(<?php echo $commentId; ?>)">
                            <i class="fa fa-ellipsis-h"></i>
                        </button>
                        <div id="comment-menu-<?php echo $commentId; ?>" class="menu-popup">
                            <button class="start-edit-btn menu-item-btn" data-comment-id="<?php echo $commentId; ?>" data-original-text="<?php echo htmlspecialchars($comment['comment_text'], ENT_QUOTES); ?>">
                                <i class="fa fa-edit"></i> Edit
                            </button>
                            <button class="menu-item-btn" onclick="deleteComment(<?php echo $commentId; ?>)">
                                <i class="fa fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="comment-text"><?php echo sanitize($comment['comment_text']); ?></div>
            <div class="comment-actions-row">
                <?php if (isLoggedIn() && !$isOwnComment && (int)$comment['user_id'] !== (int)$_SESSION['user_id']): ?>
                    <button class="comment-action-btn" onclick="followUserFromComment(<?php echo $comment['user_id']; ?>, this)">
                        <i class="fa fa-user-plus"></i> Follow
                    </button>
                <?php endif; ?>
                <button class="comment-action-btn" onclick="likeComment(<?php echo $commentId; ?>, this)">
                    <i class="fa fa-thumbs-up"></i>
                    <span class="comment-like-count"><?php echo formatCount((int)(isset($comment['likes']) ? $comment['likes'] : 0)); ?></span>
                </button>
                <button class="comment-action-btn" onclick="dislikeComment(<?php echo $commentId; ?>, this)">
                    <i class="fa fa-thumbs-down"></i>
                    <span class="comment-dislike-count"><?php echo formatCount((int)(isset($comment['dislikes']) ? $comment['dislikes'] : 0)); ?></span>
                </button>
                <button class="comment-action-btn" onclick="toggleReply(<?php echo $commentId; ?>)">Reply</button>
            </div>
            <div class="reply-box" id="reply-box-<?php echo $commentId; ?>">
                <form class="reply-form" onsubmit="event.preventDefault(); submitReply(<?php echo $commentId; ?>, this);">
                    <img src="../<?php echo UPLOAD_USERS . sanitize($sess_profile); ?>" class="user-avatar">
                    <div class="reply-input-area">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                        <input type="hidden" name="video_id" value="<?php echo $videoId; ?>">
                        <input type="hidden" name="parent_id" value="<?php echo $commentId; ?>">
                        <input type="text" name="comment_text" class="reply-input" placeholder="Add a reply..." required>
                        <div class="reply-actions">
                            <button type="button" class="cancel-btn" onclick="toggleReply(<?php echo $commentId; ?>)">Cancel</button>
                            <button type="submit" class="comment-btn">Reply</button>
                        </div>
                    </div>
                </form>
            </div>
            <?php // Replies disabled since parent_id column doesn't exist in database ?>
        </div>
    </div>
    <?php
} 

$relatedStmt = $pdo->prepare(' 
    SELECT v.video_id, v.title, v.thumbnail, v.views, v.likes_count, v.duration, v.created_at, u.username 
    FROM videos v 
    JOIN users u ON v.user_id = u.user_id 
    WHERE v.video_id != ? AND v.moderation_status = "approved" 
    ORDER BY v.views DESC, v.created_at DESC 
    LIMIT 12 
'); 
$relatedStmt->execute(array($videoId));
$related = $relatedStmt->fetchAll();

$videoViewAnalytics = [
    'search' => 0,
    'recommendation' => 0,
    'direct' => 0,
    'countries' => []
];

try {
    $analyticsStmt = $pdo->prepare('SELECT source_type, country, COUNT(*) AS view_count FROM video_view_logs WHERE video_id = ? GROUP BY source_type, country');
    $analyticsStmt->execute(array($videoId));
    while ($row = $analyticsStmt->fetch()) {
        $type = $row['source_type'] ?: 'direct';
        if (!isset($videoViewAnalytics[$type])) {
            $type = 'direct';
        }
        $videoViewAnalytics[$type] += (int)$row['view_count'];
        $country = $row['country'] ?: 'Unknown';
        if (!isset($videoViewAnalytics['countries'][$country])) {
            $videoViewAnalytics['countries'][$country] = 0;
        }
        $videoViewAnalytics['countries'][$country] += (int)$row['view_count'];
    }
    arsort($videoViewAnalytics['countries']);
} catch (PDOException $e) {
    // Silent fallback when analytics table is not present.
}

$csrf = generateCSRF();
$sess_profile = isset($_SESSION['profile_image']) ? $_SESSION['profile_image'] : 'default.png'; 
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo sanitize($video['title']); ?> - impano yawe</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <link href="../assets/css/modern-ui.css" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', 'Roboto', sans-serif; }
        body { 
            padding-top: var(--nav-h);
        }
        .watch-container { max-width: 1750px; margin: 0 auto; padding: 24px; }
        .watch-grid { display: grid; grid-template-columns: 1fr 402px; gap: 24px; }
        .watch-main { min-width: 0; }
        .watch-sidebar { width: 402px; }

        /* Video Player */
        .video-player-wrapper {
            background: #000;
            border-radius: var(--radius-lg);
            overflow: hidden;
            margin-bottom: 16px;
            position: relative;
            z-index: 1;
        }
        .video-player-wrapper video {
            width: 100%;
            display: block;
            aspect-ratio: 16/9;
            background: #000;
        }

        /* Support Overlay */
        .support-overlay {
            position: absolute;
            top: 16px;
            right: 16px;
            background: linear-gradient(135deg, rgba(255, 191, 0, 0.95), rgba(255, 95, 122, 0.95));
            border-radius: 12px;
            padding: 12px 16px;
            z-index: 10;
            display: none;
            align-items: center;
            gap: 10px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.5);
            animation: slideIn 0.3s ease;
            max-width: 280px;
        }
        .support-overlay.show {
            display: flex;
        }
        .support-overlay i {
            color: #fff;
            font-size: 1.2rem;
        }
        .support-overlay-content {
            color: #fff;
        }
        .support-overlay-title {
            font-weight: 700;
            font-size: 0.85rem;
            margin-bottom: 2px;
        }
        .support-overlay-text {
            font-size: 0.75rem;
            opacity: 0.95;
        }
        .support-overlay-close {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: #fff;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            transition: background 0.2s;
        }
        .support-overlay-close:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Video Info */
        .video-title { 
            font-size: 1.3rem; 
            font-weight: 600; 
            color: var(--text); 
            margin-bottom: 12px; 
            line-height: 1.4; 
        }
        .video-meta-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            padding-bottom: 16px;
            border-bottom: none;
            flex-wrap: wrap;
        }
        .video-stats { 
            color: var(--text-muted); 
            font-size: 0.9rem; 
            display: flex;
            gap: 12px;
            align-items: center;
        }
        .video-actions { 
            display: flex; 
            gap: 8px; 
            flex-wrap: wrap;
        }

        .action-btn { 
            display: flex; 
            align-items: center; 
            gap: 8px; 
            background: var(--bg3); 
            color: var(--text); 
            border: 1px solid var(--border);
            padding: 0 16px; 
            height: 38px; 
            border-radius: var(--radius-lg); 
            font-size: 0.9rem; 
            font-weight: 500; 
            cursor: pointer; 
            transition: var(--transition); 
        }
        .action-btn:hover { 
            background: var(--bg4); 
            border-color: var(--border-md);
        }
        .action-btn.liked {
            color: var(--primary);
            border-color: var(--primary);
            background: rgba(56, 161, 242, 0.08);
        }
        .action-btn.saved {
            color: var(--primary);
            border-color: var(--primary);
            background: rgba(56, 161, 242, 0.08);
        }

        .video-actions .action-btn {
            min-width: 92px;
        }


        /* Cancel and comment/reply buttons */
        .cancel-btn {
            color: #ffffff !important;
        }
        .cancel-btn:hover {
            background: rgba(255, 255, 255, 0.05) !important;
        }
        .comment-btn {
            color: #ffffff !important;
        }

        /* Channel Info */
        .channel-section { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            padding: 16px 0; 
            border-bottom: 1px solid var(--border); 
            gap: 16px;
            flex-wrap: wrap;
        }
        .channel-info { 
            display: flex; 
            gap: 14px; 
            align-items: center;
        }
        .channel-link {
            display: flex;
            gap: 14px;
            align-items: center;
            text-decoration: none;
            color: inherit;
        }
        .channel-link:hover { text-decoration: none; }
        .channel-avatar { 
            width: 42px; 
            height: 42px; 
            border-radius: 50%; 
            background: var(--bg3); 
            overflow: hidden; 
            flex-shrink: 0; 
            border: 2px solid var(--border-md);
        }
        .channel-avatar img { 
            width: 100%; 
            height: 100%; 
            object-fit: cover; 
        }
        .channel-details { 
            padding-top: 2px; 
        }
        .channel-name { 
            color: var(--text); 
            font-weight: 600; 
            font-size: 1rem; 
            margin: 0; 
        }
        .channel-stats { 
            color: var(--text-muted); 
            font-size: 0.85rem; 
            margin: 2px 0 0 0; 
        }
        .btn-subscribe { 
            background: linear-gradient(135deg, #ff9f43, #ff5e7a); 
            color: #fff; 
            border: none; 
            padding: 0 20px; 
            height: 38px; 
            border-radius: var(--radius-lg); 
            font-size: 0.9rem; 
            font-weight: 700; 
            cursor: pointer; 
            transition: var(--transition);
            white-space: nowrap;
            box-shadow: 0 8px 20px rgba(255, 95, 122, 0.2);
        }
        .btn-subscribe:hover { 
            opacity: 0.98;
        }
        .btn-subscribed { 
            background: rgba(255,255,255,0.06); 
            color: var(--text); 
            border: 1px solid rgba(255,255,255,0.12);
            padding: 0 20px;
            height: 38px;
            border-radius: var(--radius-lg);
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            white-space: nowrap;
        }
        .btn-subscribed:hover {
            background: rgba(255,255,255,0.1);
        }

        .analytics-panel {
            background: var(--bg3);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: 24px;
            margin-top: 24px;
        }
        .analytics-panel-row {
            display: grid;
            gap: 24px;
        }
        .analytics-grid,
        .analytics-breakdown-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 16px;
        }
        .analytics-card {
            background: var(--bg2);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: 18px;
            min-height: 110px;
        }
        .analytics-card-title {
            color: var(--text-muted);
            font-size: 0.82rem;
            text-transform: uppercase;
            letter-spacing: 0.08rem;
            margin-bottom: 10px;
        }
        .analytics-card-value {
            color: var(--text);
            font-size: 1.85rem;
            font-weight: 700;
        }
        .analytics-breakdown-title {
            color: var(--text);
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 14px;
        }
        .analytics-country-list {
            margin-top: 18px;
            padding: 18px;
            background: var(--bg2);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
        }
        .analytics-country-list h4 {
            margin: 0 0 12px;
            font-size: 0.95rem;
        }
        .analytics-country-list ul {
            list-style: none;
            margin: 0;
            padding: 0;
            color: var(--text);
        }
        .analytics-country-list li {
            margin-bottom: 10px;
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        /* Description */
        .description-box { 
            background: var(--bg3); 
            border-radius: var(--radius-lg); 
            padding: 16px; 
            margin-top: 16px; 
            cursor: pointer;
            transition: var(--transition);
        }
        .description-box:hover { 
            background: var(--bg4); 
        }
        .description-meta { 
            color: var(--text); 
            font-size: 0.9rem; 
            font-weight: 600; 
            margin-bottom: 8px; 
            display: flex;
            gap: 12px;
            align-items: center;
        }
        .description-text { 
            color: var(--text); 
            font-size: 0.9rem; 
            line-height: 1.6; 
            white-space: pre-line; 
            max-height: 100px;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }
        .description-box.expanded .description-text {
            max-height: 1000px;
        }
        .description-toggle {
            color: var(--primary);
            font-weight: 600;
            margin-top: 8px;
            font-size: 0.85rem;
        }

        /* =========================
           YOUTUBE STYLE COMMENTS
        ========================= */
        .comments-section { width:100%; margin-top:24px; }
        .comments-header { display:flex; align-items:center; gap:12px; margin-bottom:24px; }
        .comments-header h3 { color:var(--text); font-size:1.3rem; font-weight:600; margin:0; }
        .comments-count { color:var(--text-muted); font-size:0.95rem; }

        /* Comment form */
        .comment-form { display:flex; gap:14px; margin-bottom:32px; }
        .user-avatar { width:36px!important; height:36px!important; border-radius:50%!important; object-fit:cover!important; }
        .reply .user-avatar { width:28px!important; height:28px!important; }
        .comment-action-btn { background:transparent!important; border:none!important; box-shadow:none!important; color:#ffffff!important; }
        .comment-action-btn:hover { background:rgba(255,255,255,0.05)!important; color:#ffffff!important; }
        .input-area { flex:1; }
        .input-area textarea { width:100%; background:transparent; border:none; border-bottom:1px solid var(--border-md); color:var(--text); resize:none; min-height:48px; font-size:0.95rem; padding:10px 0; outline:none; transition:var(--transition); }
        .input-area textarea:focus { border-color:var(--text); }
        .form-actions { display:flex; justify-content:flex-end; gap:10px; margin-top:12px; }
        .cancel-btn { background:transparent; border:none; color:var(--text-muted); padding:10px 18px; border-radius:var(--radius-lg); cursor:pointer; font-size:0.9rem; transition:var(--transition); }
        .cancel-btn:hover { background:var(--bg3); color:var(--text); }
        .comment-btn { background:var(--gold); color:#fff; border:none; padding:10px 20px; border-radius:var(--radius-lg); cursor:pointer; font-weight:700; font-size:0.9rem; transition:var(--transition); }
        .comment-btn:hover { background:var(--gold-light); }

        /* ── YouTube comment item ── */
        .comment {
            display: flex;
            gap: 12px;
            padding: 12px 0;
            position: relative;
        }
        .comment.reply {
            margin-left: 44px;
            padding-top: 8px;
            padding-bottom: 4px;
        }
        .comment-content { flex: 1; min-width: 0; }
        .comment-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 4px;
            gap: 8px;
        }
        .comment-header-left {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .comment-header-left .username {
            font-weight: 600;
            font-size: 0.88rem;
            color: var(--text);
        }
        .comment-header-left .time {
            font-size: 0.78rem;
            color: var(--text-muted);
        }
        .comment-likes-meta {
            font-size: 0.78rem;
            color: var(--text-muted);
        }
        .comment-text {
            font-size: 0.92rem;
            color: var(--text);
            line-height: 1.5;
            margin-bottom: 6px;
            word-break: break-word;
            overflow-wrap: break-word;
        }
        .comment-actions-row {
            display: flex;
            align-items: center;
            gap: 4px;
            flex-wrap: wrap;
        }
        .reply-box { margin-top: 8px; }
        .reply-form {
            display: flex;
            gap: 10px;
            align-items: flex-start;
        }
        .reply-input-area { flex: 1; min-width: 0; }
        .reply-input {
            width: 100%;
            background: rgba(255,255,255,0.06);
            border: none;
            color: var(--text);
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 0.88rem;
            outline: none;
        }
        .reply-actions {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
            margin-top: 8px;
        }
        .reply-list { margin-top: 4px; }
        .menu-popup {
            position: absolute;
            right: 0;
            top: 100%;
            background: rgba(20,20,20,0.98);
            backdrop-filter: blur(16px);
            border-radius: 10px;
            padding: 6px;
            display: none;
            z-index: 50;
            min-width: 140px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.4);
        }
        .menu-popup.open { display: block; }
        .menu-item-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            padding: 8px 14px;
            border: none;
            background: transparent;
            color: var(--text);
            font-size: 0.85rem;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.15s;
        }
        .menu-item-btn:hover { background: rgba(255,255,255,0.06); }

        .yt-comment {
            display: flex;
            gap: 14px;
            padding: 14px 0;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            position: relative;
        }
        .yt-comment--reply {
            margin-left: 52px;
            padding-left: 0;
            border-bottom: none;
            padding-top: 10px;
            padding-bottom: 4px;
        }
        .yt-comment__avatar {
            width: 40px; height: 40px;
            border-radius: 50%; object-fit: cover;
            flex-shrink: 0; border: 2px solid rgba(255,255,255,0.08);
        }
        .yt-comment__avatar--sm { width: 32px; height: 32px; }
        .yt-comment__avatar--xs { width: 26px; height: 26px; flex-shrink:0; }
        .yt-comment__body { flex: 1; min-width: 0; }
        .yt-comment__header {
            display: flex; align-items: center; gap: 8px;
            margin-bottom: 6px; flex-wrap: wrap;
        }
        .yt-comment__username {
            font-size: 0.88rem; font-weight: 600;
            color: var(--text); white-space: nowrap;
        }
        .yt-comment__time {
            font-size: 0.78rem; color: var(--text-muted);
        }
        .yt-comment__text {
            font-size: 0.92rem; color: var(--text);
            line-height: 1.55; margin-bottom: 10px;
            word-break: break-word;
        }
        /* Action row */
        .yt-comment__actions {
            display: flex; align-items: center; gap: 4px;
        }
        .yt-comment__btn {
            background: transparent; border: none;
            color: var(--text-muted); cursor: pointer;
            font-size: 0.82rem; padding: 6px 10px;
            border-radius: 50px; display: flex;
            align-items: center; gap: 6px;
            transition: background 0.15s, color 0.15s;
        }
        .yt-comment__btn:hover { background: rgba(255,255,255,0.08); color: var(--text); }
        .yt-comment__btn.liked { color: var(--gold); }
        .yt-comment__reply-btn { font-weight: 600; font-size: 0.82rem; }
        .yt-comment__like-count { font-size: 0.8rem; }

        /* Comment follow button */
        .comment-follow-btn {
            background: transparent;
            border: 1px solid var(--border);
            color: var(--text);
            font-size: 0.75rem;
            padding: 4px 12px;
            border-radius: 18px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: all 0.2s;
            margin-left: 8px;
        }
        .comment-follow-btn:hover {
            background: var(--gold);
            border-color: var(--gold);
            color: #fff;
        }
        .comment-follow-btn.following {
            background: var(--gold);
            border-color: var(--gold);
            color: #fff;
        }
        .comment-follow-btn.following i {
            display: none;
        }
        .comment-follow-btn.following::before {
            content: '✓';
            font-weight: bold;
        }

        /* Show replies toggle */
        .yt-comment__show-replies {
            background: transparent; border: none;
            color: var(--gold); font-size: 0.85rem;
            font-weight: 600; cursor: pointer;
            padding: 6px 0; margin-top: 6px;
            display: flex; align-items: center; gap: 6px;
            transition: opacity 0.15s;
        }
        .yt-comment__show-replies:hover { opacity: 0.8; }
        .yt-comment__show-replies i { font-size: 0.75rem; transition: transform 0.2s; }
        .yt-comment__show-replies.open i { transform: rotate(180deg); }

        /* Reply box */
        .yt-comment__reply-box {
            display: none; margin-top: 12px;
        }
        .yt-comment__reply-box.open { display: block; }
        .yt-comment__reply-form {
            display: flex; gap: 10px; align-items: flex-start;
        }
        .yt-comment__reply-input-wrap { flex: 1; }
        .yt-comment__reply-input {
            width: 100%; background: transparent;
            border: none; border-bottom: 1px solid var(--border-md);
            color: var(--text); font-size: 0.88rem;
            padding: 8px 0; outline: none;
        }
        .yt-comment__reply-input:focus { border-color: var(--text); }
        .yt-comment__reply-actions {
            display: flex; justify-content: flex-end;
            gap: 8px; margin-top: 10px;
        }

        /* Nested replies container */
        .yt-comment__replies { margin-top: 4px; }

        /* Three-dot menu — far right */
        .yt-comment__menu-wrap {
            position: relative; flex-shrink: 0;
            align-self: flex-start; margin-top: 10px;
        }
        .yt-comment__menu-btn {
            background: transparent; border: none;
            color: var(--text-muted); cursor: pointer;
            width: 34px; height: 34px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.9rem; transition: background 0.15s;
        }
        .yt-comment__menu-btn:hover { background: rgba(255,255,255,0.08); color: var(--text); }
        .yt-comment__menu-popup {
            display: none; position: absolute;
            right: 0; top: 38px;
            background: #272727; border-radius: 12px;
            padding: 6px 0; min-width: 160px;
            z-index: 200; box-shadow: 0 4px 16px rgba(0,0,0,0.5);
        }
        .yt-comment__menu-popup.open { display: block; }
        .yt-comment__menu-item {
            display: flex; align-items: center; gap: 12px;
            width: 100%; padding: 10px 16px;
            background: transparent; border: none;
            color: #f1f1f1; font-size: 0.88rem;
            cursor: pointer; text-align: left;
        }
        .yt-comment__menu-item:hover { background: rgba(255,255,255,0.06); }

        /* Sidebar */
        .watch-sidebar { margin-top: 0; }
        .sidebar-title { 
            color: var(--text); 
            font-size: 1.1rem; 
            font-weight: 600; 
            margin: 0 0 16px 0; 
        }
        .related-item { 
            display: flex; 
            gap: 10px; 
            margin-bottom: 12px; 
            cursor: pointer; 
            text-decoration: none; 
            padding: 8px;
            border-radius: var(--radius-md);
            transition: var(--transition);
        }
        .related-item:hover {
            background: var(--bg3);
        }
        .related-thumb { 
            width: 140px; 
            height: 80px; 
            border-radius: var(--radius-md); 
            background: var(--bg3); 
            overflow: hidden; 
            flex-shrink: 0; 
        }
        .related-thumb img { 
            width: 100%; 
            height: 100%; 
            object-fit: cover; 
        }
        .related-info { 
            flex: 1; 
            min-width: 0; 
            padding-top: 2px; 
        }
        .related-title { 
            color: var(--text); 
            font-size: 0.9rem; 
            font-weight: 500; 
            line-height: 1.4; 
            margin: 0 0 4px 0; 
            display: -webkit-box; 
            -webkit-line-clamp: 2; 
            -webkit-box-orient: vertical; 
            overflow: hidden; 
        }
        .related-channel { 
            color: var(--text-muted); 
            font-size: 0.8rem; 
            margin: 0 0 2px 0; 
        }
        .related-meta { 
            color: var(--text-muted); 
            font-size: 0.8rem; 
            margin: 0; 
        }

        /* MOBILE RESPONSIVE */
        @media(max-width: 992px) {
            .watch-grid { grid-template-columns: 1fr !important; }
            .watch-sidebar { width: 100% !important; }
            .watch-container { padding: 12px !important; }
            .video-title { font-size: 1.1rem; }
        }
        @media(max-width: 600px) {
            .video-meta-bar { flex-direction: column; align-items: flex-start; }
            .video-actions { width: 100%; justify-content: flex-start; }
            .channel-section { flex-direction: column; align-items: flex-start; }
            .related-thumb { width: 120px; height: 68px; }
            .user-avatar { width: 32px !important; height: 32px !important; }
            .reply .user-avatar { width: 24px !important; height: 24px !important; }
            .comment.reply { margin-left: 28px; }
            .comments-header h3 { font-size: 1.1rem; }
            .comment-text { font-size: 0.85rem; }
        }

        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.92);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            padding: 20px;
            box-sizing: border-box;
        }
        .modal-overlay.open {
            display: flex;
        }
        .modal-dialog-centered {
            background: linear-gradient(135deg, rgba(15,15,15,0.96), rgba(28,28,28,0.98));
            border-radius: 32px;
            padding: 40px 36px;
            text-align: center;
            max-width: 460px;
            width: 100%;
            box-shadow: 0 32px 90px rgba(0,0,0,0.55), inset 0 0 0 1px rgba(255,255,255,0.06), 0 0 45px rgba(255,111,175,0.08);
            border: 1px solid rgba(255,255,255,0.07);
            backdrop-filter: blur(22px);
            animation: modalPop 0.32s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .modal-signin-hero {
            display:flex;
            align-items:center;
            gap:18px;
            justify-content:center;
            margin-bottom:24px;
            flex-wrap:wrap;
        }
        .modal-signin-icon {
            width: 84px;
            height: 84px;
            border-radius: 28px;
            background: radial-gradient(circle at top left, rgba(255,255,255,0.18), rgba(255,255,255,0.04));
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.08), 0 16px 36px rgba(255,81,142,0.14);
            display:flex;
            align-items:center;
            justify-content:center;
            flex-shrink:0;
        }
        .modal-signin-icon i {
            color: #fff;
            font-size: 2.2rem;
            text-shadow: 0 2px 12px rgba(0,0,0,0.2);
        }
        .modal-signin-copy {
            text-align:left;
            min-width: 0;
        }
        .modal-signin-label {
            margin:0 0 6px;
            color:#ffbf00;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:0.18em;
            font-size:0.74rem;
        }
        .modal-dialog-centered h2 {
            color: #fff;
            font-size: 1.9rem;
            font-weight: 800;
            margin:0;
            line-height:1.07;
        }
        .modal-dialog-centered p {
            color: #d5d5d8;
            font-size: 1.02rem;
            margin: 0 0 32px 0;
            line-height: 1.7;
        }
        .modal-signin-desc {
            max-width: 420px;
            margin: 0 auto 32px;
        }
        .modal-primary-btn {
            background: linear-gradient(135deg, #ffb600 0%, #ff4f7a 52%, #ff3b66 100%);
            color:#fff;
            border:none;
            padding:16px 58px;
            border-radius:56px;
            font-size:1.05rem;
            font-weight:800;
            cursor:pointer;
            transition: all 0.28s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 14px 42px rgba(255,75,120,0.35);
            position: relative;
            overflow: hidden;
        }
        .modal-primary-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -120%;
            width: 120%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.25), transparent);
            transition: left 0.45s ease;
        }
        .modal-primary-btn:hover {
            box-shadow: 0 18px 52px rgba(255,83,132,0.45);
        }
        .modal-primary-btn:hover::before {
            left: 100%;
        }
        .modal-primary-btn:active {
            transform: translateY(-1px) scale(0.98);
        }
        .modal-secondary-btn {
            background: var(--bg3);
            color: var(--text);
            border: 1px solid var(--border);
            padding: 10px 24px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
        }
        .modal-secondary-btn:hover {
            background: var(--bg4);
            border-color: var(--border-md);
        }
        .modal-danger-btn {
            background: #ff4444;
            color: #fff;
            border: none;
            padding: 10px 24px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }
        .modal-danger-btn:hover {
            background: #cc0000;
        }
    </style>
    <style>
/* Dashboard Sidebar Styles */
.studio-container { display: flex; min-height: 100vh; }
.studio-sidebar {
  width: 240px;
  background: #0f0f0f;
  border-right: 1px solid rgba(255,255,255,0.1);
  padding: 16px 0;
  position: fixed;
  left: 0;
  top: 56px;
  height: calc(100vh - 56px);
  overflow-y: auto;
  transition: width 0.3s ease;
  z-index: 900;
}
.studio-sidebar.collapsed {
  width: 72px;
}
.studio-sidebar.collapsed .studio-nav-item span {
  display: none;
}
.studio-sidebar.collapsed .studio-nav-item {
  justify-content: center;
  padding: 12px;
}
.studio-sidebar.collapsed .studio-nav-item i {
  width: auto;
}
.studio-main {
  margin-left: 240px;
  flex: 1;
  padding: 0;
  transition: margin-left 0.3s ease;
  width: 100%;
}
.studio-main.expanded {
  margin-left: 72px;
}
.studio-nav-item {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 12px 24px;
  color: #fff;
  text-decoration: none;
  font-size: 14px;
  font-weight: 500;
  transition: background 0.2s;
}
.studio-nav-item:hover, .studio-nav-item.active {
  background: rgba(255,255,255,0.1);
}
.studio-nav-item i { width: 24px; text-align: center; color: #fff; }
.studio-nav-item.active { color: #3ea6ff; }
.studio-nav-item.active i { color: #3ea6ff; }

.studio-nav-section {
  margin-bottom: 24px;
}

.studio-nav-section-title {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1.5px;
  color: rgba(255,255,255,0.4);
  padding: 8px 24px;
  margin-bottom: 4px;
}

.studio-nav-divider {
  height: 1px;
  background: rgba(255,255,255,0.08);
  margin: 16px 24px;
}

@media (max-width: 1200px) {
  .studio-sidebar { width: 72px; }
  .studio-main { margin-left: 72px; }
  .studio-nav-item span { display: none; }
  .studio-nav-item { justify-content: center; padding: 12px; }
  .studio-nav-item i { width: auto; }
}
@media (max-width: 768px) {
  .studio-sidebar { display: none; }
  .studio-main { margin-left: 0; }
}
</style>
</head>
<body>

<?php 
$base = SITE_URL;
include __DIR__ . '/../includes/navbar.php'; 
?>

<div class="studio-container">
  <!-- Sidebar -->
  <div class="studio-sidebar collapsed" id="studioSidebar">
    
    <!-- Main Navigation -->
    <div class="studio-nav-section">
      <div class="studio-nav-section-title">Main</div>
      <a href="<?php echo $base; ?>/index.php" class="studio-nav-item">
        <i class="fa fa-home"></i>
        <span>Home</span>
      </a>
      <a href="<?php echo $base; ?>/videos/explore.php" class="studio-nav-item">
        <i class="fa fa-compass"></i>
        <span>Explore</span>
      </a>
      <a href="<?php echo $base; ?>/trending_talents.php" class="studio-nav-item">
        <i class="fa fa-fire"></i>
        <span>Trending</span>
      </a>
    </div>

    <div class="studio-nav-divider"></div>

    <!-- Content -->
    <div class="studio-nav-section">
      <div class="studio-nav-section-title">Content</div>
      <a href="<?php echo $base; ?>/upload/upload_video.php" class="studio-nav-item">
        <i class="fa fa-cloud-upload-alt"></i>
        <span>Upload</span>
      </a>
      <a href="<?php echo $base; ?>/competitions/competitions.php" class="studio-nav-item">
        <i class="fa fa-trophy"></i>
        <span>Competitions</span>
      </a>
    </div>

    <div class="studio-nav-divider"></div>

    <!-- Account -->
    <div class="studio-nav-section">
      <div class="studio-nav-section-title">Account</div>
      <a href="<?php echo $base; ?>/user/profile.php" class="studio-nav-item">
        <i class="fa fa-user"></i>
        <span>Profile</span>
      </a>
      <a href="<?php echo $base; ?>/user/dashboard.php" class="studio-nav-item">
        <i class="fa fa-tachometer-alt"></i>
        <span>Dashboard</span>
      </a>
      <a href="<?php echo $base; ?>/user/settings.php" class="studio-nav-item">
        <i class="fa fa-cog"></i>
        <span>Settings</span>
      </a>
    </div>

    <div class="studio-nav-divider"></div>

    <!-- Social -->
    <div class="studio-nav-section">
      <div class="studio-nav-section-title">Social</div>
      <a href="<?php echo $base; ?>/user/notifications.php" class="studio-nav-item">
        <i class="fa fa-bell"></i>
        <span>Notifications</span>
      </a>
      <a href="<?php echo $base; ?>/chat/messages.php" class="studio-nav-item">
        <i class="fa fa-comment-dots"></i>
        <span>Messages</span>
      </a>
    </div>

  </div>

  <!-- Main Content -->
  <div class="studio-main expanded">

<div class="watch-container">
    <div class="watch-grid">
        
        <!-- Main Content -->
        <div class="watch-main">
            
            <!-- Video Player -->
            <div class="video-player-wrapper">
                <video controls preload="metadata">
                    <source src="../<?php echo UPLOAD_VIDEOS . sanitize($video['video_file']); ?>" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
                <!-- Support Overlay -->
                <div class="support-overlay" id="supportOverlay">
                    <i class="fa fa-heart"></i>
                    <div class="support-overlay-content">
                        <div class="support-overlay-title">Support this talent!</div>
                        <div class="support-overlay-text">Send a tip to show your appreciation</div>
                    </div>
                    <a href="../payments/index.php?video_id=<?php echo $videoId; ?>" style="background: #fff; color: var(--gold); padding: 6px 12px; border-radius: 20px; text-decoration: none; font-weight: 700; font-size: 0.75rem;">Top Up</a>
                    <button class="support-overlay-close" onclick="hideSupportOverlay()">
                        <i class="fa fa-times"></i>
                    </button>
                </div>
            </div>
            
            <!-- Video Title -->
            <h1 class="video-title"><?php echo sanitize($video['title']); ?></h1>
            
            <!-- Video Meta & Actions -->
            <div class="video-meta-bar">
                <div class="video-stats">
                    <span><i class="fa fa-eye"></i> <?php echo formatCount((int)$video['views']); ?> views</span>
                    <span><i class="fa fa-clock"></i> <?php echo timeAgo($video['created_at']); ?></span>
                    <?php if ($video['category_name']): ?>
                        <span><i class="fa fa-tag"></i> <?php echo sanitize($video['category_name']); ?></span>
                    <?php endif; ?>
                </div>
                <div class="video-actions">
                    <div class="btn-group-flat" style="background: transparent; border-radius: var(--radius-lg); padding: 0; display: flex; gap: 0;">
                        <button class="action-btn <?php echo $isLiked ? 'liked' : ''; ?>" id="likeBtn" onclick="console.log('Like button clicked directly!'); likeVideo(<?php echo $videoId; ?>, this);">
                            <i class="fa fa-thumbs-up"></i>
                            <span id="likeCount" class="like-count"><?php echo formatCount((int)$video['likes_count']); ?></span>
                        </button>
                        <button class="action-btn <?php echo $isDisliked ? 'disliked' : ''; ?>" id="dislikeBtn" onclick="dislikeVideo(<?php echo $videoId; ?>, this)">
                            <i class="fa fa-thumbs-down"></i>
                            <span id="dislikeCount" class="dislike-count"><?php echo formatCount((int)$dislikesCount); ?></span>
                        </button>
                    </div>
                    <button class="action-btn" onclick="shareVideo()">
                        <i class="fa fa-share"></i> Share
                    </button>
                    <button class="action-btn" onclick="copyVideoLink()">
                        <i class="fa fa-link"></i> Copy
                    </button>
                    <?php if (isLoggedIn()): ?>
                        <button class="action-btn <?php echo $isSaved ? 'saved' : ''; ?>" id="saveBtn" onclick="saveVideo(<?php echo $videoId; ?>, this)">
                            <i class="fa fa-bookmark<?php echo $isSaved ? '' : '-o'; ?>"></i> <?php echo $isSaved ? 'Saved' : 'Save'; ?>
                        </button>
                    <?php endif; ?>
                    <div class="popup-wrapper">
                        <button class="action-btn" onclick="toggleMoreMenu()">
                            <i class="fa fa-ellipsis-h"></i>
                        </button>
                        <div id="moreMenu" class="popup-menu">
                            <?php if (isLoggedIn() && $_SESSION['user_id'] !== $video['creator_id']): ?>
                                <a href="#" onclick="openChatPopup(<?php echo $video['creator_id']; ?>); return false;" class="menu-popup-link">
                                    <i class="fa fa-envelope"></i> Message video owner
                                </a>
                            <?php endif; ?>
                            <a href="#" onclick="reportVideo(<?php echo $videoId; ?>, <?php echo $video['creator_id']; ?>); return false;" class="menu-popup-link">
                                <i class="fa fa-flag"></i> Report
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Channel Info -->
            <div class="channel-section">
                <a href="../user/profile.php?username=<?php echo sanitize($video['username']); ?>" class="channel-info channel-link">
                    <div class="channel-avatar">
                        <img src="../<?php echo UPLOAD_USERS . sanitize($video['profile_image'] ? $video['profile_image'] : 'default.png'); ?>" alt="">
                    </div>
                    <div class="channel-details">
                        <p class="channel-name"><?php echo sanitize($video['full_name']); ?></p>
                        <p class="channel-stats" id="followerCount"><?php echo formatCount((int)$video['followers_count']); ?> followers</p>
                    </div>
                </a>
                <?php if (isLoggedIn() && (int)$_SESSION['user_id'] !== (int)$video['creator_id']): ?>
                    <!-- Other user's video: show Follow button -->
                    <button class="<?php echo $isFollowing ? 'btn-subscribed' : 'btn-subscribe'; ?>"
                            id="followBtn"
                            onclick="followUser(<?php echo $video['creator_id']; ?>, this)">
                        <?php echo $isFollowing ? 'Following' : 'Follow'; ?>
                    </button>
                    <input type="hidden" id="chatToId" value="<?php echo $video['creator_id']; ?>">
                <?php elseif (isLoggedIn()): ?>
                    <!-- Own video: show Edit link, no Follow button -->
                    <a href="../upload/edit_video.php?id=<?php echo $video['video_id']; ?>" class="btn-subscribed">
                        <i class="fa fa-edit me-1"></i> Edit Video
                    </a>
                <?php else: ?>
                    <!-- Guest: Follow redirects to login -->
                    <button class="btn-subscribe" onclick="window.location.href='../auth/login.php'">
                        <i class="fa fa-user-plus me-1"></i> Follow
                    </button>
                <?php endif; ?>
            </div>
            
            <!-- Description -->
            <div class="description-box" id="descriptionBox" onclick="toggleDescription()">
                <div class="description-meta">
                    <?php if ($video['hashtags']): ?>
                        <span class="hashtag-pill" style="color: var(--primary); font-size: 0.85rem; font-weight: 500;"><?php echo sanitize($video['hashtags']); ?></span>
                    <?php endif; ?>
                    <button type="button" onclick="translateDescriptionPrompt(); event.stopPropagation();" style="margin-left:12px;" class="action-btn">Translate description</button>
                </div>
                <?php if ($video['description']): ?>
                    <div class="description-text" id="descriptionText"><?php echo sanitize($video['description']); ?></div>
                    <div class="description-toggle" id="descriptionToggle">Show more</div>
                <?php else: ?>
                    <div class="description-text" style="color: var(--text-muted);">No description available.</div>
                <?php endif; ?>
            </div>

            <?php if ($showAnalytics): ?>
                <div id="analytics-section" class="analytics-panel">
                    <div class="analytics-panel-row">
                        <div class="analytics-summary">
                            <div class="analytics-panel-title">Analytics</div>
                            <div class="analytics-panel-text">A quick view of your video performance and engagement.</div>
                        </div>
                        <div class="analytics-grid">
                            <div class="analytics-card">
                                <div class="analytics-card-title">Views</div>
                                <div class="analytics-card-value"><?php echo formatCount((int)$video['views']); ?></div>
                            </div>
                            <div class="analytics-card">
                                <div class="analytics-card-title">Likes</div>
                                <div class="analytics-card-value"><?php echo formatCount((int)$video['likes_count']); ?></div>
                            </div>
                            <div class="analytics-card">
                                <div class="analytics-card-title">Comments</div>
                                <div class="analytics-card-value"><?php echo count($allComments); ?></div>
                            </div>
                            <div class="analytics-card">
                                <div class="analytics-card-title">Published</div>
                                <div class="analytics-card-value"><?php echo date('M d, Y', strtotime($video['created_at'])); ?></div>
                            </div>
                        </div>
                        <div class="analytics-breakdown mt-4">
                            <div class="analytics-breakdown-title">Discovery & Location</div>
                            <div class="analytics-breakdown-grid">
                                <div class="analytics-card">
                                    <div class="analytics-card-title">Search Views</div>
                                    <div class="analytics-card-value"><?php echo formatCount($videoViewAnalytics['search']); ?></div>
                                </div>
                                <div class="analytics-card">
                                    <div class="analytics-card-title">Recommended Views</div>
                                    <div class="analytics-card-value"><?php echo formatCount($videoViewAnalytics['recommendation']); ?></div>
                                </div>
                                <div class="analytics-card">
                                    <div class="analytics-card-title">Direct Views</div>
                                    <div class="analytics-card-value"><?php echo formatCount($videoViewAnalytics['direct']); ?></div>
                                </div>
                            </div>
                            <div class="analytics-country-list">
                                <h4>Top Viewer Locations</h4>
                                <ul>
                                    <?php if (empty($videoViewAnalytics['countries'])): ?>
                                        <li>No location data yet.</li>
                                    <?php else: ?>
                                        <?php foreach ($videoViewAnalytics['countries'] as $country => $count): ?>
                                            <li><?php echo sanitize($country); ?> &ndash; <?php echo formatCount($count); ?> views</li>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- COMMENTS SECTION -->
            <div class="comments-section">
                <div class="comments-header">
                    <h3>Comments</h3>
                    <span class="comments-count" id="totalCommentsCount"><?php echo count($allComments); ?></span>
                </div>

                <!-- COMMENT FORM -->
                <?php if (isLoggedIn()): ?>
                    <div class="comment-form">
                        <img src="../<?php echo UPLOAD_USERS . sanitize($sess_profile); ?>" class="user-avatar">
                        <div class="input-area">
                            <form onsubmit="event.preventDefault(); submitComment(this);">
                                <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                                <input type="hidden" name="video_id" value="<?php echo $videoId; ?>">
                                <textarea name="comment_text" placeholder="Add a comment..." required></textarea>
                                <div class="form-actions">
                                    <button type="button" class="cancel-btn" onclick="this.form.reset();">Cancel</button>
                                    <button type="submit" class="comment-btn">Comment</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="background: var(--bg3); padding: 16px; border-radius: var(--radius-lg); margin-bottom: 24px;">
                        <p style="color: var(--text-muted); margin: 0 0 12px 0;">Sign in to add a comment.</p>
                        <button class="follow-btn" onclick="showLoginPrompt()">Sign In</button>
                    </div>
                <?php endif; ?>

                <!-- COMMENTS LIST -->
                <div id="commentsList">
                    <?php foreach ($nestedComments as $comment): ?>
                        <?php renderComment($comment, $repliesByParent, $sess_profile, $csrf, $videoId); ?>
                    <?php endforeach; ?>
                    <?php if (empty($nestedComments)): ?>
                        <div style="text-align: center; padding: 40px 0; color: var(--text-muted);">
                            <i class="fa fa-comment-slash" style="font-size: 3rem; margin-bottom: 12px;"></i>
                            <p>No comments yet. Be the first!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Sidebar -->
        <div class="watch-sidebar">
            <h3 class="sidebar-title">Related Videos</h3>
            <?php foreach ($related as $rel): ?>
                <a href="watch.php?id=<?php echo $rel['video_id']; ?>&source=recommendation" class="related-item">
                    <div class="related-thumb">
                        <img src="../<?php echo UPLOAD_THUMBNAILS . sanitize($rel['thumbnail']); ?>" alt="">
                    </div>
                    <div class="related-info">
                        <p class="related-title"><?php echo sanitize($rel['title']); ?></p>
                        <p class="related-channel"><?php echo sanitize($rel['username']); ?></p>
                        <p class="related-meta"><?php echo formatCount((int)$rel['views']); ?> views • <?php echo timeAgo($rel['created_at']); ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        
    </div>
  </div>
</div>

<!-- LOGIN MODAL -->
<div id="loginModal" class="modal-overlay">
    <?php include __DIR__ . '/../includes/components/signin_pill.php'; ?>
</div>

<!-- DELETE CONFIRMATION MODAL -->
<div id="deleteConfirmModal" class="modal-overlay" style="display: none;">
  <div class="modal-dialog-centered" style="max-width: 400px;">
    <div style="width: 60px; height:60px; background: linear-gradient(135deg, #ff4444, #cc0000); border-radius:50%; display:flex; align-items:center; justify-content:center; margin:0 auto 20px; box-shadow:0 12px 32px rgba(255,68,68,0.35);">
      <i class="fa fa-trash" style="color:white; font-size:1.8rem;"></i>
    </div>
    <h2>Delete Comment?</h2>
    <p>Are you sure you want to delete this comment? This action cannot be undone.</p>
    <div style="display: flex; gap: 12px; justify-content: center;">
      <button id="cancelDeleteBtn" class="modal-secondary-btn">Cancel</button>
      <button id="confirmDeleteBtn" class="modal-danger-btn">Delete</button>
    </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
    console.log('Watch page loaded');
    window.isLoggedIn = <?php echo isLoggedIn() ? 'true' : 'false'; ?>;
    window.currentVideoId = <?php echo $videoId; ?>;
    console.log('isLoggedIn set to:', window.isLoggedIn);
    console.log('currentVideoId set to:', window.currentVideoId);
    <?php if (isLoggedIn()): ?>
        window.currentUsername = <?php echo json_encode($_SESSION['username']); ?>;
        window.currentAvatar = <?php echo json_encode(UPLOAD_USERS . (isset($_SESSION['profile_image']) ? $_SESSION['profile_image'] : 'default.png')); ?>;
        window.currentCsrf = <?php echo json_encode($csrf); ?>;
        console.log('currentUsername:', window.currentUsername);
    <?php endif; ?>

    let descriptionExpanded = false;
    function toggleDescription() {
        const box = document.getElementById('descriptionBox');
        const toggle = document.getElementById('descriptionToggle');
        if (descriptionExpanded) {
            box.classList.remove('expanded');
            toggle.textContent = 'Show more';
        } else {
            box.classList.add('expanded');
            toggle.textContent = 'Show less';
        }
        descriptionExpanded = !descriptionExpanded;
    }

    async function translateDescriptionPrompt() {
        const lang = prompt('Enter target language code (rw, fr, sw, en):', 'rw');
        if (!lang) return;
        try {
            const form = new FormData();
        form.append('video_id', window.currentVideoId);
        form.append('lang', lang);
        form.append('csrf_token', window.currentCsrf);
        const res = await fetch('../ajax/translate.php', { method: 'POST', body: form });
        const j = await res.json();
        if (j.success) {
                const box = document.getElementById('descriptionBox');
                const textEl = document.getElementById('descriptionText');
                const tEl = document.getElementById('translatedText');
                if (!tEl) {
                    const d = document.createElement('div');
                    d.id = 'translatedText';
                    d.style.marginTop = '10px';
                    d.style.padding = '12px';
                    d.style.background = 'rgba(0,0,0,0.04)';
                    d.style.borderRadius = '6px';
                    d.innerHTML = '<strong>Translated:</strong><div style="margin-top:6px;">' + j.translated + '</div>';
                    box.appendChild(d);
                } else {
                    tEl.innerHTML = '<strong>Translated:</strong><div style="margin-top:6px;">' + j.translated + '</div>';
                }
            } else {
                alert(j.error || 'Translation failed.');
            }
        } catch (err) {
            alert('Translation request failed.');
        }
    }

    function showSupportOverlay() {
        const overlay = document.getElementById('supportOverlay');
        if (overlay) {
            overlay.classList.add('show');
            // Auto-hide after 8 seconds
            setTimeout(() => {
                hideSupportOverlay();
            }, 8000);
        }
    }

    function hideSupportOverlay() {
        const overlay = document.getElementById('supportOverlay');
        if (overlay) {
            overlay.classList.remove('show');
        }
    }

    function followUserFromComment(userId, btn) {
        if (typeof window.isLoggedIn === 'undefined' || !window.isLoggedIn) {
            showLoginPrompt();
            return;
        }
        
        if (btn.disabled) return;
        
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';
        
        const path = '../ajax/follow.php';
        fetch(path, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'user_id=' + encodeURIComponent(userId) + '&csrf_token=' + encodeURIComponent(window.currentCsrf)
        })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'followed') {
                btn.innerHTML = 'Following';
                btn.classList.add('following');
            } else if (data.status === 'unfollowed') {
                btn.innerHTML = '<i class="fa fa-user-plus"></i> Follow';
                btn.classList.remove('following');
            }
        })
        .catch(() => {
            btn.innerHTML = originalText;
        })
        .finally(() => {
            btn.disabled = false;
        });
    }

    // New YouTube-style comment helpers
    function toggleReply(commentId) {
        var box = document.getElementById('reply-box-' + commentId);
        if (!box) return;
        box.classList.toggle('open');
        var input = box.querySelector('input[name="comment_text"]');
        if (box.classList.contains('open') && input) {
            setTimeout(function(){ input.focus(); }, 80);
        }
    }

    function toggleReplies(commentId, btn) {
        var container = document.getElementById('replies-' + commentId);
        if (!container) return;
        var isOpen = container.style.display !== 'none';
        container.style.display = isOpen ? 'none' : 'block';
        btn.classList.toggle('open', !isOpen);
    }

    function toggleCommentMenu(commentId) {
        document.querySelectorAll('.yt-comment__menu-popup').forEach(function(m) {
            if (m.id !== 'comment-menu-' + commentId) m.classList.remove('open');
        });
        var menu = document.getElementById('comment-menu-' + commentId);
        if (menu) menu.classList.toggle('open');
    }

    // Close menus on outside click
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.yt-comment__menu-wrap')) {
            document.querySelectorAll('.yt-comment__menu-popup').forEach(function(m){ m.classList.remove('open'); });
        }
    });
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/app.js?v=<?php echo time(); ?>"></script>
<script src="../assets/js/ui.js?v=<?php echo time(); ?>"></script>
<script>
// Override navbar menu toggle for sidebar collapse
document.addEventListener('DOMContentLoaded', function() {
  const menuToggle = document.getElementById('menuToggle');
  const sidebar = document.getElementById('studioSidebar');
  const main = document.querySelector('.studio-main');

  if (menuToggle && sidebar) {
    // Remove existing click handler
    const newMenuToggle = menuToggle.cloneNode(true);
    menuToggle.parentNode.replaceChild(newMenuToggle, menuToggle);

    newMenuToggle.addEventListener('click', function() {
      sidebar.classList.toggle('collapsed');
      main.classList.toggle('expanded');
    });
  }
});
</script>
</div><!-- /watch-container -->
</div><!-- /studio-main -->
</div><!-- /studio-container -->
</body>
</html>
