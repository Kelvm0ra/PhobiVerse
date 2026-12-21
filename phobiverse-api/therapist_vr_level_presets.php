<?php
// Semua preset VR tersimpan untuk satu pasien (dipakai untuk mengirim seluruh preset ke headset saat profil dimulai).
require 'config.php';
$therapist = authTherapist($pdo);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method !== 'GET') {
    header('Allow: GET');
    respond(405, ['error' => 'metode tidak diizinkan']);
}

$patientId = filter_var($_GET['patient_id'] ?? null, FILTER_VALIDATE_INT);
if ($patientId === false || $patientId < 1) respond(400, ['error' => 'pasien tidak valid']);

requireTherapistPatient($pdo, (int)$therapist['id'], (int)$patientId);

$stmt = $pdo->prepare("
    SELECT scenario_code, level, settings_json
    FROM therapist_vr_level_settings
    WHERE therapist_id = ? AND patient_id = ?
    ORDER BY scenario_code, level
");
$stmt->execute([(int)$therapist['id'], (int)$patientId]);

$presets = [];
foreach ($stmt->fetchAll() as $row) {
    $settings = json_decode($row['settings_json'], true);
    if (!is_array($settings) || json_last_error() !== JSON_ERROR_NONE) {
        respond(500, ['error' => 'preset tersimpan tidak valid']);
    }
    foreach ($settings as $key => $value) {
        if (!is_string($key) || !is_string($value)) respond(500, ['error' => 'nilai preset tersimpan tidak valid']);
    }
    $presets[] = [
        'scenario' => $row['scenario_code'],
        'level' => (int)$row['level'],
        'settings' => $settings ?: new stdClass(),
    ];
}

respond(200, ['patient_id' => (int)$patientId, 'presets' => $presets]);
