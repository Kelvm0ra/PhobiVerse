<?php
require 'config.php';
$therapist = authTherapist($pdo);
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    respond(405, ['error' => 'metode tidak diizinkan']);
}

$in = $method === 'POST' ? input() : $_GET;
$patientId = filter_var($in['patient_id'] ?? null, FILTER_VALIDATE_INT);
$scenario = $in['scenario'] ?? '';
$scenarioMap = [
    'global' => 'global',
    'thalassophobia' => 'thalassophobia',
    'ophidiophobia' => 'ophidiophobia',
    'entomophobia' => 'entomophobia',
    'akrofobia' => 'acrophobia',
    'hemophobia' => 'hemophobia',
    'claustrophobia' => 'claustrophobia',
];

if ($patientId === false || $patientId < 1) respond(400, ['error' => 'pasien tidak valid']);
if (!is_string($scenario) || !isset($scenarioMap[$scenario])) {
    respond(400, ['error' => 'fobia tidak valid']);
}

$level = filter_var($in['level'] ?? null, FILTER_VALIDATE_INT);
if ($scenario === 'global') {
    if ($level !== 0) respond(400, ['error' => 'level pengaturan umum harus 0']);
} elseif ($level === false || $level < 1 || $level > 3) {
    respond(400, ['error' => 'level harus antara 1 dan 3']);
}

requireTherapistPatient($pdo, (int)$therapist['id'], (int)$patientId);

$catalogPath = __DIR__ . '/vr_features.json';
if (!is_file($catalogPath)) respond(500, ['error' => 'katalog fitur VR tidak ditemukan']);
$catalogJson = file_get_contents($catalogPath);
if ($catalogJson === false) respond(500, ['error' => 'katalog fitur VR tidak dapat dibaca']);
$catalog = json_decode($catalogJson, true);
if (!is_array($catalog) || json_last_error() !== JSON_ERROR_NONE) {
    respond(500, ['error' => 'katalog fitur VR tidak valid']);
}

if ($scenario === 'global') {
    $groups = $catalog['globalSettings'] ?? [];
} else {
    $featureId = $scenarioMap[$scenario];
    $groups = [];
    foreach ($catalog['phobias'] ?? [] as $phobia) {
        if ($phobia['id'] !== $featureId) continue;
        foreach ($phobia['levels'] ?? [] as $featureLevel) {
            if ((int)$featureLevel['level'] === (int)$level) {
                $groups = $featureLevel['settings'] ?? [];
                break 2;
            }
        }
    }
}

if (!is_array($groups) || !$groups) {
    respond(404, ['error' => 'pengaturan untuk fobia dan level tersebut tidak ditemukan']);
}

$definitions = [];
foreach ($groups as $group) {
    foreach ($group['options'] ?? [] as $option) {
        $key = $group['group'] . '.' . $option['key'];
        $values = $option['values'] ?? [];
        $default = $option['defaultValue'] ?? null;
        if (isset($definitions[$key]) || !is_array($values) || !is_string($default) ||
            !in_array($default, $values, true)) {
            respond(500, ['error' => 'definisi pengaturan VR tidak valid']);
        }
        $definitions[$key] = ['values' => $values, 'default' => $default];
    }
}

$stmt = $pdo->prepare("
    SELECT settings_json
    FROM therapist_vr_level_settings
    WHERE therapist_id = ? AND patient_id = ? AND scenario_code = ? AND level = ?
");
$stmt->execute([(int)$therapist['id'], (int)$patientId, $scenario, (int)$level]);
$row = $stmt->fetch();
$settings = [];
foreach ($definitions as $key => $definition) {
    $settings[$key] = $definition['default'];
}

if ($row) {
    $stored = json_decode($row['settings_json'], true);
    if (!is_array($stored) || json_last_error() !== JSON_ERROR_NONE) {
        respond(500, ['error' => 'preset tersimpan tidak valid']);
    }
    // Toleran: kunci/nilai tersimpan yang sudah tidak dikenal (katalog berubah) dilewati,
    // dan pengaturan itu kembali ke nilai default.
    foreach ($stored as $key => $value) {
        if (!isset($definitions[$key]) || !is_string($value) ||
            !in_array($value, $definitions[$key]['values'], true)) {
            continue;
        }
        $settings[$key] = $value;
    }
}

if ($method === 'GET') {
    respond(200, [
        'scenario' => $scenario,
        'level' => (int)$level,
        'settings' => $settings,
        'saved' => (bool)$row,
    ]);
}

$submitted = $in['settings'] ?? null;
if (!is_array($submitted) || !$submitted) {
    respond(400, ['error' => 'pengaturan level wajib dikirim']);
}

foreach ($submitted as $key => $value) {
    if (!isset($definitions[$key])) {
        respond(400, ['error' => 'pengaturan tidak dikenal']);
    }
    if (!is_string($value) || !in_array($value, $definitions[$key]['values'], true)) {
        respond(400, ['error' => 'nilai pengaturan tidak valid untuk ' . $key]);
    }
}
// Pengaturan yang tidak dikirim (mis. opsi baru di katalog) diisi nilai default.
foreach ($definitions as $key => $definition) {
    if (!array_key_exists($key, $submitted)) {
        $submitted[$key] = $definition['default'];
    }
}

$settingsJson = json_encode($submitted, JSON_UNESCAPED_UNICODE);
if ($settingsJson === false) respond(500, ['error' => 'preset tidak dapat disimpan']);

$stmt = $pdo->prepare("
    INSERT INTO therapist_vr_level_settings
        (therapist_id, patient_id, scenario_code, level, settings_json)
    VALUES (?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE settings_json = VALUES(settings_json)
");
$stmt->execute([(int)$therapist['id'], (int)$patientId, $scenario, (int)$level, $settingsJson]);

respond(200, [
    'message' => 'preset tersimpan',
    'scenario' => $scenario,
    'level' => (int)$level,
    'settings' => $submitted,
    'saved' => true,
]);
