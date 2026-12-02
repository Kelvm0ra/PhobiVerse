<?php
require 'config.php';

$in = input();
$username = trim($in['username'] ?? '');
$pin      = (string)($in['pin'] ?? '');

$stmt = $pdo->prepare('SELECT id, full_name, pin_hash FROM patients WHERE username = ?');
$stmt->execute([$username]);
$p = $stmt->fetch();

if (!$p || !password_verify($pin, $p['pin_hash'])) {
    respond(401, ['error' => 'username atau PIN salah']);
}

$token = bin2hex(random_bytes(32));
$pdo->prepare('UPDATE patients SET api_token = ? WHERE id = ?')->execute([$token, $p['id']]);

// Ambil progres per skenario
$prog = $pdo->prepare("
    SELECT sc.code AS scenario, pp.level, pp.status
    FROM patient_progress pp JOIN scenarios sc ON sc.id = pp.scenario_id
    WHERE pp.patient_id = ? ORDER BY sc.id, pp.level
");
$prog->execute([$p['id']]);

respond(200, [
    'patient_id' => (int)$p['id'],
    'full_name'  => $p['full_name'],
    'token'      => $token,
    'progress'   => $prog->fetchAll(),
]);