<?php
require 'config.php';
$patient = authPatient($pdo);

$in        = input();
$sessionId = (int)($in['session_id'] ?? 0);
$type      = $in['event_type'] ?? '';

if (!in_array($type, ['panic', 'repeat', 'level_down', 'level_up'], true)) {
    respond(400, ['error' => 'event_type tidak valid']);
}

$cek = $pdo->prepare('SELECT id FROM sessions WHERE id = ? AND patient_id = ?');
$cek->execute([$sessionId, $patient['id']]);
if (!$cek->fetch()) respond(404, ['error' => 'sesi tidak ditemukan']);

$pdo->prepare('INSERT INTO session_events (session_id, event_type) VALUES (?, ?)')
    ->execute([$sessionId, $type]);

respond(201, ['message' => 'event tercatat']);