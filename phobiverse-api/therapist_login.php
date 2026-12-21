<?php
require 'config.php';

$in = input();
$username = trim((string)($in['username'] ?? ''));
$password = (string)($in['password'] ?? $in['pin'] ?? '');

// Batas percobaan: 5 gagal per username dan 30 per IP dalam 15 menit.
$buckets = loginGuard($pdo, 'tl', $username);
captchaGuard($pdo, $in, loginNeedsCaptcha($pdo, $buckets), $buckets[1]);

$stmt = $pdo->prepare('SELECT id, full_name, password_hash, email, google_sub FROM therapists WHERE username = ?');
$stmt->execute([$username]);
$t = $stmt->fetch();

// Selalu jalankan password_verify (hash tiruan bila username tidak ada) agar waktu respons tidak membocorkan username.
$hash = $t['password_hash'] ?? password_hash('dummy', PASSWORD_DEFAULT);
$ok = password_verify($password, $hash) && $t;

if (!$ok) {
    foreach ($buckets as $b) throttleHit($pdo, $b);
    respond(401, ['error' => 'username atau kata sandi salah']);
}

throttleClear($pdo, $buckets[0]);
$token = issueToken($pdo, 'therapists', (int)$t['id'], therapistTokenHours());

respond(200, [
    'full_name' => $t['full_name'],
    'token' => $token,
    'email' => $t['email'],
    'google_linked' => $t['google_sub'] !== null,
]);
