-- IT 107 Phase 3B additive migration.
-- Execute only after creating and verifying a database backup.
-- It intentionally does not seed users, passwords, OTPs, secrets, or test data.
-- Approved scope: IT 107 core registration fields plus FoodGuard fields;
-- Fixed security settings per the official instructor announcement.

ALTER TABLE users
    ADD COLUMN id_number CHAR(9) NULL,
    ADD COLUMN first_name VARCHAR(25) NULL,
    ADD COLUMN middle_name VARCHAR(25) NULL,
    ADD COLUMN family_name VARCHAR(25) NULL,
    ADD COLUMN name_extension VARCHAR(10) NULL,
    ADD COLUMN birthdate DATE NULL,
    ADD COLUMN purok_street VARCHAR(50) NULL,
    ADD COLUMN barangay VARCHAR(50) NULL,
    ADD COLUMN municipality_city VARCHAR(50) NULL,
    ADD COLUMN province VARCHAR(50) NULL,
    ADD COLUMN country VARCHAR(80) NULL,
    ADD COLUMN zip_code CHAR(4) NULL,
    ADD COLUMN consent_at DATETIME NULL,
    ADD COLUMN email_verified_at DATETIME NULL,
    ADD COLUMN account_status ENUM('pending','active','locked','disabled') NOT NULL DEFAULT 'active',
    ADD COLUMN login_failure_count INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN last_login_failure_at DATETIME NULL,
    ADD COLUMN lockout_until DATETIME NULL,
    ADD COLUMN last_login_at DATETIME NULL,
    ADD COLUMN password_changed_at DATETIME NULL,
    ADD UNIQUE KEY uq_users_id_number (id_number),
    ADD INDEX idx_users_account_status (account_status),
    ADD INDEX idx_users_lockout_until (lockout_until);

CREATE TABLE user_security_answers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    question_number TINYINT UNSIGNED NOT NULL,
    answer_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_security_answer_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_security_answer_user_question (user_id, question_number)
) ENGINE=InnoDB;

CREATE TABLE auth_otps (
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
    CONSTRAINT fk_auth_otp_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_auth_otp_lookup (user_id, purpose, consumed_at, expires_at)
) ENGINE=InnoDB;

CREATE TABLE ip_blocks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip_address VARBINARY(16) NOT NULL,
    window_started_at DATETIME NOT NULL,
    failure_count INT UNSIGNED NOT NULL DEFAULT 0,
    blocked_until DATETIME NULL,
    reason VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_ip_block_window (ip_address, window_started_at),
    INDEX idx_ip_block_active (ip_address, blocked_until)
) ENGINE=InnoDB;

CREATE TABLE password_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_password_history_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_password_history_user_date (user_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE security_activity_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(40) NOT NULL,
    username_typed VARCHAR(190) NULL,
    user_id BIGINT UNSIGNED NULL,
    ip_address VARBINARY(16) NULL,
    user_agent VARCHAR(512) NULL,
    details TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_security_log_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_security_log_event_time (event_type, created_at),
    INDEX idx_security_log_user_time (user_id, created_at),
    INDEX idx_security_log_ip_time (ip_address, created_at)
) ENGINE=InnoDB;

CREATE TABLE security_flags (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pattern VARCHAR(40) NOT NULL,
    target_key VARCHAR(190) NOT NULL,
    severity ENUM('LOW','MEDIUM','HIGH') NOT NULL,
    evidence_summary VARCHAR(1000) NOT NULL,
    window_started_at DATETIME NOT NULL,
    window_ended_at DATETIME NOT NULL,
    flag_date DATE NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_security_flag_day (pattern, target_key, flag_date),
    INDEX idx_security_flags_created (created_at)
) ENGINE=InnoDB;

-- Pending design decisions:
-- 1. Add the handout's ID/name/birthdate/address/consent columns only after
--    the signed proposal confirms that the IT 107 core model applies.
-- 2. Confirm whether users.id remains the surrogate primary key or ID Number
--    becomes the primary key; do not make that destructive change in-place.
-- 3. Add a mail-delivery audit table only if the approved evidence requirements
--    need it; never store OTP plaintext or SMTP credentials.
