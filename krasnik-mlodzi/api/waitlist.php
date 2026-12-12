<?php
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Metoda niedozwolona'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$name = trim((string)($input['name'] ?? ''));
$contact = trim((string)($input['contact'] ?? ''));
$idea = trim((string)($input['idea_ref'] ?? ''));
$rodo = !empty($input['rodo_consent']);

if (mb_strlen($name) < 2 || mb_strlen($contact) < 5) {
    jsonResponse(['error' => 'Podaj imię i kontakt (e-mail lub telefon)'], 400);
}
if (!$rodo) {
    jsonResponse(['error' => 'Wymagana zgoda RODO'], 400);
}

$pdo = getPdo();
$pdo->prepare('INSERT INTO waitlist (name, contact, idea_ref, rodo_consent) VALUES (?,?,?,1)')
    ->execute([$name, $contact, $idea ?: null]);

jsonResponse(['ok' => true, 'message' => 'Zapisano na listę chętnych. Dziękujemy!']);
