-- ============================================================
-- Performance Indexes Migration (Migration 009)
-- Optimized indexes for YouTube-like homepage performance
-- ============================================================

USE rwanda_talent_show;

-- ============================================================
-- VIDEOS TABLE - Composite indexes for common query patterns
-- ============================================================

-- Main trending query: moderation_status + visibility + views + created_at
-- This is the PRIMARY index for homepage trending queries
ALTER TABLE videos ADD INDEX idx_trending_optimized (moderation_status, visibility, views DESC, created_at DESC);

-- Covering index for trending queries with JOINs
-- Includes columns needed by index.php to avoid table lookups
ALTER TABLE videos ADD INDEX idx_trending_covering (moderation_status, visibility, created_at DESC, views DESC, video_id, user_id, category_id, title, thumbnail, video_file, duration, likes_count);

-- Index for user's videos (profile page)
ALTER TABLE videos ADD INDEX idx_user_status_visibility (user_id, moderation_status, visibility, created_at DESC);

-- Index for category browsing
ALTER TABLE videos ADD INDEX idx_category_status_visibility (category_id, moderation_status, visibility, created_at DESC);

-- Index for search/filtering
ALTER TABLE videos ADD INDEX idx_hashtags_moderation (hashtags(100), moderation_status, visibility);

-- ============================================================
-- USERS TABLE - Optimized authentication and profile queries
-- ============================================================

-- Composite index for login (email OR phone)
ALTER TABLE users ADD INDEX idx_email_phone_verified (email, phone, verified, account_status);

-- Index for username lookups (profile page)
ALTER TABLE users ADD INDEX idx_username_status (username, account_status);

-- Index for role-based queries (admin dashboard)
ALTER TABLE users ADD INDEX idx_role_status (role, account_status);

-- ============================================================
-- RECOMMENDATIONS CACHE - Critical for logged-in homepage
-- ============================================================

-- Composite index for recommendation cache queries
ALTER TABLE recommendations_cache ADD INDEX idx_user_expires_created (user_id, expires_at DESC, created_at DESC);

-- ============================================================
-- LIKES TABLE - Optimized for like checks on homepage
-- ============================================================

-- Covering index for video like checks (prevents table scan)
ALTER TABLE likes ADD INDEX idx_video_user_covering (video_id, user_id, like_id);

-- ============================================================
-- COMMENTS TABLE - Optimized for video comments
-- ============================================================

-- Covering index for comment loading
ALTER TABLE comments ADD INDEX idx_video_status_created (video_id, status, created_at DESC, comment_id, user_id, comment_text, likes, dislikes);

-- ============================================================
-- FOLLOWERS TABLE - Optimized for follow checks
-- ============================================================

ALTER TABLE followers ADD INDEX idx_follower_following (follower_id, following_id, follow_id);

-- ============================================================
-- VIDEO VIEW LOGS - Analytics optimization
-- ============================================================

ALTER TABLE video_view_logs ADD INDEX idx_video_created (video_id, created_at DESC);
ALTER TABLE video_view_logs ADD INDEX idx_user_created (user_id, created_at DESC);

-- ============================================================
-- SAVED VIDEOS TABLE
-- ============================================================

ALTER TABLE saved_videos ADD INDEX idx_user_created (user_id, created_at DESC);

-- ============================================================
-- NOTIFICATIONS TABLE
-- ============================================================

ALTER TABLE notifications ADD INDEX idx_user_read_created (user_id, is_read, created_at DESC);

-- ============================================================
-- SESSIONS TABLE (if using database sessions)
-- ============================================================

-- Add if sessions table exists
-- ALTER TABLE sessions ADD INDEX idx_user_expires (user_id, expires_at);

-- ============================================================
-- ANALYZE TABLES to update statistics
-- ============================================================

ANALYZE TABLE videos, users, recommendations_cache, likes, comments, followers, video_view_logs, saved_videos, notifications;

-- ============================================================
-- OPTIONAL: Partition large tables for massive scale
-- ============================================================
-- For future scale (10M+ videos), consider partitioning:
-- ALTER TABLE video_view_logs PARTITION BY RANGE (YEAR(created_at)) (
--     PARTITION p2024 VALUES LESS THAN (2025),
--     PARTITION p2025 VALUES LESS THAN (2026),
--     PARTITION pmax VALUES LESS THAN MAXVALUE
-- );