<?php
require 'config.php';

$in = input();
$username = trim($in['username'] ?? '');
$fullName = trim($in['full_name'] ?? '');
$pin      = (string)($in['pin'] ?? '');

if ($username === '' || $fullName === '' || !preg_match('/^\d{4,6}$/', $pin)) {
    respond(400, ['error' => 'username, full_name, dan pin (4-6 digit) wajib diisi']);
}

// Pendaftaran pasien terbuka: batasi 10 per IP per jam.
$ipBucket = hash('sha256', 'pr:ip:' . clientIp());
throttleGuard($pdo, $ipBucket, 10, 3600);
captchaGuard($pdo, $in, true, $ipBucket);
throttleHit($pdo, $ipBucket);

$cek = $pdo->prepare('SELECT id FROM patients WHERE username = ?');
$cek->execute([$username]);
if ($cek->fetch()) respond(409, ['error' => 'username sudah dipakai']);

$stmt = $pdo->prepare('INSERT INTO patients (username, full_name, pin_hash) VALUES (?, ?, ?)');
$stmt->execute([$username, $fullName, password_hash($pin, PASSWORD_DEFAULT)]);
$patientId = (int)$pdo->lastInsertId();

// Level 1 terbuka untuk enam fobia yang didukung; level 2-3 terkunci.
$pdo->prepare("
    INSERT INTO patient_progress (patient_id, scenario_id, level, status)
    SELECT ?, s.id, l.level, IF(l.level = 1, 'unlocked', 'locked')
    FROM scenarios s CROSS JOIN (SELECT 1 AS level UNION SELECT 2 UNION SELECT 3) l
    WHERE s.code IN (
        'thalassophobia', 'ophidiophobia', 'entomophobia',
        'akrofobia', 'hemophobia', 'claustrophobia'
    )
")->execute([$patientId]);

respond(201, ['patient_id' => $patientId, 'message' => 'registrasi berhasil']);