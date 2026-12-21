<?php
require 'config.php';
$therapist = authTherapist($pdo);

$in = input();
$current = (string)($in['current_password'] ?? '');
$new = (string)($in['new_password'] ?? '');

if (strlen($new) < 8 || strlen($new) > 72) {
    respond(400, ['error' => 'kata sandi baru harus 8-72 byte']);
}

$bucket = hash('sha256', 'tp:user:' . (int)$therapist['id']);
throttleGuard($pdo, $bucket, 5, 900);

$st = $pdo->prepare('SELECT password_hash FROM therapists WHERE id = ?');
$st->execute([(int)$therapist['id']]);
$row = $st->fetch();
if (!$row || !password_verify($current, $row['password_hash'])) {
    throttleHit($pdo, $bucket);
    respond(403, ['error' => 'kata sandi saat ini salah']);
}

$hash = password_hash($new, PASSWORD_DEFAULT);
$pdo->prepare('UPDATE therapists SET password_hash = ?, pin_hash = ? WHERE id = ?')
    ->execute([$hash, $hash, (int)$therapist['id']]);
throttleClear($pdo, $bucket);

// Token baru untuk sesi ini; sesi di perangkat lain otomatis berakhir.
$token = issueToken($pdo, 'therapists', (int)$therapist['id'], therapistTokenHours());
respond(200, ['message' => 'kata sandi diubah', 'token' => $token]);
