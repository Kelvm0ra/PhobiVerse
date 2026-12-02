<?php
require 'config.php';

$in = input();
$username = trim((string)($in['username'] ?? ''));
$password = (string)($in['password'] ?? '');

if (!preg_match('/\A[A-Za-z0-9._-]{3,50}\z/', $username)) {
    respond(400, ['error' => 'username harus 3-50 karakter: huruf, angka, titik, _ atau -']);
}

if (strlen($password) < 8 || strlen($password) > 72) {
    respond(400, ['error' => 'kata sandi harus 8-72 byte']);
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);
$token = bin2hex(random_bytes(32));

try {
    $stmt = $pdo->prepare('
        INSERT INTO therapists (username, full_name, pin_hash, password_hash, api_token)
        VALUES (?, ?, ?, ?, ?)
    ');
    $stmt->execute([$username, $username, $passwordHash, $passwordHash, $token]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        respond(409, ['error' => 'username sudah digunakan']);
    }
    throw $e;
}

respond(201, ['full_name' => $username, 'token' => $token]);
