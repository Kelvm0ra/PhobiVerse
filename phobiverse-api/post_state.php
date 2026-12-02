<?php
require 'config.php';
$patient = authPatient($pdo);

$in        = input();
$sessionId = (int)($in['session_id'] ?? 0);
$states    = $in['states'] ?? [];

if (!is_array($states) || count($states) === 0) {
    respond(400, ['error' => 'states kosong']);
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