INSERT INTO scenarios (code, name) VALUES
    ('thalassophobia', 'Talassofobia (Laut dalam)'),
    ('ophidiophobia', 'Ophidiofobia (Ular)'),
    ('entomophobia', 'Entomofobia (Serangga)'),
    ('akrofobia', 'Akrofobia (Ketinggian)'),
    ('hemophobia', 'Hemofobia (Darah dan prosedur medis)'),
    ('claustrophobia', 'Klaustrofobia (Ruang sempit)')
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO scenario_levels (scenario_id, level, description)
SELECT s.id, levels.level, levels.description
FROM scenarios s
JOIN (
    SELECT 'thalassophobia' AS code, 1 AS level, 'Beach' AS description
    UNION ALL SELECT 'thalassophobia', 2, 'Open ocean'
    UNION ALL SELECT 'thalassophobia', 3, 'Flood in your room (mixed reality)'
    UNION ALL SELECT 'ophidiophobia', 1, 'Terrarium'
    UNION ALL SELECT 'ophidiophobia', 2, 'Snake on the table'
    UNION ALL SELECT 'ophidiophobia', 3, 'Snake on your real desk (mixed reality)'
    UNION ALL SELECT 'entomophobia', 1, 'One insect'
    UNION ALL SELECT 'entomophobia', 2, 'Several insects'
    UNION ALL SELECT 'entomophobia', 3, 'Insects in your room (mixed reality)'
    UNION ALL SELECT 'akrofobia', 1, 'Four high places'
    UNION ALL SELECT 'akrofobia', 2, 'Supertall tower'
    UNION ALL SELECT 'akrofobia', 3, 'Smart glass floor (mixed reality)'
    UNION ALL SELECT 'hemophobia', 1, 'Clinic'
    UNION ALL SELECT 'hemophobia', 2, 'Skills lab'
    UNION ALL SELECT 'hemophobia', 3, 'At your real table (mixed reality)'
    UNION ALL SELECT 'claustrophobia', 1, 'Small room'
    UNION ALL SELECT 'claustrophobia', 2, 'Elevator and tunnels'
    UNION ALL SELECT 'claustrophobia', 3, 'Your room closes in (mixed reality)'
) AS levels ON levels.code = s.code
ON DUPLICATE KEY UPDATE description = VALUES(description);

INSERT INTO patient_progress (patient_id, scenario_id, level, status)
SELECT p.id, s.id, levels.level,
       IF(levels.level = 1, 'unlocked', 'locked')
FROM patients p
CROSS JOIN scenarios s
CROSS JOIN (SELECT 1 AS level UNION ALL SELECT 2 UNION ALL SELECT 3) AS levels
WHERE s.code IN (
    'thalassophobia', 'ophidiophobia', 'entomophobia',
    'akrofobia', 'hemophobia', 'claustrophobia'
)
AND NOT EXISTS (
    SELECT 1
    FROM patient_progress existing
    WHERE existing.patient_id = p.id
      AND existing.scenario_id = s.id
      AND existing.level = levels.level
);

CREATE TABLE IF NOT EXISTS therapist_vr_level_settings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    therapist_id BIGINT UNSIGNED NOT NULL,
    patient_id BIGINT UNSIGNED NOT NULL,
    scenario_code VARCHAR(32) NOT NULL,
    level TINYINT UNSIGNED NOT NULL DEFAULT 0,
    settings_json LONGTEXT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_therapist_vr_level_settings (therapist_id, patient_id, scenario_code, level),
    KEY idx_therapist_vr_level_settings_patient (patient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
