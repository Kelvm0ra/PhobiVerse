<?php
require 'config.php';

$in = input();
$username = trim($in['username'] ?? '');
$pin      = (string)($in['pin'] ?? '');

$buckets = loginGuard($pdo, 'pl', $username);
captchaGuard($pdo, $in, loginNeedsCaptcha($pdo, $buckets), $buckets[1]);

$stmt = $pdo->prepare('SELECT id, full_name, pin_hash FROM patients WHERE username = ?');
$stmt->execute([$username]);
$p = $stmt->fetch();

if (!password_verify($pin, $p['pin_hash'] ?? password_hash('dummy', PASSWORD_DEFAULT)) || !$p) {
    foreach ($buckets as $b) throttleHit($pdo, $b);
    respond(401, ['error' => 'username atau PIN salah']);
}

throttleClear($pdo, $buckets[0]);
$token = issueToken($pdo, 'patients', (int)$p['id'], 24 * 7);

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