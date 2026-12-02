<?php
require 'config.php';
$patient = authPatient($pdo);

// Ambang arousal yang dianggap "kembali tenang". Sesuaikan bersama Mathew/psikolog.
const BASELINE_AROUSAL = 0.25;

function hitungRingkasan(PDO $pdo, int $sessionId): array {
    $st = $pdo->prepare("
        SELECT t_offset_ms, trigger_distance, trigger_visibility, arousal
        FROM session_states WHERE session_id = ? ORDER BY t_offset_ms, id
    ");
    $st->execute([$sessionId]);
    $rows = $st->fetchAll();
    if (count($rows) === 0) {
        return ['peak' => null, 'recovery' => null, 'trigger' => null];
    }

    // Titik arousal puncak
    $peakIdx = 0;
    foreach ($rows as $i => $r) {
        if ((float)$r['arousal'] > (float)$rows[$peakIdx]['arousal']) $peakIdx = $i;
    }
    $peak = (float)$rows[$peakIdx]['arousal'];

    // recovery_seconds: dari puncak sampai arousal pertama yang <= baseline
    $recovery = null;
    if ($peak <= BASELINE_AROUSAL) {
        $recovery = 0; // arousal tidak pernah naik di atas baseline
    } else {
        for ($i = $peakIdx + 1; $i < count($rows); $i++) {
            if ((float)$rows[$i]['arousal'] <= BASELINE_AROUSAL) {
                $recovery = (int)round(($rows[$i]['t_offset_ms'] - $rows[$peakIdx]['t_offset_ms']) / 1000);
                break;
            }
        }
        // Kalau tidak pernah kembali tenang, recovery tetap NULL
    }

    // top_trigger: faktor yang berubah paling besar saat lonjakan arousal terbesar
    $bestJump = 0.0;
    $bestIdx = null;
    for ($i = 1; $i < count($rows); $i++) {
        $jump = (float)$rows[$i]['arousal'] - (float)$rows[$i - 1]['arousal'];
        if ($jump > $bestJump) { $bestJump = $jump; $bestIdx = $i; }
    }
    $trigger = null;
    if ($bestIdx !== null) {
        $prev = $rows[$bestIdx - 1];
        $cur  = $rows[$bestIdx];

        $distDrop = 0.0;
        if ($prev['trigger_distance'] !== null && $cur['trigger_distance'] !== null
            && (float)$prev['trigger_distance'] > 0) {
            $distDrop = ((float)$prev['trigger_distance'] - (float)$cur['trigger_distance'])
                        / (float)$prev['trigger_distance'];
        }
        $visRise = 0.0;
        if ($prev['trigger_visibility'] !== null && $cur['trigger_visibility'] !== null) {
            $visRise = (float)$cur['trigger_visibility'] - (float)$prev['trigger_visibility'];
        }

        if ($distDrop <= 0 && $visRise <= 0) $trigger = 'durasi_paparan';
        else $trigger = ($distDrop >= $visRise) ? 'jarak_dekat' : 'terlihat_jelas';
    }

    return ['peak' => $peak, 'recovery' => $recovery, 'trigger' => $trigger];
}

$in        = input();
$sessionId = (int)($in['session_id'] ?? 0);
$endedBy   = $in['ended_by'] ?? 'normal';
$mastered  = !empty($in['mastered']) && $endedBy === 'normal';

if (!in_array($endedBy, ['normal', 'panic'], true)) {
    respond(400, ['error' => 'ended_by harus normal atau panic']);
}

$cek = $pdo->prepare("
    SELECT s.ended_at, sl.scenario_id, sl.level
    FROM sessions s JOIN scenario_levels sl ON sl.id = s.scenario_level_id
    WHERE s.id = ? AND s.patient_id = ?
");
$cek->execute([$sessionId, $patient['id']]);
$sess = $cek->fetch();
if (!$sess) respond(404, ['error' => 'sesi tidak ditemukan']);
if ($sess['ended_at'] !== null) respond(409, ['error' => 'sesi sudah berakhir']);

$ring = hitungRingkasan($pdo, $sessionId);

$pdo->beginTransaction();

$pdo->prepare("
    UPDATE sessions
    SET ended_at = NOW(), ended_by = ?, peak_arousal = ?,
        recovery_seconds = ?, top_trigger = ?, level_mastered = ?
    WHERE id = ?
")->execute([$endedBy, $ring['peak'], $ring['recovery'], $ring['trigger'], $mastered ? 1 : 0, $sessionId]);

if ($mastered) {
    $pdo->prepare("
        UPDATE patient_progress SET status = 'mastered', mastered_at = NOW()
        WHERE patient_id = ? AND scenario_id = ? AND level = ?
    ")->execute([$patient['id'], $sess['scenario_id'], $sess['level']]);

    $pdo->prepare("
        UPDATE patient_progress SET status = 'unlocked'
        WHERE patient_id = ? AND scenario_id = ? AND level = ? AND status = 'locked'
    ")->execute([$patient['id'], $sess['scenario_id'], $sess['level'] + 1]);
}

$pdo->commit();

$sum = $pdo->prepare("
    SELECT id AS session_id, ended_by, peak_arousal, recovery_seconds, top_trigger,
           level_mastered, TIMESTAMPDIFF(SECOND, started_at, ended_at) AS duration_seconds
    FROM sessions WHERE id = ?
");
$sum->execute([$sessionId]);
respond(200, $sum->fetch());