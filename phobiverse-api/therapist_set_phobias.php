<?php
require 'config.php';
$therapist = authTherapist($pdo);

$in = input();
$patientId = (int)($in['patient_id'] ?? 0);
$phobias = $in['phobias'] ?? null;
$supportedPhobias = [
    'thalassophobia', 'ophidiophobia', 'entomophobia',
    'akrofobia', 'hemophobia', 'claustrophobia',
];

requireTherapistPatient($pdo, (int)$therapist['id'], $patientId);
if (!is_array($phobias)) {
    respond(400, ['error' => 'daftar fobia pasien tidak valid']);
}
foreach ($phobias as $phobia) {
    if (!is_string($phobia) || !in_array($phobia, $supportedPhobias, true)) {
        respond(400, ['error' => 'fobia pasien tidak valid']);
    }
}
$phobias = array_values(array_unique($phobias));

$pdo->beginTransaction();
$pdo->prepare("
    DELETE FROM therapist_patient_phobias
    WHERE therapist_id = ? AND patient_id = ?
")->execute([(int)$therapist['id'], $patientId]);

$stmt = $pdo->prepare("
    INSERT INTO therapist_patient_phobias (therapist_id, patient_id, scenario_code)
    VALUES (?, ?, ?)
");
foreach ($phobias as $phobia) {
    $stmt->execute([(int)$therapist['id'], $patientId, $phobia]);
}
$pdo->commit();

respond(200, ['phobias' => $phobias, 'message' => 'fobia pasien berhasil diperbarui']);
