-- =========================================
-- Migration 010: Search Optimization Indexes
-- =========================================
-- FULLTEXT index for fast video search
-- Composite indexes for common search patterns

-- FULLTEXT index on videos (title, description, hashtags)
-- Note: IGNORE if FULLTEXT already exists
ALTER TABLE videos ADD FULLTEXT INDEX ft_videos_search (title, description, hashtags);

-- Composite covering index for search results display
-- Covers: listing page queries with user join
ALTER TABLE videos ADD INDEX idx_search_covering
  (moderation_status, visibility, views, created_at, user_id, title, thumbnail, video_file, duration, likes_count);

-- Users search index (username, full_name) for channel/creator search
ALTER TABLE users ADD INDEX idx_users_search (username, full_name, profile_image, followers_count);

-- Categories index for category search
ALTER TABLE categories ADD INDEX idx_categories_search (category_name);

-- Saved searches table for popular/trending searches
CREATE TABLE IF NOT EXISTS search_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    query_text VARCHAR(255) NOT NULL,
    user_id INT NULL,
    result_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_query (query_text),
    INDEX idx_created_at (created_at),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
