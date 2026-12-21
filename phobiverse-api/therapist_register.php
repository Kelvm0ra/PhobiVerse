<?php
require 'config.php';

if (!registrationOpen()) {
    respond(403, ['error' => 'pendaftaran terapis baru ditutup; hubungi administrator']);
}

$in = input();
$username = trim((string)($in['username'] ?? ''));
$password = (string)($in['password'] ?? '');

if (!preg_match('/\A[A-Za-z0-9._-]{3,50}\z/', $username)) {
    respond(400, ['error' => 'username harus 3-50 karakter: huruf, angka, titik, _ atau -']);
}

if (strlen($password) < 8 || strlen($password) > 72) {
    respond(400, ['error' => 'kata sandi harus 8-72 byte']);
}

// Batas pendaftaran: 10 akun baru per IP per jam (setiap permintaan dihitung).
$ipBucket = hash('sha256', 'tr:ip:' . clientIp());
throttleGuard($pdo, $ipBucket, 10, 3600);
captchaGuard($pdo, $in, true, $ipBucket);   // pendaftaran selalu butuh verifikasi bot
throttleHit($pdo, $ipBucket);

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare('
        INSERT INTO therapists (username, full_name, pin_hash, password_hash, api_token)
        VALUES (?, ?, ?, ?, ?)
    ');
    // api_token sementara (hash acak, tanpa kedaluwarsa = tidak berlaku); token asli diterbitkan di bawah.
    $stmt->execute([$username, $username, $passwordHash, $passwordHash, hashToken(bin2hex(random_bytes(32)))]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        respond(409, ['error' => 'username sudah digunakan']);
    }
    throw $e;
}
$token = issueToken($pdo, 'therapists', (int)$pdo->lastInsertId(), therapistTokenHours());

respond(201, ['full_name' => $username, 'token' => $token, 'email' => null, 'google_linked' => false]);
