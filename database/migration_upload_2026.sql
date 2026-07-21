-- Rwanda Talent: Upload System Enhancements Migration
USE rwanda_talent_show;

-- Add file_hash column for duplicate file detection
ALTER TABLE videos 
ADD COLUMN IF NOT EXISTS file_hash VARCHAR(255) DEFAULT NULL;
