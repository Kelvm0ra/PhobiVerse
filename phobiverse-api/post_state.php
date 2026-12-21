<?php
require 'config.php';
$patient = authPatient($pdo);

$in        = input();
$sessionId = (int)($in['session_id'] ?? 0);
$states    = $in['states'] ?? [];

if (!is_array($states) || count($states) === 0) {
    respond(400, ['error' => 'states kosong']);
}
if (count($states) > 500) {
    respond(413, ['error' => 'terlalu banyak states (maksimal 500 per permintaan)']);
}

// Validasi semua entri sebelum menulis apa pun; field opsional boleh kosong/null.
$numericFields = ['t_offset_ms', 'level', 'trigger_distance', 'trigger_visibility', 'exposure_seconds', 'arousal'];
foreach ($states as $s) {
    if (!is_array($s)) respond(400, ['error' => 'format state tidak valid']);
    foreach ($numericFields as $f) {
        if (isset($s[$f]) && (!is_numeric($s[$f]) || !is_finite((float)$s[$f]))) {
            respond(400, ['error' => 'field state harus berupa angka: ' . $f]);
        }
    }
}

$cek = $pdo->prepare('SELECT ended_at FROM sessions WHERE id = ? AND patient_id = ?');
$cek->execute([$sessionId, $patient['id']]);
$sess = $cek->fetch();
if (!$sess) respond(404, ['error' => 'sesi tidak ditemukan']);
if ($sess['ended_at'] !== null) respond(409, ['error' => 'sesi sudah berakhir']);

$ins = $pdo->prepare("
    INSERT INTO session_states
      (session_id, t_offset_ms, level, trigger_distance, trigger_visibility, exposure_seconds, arousal)
    VALUES (?, ?, ?, ?, ?, ?, ?)
");

$pdo->beginTransaction();
foreach ($states as $s) {
    $arousal = max(0, min(1, (float)($s['arousal'] ?? 0)));
    $ins->execute([
        $sessionId,
        (int)($s['t_offset_ms'] ?? 0),
        (int)($s['level'] ?? 1),
        $s['trigger_distance'] ?? null,
        $s['trigger_visibility'] ?? null,
        $s['exposure_seconds'] ?? null,
        $arousal,
    ]);
}
$pdo->commit();

respond(200, ['saved' => count($states)]);