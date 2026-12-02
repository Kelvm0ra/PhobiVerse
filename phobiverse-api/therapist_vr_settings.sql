CREATE TABLE IF NOT EXISTS therapist_vr_settings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    therapist_id BIGINT UNSIGNED NOT NULL,
    patient_id BIGINT UNSIGNED NOT NULL,
    scenario_code VARCHAR(32) NOT NULL,
    exposure_level TINYINT UNSIGNED NOT NULL DEFAULT 1,
    height_m DECIMAL(4,1) NULL,
    edge_distance_m DECIMAL(4,1) NULL,
    spider_size_cm DECIMAL(4,1) NULL,
    spider_count TINYINT UNSIGNED NULL,
    spider_distance_cm SMALLINT UNSIGNED NULL,
    visibility ENUM('clear', 'hazy') NOT NULL DEFAULT 'clear',
    weather ENUM('calm', 'light_wind') NULL,
    spider_movement ENUM('still', 'slow', 'moderate', 'fast') NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_therapist_vr_settings (therapist_id, patient_id, scenario_code),
    KEY idx_therapist_vr_settings_patient (patient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
