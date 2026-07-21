-- 008_create_video_view_logs_table.sql
-- Create a lightweight view log table for viewer location and discovery source analytics.

CREATE TABLE IF NOT EXISTS video_view_logs (
  view_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  video_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,
  session_id VARCHAR(128) NULL,
  ip_address VARCHAR(45) NULL,
  country VARCHAR(100) NULL,
  source_type ENUM('direct','search','recommendation') NOT NULL DEFAULT 'direct',
  search_query VARCHAR(255) NULL,
  referrer VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (view_id),
  INDEX idx_video_id (video_id),
  INDEX idx_user_id (user_id),
  INDEX idx_source_type (source_type),
  INDEX idx_country (country),
  CONSTRAINT fk_video_view_logs_video FOREIGN KEY (video_id) REFERENCES videos(video_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
