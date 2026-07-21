-- Add comment likes functionality
-- Run this in phpMyAdmin

USE rwanda_talent_show;

CREATE TABLE IF NOT EXISTS comment_likes (
    like_id    INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    comment_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)    REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (comment_id) REFERENCES comments(comment_id) ON DELETE CASCADE,
    UNIQUE KEY unique_like (user_id, comment_id)
) ENGINE=InnoDB;
