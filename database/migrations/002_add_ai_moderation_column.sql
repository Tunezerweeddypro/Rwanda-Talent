-- Add AI moderation result column to videos
ALTER TABLE videos
    ADD COLUMN ai_moderation_result TEXT NULL AFTER moderation_status;
