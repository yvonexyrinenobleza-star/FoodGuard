-- FoodGuard security monitoring flags. Safe to run once on the existing database.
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
