-- Add from_user_id to notifications table
-- Run this in phpMyAdmin

USE rwanda_talent_show;

ALTER TABLE notifications
ADD COLUMN from_user_id INT AFTER user_id;

-- Add index for faster queries
ALTER TABLE notifications
ADD INDEX idx_from_user_id (from_user_id);
