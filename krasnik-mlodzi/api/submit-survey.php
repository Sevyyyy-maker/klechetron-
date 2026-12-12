<?php
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Metoda niedozwolona'], 405);
}

// Honeypot
if (!empty($_POST['hp'])) {
    jsonResponse(['ok' => true]); // cicho ignoruj boty
}

$slug = trim((string)($_POST['survey_slug'] ?? 'mieszkancy-2025'));
$qr = trim((string)($_POST['qr_code'] ?? ''));
$source = trim((string)($_POST['source_type'] ?? 'web'));
$variant = trim((string)($_POST['variant'] ?? 'plain'));

$pdo = getPdo();
$stmt = $pdo->prepare('SELECT id FROM surveys WHERE slug = ? AND is_active = 1');
$stmt->execute([$slug]);
$surveyId = $stmt->fetchColumn();
if (!$surveyId) {
    jsonResponse(['error' => 'Ankieta nie istnieje'], 404);
}

$pdo->prepare(
    'INSERT INTO survey_responses (survey_id, qr_code, source_type, variant, ip_hash, device_hash) VALUES (?,?,?,?,?,?)'
)->execute([
    $surveyId,
    $qr ?: null,
    $source,
    $variant,
    hash('sha256', $_SERVER['REMOTE_ADDR'] ?? ''),
    deviceHash(),
]);
$responseId = (int)$pdo->lastInsertId();

foreach ($_POST as $key => $val) {
    if (str_starts_with($key, 'answers[') || str_starts_with($key, 'answer_')) {
        $qkey = preg_replace('/^answers\[|\]$|^answer_/', '', $key);
        $qkey = trim($qkey, '[]');
        if ($qkey === '' || $qkey === 'hp') continue;
        $pdo->prepare('INSERT INTO survey_answers (response_id, question_key, answer_value) VALUES (?,?,?)')
            ->execute([$responseId, $qkey, is_array($val) ? json_encode($val) : (string)$val]);
    }
}

// Alternatywnie: answers jako tablica z JSON body
$input = json_decode(file_get_contents('php://input'), true);
if (isset($input['answers']) && is_array($input['answers'])) {
    foreach ($input['answers'] as $k => $v) {
        $pdo->prepare('INSERT INTO survey_answers (response_id, question_key, answer_value) VALUES (?,?,?)')
            ->execute([$responseId, (string)$k, is_array($v) ? json_encode($v) : (string)$v]);
    }
}

jsonResponse(['ok' => true, 'message' => 'Dziękujemy za wypełnienie ankiety!']);
