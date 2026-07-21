-- Payments table for MTN MoMo transactions
CREATE TABLE IF NOT EXISTS payments (
    payment_id     INT AUTO_INCREMENT PRIMARY KEY,
    user_id        INT NOT NULL,
    reference_id   VARCHAR(100) UNIQUE NOT NULL,
    amount         DECIMAL(12,2) NOT NULL,
    currency       VARCHAR(10) DEFAULT 'RWF',
    status         ENUM('pending','successful','failed') DEFAULT 'pending',
    momo_status    VARCHAR(50),
    phone          VARCHAR(20),
    purpose        VARCHAR(100),
    created_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at     DATETIME ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);
