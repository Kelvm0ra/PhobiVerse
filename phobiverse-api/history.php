<?php
require 'config.php';
$patient = authPatient($pdo);

$code = $_GET['scenario'] ?? null;

$sql = "
    SELECT s.id AS session_id, sc.code AS scenario, sl.level,
           s.started_at, s.ended_at, s.ended_by,
           s.peak_arousal, s.recovery_seconds, s.top_trigger, s.level_mastered,
           TIMESTAMPDIFF(SECOND, s.started_at, s.ended_at) AS duration_seconds
    FROM sessions s
    JOIN scenario_levels sl ON sl.id = s.scenario_level_id
    JOIN scenarios sc ON sc.id = sl.scenario_id
    WHERE s.patient_id = ? AND s.ended_at IS NOT NULL
";
$params = [$patient['id']];
if ($code) {
    $sql .= " AND sc.code = ?";
    $params[] = $code;
}
$sql .= " ORDER BY s.started_at DESC LIMIT 50";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

respond(200, ['sessions' => $stmt->fetchAll()]);