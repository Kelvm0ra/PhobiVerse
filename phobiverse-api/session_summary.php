<?php
require 'config.php';
$patient = authPatient($pdo);

$sessionId = (int)($_GET['session_id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT s.id AS session_id, sc.code AS scenario, sl.level,
           s.started_at, s.ended_at, s.ended_by, s.peak_arousal, s.recovery_seconds, s.top_trigger, s.level_mastered,
           TIMESTAMPDIFF(SECOND, s.started_at, s.ended_at) AS duration_seconds
    FROM sessions s
    JOIN scenario_levels sl ON sl.id = s.scenario_level_id
    JOIN scenarios sc ON sc.id = sl.scenario_id
    WHERE s.id = ? AND s.patient_id = ?
");
$stmt->execute([$sessionId, $patient['id']]);
$session = $stmt->fetch();
if (!$session) respond(404, ['error' => 'sesi tidak ditemukan']);

$st = $pdo->prepare("
    SELECT t_offset_ms, arousal FROM session_states
    WHERE session_id = ? ORDER BY t_offset_ms
");
$st->execute([$sessionId]);

$ev = $pdo->prepare("
    SELECT event_type, occurred_at FROM session_events
    WHERE session_id = ? ORDER BY occurred_at
");
$ev->execute([$sessionId]);

respond(200, [
    'session' => $session,
    'arousal_curve' => $st->fetchAll(),
    'events' => $ev->fetchAll(),
]);