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

if ($patientId === false || $patientId < 1) respond(400, ['error' => 'pasien tidak valid']);
if (!in_array($scenario, ['akrofobia', 'araknofobia'], true)) {
    respond(400, ['error' => 'fobia tidak valid']);
}

requireTherapistPatient($pdo, (int)$therapist['id'], (int)$patientId);

$defaults = [
    'akrofobia' => [
        'exposure_level' => 1,
        'height_m' => 1.0,
        'edge_distance_m' => 10.0,
        'spider_size_cm' => null,
        'spider_count' => null,
        'spider_distance_cm' => null,
        'visibility' => 'clear',
        'weather' => 'calm',
        'spider_movement' => null,
    ],
    'araknofobia' => [
        'exposure_level' => 1,
        'height_m' => null,
        'edge_distance_m' => null,
        'spider_size_cm' => 1.0,
        'spider_count' => 1,
        'spider_distance_cm' => 500,
        'visibility' => 'clear',
        'weather' => null,
        'spider_movement' => 'still',
    ],
];

if ($method === 'GET') {
    $stmt = $pdo->prepare("
        SELECT exposure_level, height_m, edge_distance_m, spider_size_cm,
               spider_count, spider_distance_cm, visibility, weather, spider_movement
        FROM therapist_vr_settings
        WHERE therapist_id = ? AND patient_id = ? AND scenario_code = ?
    ");
    $stmt->execute([(int)$therapist['id'], (int)$patientId, $scenario]);
    $row = $stmt->fetch();
    $settings = $defaults[$scenario];
    if ($row) {
        foreach ($settings as $field => $value) {
            if ($row[$field] !== null) $settings[$field] = $row[$field];
        }
    }

    respond(200, ['settings' => $settings, 'saved' => (bool)$row]);
}

$number = static function (string $field, float $min, float $max, bool $integer = false) use ($in) {
    $value = $in[$field] ?? null;
    if (!is_numeric($value)) {
        respond(400, ['error' => $field . ' harus berupa angka']);
    }
    $value = (float)$value;
    if ($value < $min || $value > $max || ($integer && floor($value) !== $value)) {
        respond(400, ['error' => $field . ' di luar rentang yang diizinkan']);
    }
    return $integer ? (int)$value : $value;
};

$exposureLevel = $number('exposure_level', 1, 5, true);
$visibility = $in['visibility'] ?? '';
if (!in_array($visibility, ['clear', 'hazy'], true)) {
    respond(400, ['error' => 'visibilitas tidak valid']);
}

$height = null;
$edgeDistance = null;
$spiderSize = null;
$spiderCount = null;
$spiderDistance = null;
$weather = null;
$spiderMovement = null;

if ($scenario === 'akrofobia') {
    $height = $number('height_m', 1, 50);
    $edgeDistance = $number('edge_distance_m', 0.5, 10);
    if (abs(($height * 2) - round($height * 2)) > 0.000001 ||
        abs(($edgeDistance * 2) - round($edgeDistance * 2)) > 0.000001) {
        respond(400, ['error' => 'ketinggian dan jarak tepi harus bertahap 0,5 meter']);
    }
    $weather = $in['weather'] ?? '';
    if (!in_array($weather, ['calm', 'light_wind'], true)) {
        respond(400, ['error' => 'cuaca tidak valid']);
    }
} else {
    $spiderSize = $number('spider_size_cm', 1, 30, true);
    $spiderCount = $number('spider_count', 1, 10, true);
    $spiderDistance = $number('spider_distance_cm', 10, 500, true);
    if ($spiderDistance % 10 !== 0) {
        respond(400, ['error' => 'jarak laba-laba harus bertahap 10 cm']);
    }
    $spiderMovement = $in['spider_movement'] ?? '';
    if (!in_array($spiderMovement, ['still', 'slow', 'moderate', 'fast'], true)) {
        respond(400, ['error' => 'gerakan laba-laba tidak valid']);
    }
}

$stmt = $pdo->prepare("
    INSERT INTO therapist_vr_settings
        (therapist_id, patient_id, scenario_code, exposure_level, height_m, edge_distance_m,
         spider_size_cm, spider_count, spider_distance_cm, visibility, weather, spider_movement)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        exposure_level = VALUES(exposure_level),
        height_m = VALUES(height_m),
        edge_distance_m = VALUES(edge_distance_m),
        spider_size_cm = VALUES(spider_size_cm),
        spider_count = VALUES(spider_count),
        spider_distance_cm = VALUES(spider_distance_cm),
        visibility = VALUES(visibility),
        weather = VALUES(weather),
        spider_movement = VALUES(spider_movement)
");
$stmt->execute([
    (int)$therapist['id'],
    (int)$patientId,
    $scenario,
    $exposureLevel,
    $height,
    $edgeDistance,
    $spiderSize,
    $spiderCount,
    $spiderDistance,
    $visibility,
    $weather,
    $spiderMovement,
]);

respond(200, [
    'message' => 'preset tersimpan',
    'settings' => [
        'exposure_level' => $exposureLevel,
        'height_m' => $height,
        'edge_distance_m' => $edgeDistance,
        'spider_size_cm' => $spiderSize,
        'spider_count' => $spiderCount,
        'spider_distance_cm' => $spiderDistance,
        'visibility' => $visibility,
        'weather' => $weather,
        'spider_movement' => $spiderMovement,
    ],
]);
