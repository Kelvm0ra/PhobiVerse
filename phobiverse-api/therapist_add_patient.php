<?php
require 'config.php';
$therapist = authTherapist($pdo);

$in = input();
$fullName = trim($in['full_name'] ?? '');
$symptoms = trim($in['symptoms'] ?? '');
$onset = trim($in['onset'] ?? '');
$triggers = trim($in['triggers'] ?? '');
$impact = trim($in['impact'] ?? '');
$intakeNotes = trim($in['intake_notes'] ?? '');
$phobias = $in['phobias'] ?? null;
$supportedPhobias = [
    'thalassophobia', 'ophidiophobia', 'entomophobia',
    'akrofobia', 'hemophobia', 'claustrophobia',
];

if ($fullName === '' || $symptoms === '') {
    respond(400, ['error' => 'nama dan gejala utama wajib diisi']);
}
if (!is_array($phobias) || !$phobias) {
    respond(400, ['error' => 'minimal satu fobia pasien wajib dipilih']);
}
foreach ($phobias as $phobia) {
    if (!is_string($phobia) || !in_array($phobia, $supportedPhobias, true)) {
        respond(400, ['error' => 'fobia pasien tidak valid']);
    }
}
$phobias = array_values(array_unique($phobias));

$pdo->beginTransaction();

$stmt = $pdo->prepare('
    INSERT INTO patients (full_name)
    VALUES (?)
');
$stmt->execute([$fullName]);
$patientId = (int)$pdo->lastInsertId();

$pdo->prepare("
    INSERT INTO patient_progress (patient_id, scenario_id, level, status)
    SELECT ?, s.id, l.level, IF(l.level = 1, 'unlocked', 'locked')
    FROM scenarios s CROSS JOIN (SELECT 1 AS level UNION SELECT 2 UNION SELECT 3) l
    WHERE s.code IN (
        'thalassophobia', 'ophidiophobia', 'entomophobia',
        'akrofobia', 'hemophobia', 'claustrophobia'
    )
")->execute([$patientId]);

$pdo->prepare("
    INSERT INTO therapist_patients
        (therapist_id, patient_id, symptoms, onset, symptom_triggers, impact, intake_notes)
    VALUES (?, ?, ?, ?, ?, ?, ?)
")->execute([
    (int)$therapist['id'],
    $patientId,
    $symptoms,
    $onset,
    $triggers,
    $impact,
    $intakeNotes,
]);

$phobiaStmt = $pdo->prepare("
    INSERT INTO therapist_patient_phobias (therapist_id, patient_id, scenario_code)
    VALUES (?, ?, ?)
");
foreach ($phobias as $phobia) {
    $phobiaStmt->execute([(int)$therapist['id'], $patientId, $phobia]);
}

$pdo->commit();

respond(201, ['patient_id' => $patientId, 'message' => 'pasien berhasil ditambahkan']);
