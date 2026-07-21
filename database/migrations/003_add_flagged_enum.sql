-- Add 'flagged' value to moderation_status enum
ALTER TABLE videos
    MODIFY COLUMN moderation_status ENUM('pending','approved','rejected','flagged') DEFAULT 'pending';
