<?php
// Verifikasi ID token Google (Sign in with Google) lewat endpoint tokeninfo Google.
// Diperlukan google_client_id di config.local.php (atau PV_GOOGLE_CLIENT_ID).

function verifyGoogleCredential(string $credential, ?callable $onReject = null): array {
    $reject = function (int $code, string $msg) use ($onReject): void {
        if ($onReject) $onReject();
        respond($code, ['error' => $msg]);
    };
    $clientId = (string)pvConf('google_client_id', '');
    if ($clientId === '') respond(503, ['error' => 'masuk dengan Google belum diaktifkan di server']);
    if ($credential === '' || strlen($credential) > 4096 || !preg_match('/\A[\w-]+\.[\w-]+\.[\w-]+\z/', $credential)) {
        $reject(400, 'token Google tidak valid');
    }

    $url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($credential);
    $body = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 5]);
        $body = curl_exec($ch);
        curl_close($ch);
    } else {
        $body = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 8]]));
    }
    $info = is_string($body) ? json_decode($body, true) : null;
    if (!is_array($info) || isset($info['error']) || empty($info['sub'])) {
        $reject(401, 'token Google tidak valid atau kedaluwarsa');
    }

    $issuerOk = in_array($info['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true);
    $emailVerified = ($info['email_verified'] ?? '') === 'true' || ($info['email_verified'] ?? false) === true;
    if (($info['aud'] ?? '') !== $clientId || !$issuerOk || (int)($info['exp'] ?? 0) < time() || !$emailVerified || empty($info['email'])) {
        $reject(401, 'akun Google ditolak (token tidak cocok atau email belum terverifikasi)');
    }

    $email = strtolower((string)$info['email']);
    $allowed = array_filter(array_map('trim', explode(',', strtolower((string)pvConf('google_allowed_domains', '')))));
    if ($allowed && !in_array(substr(strrchr($email, '@'), 1), $allowed, true)) {
        $reject(403, 'domain email ini tidak diizinkan');
    }

    return [
        'sub' => (string)$info['sub'],
        'email' => $email,
        'name' => trim((string)($info['name'] ?? '')),
    ];
}

// Username unik dari bagian lokal email (3-50 karakter, hanya A-Za-z0-9._-).
function uniqueTherapistUsername(PDO $pdo, string $email): string {
    $base = preg_replace('/[^A-Za-z0-9._-]/', '', strstr($email, '@', true)) ?: 'terapis';
    $base = substr(str_pad($base, 3, '_'), 0, 40);
    $cek = $pdo->prepare('SELECT 1 FROM therapists WHERE username = ?');
    $name = $base;
    for ($i = 0; $i < 20; $i++) {
        $cek->execute([$name]);
        if (!$cek->fetch()) return $name;
        $name = $base . random_int(100, 99999);
    }
    return $base . bin2hex(random_bytes(4));
}
