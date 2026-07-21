-- Migration: Add deleted_by_sender and deleted_by_receiver columns to messages table
-- Date: 2025-06-18
-- Description: Allow messages to be deleted for sender or receiver independently

-- Add deleted_by_sender column
ALTER TABLE messages ADD COLUMN deleted_by_sender TINYINT(1) DEFAULT 0 AFTER is_seen;

-- Add deleted_by_receiver column
ALTER TABLE messages ADD COLUMN deleted_by_receiver TINYINT(1) DEFAULT 0 AFTER deleted_by_sender;

-- Add index for performance
CREATE INDEX idx_deleted_by_sender ON messages(deleted_by_sender);
CREATE INDEX idx_deleted_by_receiver ON messages(deleted_by_receiver);
