<?php
require 'config.php';
$therapist = authTherapist($pdo);

$in = input();
$patientId = (int)($in['patient_id'] ?? 0);
$stage = filter_var($in['therapy_stage'] ?? null, FILTER_VALIDATE_INT);

if ($patientId < 1) respond(400, ['error' => 'pasien tidak valid']);
if ($stage === false || $stage < 1 || $stage > 3) {
    respond(400, ['error' => 'tahap terapi harus antara 1 dan 3']);
}

requireTherapistPatient($pdo, (int)$therapist['id'], $patientId);

$stmt = $pdo->prepare('UPDATE patients SET therapy_stage = ? WHERE id = ?');
$stmt->execute([$stage, $patientId]);

respond(200, ['message' => 'tahap terapi diperbarui', 'therapy_stage' => $stage]);
