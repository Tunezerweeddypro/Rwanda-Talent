<?php
// ============================================================
// Rwanda Talent Show – Smart Search Engine
// ============================================================
// YouTube-style search: videos, channels, trending fallback,
// live suggestions, partial matching, never empty results.
// ============================================================

require_once __DIR__ . '/../config/config.php';

class RTSSearch {

    private $pdo;
    private $cacheDir;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->cacheDir = __DIR__ . '/../storage/search_cache';
        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0755, true);
        }
    }

    // ── Main search entry point ───────────────────────────────
    public function search($query, $options = array()) {
        $query  = trim($query);
        $tab    = isset($options['tab']) ? $options['tab'] : 'videos';
        $sort   = isset($options['sort']) ? $options['sort'] : 'relevance';
        $page   = max(1, (int)($options['page'] ?? 1));
        $limit  = max(1, min(50, (int)($options['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;
        $category = isset($options['category']) ? trim($options['category']) : '';

        $result = array(
            'query'          => $query,
            'tab'            => $tab,
            'category'       => $category,
            'videos'         => array(),
            'channels'       => array(),
            'total_videos'   => 0,
            'total_channels' => 0,
            'total'          => 0,
            'page'           => $page,
            'pages'          => 1,
            'is_fallback'    => false,
            'suggestions'    => array(),
        );

        if ($query === '' && $category === '') {
            return $this->emptyQueryFallback($result, $limit, $offset);
        }

        // Log the search
        $this->logSearch($query);

        // Get related suggestions first
        $result['suggestions'] = $this->getSuggestions($query);

        // Search based on tab
        switch ($tab) {
            case 'channels':
                $this->searchChannels($query, $result, $limit, $offset);
                break;
            case 'trending':
                $this->getTrending($result, $limit, $offset);
                break;
            default:
                $this->searchVideos($query, $result, $sort, $limit, $offset);
                // Also search channels for sidebar display
                $this->searchChannels($query, $result, 5, 0);
                break;
        }

        // NEVER show empty: fallback to trending if no results
        if (empty($result['videos']) && empty($result['channels']) && $tab !== 'channels' && $tab !== 'trending') {
            $result['is_fallback'] = true;
            $this->getTrending($result, $limit, $offset, $category);
            // Try related category search as well
            $this->searchRelatedVideos($query, $result, $limit, $offset);
        }

        $result['total'] = $result['total_videos'] + $result['total_channels'];

        return $result;
    }

    // ── Search videos by query ────────────────────────────────
    private function searchVideos($query, &$result, $sort, $limit, $offset, $category = '') {
        $words = $this->tokenizeQuery($query);
        $params = array();

        // Build WHERE conditions
        $where = array("v.moderation_status = 'approved'", "v.visibility = 'public'");

        // Add category filter if specified (case-insensitive)
        if ($category !== '' && $category !== 'all') {
            $where[] = "LOWER(c.category_name) = LOWER(?)";
            $params[] = $category;
        }

        // Build search conditions (FULLTEXT OR LIKE)
        $searchConditions = array();
        if (count($words) >= 2) {
            $matchExpr = '+' . implode(' +', $words);
            $searchConditions[] = "MATCH(v.title, v.description, v.hashtags) AGAINST(? IN BOOLEAN MODE)";
            $params[] = $matchExpr;
        } elseif ($query !== '') {
            $searchConditions[] = "MATCH(v.title, v.description, v.hashtags) AGAINST(? IN NATURAL LANGUAGE MODE)";
            $params[] = $query;
        }
        if ($query !== '') {
            $like = '%' . $query . '%';
            $searchConditions[] = "(v.title LIKE ? OR v.description LIKE ? OR v.hashtags LIKE ? OR u.username LIKE ?)";
            $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
        }
        if (!empty($searchConditions)) {
            $where[] = '(' . implode(' OR ', $searchConditions) . ')';
        }

        // Sort
        switch ($sort) {
            case 'newest':
                $orderBy = 'v.created_at DESC';
                break;
            case 'views':
                $orderBy = 'v.views DESC';
                break;
            case 'likes':
                $orderBy = 'v.likes_count DESC';
                break;
            default:
                // Relevance: combine views with FULLTEXT relevance
                $orderBy = 'v.views DESC, v.created_at DESC';
                break;
        }

        $whereSQL = 'WHERE ' . implode(' AND ', $where);

        // Count
        $countSQL = "SELECT COUNT(DISTINCT v.video_id) 
                     FROM videos v 
                     JOIN users u ON v.user_id = u.user_id 
                     LEFT JOIN categories c ON v.category_id = c.category_id 
                     $whereSQL";
        $countStmt = $this->pdo->prepare($countSQL);
        $countStmt->execute($params);
        $result['total_videos'] = (int) $countStmt->fetchColumn();

        // Fetch
        $params[] = $limit;
        $params[] = $offset;
        $sql = "SELECT v.video_id, v.title, v.thumbnail, v.video_file, v.views,
                       v.likes_count, v.duration, v.created_at, v.hashtags,
                       u.user_id, u.username, u.profile_image, u.followers_count,
                       c.category_name
                FROM videos v
                JOIN users u ON v.user_id = u.user_id
                LEFT JOIN categories c ON v.category_id = c.category_id
                $whereSQL
                ORDER BY $orderBy
                LIMIT ? OFFSET ?";

        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $result['videos'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), '1191') !== false) {
                // FULLTEXT index missing - rebuild query without MATCH...AGAINST
                $where = array("v.moderation_status = 'approved'", "v.visibility = 'public'");
                $params = array();
                
                // Add category filter if specified (case-insensitive)
                if ($category !== '' && $category !== 'all') {
                    $where[] = "LOWER(c.category_name) = LOWER(?)";
                    $params[] = $category;
                }
                
                // Use LIKE only
                if ($query !== '') {
                    $like = '%' . $query . '%';
                    $where[] = "(v.title LIKE ? OR v.description LIKE ? OR v.hashtags LIKE ? OR u.username LIKE ?)";
                    $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
                }
                
                $whereSQL = 'WHERE ' . implode(' AND ', $where);
                
                // Rebuild count query
                $countSQL = "SELECT COUNT(DISTINCT v.video_id) 
                             FROM videos v 
                             JOIN users u ON v.user_id = u.user_id 
                             LEFT JOIN categories c ON v.category_id = c.category_id 
                             $whereSQL";
                $countStmt = $this->pdo->prepare($countSQL);
                $countStmt->execute($params);
                $result['total_videos'] = (int) $countStmt->fetchColumn();
                
                // Rebuild main query
                $params[] = $limit;
                $params[] = $offset;
                $sql = "SELECT v.video_id, v.title, v.thumbnail, v.video_file, v.views,
                               v.likes_count, v.duration, v.created_at, v.hashtags,
                               u.user_id, u.username, u.profile_image, u.followers_count,
                               c.category_name
                        FROM videos v
                        JOIN users u ON v.user_id = u.user_id
                        LEFT JOIN categories c ON v.category_id = c.category_id
                        $whereSQL
                        ORDER BY $orderBy
                        LIMIT ? OFFSET ?";
                
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute($params);
                $result['videos'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                throw $e;
            }
        }

        $result['pages'] = max(1, (int) ceil($result['total_videos'] / $limit));
    }

    // ── Search channels/users ─────────────────────────────────
    private function searchChannels($query, &$result, $limit, $offset) {
        $params = array();
        $where  = array("u.account_status = 'active'");
        $like   = '%' . $query . '%';

        $where[]  = '(u.username LIKE ? OR u.full_name LIKE ? OR u.bio LIKE ?)';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;

        $whereSQL = 'WHERE ' . implode(' AND ', $where);

        // Count
        $countSQL = "SELECT COUNT(*) FROM users u $whereSQL";
        $countStmt = $this->pdo->prepare($countSQL);
        $countStmt->execute($params);
        $result['total_channels'] = (int) $countStmt->fetchColumn();

        // Fetch
        $params[] = $limit;
        $params[] = $offset;
        $sql = "SELECT u.user_id, u.username, u.full_name, u.profile_image,
                       u.bio, u.followers_count, u.total_likes,
                       (SELECT COUNT(*) FROM videos WHERE user_id = u.user_id AND moderation_status = 'approved') AS video_count
                FROM users u
                $whereSQL
                ORDER BY u.followers_count DESC
                LIMIT ? OFFSET ?";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $result['channels'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Search related videos (fallback) ──────────────────────
    private function searchRelatedVideos($query, &$result, $limit, $offset) {
        $words = $this->tokenizeQuery($query);
        if (empty($words)) return;

        // Try each word separately for partial matches
        $found = array();
        foreach ($words as $word) {
            if (strlen($word) < 2) continue;
            $like = '%' . $word . '%';
            $stmt = $this->pdo->prepare(
                "SELECT v.video_id, v.title, v.thumbnail, v.video_file, v.views,
                        v.likes_count, v.duration, v.created_at, v.hashtags,
                        u.user_id, u.username, u.profile_image, u.followers_count,
                        c.category_name
                 FROM videos v
                 JOIN users u ON v.user_id = u.user_id
                 LEFT JOIN categories c ON v.category_id = c.category_id
                 WHERE v.moderation_status = 'approved'
                   AND v.visibility = 'public'
                   AND (v.title LIKE ? OR v.hashtags LIKE ? OR c.category_name LIKE ?)
                 ORDER BY v.views DESC
                 LIMIT ?"
            );
            $stmt->execute([$like, $like, $like, $limit]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $found[$row['video_id']] = $row;
            }
        }

        // Merge with existing results (deduplicate)
        if (!empty($found)) {
            $existing = array_column($result['videos'], 'video_id');
            foreach ($found as $vid => $row) {
                if (!in_array($vid, $existing)) {
                    $result['videos'][] = $row;
                }
            }
            $result['total_videos'] = count($result['videos']);
        }
    }

    // ── Get trending videos ───────────────────────────────────
    private function getTrending(&$result, $limit, $offset, $category = '') {
        $where = array("v.moderation_status = 'approved'", "v.visibility = 'public'");
        $params = array();
        
        // Add category filter if specified
        if ($category !== '' && $category !== 'all') {
            $where[] = "c.category_name = ?";
            $params[] = $category;
        }
        
        $whereSQL = 'WHERE ' . implode(' AND ', $where);
        
        $sql = "SELECT v.video_id, v.title, v.thumbnail, v.video_file, v.views,
                       v.likes_count, v.duration, v.created_at, v.hashtags,
                       u.user_id, u.username, u.profile_image, u.followers_count,
                       c.category_name
                FROM videos v
                JOIN users u ON v.user_id = u.user_id
                LEFT JOIN categories c ON v.category_id = c.category_id
                $whereSQL
                ORDER BY v.views DESC, v.created_at DESC
                LIMIT ? OFFSET ?";
        
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $trending = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Merge trending into videos if not already present
        $existing = array_column($result['videos'], 'video_id');
        foreach ($trending as $row) {
            if (!in_array($row['video_id'], $existing)) {
                $result['videos'][] = $row;
                $existing[] = $row['video_id'];
            }
        }

        // Get total trending count
        if ($result['total_videos'] === 0) {
            $countSQL = "SELECT COUNT(*) FROM videos v LEFT JOIN categories c ON v.category_id = c.category_id $whereSQL";
            $countStmt = $this->pdo->prepare($countSQL);
            $countStmt->execute(array_slice($params, 0, count($params) - 2));
            $result['total_videos'] = (int) $countStmt->fetchColumn();
            $result['pages'] = max(1, (int) ceil($result['total_videos'] / $limit));
        }
    }

    // ── Empty query fallback ──────────────────────────────────
    private function emptyQueryFallback($result, $limit, $offset) {
        $result['is_fallback'] = true;
        $this->getTrending($result, $limit, $offset);
        return $result;
    }

    // ── Live search suggestions ───────────────────────────────
    public function getSuggestions($query, $limit = 8) {
        $query = trim($query);
        if (mb_strlen($query) < 2) return array();

        $like   = '%' . $query . '%';
        $suggestions = array();
        $seen   = array();

        // 1. Video title suggestions
        $stmt = $this->pdo->prepare(
            "SELECT DISTINCT v.title AS text, 'video' AS type, v.video_id AS id,
                    v.thumbnail, u.username
             FROM videos v
             JOIN users u ON v.user_id = u.user_id
             WHERE v.moderation_status = 'approved'
               AND v.visibility = 'public'
               AND v.title LIKE ?
             ORDER BY v.views DESC
             LIMIT ?"
        );
        $stmt->execute([$like, (int) ceil($limit * 0.5)]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $key = 'v_' . $row['video_id'];
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $suggestions[] = array(
                'text'     => $row['title'],
                'type'     => 'video',
                'id'       => $row['video_id'],
                'icon'     => 'fa fa-play-circle',
                'username' => $row['username'] ?? '',
                'url'      => '/videos/watch.php?id=' . $row['video_id'],
            );
        }

        // 2. Username/channel suggestions
        $stmt = $this->pdo->prepare(
            "SELECT u.username AS text, u.full_name, u.profile_image,
                    'channel' AS type, u.user_id AS id
             FROM users u
             WHERE u.account_status = 'active'
               AND (u.username LIKE ? OR u.full_name LIKE ?)
             ORDER BY u.followers_count DESC
             LIMIT ?"
        );
        $stmt->execute([$like, $like, (int) ceil($limit * 0.3)]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $key = 'u_' . $row['id'];
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $suggestions[] = array(
                'text'     => '@' . $row['text'],
                'subtext'  => $row['full_name'],
                'type'     => 'channel',
                'id'       => $row['id'],
                'icon'     => 'fa fa-user-circle',
                'image'    => $row['profile_image'],
                'url'      => '/user/profile.php?username=' . urlencode($row['text']),
            );
        }

        // 3. Category/tag suggestions
        $stmt = $this->pdo->prepare(
            "SELECT category_name AS text, 'category' AS type, category_id AS id
             FROM categories
             WHERE category_name LIKE ?
             GROUP BY category_id, category_name
             ORDER BY category_name ASC
             LIMIT ?"
        );
        $stmt->execute([$like, (int) ceil($limit * 0.2)]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $key = 'c_' . $row['id'];
            if (isset($seen[$key])) continue;
            $seen[$key] = true;
            $suggestions[] = array(
                'text' => $row['text'] ?? '',
                'type' => 'category',
                'id'   => $row['id'] ?? null,
                'icon' => 'fa fa-folder',
                'url'  => '/videos/explore.php?category=' . urlencode(strtolower($row['text'] ?? '')),
            );
        }

        return array_slice($suggestions, 0, $limit);
    }

    // ── Get trending/popular searches ─────────────────────────
    public function getPopularSearches($limit = 8) {
        // Try to get from search_logs first
        try {
            $stmt = $this->pdo->prepare(
                "SELECT query_text AS text, COUNT(*) AS cnt
                 FROM search_logs
                 WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                   AND query_text != ''
                 GROUP BY query_text
                 ORDER BY cnt DESC
                 LIMIT ?"
            );
            $stmt->execute([(int) $limit]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                return array_map(function($r) {
                    return array('text' => $r['text'], 'icon' => 'fa fa-fire', 'type' => 'popular');
                }, $rows);
            }
        } catch (PDOException $e) {
            // Table might not exist
        }

        // Fallback: use category names as suggestions
        $stmt = $this->pdo->prepare(
            "SELECT category_name AS text
             FROM categories
             GROUP BY category_name
             ORDER BY RAND()
             LIMIT ?"
        );
        $stmt->execute([(int) $limit]);
        return array_map(function($r) {
            return array('text' => $r['text'], 'icon' => 'fa fa-folder', 'type' => 'category');
        }, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    // ── Get trending hashtags ─────────────────────────────────
    public function getTrendingHashtags($limit = 10) {
        $stmt = $this->pdo->query(
            "SELECT hashtags FROM videos
             WHERE moderation_status = 'approved'
               AND visibility = 'public'
               AND hashtags IS NOT NULL
               AND hashtags != ''
             ORDER BY views DESC
             LIMIT 100"
        );
        $all = array();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $tags = array_map('trim', explode(',', $row['hashtags']));
            foreach ($tags as $tag) {
                $tag = ltrim($tag, '# ');
                if ($tag !== '') {
                    $all[strtolower($tag)] = ($all[strtolower($tag)] ?? 0) + 1;
                }
            }
        }
        arsort($all);
        return array_slice(array_keys($all), 0, $limit);
    }

    // ── Tokenize query into words ─────────────────────────────
    private function tokenizeQuery($query) {
        // Remove special chars, keep alphanumeric and spaces
        $clean = preg_replace('/[^\w\s]/u', ' ', $query);
        $words = preg_split('/\s+/u', trim($clean), -1, PREG_SPLIT_NO_EMPTY);
        // Remove stopwords
        $stopwords = array('the', 'a', 'an', 'is', 'it', 'in', 'on', 'at', 'to', 'for',
                           'of', 'with', 'by', 'from', 'and', 'or', 'but', 'not', 'this',
                           'that', 'are', 'was', 'were', 'be', 'been', 'has', 'have', 'had');
        return array_values(array_diff($words, $stopwords));
    }

    // ── Log search query ──────────────────────────────────────
    private function logSearch($query) {
        if (mb_strlen($query) < 2) return;
        try {
            $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
            $stmt = $this->pdo->prepare(
                "INSERT INTO search_logs (query_text, user_id) VALUES (?, ?)"
            );
            $stmt->execute([$query, $userId]);
        } catch (PDOException $e) {
            // Search logs table might not exist yet – ignore
        }
    }
}
