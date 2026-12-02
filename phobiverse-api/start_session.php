<?php
require 'config.php';
$patient = authPatient($pdo);
$c = $pdo->prepare('SELECT 1 FROM consents WHERE patient_id = ? LIMIT 1');
$c->execute([$patient['id']]);
if (!$c->fetch()) {
    respond(403, ['error' => 'consent belum diberikan']);
}

$in    = input();
$code  = $in['scenario'] ?? '';
$level = (int)($in['level'] ?? 0);

$stmt = $pdo->prepare("
    SELECT sl.id AS scenario_level_id, sl.asset_url, pp.status
    FROM scenario_levels sl
    JOIN scenarios s ON s.id = sl.scenario_id
    JOIN patient_progress pp
      ON pp.scenario_id = s.id AND pp.level = sl.level AND pp.patient_id = ?
    WHERE s.code = ? AND sl.level = ?
");
$stmt->execute([$patient['id'], $code, $level]);
$row = $stmt->fetch();

if (!$row) respond(404, ['error' => 'skenario/level tidak ditemukan']);
if ($row['status'] === 'locked') respond(403, ['error' => 'level masih terkunci']);

$stageStmt = $pdo->prepare('SELECT therapy_stage FROM patients WHERE id = ?');
$stageStmt->execute([$patient['id']]);
$therapyStage = $stageStmt->fetchColumn();
if ($therapyStage === false) respond(404, ['error' => 'pasien tidak ditemukan']);

$pdo->prepare('INSERT INTO sessions (patient_id, scenario_level_id, therapy_stage) VALUES (?, ?, ?)')
    ->execute([$patient['id'], $row['scenario_level_id'], (int)$therapyStage]);

respond(201, [
    'session_id' => (int)$pdo->lastInsertId(),
    'asset_url'  => $row['asset_url'],
]);

