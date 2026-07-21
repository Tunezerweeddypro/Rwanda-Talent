-- Migration: add created_at to followers table if missing
ALTER TABLE followers
ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER following_id;
