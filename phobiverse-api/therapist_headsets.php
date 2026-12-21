<?php
// Headset milik terapis: daftar, buat (untuk setup USB), simpan kunci hasil pairing, ganti nama, hapus.
// Kunci pairing (HMAC) disimpan terenkripsi AES-256-GCM dengan headset_key_secret (config.local.php).
// POST {action: list|keys|create|save_key|rename|delete, ...}
require 'config.php';
$therapist = authTherapist($pdo);
$tid = (int)$therapist['id'];

$secret = pvHeadsetSecret($pdo);
if (strlen($secret) < 32) respond(503, ['error' => 'headset_key_secret belum diatur di server (minimal 32 karakter)']);
$encKey = hash('sha256', $secret, true);

function encKey(string $plain, string $k): string {
    $iv = random_bytes(12);
    $ct = openssl_encrypt($plain, 'aes-256-gcm', $k, OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $ct);
}
function decKey(string $blob, string $k): ?string {
    $raw = base64_decode($blob, true);
    if ($raw === false || strlen($raw) < 29) return null;
    $out = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $k, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $out === false ? null : $out;
}
function base32Token(int $bytes): string {   // sama dengan RemoteAuth.NewToken di aplikasi headset (huruf besar A-Z2-7)
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bin = random_bytes($bytes); $bits = ''; $out = '';
    foreach (str_split($bin) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    foreach (str_split($bits, 5) as $chunk) $out .= $alpha[bindec(str_pad($chunk, 5, '0'))];
    return $out;
}
function validDeviceId(string $s): bool { return (bool)preg_match('/\A[A-Z2-7]{8,32}\z/', $s); }
function validKey(string $s): bool { return (bool)preg_match('/\A[A-Z2-7]{20,64}\z/', $s); }
function cleanName(string $s): string {
    $s = trim(preg_replace('/\s+/', ' ', strip_tags($s)));
    return mb_substr($s === '' ? 'Headset' : $s, 0, 60);
}

$in = input();
$action = (string)($in['action'] ?? 'list');

if ($action === 'list') {
    $st = $pdo->prepare('SELECT device_id, name, created_at, last_seen FROM therapist_headsets WHERE therapist_id = ? ORDER BY created_at DESC LIMIT 50');
    $st->execute([$tid]);
    respond(200, ['headsets' => $st->fetchAll()]);
}

if ($action === 'keys') {   // semua kunci milik terapis ini, untuk pairing otomatis di browser (tidak disimpan setelah keluar)
    $st = $pdo->prepare('SELECT device_id, key_enc FROM therapist_headsets WHERE therapist_id = ?');
    $st->execute([$tid]);
    $keys = [];
    foreach ($st->fetchAll() as $r) { $k = decKey($r['key_enc'], $encKey); if ($k !== null) $keys[$r['device_id']] = $k; }
    respond(200, ['keys' => (object)$keys]);
}

if ($action === 'create') {   // id + kunci baru untuk di-push ke headset lewat USB; kunci dikembalikan sekali di sini
    $cnt = $pdo->prepare('SELECT COUNT(*) FROM therapist_headsets WHERE therapist_id = ?');
    $cnt->execute([$tid]);
    if ((int)$cnt->fetchColumn() >= 50) respond(409, ['error' => 'jumlah headset sudah maksimal (50)']);
    $deviceId = base32Token(8);
    $key = base32Token(16);
    $name = cleanName((string)($in['name'] ?? ''));
    $pdo->prepare('INSERT INTO therapist_headsets (therapist_id, device_id, name, key_enc) VALUES (?, ?, ?, ?)')
        ->execute([$tid, $deviceId, $name, encKey($key, $encKey)]);
    respond(201, ['device_id' => $deviceId, 'key' => $key, 'name' => $name]);
}

$deviceId = (string)($in['device_id'] ?? '');
if (!validDeviceId($deviceId)) respond(400, ['error' => 'device_id tidak valid']);

if ($action === 'save_key') {   // headset yang sudah dipasangkan (pair.claim lewat kabel/localhost) didaftarkan atau kuncinya diperbarui
    $key = (string)($in['key'] ?? '');
    if (!validKey($key)) respond(400, ['error' => 'kunci tidak valid']);
    $name = cleanName((string)($in['name'] ?? ''));
    $pdo->prepare('
        INSERT INTO therapist_headsets (therapist_id, device_id, name, key_enc, last_seen) VALUES (?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE key_enc = VALUES(key_enc), last_seen = NOW()
    ')->execute([$tid, $deviceId, $name, encKey($key, $encKey)]);
    respond(200, ['message' => 'kunci headset disimpan']);
}

if ($action === 'rename') {
    $pdo->prepare('UPDATE therapist_headsets SET name = ? WHERE therapist_id = ? AND device_id = ?')
        ->execute([cleanName((string)($in['name'] ?? '')), $tid, $deviceId]);
    respond(200, ['message' => 'nama diubah']);
}

if ($action === 'delete') {
    $pdo->prepare('DELETE FROM therapist_headsets WHERE therapist_id = ? AND device_id = ?')->execute([$tid, $deviceId]);
    respond(200, ['message' => 'headset dihapus dari akun']);
}

respond(400, ['error' => 'aksi tidak dikenal']);
