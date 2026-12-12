<?php
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Metoda niedozwolona'], 405);
}

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$message = trim((string)($input['message'] ?? ''));
if ($message === '' || mb_strlen($message) > 500) {
    jsonResponse(['error' => 'Nieprawidłowa wiadomość'], 400);
}

$dh = deviceHash();
$pdo = getPdo();

// Limit: 20 zapytań / godzinę na urządzenie
$stmt = $pdo->prepare('SELECT id, request_count, window_start FROM chat_rate_limits WHERE device_hash = ? ORDER BY id DESC LIMIT 1');
$stmt->execute([$dh]);
$row = $stmt->fetch();
$now = new DateTime();
if ($row) {
    $start = new DateTime($row['window_start']);
    $diff = $now->getTimestamp() - $start->getTimestamp();
    if ($diff < 3600) {
        if ((int)$row['request_count'] >= 20) {
            jsonResponse(['error' => 'Limit zapytań wyczerpany. Spróbuj za godzinę.'], 429);
        }
        $pdo->prepare('UPDATE chat_rate_limits SET request_count = request_count + 1 WHERE id = ?')->execute([$row['id']]);
    } else {
        $pdo->prepare('INSERT INTO chat_rate_limits (device_hash, request_count) VALUES (?, 1)')->execute([$dh]);
    }
} else {
    $pdo->prepare('INSERT INTO chat_rate_limits (device_hash, request_count) VALUES (?, 1)')->execute([$dh]);
}

// Kontekst z bazy (bez wymyślania)
$ctx = [];
try {
    $ctx['companies'] = (int)$pdo->query('SELECT COUNT(*) FROM companies WHERE is_active=1')->fetchColumn();
    $ctx['gaps'] = (int)$pdo->query('SELECT COUNT(*) FROM market_gaps')->fetchColumn();
    $ctx['posts'] = (int)$pdo->query('SELECT COUNT(*) FROM forum_posts WHERE is_hidden=0')->fetchColumn();
    $gapList = $pdo->query('SELECT area_name, description FROM market_gaps LIMIT 5')->fetchAll();
    $ctx['gap_examples'] = $gapList;
} catch (Throwable $e) {
    $ctx = ['note' => 'Część danych niedostępna'];
}

$apiKey = AI_API_KEY;
$reply = null;

if ($apiKey !== '') {
    // Wywołanie zewnętrznego AI (OpenAI-compatible) – klucz tylko po stronie serwera
    $system = "Jesteś asystentem platformy „Kraśnik dla młodych przedsiębiorców”. "
        . "Odpowiadasz po polsku, krótko i konkretnie. Nie wymyślasz liczb ani firm. "
        . "Gdy nie masz danych, mówisz to wprost. Kontekst z bazy: " . json_encode($ctx, JSON_UNESCAPED_UNICODE);

    $payload = [
        'model' => 'gpt-4o-mini',
        'messages' => [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $message],
        ],
        'max_tokens' => 400,
        'temperature' => 0.4,
    ];

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
    ]);
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code >= 200 && $code < 300 && $raw) {
        $json = json_decode($raw, true);
        $reply = $json['choices'][0]['message']['content'] ?? null;
        $pdo->prepare('INSERT INTO ai_logs (endpoint, prompt_hash, tokens_approx, success) VALUES (?,?,?,1)')
            ->execute(['chat', hash('sha256', $message), 400]);
    }
}

if ($reply === null) {
    // Tryb bez klucza AI – proste odpowiedzi na podstawie reguł
    $lower = mb_strtolower($message);
    if (str_contains($lower, 'map') || str_contains($lower, 'firma') || str_contains($lower, 'luka')) {
        $reply = "Na mapie znajdziesz firmy z bazy (źródła: CEIDG, OpenStreetMap), luki rynkowe i hotspoty. "
            . "Obecnie w bazie jest ok. {$ctx['companies']} firm i {$ctx['gaps']} luk. Otwórz zakładkę Mapa, żeby zobaczyć szczegóły ze źródłami.";
    } elseif (str_contains($lower, 'ankiet')) {
        $reply = "Ankieta mieszkańców jest anonimowa. Wyniki wpływają na wskaźnik „potrzeba mieszkańców” w karcie pomysłu. Możesz ją wypełnić w zakładce Ankieta.";
    } elseif (str_contains($lower, 'forum') || str_contains($lower, 'pomysł')) {
        $reply = "Na forum publikujesz pomysły (publicznie), głosujesz i komentujesz. Każdy post może dostać ocenę AI (0–100) z uzasadnieniem – to jeden ze składników, nie ostateczny werdykt. Jest {$ctx['posts']} widocznych postów.";
    } elseif (str_contains($lower, 'jak') && str_contains($lower, 'działa')) {
        $reply = "Platforma łączy: (1) mapę firm i luk, (2) głos mieszkańców z ankiety, (3) społeczność na forum. AI porządkuje dane i opisuje wyniki słowami – liczby liczy PHP według jawnych wag. Decyzja zawsze należy do Ciebie.";
    } else {
        $reply = "Jestem asystentem platformy Kraśnik. Mogę pomóc zrozumieć mapę, ankietę, forum lub kartę pomysłu. "
            . "Nie mam podłączonego klucza AI albo nie rozpoznaję pytania – spróbuj konkretniej (np. „jakie są luki rynkowe?”). "
            . "Dane w bazie: firmy ≈ {$ctx['companies']}, luki ≈ {$ctx['gaps']}, posty ≈ {$ctx['posts']}.";
    }
    $pdo->prepare('INSERT INTO ai_logs (endpoint, prompt_hash, tokens_approx, success) VALUES (?,?,?,0)')
        ->execute(['chat-fallback', hash('sha256', $message), 0]);
}

jsonResponse(['reply' => $reply]);
