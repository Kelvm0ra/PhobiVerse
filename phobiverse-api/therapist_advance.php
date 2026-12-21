<?php
require 'config.php';
$therapist = authTherapist($pdo);

$in   = input();
$pid  = (int)($in['patient_id'] ?? 0);
$code = $in['scenario'] ?? '';

requireTherapistPatient($pdo, (int)$therapist['id'], $pid);
// Unlocking levels is the therapist's own gating, so it does not need the patient's data-sharing consent.

$pdo->beginTransaction();

$f = $pdo->prepare("
    SELECT pp.scenario_id, pp.level
    FROM patient_progress pp JOIN scenarios sc ON sc.id = pp.scenario_id
    WHERE pp.patient_id = ? AND sc.code = ? AND pp.status = 'locked'
    ORDER BY pp.level LIMIT 1 FOR UPDATE
");
$f->execute([$pid, $code]);
$next = $f->fetch();

if (!$next) {
    $pdo->rollBack();
    respond(409, ['error' => 'semua level sudah terbuka']);
}

$pdo->prepare("
    UPDATE patient_progress
    SET status = 'unlocked'
    WHERE patient_id = ? AND scenario_id = ? AND level = ? AND status = 'locked'
")->execute([$pid, $next['scenario_id'], $next['level']]);
$pdo->commit();

respond(200, ['message' => 'level dibuka', 'scenario' => $code, 'level' => (int)$next['level']]);