-- Allow 'pending' value in comments.status
ALTER TABLE comments
    MODIFY COLUMN status ENUM('visible','hidden','pending') DEFAULT 'visible';
