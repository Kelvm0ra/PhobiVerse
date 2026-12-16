<?php
require 'config.php';
$therapist = authTherapist($pdo);

$pid = (int)($_GET['patient_id'] ?? 0);
requireTherapistPatient($pdo, (int)$therapist['id'], $pid);

$p = $pdo->prepare('SELECT id, full_name, therapy_stage FROM patients WHERE id = ?');
$p->execute([$pid]);
$patient = $p->fetch();
if (!$patient) respond(404, ['error' => 'pasien tidak ditemukan']);

$intakeStmt = $pdo->prepare("
    SELECT symptoms, onset, symptom_triggers, impact, intake_notes, created_at
    FROM therapist_patients
    WHERE therapist_id = ? AND patient_id = ?
");
$intakeStmt->execute([(int)$therapist['id'], $pid]);
$intake = $intakeStmt->fetch();

$phobiaStmt = $pdo->prepare("
    SELECT scenario_code
    FROM therapist_patient_phobias
    WHERE therapist_id = ? AND patient_id = ?
    ORDER BY scenario_code
");
$phobiaStmt->execute([(int)$therapist['id'], $pid]);
$phobias = array_column($phobiaStmt->fetchAll(), 'scenario_code');

$consentStmt = $pdo->prepare("
    SELECT consented_at, share_with_therapist, screening_answers
    FROM consents WHERE patient_id = ?
    ORDER BY consented_at DESC LIMIT 1
");
$consentStmt->execute([$pid]);
$consent = $consentStmt->fetch() ?: null;
$canViewVr = $consent && (int)$consent['share_with_therapist'] === 1;
if ($consent) {
    $consent['screening_answers'] = $consent['screening_answers']
        ? json_decode($consent['screening_answers'], true) : null;
}

$sessions = [];
// Level unlock state is set by the therapist, so it is always returned to a linked therapist.
// Session data below stays behind the patient's sharing consent.
$pr = $pdo->prepare("
SELECT sc.code AS scenario, pp.level, pp.status, pp.mastered_at
FROM patient_progress pp JOIN scenarios sc ON sc.id = pp.scenario_id
WHERE pp.patient_id = ? ORDER BY sc.id, pp.level
");
$pr->execute([$pid]);
$progress = $pr->fetchAll();

if ($canViewVr) {
    $ss = $pdo->prepare("
    SELECT s.id AS session_id, sc.code AS scenario, sl.level, s.therapy_stage,
           s.started_at, s.ended_by, s.peak_arousal, s.recovery_seconds,
           s.top_trigger, s.level_mastered,
           TIMESTAMPDIFF(SECOND, s.started_at, s.ended_at) AS duration_seconds
    FROM sessions s
    JOIN scenario_levels sl ON sl.id = s.scenario_level_id
    JOIN scenarios sc ON sc.id = sl.scenario_id
    WHERE s.patient_id = ? AND s.ended_at IS NOT NULL
    ORDER BY s.started_at DESC LIMIT 100
");
    $ss->execute([$pid]);
    $sessions = $ss->fetchAll();
}

$therapyStmt = $pdo->prepare("
    SELECT id AS session_id, session_at, uses_vr, vr_consent, therapy_stage,
           suds_pre, suds_peak, suds_post, notes
    FROM therapist_sessions
    WHERE therapist_id = ? AND patient_id = ?
    ORDER BY session_at DESC LIMIT 100
");
$therapyStmt->execute([(int)$therapist['id'], $pid]);

respond(200, [
    'patient' => $patient,
    'intake' => $intake,
    'phobias' => $phobias,
    'consent' => $consent,
    'progress' => $progress,
    'sessions' => $sessions,
    'therapy_sessions' => $therapyStmt->fetchAll(),
]);