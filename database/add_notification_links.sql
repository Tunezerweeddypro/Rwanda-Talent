-- Add video_id and comment_id to notifications table
-- Run this in phpMyAdmin

USE rwanda_talent_show;

ALTER TABLE notifications
ADD COLUMN video_id INT AFTER from_user_id,
ADD COLUMN comment_id INT AFTER video_id;

-- Add indexes
ALTER TABLE notifications
ADD INDEX idx_video_id (video_id),
ADD INDEX idx_comment_id (comment_id);
