<?php
require 'config.php';
$therapist = authTherapist($pdo);

$pdo->prepare('UPDATE therapists SET api_token = ?, api_token_expires = NULL WHERE id = ?')
    ->execute([hashToken(bin2hex(random_bytes(32))), (int)$therapist['id']]);

respond(200, ['message' => 'berhasil keluar']);
