<?php
// Hubungkan akun Google ke akun terapis yang sedang masuk (supaya bisa masuk dengan Google berikutnya).
require 'config.php';
require 'google_auth.php';
$therapist = authTherapist($pdo);

$in = input();
$g = verifyGoogleCredential((string)($in['credential'] ?? ''));

$use = $pdo->prepare('SELECT id FROM therapists WHERE (google_sub = ? OR email = ?) AND id <> ?');
$use->execute([$g['sub'], $g['email'], (int)$therapist['id']]);
if ($use->fetch()) respond(409, ['error' => 'akun Google ini sudah dipakai terapis lain']);

$pdo->prepare('UPDATE therapists SET google_sub = ?, email = ? WHERE id = ?')
    ->execute([$g['sub'], $g['email'], (int)$therapist['id']]);

respond(200, ['message' => 'akun Google terhubung', 'email' => $g['email'], 'google_linked' => true]);
