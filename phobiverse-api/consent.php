<?php
require 'config.php';
$patient = authPatient($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare("
        SELECT consented_at, share_with_therapist
        FROM consents WHERE patient_id = ?
        ORDER BY consented_at DESC LIMIT 1
    ");
    $stmt->execute([$patient['id']]);
    $row = $stmt->fetch();
    respond(200, ['has_consent' => (bool)$row, 'latest' => $row ?: null]);
}

$in = input();
if (empty($in['agreed'])) {
    respond(400, ['error' => 'persetujuan (agreed) wajib bernilai true']);
}

$answers = $in['screening_answers'] ?? null;
$share   = !empty($in['share_with_therapist']) ? 1 : 0;

$pdo->prepare("
    INSERT INTO consents (patient_id, screening_answers, share_with_therapist)
    VALUES (?, ?, ?)
")->execute([
    $patient['id'],
    $answers === null ? null : json_encode($answers, JSON_UNESCAPED_UNICODE),
    $share,
]);

respond(201, ['message' => 'consent tersimpan']);