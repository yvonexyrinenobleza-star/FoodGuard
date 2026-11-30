CREATE DATABASE IF NOT EXISTS foodguard_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE foodguard_db;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_number CHAR(9) NULL UNIQUE,
    first_name VARCHAR(50) NULL,
    middle_name VARCHAR(50) NULL,
    family_name VARCHAR(50) NULL,
    name_extension VARCHAR(10) NULL,
    birthdate DATE NULL,
    purok_street VARCHAR(50) NULL,
    barangay VARCHAR(50) NULL,
    municipality_city VARCHAR(50) NULL,
    province VARCHAR(50) NULL,
    country VARCHAR(80) NULL,
    zip_code CHAR(4) NULL,
    full_name VARCHAR(160) NOT NULL,
    username VARCHAR(20) NOT NULL UNIQUE,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    user_category ENUM('Consumer','Food Vendor','Food Handler') NOT NULL,
    mobile_number CHAR(11) NOT NULL,
    food_establishment_name VARCHAR(100) NULL,
    allergies_ciphertext BLOB NULL,
    allergies_iv BINARY(12) NULL,
    allergies_tag BINARY(16) NULL,
    consent_at DATETIME NULL,
    email_verified_at DATETIME NULL,
    account_status ENUM('pending','active','locked','disabled') NOT NULL DEFAULT 'active',
    login_failure_count INT UNSIGNED NOT NULL DEFAULT 0,
    last_login_failure_at DATETIME NULL,
    lockout_until DATETIME NULL,
    last_login_at DATETIME NULL,
    password_changed_at DATETIME NULL,
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_security_answers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    question_number TINYINT UNSIGNED NOT NULL,
    answer_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_security_answer_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uq_security_answer_user_question (user_id, question_number)
) ENGINE=InnoDB;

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
    CONSTRAINT fk_auth_otp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_auth_otp_lookup (user_id, purpose, consumed_at, expires_at)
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
    UNIQUE KEY uq_ip_block_window (ip_address),
    INDEX idx_ip_block_active (ip_address, blocked_until)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_password_history_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_password_history_user_date (user_id, created_at)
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
    CONSTRAINT fk_security_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_security_log_event_time (event_type, created_at),
    INDEX idx_security_log_user_time (user_id, created_at),
    INDEX idx_security_log_ip_time (ip_address, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS classifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    food_name VARCHAR(80) NOT NULL,
    freshness ENUM('Fresh','Near Expiry','Spoiled') NOT NULL,
    confidence DECIMAL(5,2) NULL,
    recommendation VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_classification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_classification_user_date (user_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS community_posts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    body TEXT NOT NULL,
    image_path VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_post_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_post_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS community_comments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    body VARCHAR(1000) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_comment_post FOREIGN KEY (post_id) REFERENCES community_posts(id) ON DELETE CASCADE,
    CONSTRAINT fk_comment_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_comment_post_date (post_id, created_at),
    INDEX idx_comment_user_date (user_id, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS food_library (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    category VARCHAR(50) NOT NULL,
    storage_info VARCHAR(255) NOT NULL,
    shelf_life VARCHAR(120) NOT NULL,
    image_url VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_food_category (category)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS safety_tips (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category ENUM('Storage','Handling','Cooking','Prevention') NOT NULL,
    title VARCHAR(120) NOT NULL,
    body TEXT NOT NULL,
    icon VARCHAR(16) NOT NULL DEFAULT '✓'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS food_safety_alerts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    severity ENUM('information','warning','critical') NOT NULL DEFAULT 'information',
    issued_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NULL,
    INDEX idx_alert_severity (severity, issued_at)
) ENGINE=InnoDB;

INSERT INTO food_library (name,category,storage_info,shelf_life,image_url)
SELECT 'Chicken','Poultry','Refrigerate at 4°C / 40°F or below; keep sealed on the lowest shelf.','1–2 days refrigerated','https://images.unsplash.com/photo-1604503468506-a8da13d82791?auto=format&fit=crop&w=800&q=80'
WHERE NOT EXISTS (SELECT 1 FROM food_library);
INSERT INTO food_library (name,category,storage_info,shelf_life,image_url)
SELECT 'Fish','Seafood','Keep chilled at 4°C / 40°F or below; store in a covered container.','1–2 days refrigerated','https://images.unsplash.com/photo-1510130387422-82bed34b37e9?auto=format&fit=crop&w=800&q=80'
WHERE NOT EXISTS (SELECT 1 FROM food_library WHERE name='Fish');
INSERT INTO food_library (name,category,storage_info,shelf_life,image_url)
SELECT 'Milk','Dairy','Refrigerate promptly and keep the container tightly closed.','Follow package date; refrigerate after opening','https://images.unsplash.com/photo-1563636619-e9143da7973b?auto=format&fit=crop&w=800&q=80'
WHERE NOT EXISTS (SELECT 1 FROM food_library WHERE name='Milk');
INSERT INTO food_library (name,category,storage_info,shelf_life,image_url)
SELECT 'Tomato','Vegetable','Store ripe tomatoes at room temperature or refrigerate when fully ripe.','About 5–7 days depending on ripeness','https://images.unsplash.com/photo-1546094096-0df4bcaaa337?auto=format&fit=crop&w=800&q=80'
WHERE NOT EXISTS (SELECT 1 FROM food_library WHERE name='Tomato');
INSERT INTO food_library (name,category,storage_info,shelf_life,image_url)
SELECT 'Lettuce','Vegetable','Refrigerate dry leaves in a breathable container or produce drawer.','About 5–7 days refrigerated','https://images.unsplash.com/photo-1556801712-76c8eb07bbc9?auto=format&fit=crop&w=800&q=80'
WHERE NOT EXISTS (SELECT 1 FROM food_library WHERE name='Lettuce');
INSERT INTO food_library (name,category,storage_info,shelf_life,image_url)
SELECT 'Beef','Meat','Refrigerate at 4°C / 40°F or below; keep raw meat separate.','3–5 days refrigerated','https://images.unsplash.com/photo-1607623814075-e51df1bdc82f?auto=format&fit=crop&w=800&q=80'
WHERE NOT EXISTS (SELECT 1 FROM food_library WHERE name='Beef');

INSERT INTO safety_tips(category,title,body,icon)
SELECT 'Storage','Proper Food Storage','Keep perishable foods refrigerated at 4°C / 40°F or below. Refrigerate promptly and keep raw foods separate.','▣'
WHERE NOT EXISTS (SELECT 1 FROM safety_tips);
INSERT INTO safety_tips(category,title,body,icon)
SELECT 'Handling','Safe Food Handling','Wash hands, utensils, and surfaces before and after food preparation. Prevent cross-contamination between raw and ready-to-eat foods.','♧'
WHERE NOT EXISTS (SELECT 1 FROM safety_tips WHERE title='Safe Food Handling');
INSERT INTO safety_tips(category,title,body,icon)
SELECT 'Cooking','Cooking Temperatures','Use a food thermometer and cook foods to the recommended safe internal temperature.','♨'
WHERE NOT EXISTS (SELECT 1 FROM safety_tips WHERE title='Cooking Temperatures');
INSERT INTO safety_tips(category,title,body,icon)
SELECT 'Prevention','Prevent Foodborne Illness','When in doubt, throw it out. Do not rely on appearance or smell alone to determine whether food is safe.','✓'
WHERE NOT EXISTS (SELECT 1 FROM safety_tips WHERE title='Prevent Foodborne Illness');

INSERT INTO food_safety_alerts(title,body,severity)
SELECT 'Food Safety Reminder: Keep Seafood Chilled','Store seafood promptly in a refrigerator at 4°C / 40°F or below. Follow local public health guidance.','warning'
WHERE NOT EXISTS (SELECT 1 FROM food_safety_alerts);

CREATE TABLE IF NOT EXISTS security_flags (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pattern_key VARCHAR(40) NOT NULL,
    target_key VARCHAR(190) NOT NULL,
    severity ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
    summary VARCHAR(255) NOT NULL,
    evidence_json JSON NULL,
    detected_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    flag_day DATE NOT NULL,
    UNIQUE KEY uq_security_flag_pattern_target_day (pattern_key, target_key, flag_day),
    INDEX idx_security_flag_detected (detected_at),
    INDEX idx_security_flag_severity (severity)
) ENGINE=InnoDB;
