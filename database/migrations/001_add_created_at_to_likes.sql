-- Migration: add created_at to likes table if missing
ALTER TABLE likes
ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER video_id;
