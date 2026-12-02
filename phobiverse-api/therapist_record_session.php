<?php
require 'config.php';
$therapist = authTherapist($pdo);

$in = input();
$patientId = (int)($in['patient_id'] ?? 0);
$usesVr = !empty($in['uses_vr']);
$vrConsent = !empty($in['vr_consent']);
$notes = trim($in['notes'] ?? '');
$suds = [];
foreach (['suds_pre', 'suds_peak', 'suds_post'] as $field) {
    $value = $in[$field] ?? null;
    if ($value === null || $value === '') {
        $suds[$field] = null;
    } elseif (!is_numeric($value) || (float)$value < 0 || (float)$value > 100 || floor((float)$value) !== (float)$value) {
        respond(400, ['error' => $field . ' harus berupa bilangan bulat antara 0 dan 100']);
    } else {
        $suds[$field] = (float)$value;
    }
}

requireTherapistPatient($pdo, (int)$therapist['id'], $patientId);
if ($usesVr && !$vrConsent) {
    respond(400, ['error' => 'persetujuan pasien untuk sesi VR wajib dicentang']);
}

$pdo->beginTransaction();

$stageStmt = $pdo->prepare('SELECT therapy_stage FROM patients WHERE id = ? FOR UPDATE');
$stageStmt->execute([$patientId]);
$therapyStage = $stageStmt->fetchColumn();
if ($therapyStage === false) {
    $pdo->rollBack();
    respond(404, ['error' => 'pasien tidak ditemukan']);
}

$stmt = $pdo->prepare("
    INSERT INTO therapist_sessions
        (therapist_id, patient_id, therapy_stage, uses_vr, vr_consent, suds_pre, suds_peak, suds_post, notes)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->execute([
    (int)$therapist['id'],
    $patientId,
    (int)$therapyStage,
    $usesVr ? 1 : 0,
    ($usesVr && $vrConsent) ? 1 : 0,
    $suds['suds_pre'],
    $suds['suds_peak'],
    $suds['suds_post'],
    $notes,
]);

if ($usesVr && $vrConsent) {
    $pdo->prepare("
        INSERT INTO consents (patient_id, screening_answers, share_with_therapist)
        VALUES (?, NULL, 1)
    ")->execute([$patientId]);
}

$pdo->commit();

respond(201, ['session_id' => (int)$pdo->lastInsertId(), 'message' => 'sesi berhasil dicatat']);
