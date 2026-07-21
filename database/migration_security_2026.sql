-- ============================================================
-- Rwanda Talent Show – Security Enhancements Migration
-- ============================================================

USE rwanda_talent_show;

-- =========================================
-- LOGIN ATTEMPTS TABLE (Brute Force Protection)
-- =========================================
CREATE TABLE IF NOT EXISTS login_attempts (
    attempt_id   INT AUTO_INCREMENT PRIMARY KEY,
    ip_address   VARCHAR(100) NOT NULL,
    identifier   VARCHAR(150) NOT NULL,
    attempts     INT DEFAULT 1,
    last_attempt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip (ip_address),
    INDEX idx_identifier (identifier)
) ENGINE=InnoDB;

-- =========================================
-- 2FA (Two-Factor Authentication) TABLE
-- =========================================
CREATE TABLE IF NOT EXISTS user_2fa (
    user_2fa_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL UNIQUE,
    secret      VARCHAR(255),
    is_enabled  TINYINT(1) DEFAULT 0,
    backup_codes TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- REMEMBER ME TOKENS TABLE
-- =========================================
CREATE TABLE IF NOT EXISTS remember_tokens (
    token_id    INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    selector    VARCHAR(255) NOT NULL UNIQUE,
    token_hash  VARCHAR(255) NOT NULL,
    expires_at  TIMESTAMP NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- ADD COLUMNS TO EXISTING TABLES
-- =========================================

-- Add columns for password expiry, last password change, and login IP tracking
ALTER TABLE users 
ADD COLUMN IF NOT EXISTS last_password_change TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
ADD COLUMN IF NOT EXISTS last_login_ip VARCHAR(100),
ADD COLUMN IF NOT EXISTS last_login_at TIMESTAMP,
ADD COLUMN IF NOT EXISTS password_expiry_days INT DEFAULT 90;
