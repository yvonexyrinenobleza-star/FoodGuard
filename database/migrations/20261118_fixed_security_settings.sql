-- Fixed official security settings migration
-- Preserves all existing rows, users, password hashes, encryption data, and relationships.
-- Forward-only: do not shrink name/username columns or drop security tables.
-- Before applying, confirm usernames fit the narrower column and that a unique
-- username index already exists:
--   SELECT COUNT(*) FROM users WHERE CHAR_LENGTH(username) > 20;
--   SHOW INDEX FROM users WHERE Column_name = 'username';

ALTER TABLE users
    MODIFY COLUMN first_name VARCHAR(50) NULL,
    MODIFY COLUMN middle_name VARCHAR(50) NULL,
    MODIFY COLUMN family_name VARCHAR(50) NULL,
    MODIFY COLUMN username VARCHAR(20) NOT NULL;

CREATE TABLE IF NOT EXISTS auth_otps (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    purpose ENUM('register','login','reset') NOT NULL,
    otp_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    attempt_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
    resend_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
    last_sent_at DATETIME NULL,
    consumed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_auth_otp_user_fixed FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_auth_otp_lookup_fixed (user_id, purpose, consumed_at, expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ip_blocks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip_address VARBINARY(16) NOT NULL,
    window_started_at DATETIME NOT NULL,
    failure_count INT UNSIGNED NOT NULL DEFAULT 0,
    blocked_until DATETIME NULL,
    reason VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_ip_block_fixed (ip_address),
    INDEX idx_ip_block_active_fixed (ip_address, blocked_until)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_password_history_user_fixed FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_password_history_user_date_fixed (user_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS security_activity_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(40) NOT NULL,
    username_typed VARCHAR(190) NULL,
    user_id BIGINT UNSIGNED NULL,
    ip_address VARBINARY(16) NULL,
    user_agent VARCHAR(512) NULL,
    details TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_security_log_user_fixed FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_security_log_event_time_fixed (event_type, created_at),
    INDEX idx_security_log_user_time_fixed (user_id, created_at),
    INDEX idx_security_log_ip_time_fixed (ip_address, created_at)
) ENGINE=InnoDB;
