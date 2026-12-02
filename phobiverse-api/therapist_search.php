<?php
require 'config.php';
$therapist = authTherapist($pdo);

$q = trim($_GET['q'] ?? '');
$sql = "
    SELECT p.id, p.full_name, tp.created_at
    FROM therapist_patients tp
    JOIN patients p ON p.id = tp.patient_id
    WHERE tp.therapist_id = ?
";
$params = [(int)$therapist['id']];
if ($q !== '') {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $sql .= ' AND p.full_name LIKE ?';
    $params[] = $like;
}
$sql .= ' ORDER BY p.full_name LIMIT 100';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

respond(200, ['patients' => $stmt->fetchAll()]);