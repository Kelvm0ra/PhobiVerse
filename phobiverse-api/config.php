<?php
// Jangan bocorkan error PHP (path, kredensial) ke klien; catat ke log server.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Allow only the known PhobiVerse Vercel deployments to call this API.
$allowedOrigins = [
    'https://phobiversemora.vercel.app',
    'https://phobiversemora-me1hbhptq-kelvm0ra.vercel.app',
];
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

$pdo = new PDO(
    'mysql:host=127.0.0.1;dbname=phobiverse;charset=utf8mb4',
    'root', '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
     PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

function input(): array {
    return json_decode(file_get_contents('php://input'), true) ?? [];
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
    $stmt = $pdo->prepare('SELECT id, full_name FROM patients WHERE api_token = ?');
    $stmt->execute([$m[1]]);
    $p = $stmt->fetch();
    if (!$p) respond(401, ['error' => 'token tidak valid']);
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
    $stmt = $pdo->prepare('SELECT id, full_name FROM therapists WHERE api_token = ?');
    $stmt->execute([bearerToken()]);
    $t = $stmt->fetch();
    if (!$t) respond(401, ['error' => 'token terapis tidak valid']);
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

