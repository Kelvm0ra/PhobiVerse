<?php
require 'config.php';

$in = input();
$username = trim($in['username'] ?? '');
$password = (string)($in['password'] ?? $in['pin'] ?? '');

$stmt = $pdo->prepare('SELECT id, full_name, password_hash, pin_hash FROM therapists WHERE username = ?');
$stmt->execute([$username]);
$t = $stmt->fetch();

if (!$t || !password_verify($password, $t['password_hash'])) {
    respond(401, ['error' => 'username atau kata sandi salah']);
}

$token = bin2hex(random_bytes(32));
$pdo->prepare('UPDATE therapists SET api_token = ? WHERE id = ?')->execute([$token, $t['id']]);

respond(200, ['full_name' => $t['full_name'], 'token' => $token]);