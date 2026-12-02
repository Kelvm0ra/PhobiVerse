CREATE TABLE IF NOT EXISTS therapist_patients (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    therapist_id BIGINT UNSIGNED NOT NULL,
    patient_id BIGINT UNSIGNED NOT NULL,
    symptoms TEXT NOT NULL,
    onset TEXT NOT NULL,
    symptom_triggers TEXT NOT NULL,
    impact TEXT NOT NULL,
    intake_notes TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_therapist_patient (therapist_id, patient_id),
    KEY idx_therapist_patients_patient (patient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS therapist_patient_phobias (
    therapist_id BIGINT UNSIGNED NOT NULL,
    patient_id BIGINT UNSIGNED NOT NULL,
    scenario_code VARCHAR(32) NOT NULL,
    PRIMARY KEY (therapist_id, patient_id, scenario_code),
    CONSTRAINT fk_therapist_patient_phobias_relationship
        FOREIGN KEY (therapist_id, patient_id)
        REFERENCES therapist_patients (therapist_id, patient_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS therapist_sessions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    therapist_id BIGINT UNSIGNED NOT NULL,
    patient_id BIGINT UNSIGNED NOT NULL,
    uses_vr TINYINT(1) NOT NULL DEFAULT 0,
    vr_consent TINYINT(1) NOT NULL DEFAULT 0,
    suds_pre DECIMAL(5,2) NULL,
    suds_peak DECIMAL(5,2) NULL,
    suds_post DECIMAL(5,2) NULL,
    notes TEXT NOT NULL,
    session_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_therapist_sessions_patient (therapist_id, patient_id, session_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
