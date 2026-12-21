<?php
// Jangan bocorkan error PHP (path, kredensial) ke klien; catat ke log server.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Pengaturan rahasia/lingkungan: config.local.php (tidak di git, diblokir .htaccess) atau variabel lingkungan PV_*.
// Lihat config.local.example.php. Isi: db_host, db_name, db_user, db_pass, google_client_id, google_allowed_domains,
// registration_open, token_ttl_hours, proxy_header, allowed_origins.
// config.public.php (boleh di git, TANPA rahasia: google_client_id, registration_open, link_server, apk_url...) lalu config.local.php menimpanya.
$pvPublic = is_file(__DIR__ . '/config.public.php') ? (require __DIR__ . '/config.public.php') : [];
if (!is_array($pvPublic)) $pvPublic = [];
$pvLocal = is_file(__DIR__ . '/config.local.php') ? (require __DIR__ . '/config.local.php') : [];
if (!is_array($pvLocal)) $pvLocal = [];
$pvLocal = array_merge($pvPublic, $pvLocal);
function pvConf(string $key, $default = null) {
    global $pvLocal;
    $env = getenv('PV_' . strtoupper($key));
    if ($env !== false && $env !== '') return $env;
    return $pvLocal[$key] ?? $default;
}

// Allow only the known PhobiVerse deployments to call this API.
$allowedOrigins = array_merge([
    'https://phobiversemora.vercel.app',
    'https://phobiversemora-me1hbhptq-kelvm0ra.vercel.app',
    'https://phobiaverse-api.freedev.app',
], (array)pvConf('allowed_origins', []));
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, $allowedOrigins, true)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

// Semua exception/error yang tidak tertangani menjadi JSON 500 generik.
// (Header CORS di atas sudah terkirim, jadi klien tetap bisa membaca responsnya.)
set_exception_handler(function (Throwable $e): void {
    error_log('[phobiverse-api] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['error' => 'kesalahan server']);
    exit;
});

// Koneksi database. Tanpa konfigurasi hanya dipakai default XAMPP (root tanpa kata sandi) bila diakses dari localhost;
// di server lain wajib mengisi config.local.php atau PV_DB_*.
$dbUser = (string)pvConf('db_user', '');
$dbPass = (string)pvConf('db_pass', '');
if ($dbUser === '') {
    // Tanpa config.local.php: perilaku lama (root tanpa kata sandi di 127.0.0.1) tetap dipakai agar server yang hanya
    // di-deploy lewat git tidak mati. Sebaiknya isi PV_DB_USER / PV_DB_PASS atau config.local.php.
    error_log('[phobiverse-api] db_user belum diatur; memakai root tanpa kata sandi (default lama). Isi config.local.php / PV_DB_*.');
    $dbUser = 'root';
}
$pdo = new PDO(
    'mysql:host=' . pvConf('db_host', '127.0.0.1') . ';dbname=' . pvConf('db_name', 'phobiverse') . ';charset=utf8mb4',
    $dbUser, $dbPass,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

// ---- Skema otomatis: deploy lewat git tanpa menjalankan SQL manual ----
// Semua langkah idempotent. Penanda di folder temp mencegah pengecekan di tiap request; tanpa penanda dicek lagi (murah).
function pvColumnExists(PDO $pdo, string $table, string $col): bool {
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $st->execute([$table, $col]);
    return (int)$st->fetchColumn() > 0;
}
function pvMigrate(PDO $pdo): void {
    $marker = rtrim(sys_get_temp_dir(), '/\\') . '/pv_schema_v1_' . md5(__DIR__ . (string)pvConf('db_name', 'phobiverse'));
    if (is_file($marker)) return;
    try {
        foreach (['therapists', 'patients'] as $t) {
            if (!pvColumnExists($pdo, $t, 'api_token_expires')) $pdo->exec("ALTER TABLE $t ADD COLUMN api_token_expires DATETIME NULL");
        }
        if (!pvColumnExists($pdo, 'therapists', 'email')) $pdo->exec('ALTER TABLE therapists ADD COLUMN email VARCHAR(255) NULL, ADD UNIQUE KEY uq_therapists_email (email)');
        if (!pvColumnExists($pdo, 'therapists', 'google_sub')) $pdo->exec('ALTER TABLE therapists ADD COLUMN google_sub VARCHAR(64) NULL, ADD UNIQUE KEY uq_therapists_google_sub (google_sub)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS login_attempts (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, bucket CHAR(64) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id), KEY idx_login_attempts_bucket (bucket, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $pdo->exec('CREATE TABLE IF NOT EXISTS therapist_headsets (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, therapist_id BIGINT UNSIGNED NOT NULL, device_id VARCHAR(32) NOT NULL,
            name VARCHAR(60) NOT NULL DEFAULT \'Headset\', key_enc TEXT NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_seen TIMESTAMP NULL, PRIMARY KEY (id), UNIQUE KEY uq_therapist_headset (therapist_id, device_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $pdo->exec('CREATE TABLE IF NOT EXISTS pv_settings (k VARCHAR(64) NOT NULL PRIMARY KEY, v TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        @file_put_contents($marker, date('c'));
    } catch (Throwable $e) {
        // Mis. user database tanpa hak ALTER/CREATE: dicatat, request tetap lanjut (kueri yang butuh skema baru akan gagal dengan jelas).
        error_log('[phobiverse-api] migrasi skema gagal: ' . $e->getMessage());
    }
}
pvMigrate($pdo);

// Rahasia enkripsi kunci pairing headset: dari config (headset_key_secret) atau, bila kosong, dibuat acak sekali dan disimpan di database.
function pvHeadsetSecret(PDO $pdo): string {
    $cfg = (string)pvConf('headset_key_secret', '');
    if (strlen($cfg) >= 32) return $cfg;
    $st = $pdo->prepare("SELECT v FROM pv_settings WHERE k = 'headset_key_secret'");
    $st->execute();
    $v = $st->fetchColumn();
    if (is_string($v) && strlen($v) >= 32) return $v;
    $pdo->prepare("INSERT IGNORE INTO pv_settings (k, v) VALUES ('headset_key_secret', ?)")->execute([bin2hex(random_bytes(32))]);
    $st->execute();
    return (string)$st->fetchColumn();
}

// ---- Token: yang disimpan di database hanya hash SHA-256 + waktu kedaluwarsa (token asli hanya ada di klien) ----
function hashToken(string $token): string {
    return hash('sha256', $token);
}

// Terbitkan token baru untuk terapis/pasien; token lama otomatis tidak berlaku. Mengembalikan token asli.
function issueToken(PDO $pdo, string $table, int $id, int $ttlHours): string {
    if (!in_array($table, ['therapists', 'patients'], true)) throw new InvalidArgumentException('tabel tidak valid');
    $token = bin2hex(random_bytes(32));
    $pdo->prepare("UPDATE $table SET api_token = ?, api_token_expires = DATE_ADD(NOW(), INTERVAL ? HOUR) WHERE id = ?")
        ->execute([hashToken($token), $ttlHours, $id]);
    return $token;
}

function therapistTokenHours(): int {
    return max(1, min(168, (int)pvConf('token_ttl_hours', 12)));
}

// ---- Pembatas percobaan masuk (login/pendaftaran) ----
function clientIp(): string {
    $header = (string)pvConf('proxy_header', '');   // mis. HTTP_CF_CONNECTING_IP atau HTTP_X_FORWARDED_FOR di belakang proxy tepercaya
    if ($header !== '' && !empty($_SERVER[$header])) {
        $ip = trim(explode(',', (string)$_SERVER[$header])[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function throttleFailures(PDO $pdo, string $bucket, int $windowSec): int {
    $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE bucket = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)');
    $st->execute([$bucket, $windowSec]);
    return (int)$st->fetchColumn();
}

// Tolak dengan 429 bila bucket sudah melewati batas dalam jendela waktu.
function throttleGuard(PDO $pdo, string $bucket, int $max, int $windowSec): void {
    if (throttleFailures($pdo, $bucket, $windowSec) >= $max) {
        header('Retry-After: ' . $windowSec);
        respond(429, ['error' => 'terlalu banyak percobaan, coba lagi dalam ' . (int)ceil($windowSec / 60) . ' menit']);
    }
}

function throttleHit(PDO $pdo, string $bucket): void {
    $pdo->prepare('INSERT INTO login_attempts (bucket) VALUES (?)')->execute([$bucket]);
    if (random_int(1, 50) === 1) {   // bersihkan catatan lama sesekali
        $pdo->exec('DELETE FROM login_attempts WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    }
}

function throttleClear(PDO $pdo, string $bucket): void {
    $pdo->prepare('DELETE FROM login_attempts WHERE bucket = ?')->execute([$bucket]);
}

// Batas standar masuk: 5 gagal per username / 15 menit, 30 gagal per IP / 15 menit.
function loginGuard(PDO $pdo, string $kind, string $identifier): array {
    $buckets = [
        $kind . ':user:' . strtolower($identifier) => 5,
        $kind . ':ip:' . clientIp() => 30,
    ];
    foreach ($buckets as $b => $max) throttleGuard($pdo, hash('sha256', $b), $max, 900);
    return array_map(fn($b) => hash('sha256', $b), array_keys($buckets));
}

// ---- Verifikasi bot (Cloudflare Turnstile). Aktif bila captcha_site_key dan captcha_secret_key diisi. ----
function captchaConfigured(): bool {
    return (string)pvConf('captcha_site_key', '') !== '' && (string)pvConf('captcha_secret_key', '') !== '';
}

function verifyCaptchaToken(string $token): bool {
    if ($token === '' || strlen($token) > 4096) return false;
    $post = http_build_query([
        'secret' => (string)pvConf('captcha_secret_key', ''),
        'response' => $token,
        'remoteip' => clientIp(),
    ]);
    $url = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    $body = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $post, CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 5]);
        $body = curl_exec($ch);
        curl_close($ch);
    } else {
        $body = @file_get_contents($url, false, stream_context_create(['http' => [
            'method' => 'POST', 'timeout' => 8,
            'header' => 'Content-Type: application/x-www-form-urlencoded', 'content' => $post]]));
    }
    $r = is_string($body) ? json_decode($body, true) : null;
    return is_array($r) && ($r['success'] ?? false) === true;   // layanan tidak terjangkau = ditolak (fail closed)
}

// Wajibkan verifikasi bot bila $needed. Tanpa token valid: 400 dengan captcha_required=true (klien menampilkan widget).
function captchaGuard(PDO $pdo, array $in, bool $needed, ?string $failBucket = null): void {
    if (!$needed || !captchaConfigured()) return;
    $token = (string)($in['captcha'] ?? '');
    if ($token === '') respond(400, ['error' => 'selesaikan verifikasi bot dulu', 'captcha_required' => true]);
    if (!verifyCaptchaToken($token)) {
        if ($failBucket !== null) throttleHit($pdo, $failBucket);
        respond(400, ['error' => 'verifikasi bot gagal, coba lagi', 'captcha_required' => true]);
    }
}

// Login: minta verifikasi bot setelah 3 kegagalan untuk username itu atau 10 dari IP itu (dalam 15 menit).
function loginNeedsCaptcha(PDO $pdo, array $buckets): bool {
    return throttleFailures($pdo, $buckets[0], 900) >= 3 || throttleFailures($pdo, $buckets[1], 900) >= 10;
}

function registrationOpen(): bool {
    $v = pvConf('registration_open', true);
    return !($v === false || $v === '0' || $v === 0 || $v === 'false');
}

function input(): array {
    $d = json_decode(file_get_contents('php://input'), true);
    return is_array($d) ? $d : [];
}

function respond(int $code, array $data): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function authPatient(PDO $pdo): array {
    $h = function_exists('getallheaders') ? getallheaders() : [];
    $auth = $h['Authorization'] ?? $h['authorization'] ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
    if (!preg_match('/^Bearer\s+(\S+)$/', $auth, $m)) {
        respond(401, ['error' => 'token tidak ada']);
    }
    $stmt = $pdo->prepare('SELECT id, full_name FROM patients WHERE api_token = ? AND api_token_expires > NOW()');
    $stmt->execute([hashToken($m[1])]);
    $p = $stmt->fetch();
    if (!$p) respond(401, ['error' => 'sesi berakhir, silakan masuk lagi']);
    return $p;
}

function bearerToken(): string {
    $h = function_exists('getallheaders') ? getallheaders() : [];
    $auth = $h['Authorization'] ?? $h['authorization'] ?? ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
    if (!preg_match('/^Bearer\s+(\S+)$/', $auth, $m)) {
        respond(401, ['error' => 'token tidak ada']);
    }
    return $m[1];
}

function authTherapist(PDO $pdo): array {
    $stmt = $pdo->prepare('SELECT id, full_name FROM therapists WHERE api_token = ? AND api_token_expires > NOW()');
    $stmt->execute([hashToken(bearerToken())]);
    $t = $stmt->fetch();
    if (!$t) respond(401, ['error' => 'sesi berakhir, silakan masuk lagi']);
    return $t;
}

function requireTherapistPatient(PDO $pdo, int $therapistId, int $patientId): void {
    $stmt = $pdo->prepare('
        SELECT 1 FROM therapist_patients
        WHERE therapist_id = ? AND patient_id = ?
    ');
    $stmt->execute([$therapistId, $patientId]);
    if (!$stmt->fetch()) respond(404, ['error' => 'pasien tidak ditemukan']);
}

// Terapis hanya boleh akses pasien yang mengizinkan data dibagikan
function requireShared(PDO $pdo, int $patientId): array {
    $st = $pdo->prepare("
        SELECT consented_at, share_with_therapist, screening_answers
        FROM consents WHERE patient_id = ?
        ORDER BY consented_at DESC LIMIT 1
    ");
    $st->execute([$patientId]);
    $c = $st->fetch();
    if (!$c || !$c['share_with_therapist']) {
        respond(403, ['error' => 'pasien belum mengizinkan data dibagikan ke terapis']);
    }
    return $c;
}

