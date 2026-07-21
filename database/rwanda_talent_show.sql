-- ============================================================
-- Rwanda Talent Show – Full Database Schema
-- Run this in phpMyAdmin or MySQL CLI
-- ============================================================

CREATE DATABASE IF NOT EXISTS rwanda_talent_show
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE rwanda_talent_show;

-- =========================================
-- USERS TABLE
-- =========================================
CREATE TABLE IF NOT EXISTS users (
    user_id         INT AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(150) NOT NULL,
    username        VARCHAR(100) UNIQUE,
    email           VARCHAR(150) UNIQUE NOT NULL,
    phone           VARCHAR(20)  UNIQUE NOT NULL,
    password        VARCHAR(255) NOT NULL,
    otp_code        VARCHAR(64),
    otp_expiry      DATETIME,
    verified        TINYINT(1) DEFAULT 0,
    language        ENUM('English','Kinyarwanda','Swahili','French') DEFAULT 'English',
    profile_image   VARCHAR(255) DEFAULT 'default.png',
    cover_image     VARCHAR(255),
    bio             TEXT,
    gender          VARCHAR(20),
    province        VARCHAR(100),
    district        VARCHAR(100),
    support_phone   VARCHAR(20),
    website_link    VARCHAR(255),
    facebook_link   VARCHAR(255),
    instagram_link  VARCHAR(255),
    youtube_link    VARCHAR(255),
    tiktok_link     VARCHAR(255),
    followers_count INT DEFAULT 0,
    following_count INT DEFAULT 0,
    total_likes     INT DEFAULT 0,
    account_status  ENUM('active','suspended','banned') DEFAULT 'active',
    role            ENUM('user','judge','admin','sponsor') DEFAULT 'user',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================
-- TALENT CATEGORIES
-- =========================================
CREATE TABLE IF NOT EXISTS categories (
    category_id    INT AUTO_INCREMENT PRIMARY KEY,
    category_name  VARCHAR(100) NOT NULL,
    description    TEXT,
    category_image VARCHAR(255),
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Seed default categories
INSERT IGNORE INTO categories (category_name, description) VALUES
('Music',       'Singing, instruments, and musical performances'),
('Dance',       'Traditional and modern dance performances'),
('Comedy',      'Stand-up comedy and humorous skits'),
('Poetry',      'Spoken word and poetry recitals'),
('Acting',      'Drama, theatre, and acting performances'),
('Fashion',     'Fashion design and modelling'),
('Traditional', 'Traditional Rwandan cultural performances'),
('Art',         'Visual arts, painting, and crafts');

-- =========================================
-- VIDEOS TABLE
-- =========================================
CREATE TABLE IF NOT EXISTS videos (
    video_id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT NOT NULL,
    category_id       INT NOT NULL,
    title             VARCHAR(255) NOT NULL,
    description       TEXT,
    video_file        VARCHAR(255) NOT NULL,
    thumbnail         VARCHAR(255),
    duration          VARCHAR(20),
    hashtags          TEXT,
    language          VARCHAR(50),
    province          VARCHAR(100),
    views             INT DEFAULT 0,
    likes_count       INT DEFAULT 0,
    comments_count    INT DEFAULT 0,
    shares_count      INT DEFAULT 0,
    saves_count       INT DEFAULT 0,
    support_amount    DECIMAL(10,2) DEFAULT 0.00,
    moderation_status ENUM('pending','approved','rejected') DEFAULT 'approved',
    visibility        ENUM('public','private') DEFAULT 'public',
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(user_id)      ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- VIDEO LIKES
-- =========================================
CREATE TABLE IF NOT EXISTS likes (
    like_id    INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    video_id   INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_like (user_id, video_id),
    FOREIGN KEY (user_id)  REFERENCES users(user_id)  ON DELETE CASCADE,
    FOREIGN KEY (video_id) REFERENCES videos(video_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- COMMENTS TABLE
-- =========================================
CREATE TABLE IF NOT EXISTS comments (
    comment_id   INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    video_id     INT NOT NULL,
    comment_text TEXT NOT NULL,
    status       ENUM('visible','hidden') DEFAULT 'visible',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)  REFERENCES users(user_id)  ON DELETE CASCADE,
    FOREIGN KEY (video_id) REFERENCES videos(video_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- COMMENT LIKES
-- =========================================
CREATE TABLE IF NOT EXISTS comment_likes (
    comment_like_id INT AUTO_INCREMENT PRIMARY KEY,
    comment_id      INT NOT NULL,
    user_id         INT NOT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_comment_like (comment_id, user_id),
    FOREIGN KEY (comment_id) REFERENCES comments(comment_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(user_id)       ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- FOLLOWERS SYSTEM
-- =========================================
CREATE TABLE IF NOT EXISTS followers (
    follow_id    INT AUTO_INCREMENT PRIMARY KEY,
    follower_id  INT NOT NULL,
    following_id INT NOT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_follow (follower_id, following_id),
    FOREIGN KEY (follower_id)  REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (following_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- PRIVATE MESSAGES
-- =========================================
CREATE TABLE IF NOT EXISTS messages (
    message_id  INT AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT NOT NULL,
    receiver_id INT NOT NULL,
    message     TEXT,
    media_file  VARCHAR(255),
    is_seen     TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- NOTIFICATIONS
-- =========================================
CREATE TABLE IF NOT EXISTS notifications (
    notification_id   INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT NOT NULL,
    notification_text TEXT NOT NULL,
    type              VARCHAR(50),
    status            ENUM('read','unread') DEFAULT 'unread',
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- SAVED VIDEOS
-- =========================================
CREATE TABLE IF NOT EXISTS saved_videos (
    save_id    INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    video_id   INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_save (user_id, video_id),
    FOREIGN KEY (user_id)  REFERENCES users(user_id)  ON DELETE CASCADE,
    FOREIGN KEY (video_id) REFERENCES videos(video_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- SHARES TABLE
-- =========================================
CREATE TABLE IF NOT EXISTS shares (
    share_id   INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    video_id   INT NOT NULL,
    platform   VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)  REFERENCES users(user_id)  ON DELETE CASCADE,
    FOREIGN KEY (video_id) REFERENCES videos(video_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- SUPPORT / DONATIONS
-- =========================================
CREATE TABLE IF NOT EXISTS supports (
    support_id     INT AUTO_INCREMENT PRIMARY KEY,
    supporter_id   INT NOT NULL,
    talent_id      INT NOT NULL,
    video_id       INT,
    amount         DECIMAL(10,2) NOT NULL,
    payment_method VARCHAR(50),
    phone_number   VARCHAR(20),
    message        TEXT,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supporter_id) REFERENCES users(user_id)  ON DELETE CASCADE,
    FOREIGN KEY (talent_id)    REFERENCES users(user_id)  ON DELETE CASCADE,
    FOREIGN KEY (video_id)     REFERENCES videos(video_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =========================================
-- REPORTS TABLE
-- =========================================
CREATE TABLE IF NOT EXISTS reports (
    report_id   INT AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT NOT NULL,
    video_id    INT,
    comment_id  INT,
    reason      TEXT NOT NULL,
    status      ENUM('pending','reviewed','resolved') DEFAULT 'pending',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_id) REFERENCES users(user_id)    ON DELETE CASCADE,
    FOREIGN KEY (video_id)    REFERENCES videos(video_id)  ON DELETE CASCADE,
    FOREIGN KEY (comment_id)  REFERENCES comments(comment_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- COMPETITIONS
-- =========================================
CREATE TABLE IF NOT EXISTS competitions (
    competition_id    INT AUTO_INCREMENT PRIMARY KEY,
    title             VARCHAR(255) NOT NULL,
    description       TEXT,
    poster            VARCHAR(255),
    start_date        DATE,
    end_date          DATE,
    prize_description TEXT,
    status            ENUM('upcoming','active','ended') DEFAULT 'upcoming',
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================
-- COMPETITION PARTICIPANTS
-- =========================================
CREATE TABLE IF NOT EXISTS competition_participants (
    participant_id INT AUTO_INCREMENT PRIMARY KEY,
    competition_id INT NOT NULL,
    user_id        INT NOT NULL,
    video_id       INT NOT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_participant (competition_id, user_id),
    FOREIGN KEY (competition_id) REFERENCES competitions(competition_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)        REFERENCES users(user_id)               ON DELETE CASCADE,
    FOREIGN KEY (video_id)       REFERENCES videos(video_id)             ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- VOTES TABLE
-- =========================================
CREATE TABLE IF NOT EXISTS votes (
    vote_id        INT AUTO_INCREMENT PRIMARY KEY,
    competition_id INT NOT NULL,
    contestant_id  INT NOT NULL,
    voter_id       INT NOT NULL,
    vote_count     INT DEFAULT 1,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_vote (competition_id, voter_id),
    FOREIGN KEY (competition_id) REFERENCES competitions(competition_id) ON DELETE CASCADE,
    FOREIGN KEY (contestant_id)  REFERENCES users(user_id)               ON DELETE CASCADE,
    FOREIGN KEY (voter_id)       REFERENCES users(user_id)               ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- BADGES / ACHIEVEMENTS
-- =========================================
CREATE TABLE IF NOT EXISTS badges (
    badge_id   INT AUTO_INCREMENT PRIMARY KEY,
    badge_name VARCHAR(100),
    description TEXT,
    badge_icon VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO badges (badge_name, description, badge_icon) VALUES
('Rising Star',    'Reached 1,000 views',          'star.png'),
('Popular',        'Reached 10,000 views',         'popular.png'),
('Viral',          'Reached 100,000 views',        'viral.png'),
('Fan Favourite',  'Received 500 likes',           'heart.png'),
('Competitor',     'Joined first competition',     'trophy.png'),
('Champion',       'Won a competition',            'champion.png');

-- =========================================
-- USER BADGES
-- =========================================
CREATE TABLE IF NOT EXISTS user_badges (
    user_badge_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    badge_id      INT NOT NULL,
    awarded_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_badge (user_id, badge_id),
    FOREIGN KEY (user_id)  REFERENCES users(user_id)  ON DELETE CASCADE,
    FOREIGN KEY (badge_id) REFERENCES badges(badge_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- PLAYLISTS
-- =========================================
CREATE TABLE IF NOT EXISTS playlists (
    playlist_id   INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    playlist_name VARCHAR(255),
    description   TEXT,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- PLAYLIST VIDEOS
-- =========================================
CREATE TABLE IF NOT EXISTS playlist_videos (
    playlist_video_id INT AUTO_INCREMENT PRIMARY KEY,
    playlist_id       INT NOT NULL,
    video_id          INT NOT NULL,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_playlist_video (playlist_id, video_id),
    FOREIGN KEY (playlist_id) REFERENCES playlists(playlist_id) ON DELETE CASCADE,
    FOREIGN KEY (video_id)    REFERENCES videos(video_id)       ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================
-- SPONSORSHIPS
-- =========================================
CREATE TABLE IF NOT EXISTS sponsorships (
    sponsorship_id  INT AUTO_INCREMENT PRIMARY KEY,
    sponsor_name    VARCHAR(255),
    sponsor_logo    VARCHAR(255),
    sponsor_website VARCHAR(255),
    description     TEXT,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================================
-- AI LOGS
-- =========================================
CREATE TABLE IF NOT EXISTS ai_logs (
    ai_log_id   INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT,
    action_type VARCHAR(100),
    details     TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =========================================
-- AUDIT LOGS
-- =========================================
CREATE TABLE IF NOT EXISTS audit_logs (
    audit_id   INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT,
    action     TEXT,
    ip_address VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =========================================
-- ADMIN SETTINGS
-- =========================================
CREATE TABLE IF NOT EXISTS settings (
    setting_id       INT AUTO_INCREMENT PRIMARY KEY,
    site_name        VARCHAR(255) DEFAULT 'Rwanda Talent Show',
    logo             VARCHAR(255),
    maintenance_mode TINYINT(1) DEFAULT 0,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO settings (setting_id, site_name) VALUES (1, 'Rwanda Talent Show');

-- =========================================
-- DEFAULT ADMIN ACCOUNT
-- Password: Admin@1234 (bcrypt)
-- CHANGE THIS IMMEDIATELY after first login
-- =========================================
INSERT IGNORE INTO users
    (full_name, username, email, phone, password, verified, role)
VALUES
    (
        'System Admin',
        'admin',
        'admin@rwandatalentshow.rw',
        '0780000000',
        '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        1,
        'admin'
    );
