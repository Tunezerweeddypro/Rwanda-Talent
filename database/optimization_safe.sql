-- ============================================================
-- Safe Database Optimization - Checks before adding indexes
-- ============================================================

-- Videos table - Add indexes only if they don't exist
ALTER TABLE videos ADD INDEX IF NOT EXISTS idx_user_id (user_id);
ALTER TABLE videos ADD INDEX IF NOT EXISTS idx_category_id (category_id);
ALTER TABLE videos ADD INDEX IF NOT EXISTS idx_moderation_status (moderation_status);
ALTER TABLE videos ADD INDEX IF NOT EXISTS idx_visibility (visibility);
ALTER TABLE videos ADD INDEX IF NOT EXISTS idx_created_at (created_at);
ALTER TABLE videos ADD INDEX IF NOT EXISTS idx_views (views);
ALTER TABLE videos ADD INDEX IF NOT EXISTS idx_likes_count (likes_count);
ALTER TABLE videos ADD INDEX IF NOT EXISTS idx_published (moderation_status, visibility, created_at);
ALTER TABLE videos ADD INDEX IF NOT EXISTS idx_trending (visibility, views, created_at);

-- Messages table - Add indexes only if they don't exist
ALTER TABLE messages ADD INDEX IF NOT EXISTS idx_sender_id (sender_id);
ALTER TABLE messages ADD INDEX IF NOT EXISTS idx_receiver_id (receiver_id);
ALTER TABLE messages ADD INDEX IF NOT EXISTS idx_conversation (sender_id, recipient_id);
ALTER TABLE messages ADD INDEX IF NOT EXISTS idx_conversation_reverse (receiver_id, sender_id);
ALTER TABLE messages ADD INDEX IF NOT EXISTS idx_is_seen (is_seen);
ALTER TABLE messages ADD INDEX IF NOT EXISTS idx_created_at (created_at);
ALTER TABLE messages ADD INDEX IF NOT EXISTS idx_conv_unread (sender_id, receiver_id, is_seen, created_at);

-- Comments table
ALTER TABLE comments ADD INDEX IF NOT EXISTS idx_video_id (video_id);
ALTER TABLE comments ADD INDEX IF NOT EXISTS idx_user_id (user_id);
ALTER TABLE comments ADD INDEX IF NOT EXISTS idx_created_at (created_at);

-- Likes table
ALTER TABLE likes ADD INDEX IF NOT EXISTS idx_user_id (user_id);
ALTER TABLE likes ADD INDEX IF NOT EXISTS idx_video_id (video_id);
ALTER TABLE likes ADD INDEX IF NOT EXISTS idx_composite (user_id, video_id);
ALTER TABLE likes ADD INDEX IF NOT EXISTS idx_created_at (created_at);

-- Users table
ALTER TABLE users ADD INDEX IF NOT EXISTS idx_username (username);
ALTER TABLE users ADD INDEX IF NOT EXISTS idx_email (email);
ALTER TABLE users ADD INDEX IF NOT EXISTS idx_created_at (created_at);

-- Followers table
ALTER TABLE followers ADD INDEX IF NOT EXISTS idx_follower_id (follower_id);
ALTER TABLE followers ADD INDEX IF NOT EXISTS idx_following_id (following_id);
ALTER TABLE followers ADD INDEX IF NOT EXISTS idx_composite (follower_id, following_id);

-- Notifications table
ALTER TABLE notifications ADD INDEX IF NOT EXISTS idx_user_id (user_id);
ALTER TABLE notifications ADD INDEX IF NOT EXISTS idx_status (status);
ALTER TABLE notifications ADD INDEX IF NOT EXISTS idx_created_at (created_at);
