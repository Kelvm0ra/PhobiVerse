<?php
// Skrip seed satu kali: hanya boleh dijalankan dari CLI (php create_dummy.php).
if (php_sapi_name() !== 'cli') {
    http_response_code(404);
    exit;
}
require 'config.php';

$pdo->beginTransaction();

$pdo->prepare('INSERT INTO patients (username, full_name, pin_hash) VALUES (?, ?, ?)')
    ->execute(['kelvin', 'Kelvin', password_hash('1234', PASSWORD_DEFAULT)]);
$pid = (int)$pdo->lastInsertId();

// Progres untuk enam fobia: level 1 terbuka, level 2-3 terkunci.
$pdo->prepare("
    INSERT INTO patient_progress (patient_id, scenario_id, level, status)
    SELECT ?, s.id, l.level, IF(l.level = 1, 'unlocked', 'locked')
    FROM scenarios s CROSS JOIN (SELECT 1 AS level UNION SELECT 2 UNION SELECT 3) l
    WHERE s.code IN (
        'thalassophobia', 'ophidiophobia', 'entomophobia',
        'akrofobia', 'hemophobia', 'claustrophobia'
    )
")->execute([$pid]);

// Consent, data boleh dibagikan ke terapis
$pdo->prepare('INSERT INTO consents (patient_id, screening_answers, share_with_therapist) VALUES (?, NULL, 1)')
    ->execute([$pid]);

// 1 sesi selesai di akrofobia level 1
$pdo->prepare("
    INSERT INTO sessions (patient_id, scenario_level_id, started_at, ended_at, ended_by,
                          peak_arousal, recovery_seconds, top_trigger, level_mastered)
    SELECT ?, sl.id, NOW() - INTERVAL 10 MINUTE, NOW() - INTERVAL 5 MINUTE, 'normal',
           0.72, 40, 'jarak_dekat', 0
    FROM scenario_levels sl JOIN scenarios s ON s.id = sl.scenario_id
    WHERE s.code = 'akrofobia' AND sl.level = 1
")->execute([$pid]);

$pdo->commit();

echo json_encode(['message' => 'pasien Kelvin dibuat', 'patient_id' => $pid]);