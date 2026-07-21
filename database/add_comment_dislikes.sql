-- Add likes and dislikes columns to comments table
ALTER TABLE comments ADD COLUMN likes INT DEFAULT 0;
ALTER TABLE comments ADD COLUMN dislikes INT DEFAULT 0;

-- Create comment_dislikes table
CREATE TABLE IF NOT EXISTS comment_dislikes (
    dislike_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    comment_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)    REFERENCES users(user_id)    ON DELETE CASCADE,
    FOREIGN KEY (comment_id) REFERENCES comments(comment_id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_comment_dislike (user_id, comment_id)
) ENGINE=InnoDB;
