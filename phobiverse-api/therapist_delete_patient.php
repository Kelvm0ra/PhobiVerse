<?php
require 'config.php';
$therapist = authTherapist($pdo);

$in = input();
$patientId = (int)($in['patient_id'] ?? 0);
if ($patientId < 1) respond(400, ['error' => 'pasien tidak valid']);

$tid = (int)$therapist['id'];
requireTherapistPatient($pdo, $tid, $patientId);

$pdo->beginTransaction();

$patient = $pdo->prepare('SELECT id FROM patients WHERE id = ? FOR UPDATE');
$patient->execute([$patientId]);
if (!$patient->fetch()) {
    $pdo->rollBack();
    respond(404, ['error' => 'pasien tidak ditemukan']);
}

// Data milik terapis ini selalu dihapus.
$pdo->prepare('DELETE FROM therapist_sessions WHERE therapist_id = ? AND patient_id = ?')->execute([$tid, $patientId]);
$pdo->prepare('DELETE FROM therapist_vr_settings WHERE therapist_id = ? AND patient_id = ?')->execute([$tid, $patientId]);
$pdo->prepare('DELETE FROM therapist_vr_level_settings WHERE therapist_id = ? AND patient_id = ?')->execute([$tid, $patientId]);
$pdo->prepare('DELETE FROM therapist_patient_phobias WHERE therapist_id = ? AND patient_id = ?')->execute([$tid, $patientId]);
$pdo->prepare('DELETE FROM therapist_patients WHERE therapist_id = ? AND patient_id = ?')->execute([$tid, $patientId]);

// Bila terapis lain masih menangani pasien ini, rekam pasien (progres, sesi VR, consent) dipertahankan untuk mereka.
$others = $pdo->prepare('SELECT COUNT(*) FROM therapist_patients WHERE patient_id = ?');
$others->execute([$patientId]);
if ((int)$others->fetchColumn() > 0) {
    $pdo->commit();
    respond(200, ['message' => 'pasien dihapus dari daftar Anda; data pasien tetap ada untuk terapis lain', 'removed_everywhere' => false]);
}

$pdo->prepare("
    DELETE FROM session_events
    WHERE session_id IN (SELECT id FROM sessions WHERE patient_id = ?)
")->execute([$patientId]);
$pdo->prepare("
    DELETE FROM session_states
    WHERE session_id IN (SELECT id FROM sessions WHERE patient_id = ?)
")->execute([$patientId]);
$pdo->prepare('DELETE FROM sessions WHERE patient_id = ?')->execute([$patientId]);
$pdo->prepare('DELETE FROM patient_progress WHERE patient_id = ?')->execute([$patientId]);
$pdo->prepare('DELETE FROM consents WHERE patient_id = ?')->execute([$patientId]);
$pdo->prepare('DELETE FROM patients WHERE id = ?')->execute([$patientId]);

$pdo->commit();

respond(200, ['message' => 'pasien dan seluruh data terkait berhasil dihapus', 'removed_everywhere' => true]);
