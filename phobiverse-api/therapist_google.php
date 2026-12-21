<?php
// Masuk / daftar terapis dengan akun Google (termasuk Gmail).
//  - google_sub sudah terhubung        -> masuk
//  - email cocok dengan akun yang ada  -> hubungkan Google ke akun itu (email Google sudah terverifikasi), lalu masuk
//  - belum ada                         -> buat akun baru (hanya bila pendaftaran dibuka)
require 'config.php';
require 'google_auth.php';

$in = input();
$ipBucket = hash('sha256', 'tg:ip:' . clientIp());
throttleGuard($pdo, $ipBucket, 30, 900);

// Token yang ditolak dihitung sebagai percobaan gagal.
$g = verifyGoogleCredential((string)($in['credential'] ?? ''), fn() => throttleHit($pdo, $ipBucket));

$find = $pdo->prepare('SELECT id, full_name, email, google_sub FROM therapists WHERE google_sub = ?');
$find->execute([$g['sub']]);
$t = $find->fetch();

if (!$t) {
    $byMail = $pdo->prepare('SELECT id, full_name, email, google_sub FROM therapists WHERE email = ?');
    $byMail->execute([$g['email']]);
    $t = $byMail->fetch();
    if ($t) {
        if ($t['google_sub'] !== null) respond(409, ['error' => 'email ini sudah terhubung dengan akun Google lain']);
        $pdo->prepare('UPDATE therapists SET google_sub = ? WHERE id = ?')->execute([$g['sub'], $t['id']]);
        $t['google_sub'] = $g['sub'];
    }
}

if (!$t) {
    if (!registrationOpen()) respond(403, ['error' => 'pendaftaran terapis baru ditutup; hubungi administrator']);
    throttleGuard($pdo, hash('sha256', 'tr:ip:' . clientIp()), 10, 3600);
    throttleHit($pdo, hash('sha256', 'tr:ip:' . clientIp()));

    $username = uniqueTherapistUsername($pdo, $g['email']);
    $fullName = $g['name'] !== '' ? mb_substr($g['name'], 0, 100) : $username;
    $unusable = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);   // akun Google tidak punya kata sandi yang bisa ditebak
    try {
        $pdo->prepare('
            INSERT INTO therapists (username, full_name, pin_hash, password_hash, api_token, email, google_sub)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ')->execute([$username, $fullName, $unusable, $unusable, hashToken(bin2hex(random_bytes(32))), $g['email'], $g['sub']]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') respond(409, ['error' => 'akun sudah ada, coba masuk lagi']);
        throw $e;
    }
    $t = ['id' => (int)$pdo->lastInsertId(), 'full_name' => $fullName, 'email' => $g['email'], 'google_sub' => $g['sub']];
}

$token = issueToken($pdo, 'therapists', (int)$t['id'], therapistTokenHours());
respond(200, [
    'full_name' => $t['full_name'],
    'token' => $token,
    'email' => $t['email'] ?? $g['email'],
    'google_linked' => true,
]);
