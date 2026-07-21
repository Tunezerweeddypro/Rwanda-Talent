-- ============================================================
-- Database Optimization - Indexes & Performance Tuning
-- ============================================================

-- Execute these queries to optimize your database performance

-- USERS TABLE - Add missing indexes
ALTER TABLE users ADD INDEX idx_username (username);
ALTER TABLE users ADD INDEX idx_email (email);
ALTER TABLE users ADD INDEX idx_phone (phone);
ALTER TABLE users ADD INDEX idx_created_at (created_at);
ALTER TABLE users ADD INDEX idx_account_status (account_status);

-- VIDEOS TABLE - Add comprehensive indexes
ALTER TABLE videos ADD INDEX idx_user_id (user_id);
ALTER TABLE videos ADD INDEX idx_category_id (category_id);
ALTER TABLE videos ADD INDEX idx_moderation_status (moderation_status);
ALTER TABLE videos ADD INDEX idx_visibility (visibility);
ALTER TABLE videos ADD INDEX idx_created_at (created_at);
ALTER TABLE videos ADD INDEX idx_views (views);
ALTER TABLE videos ADD INDEX idx_likes_count (likes_count);
-- Composite index for common query patterns
ALTER TABLE videos ADD INDEX idx_published (moderation_status, visibility, created_at);
ALTER TABLE videos ADD INDEX idx_trending (visibility, views, created_at);

-- LIKES TABLE - Add indexes
ALTER TABLE likes ADD INDEX idx_user_id (user_id);
ALTER TABLE likes ADD INDEX idx_video_id (video_id);
ALTER TABLE likes ADD INDEX idx_composite (user_id, video_id);
ALTER TABLE likes ADD INDEX idx_created_at (created_at);

-- COMMENTS TABLE - Add indexes
ALTER TABLE comments ADD INDEX idx_video_id (video_id);
ALTER TABLE comments ADD INDEX idx_user_id (user_id);
ALTER TABLE comments ADD INDEX idx_parent_id (parent_id);
ALTER TABLE comments ADD INDEX idx_created_at (created_at);
ALTER TABLE comments ADD INDEX idx_status (status);

-- FOLLOWERS TABLE - Add indexes
ALTER TABLE followers ADD INDEX idx_follower_id (follower_id);
ALTER TABLE followers ADD INDEX idx_following_id (following_id);
ALTER TABLE followers ADD INDEX idx_composite (follower_id, following_id);
ALTER TABLE followers ADD INDEX idx_created_at (created_at);

-- MESSAGES TABLE - Add indexes
ALTER TABLE messages ADD INDEX idx_sender_id (sender_id);
ALTER TABLE messages ADD INDEX idx_receiver_id (receiver_id);
ALTER TABLE messages ADD INDEX idx_conversation (sender_id, recipient_id);
ALTER TABLE messages ADD INDEX idx_conversation_reverse (receiver_id, sender_id);
ALTER TABLE messages ADD INDEX idx_is_seen (is_seen);
ALTER TABLE messages ADD INDEX idx_created_at (created_at);
-- Composite index for conversation queries
ALTER TABLE messages ADD INDEX idx_conv_unread (sender_id, receiver_id, is_seen, created_at);

-- NOTIFICATIONS TABLE - Add indexes
ALTER TABLE notifications ADD INDEX idx_user_id (user_id);
ALTER TABLE notifications ADD INDEX idx_is_read (is_read);
ALTER TABLE notifications ADD INDEX idx_created_at (created_at);
ALTER TABLE notifications ADD INDEX idx_type (notification_type);

-- SAVED_VIDEOS TABLE - Add indexes
ALTER TABLE saved_videos ADD INDEX idx_user_id (user_id);
ALTER TABLE saved_videos ADD INDEX idx_video_id (video_id);
ALTER TABLE saved_videos ADD INDEX idx_composite (user_id, video_id);

-- OPTIMIZE all tables
OPTIMIZE TABLE users;
OPTIMIZE TABLE videos;
OPTIMIZE TABLE likes;
OPTIMIZE TABLE comments;
OPTIMIZE TABLE followers;
OPTIMIZE TABLE messages;
OPTIMIZE TABLE notifications;
OPTIMIZE TABLE saved_videos;
OPTIMIZE TABLE categories;

-- ============================================================
-- Performance Analysis Queries
-- ============================================================

-- Check index usage
SELECT OBJECT_SCHEMA, OBJECT_NAME, COUNT_STAR
FROM performance_schema.table_io_waits_summary_by_table
WHERE OBJECT_SCHEMA != 'mysql'
ORDER BY COUNT_STAR DESC;

-- Check for slow queries (enable slow query log)
-- SET GLOBAL slow_query_log = 'ON';
-- SET GLOBAL long_query_time = 2;

-- ============================================================
-- Query Optimization Tips
-- ============================================================

-- GOOD: Uses index on videos table
-- SELECT * FROM videos WHERE moderation_status = 'approved' 
-- AND visibility = 'public' ORDER BY created_at DESC LIMIT 20;

-- BETTER: Add index for this pattern
-- ALTER TABLE videos ADD INDEX idx_approved_public (moderation_status, visibility, created_at DESC);

-- Good: Uses index on comments
-- SELECT * FROM comments WHERE video_id = 123 AND status = 'visible' 
-- ORDER BY created_at DESC;

-- OPTIMIZE: Count comments efficiently
-- SELECT COUNT(*) FROM comments WHERE video_id = 123 AND status = 'visible';
-- (Better than SELECT * then count in PHP)

-- GOOD: Join with index
-- SELECT v.*, u.username FROM videos v 
-- JOIN users u ON v.user_id = u.user_id 
-- WHERE v.moderation_status = 'approved' LIMIT 20;

-- ============================================================
-- Caching Strategy Recommendations
-- ============================================================

-- Cache these frequently accessed queries:
-- 1. Trending videos (GROUP BY video_id, order by views)
-- 2. Popular users (followers count)
-- 3. Category list (rarely changes)
-- 4. User profile data (changes when user updates profile)

-- Implementation: Use PHP CacheHelper for 5-30 minute TTL depending on data freshness

-- ============================================================
-- Table Maintenance
-- ============================================================

-- Check table status
CHECK TABLE videos, users, comments, likes, followers;

-- Repair if needed
-- REPAIR TABLE users;

-- Analyze table statistics
ANALYZE TABLE users;
ANALYZE TABLE videos;
ANALYZE TABLE comments;
ANALYZE TABLE likes;
ANALYZE TABLE followers;
ANALYZE TABLE messages;
ANALYZE TABLE notifications;

-- ============================================================
-- Recommended PHP Query Optimizations
-- ============================================================

/*
1. Use SELECT specific columns instead of SELECT *
   BEFORE: SELECT * FROM videos...
   AFTER:  SELECT v.video_id, v.title, v.thumbnail, v.views, u.username FROM videos v JOIN users u...

2. Use LIMIT early with ORDER BY
   BEFORE: SELECT * FROM videos WHERE status='approved' ORDER BY views DESC
   AFTER:  SELECT * FROM videos WHERE status='approved' ORDER BY views DESC LIMIT 100

3. Batch queries when possible
   BEFORE: for($i=0; $i<count($ids); $i++) { $sql = "SELECT * FROM videos WHERE id={$ids[$i]}"; }
   AFTER:  $sql = "SELECT * FROM videos WHERE id IN (" . implode(',', $ids) . ")";

4. Use prepared statements (always)
   BEFORE: "SELECT * FROM users WHERE id = " . $_GET['id']
   AFTER:  $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?"); $stmt->execute([$_GET['id']]);

5. Cache expensive queries
   BEFORE: Every request queries trending videos
   AFTER:  Cache trending videos for 5 minutes

6. Use EXPLAIN to analyze queries
   EXPLAIN SELECT * FROM videos WHERE category_id = 5 AND moderation_status = 'approved' ORDER BY views DESC;
*/
