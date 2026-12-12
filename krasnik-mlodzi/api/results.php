<?php
require_once __DIR__ . '/../config.php';

$pdo = getPdo();
$postId = isset($_GET['post_id']) ? (int)$_GET['post_id'] : 0;
$custom = trim((string)($_GET['idea'] ?? ''));

// Składniki z bazy
$companies = (int)$pdo->query('SELECT COUNT(*) FROM companies WHERE is_active=1')->fetchColumn();
$gaps = (int)$pdo->query('SELECT COUNT(*) FROM market_gaps')->fetchColumn();
$surveyN = (int)$pdo->query('SELECT COUNT(*) FROM survey_responses')->fetchColumn();
$waitlistN = (int)$pdo->query('SELECT COUNT(*) FROM waitlist')->fetchColumn();

$competition = max(0, min(100, 100 - min(90, $companies * 4))); // mniej firm = wyższy wynik
$demand = max(10, min(100, 30 + $gaps * 12 + min(40, $surveyN * 2)));
$community = 40;
$readiness = max(5, min(100, 15 + $waitlistN * 8));

$aiScore = null;
$title = $custom ?: 'Własny pomysł';
$sources = [
    'competition' => 'Baza firm (CEIDG/OSM)',
    'demand' => 'Luki rynkowe + odpowiedzi ankiet',
    'community' => 'Forum (głosy i ocena AI)',
    'readiness' => 'Lista chętnych',
];

if ($postId > 0) {
    $stmt = $pdo->prepare(
        'SELECT p.title, p.upvotes, p.downvotes, a.score, a.justification, a.credibility
         FROM forum_posts p
         LEFT JOIN ai_post_scores a ON a.post_id = p.id
         WHERE p.id = ? AND p.is_hidden = 0'
    );
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    if ($post) {
        $title = $post['title'];
        $votes = (int)$post['upvotes'] - (int)$post['downvotes'];
        $community = max(10, min(100, 40 + $votes * 3 + (int)($post['score'] ?? 50) / 3));
        $aiScore = $post['score'] !== null ? (int)$post['score'] : null;
        $sources['community'] = 'Forum post #' . $postId . ' (głosy + AI)';
    }
}

$total = round(
    WEIGHT_COMPETITION * $competition +
    WEIGHT_DEMAND * $demand +
    WEIGHT_COMMUNITY * $community +
    WEIGHT_READINESS * $readiness,
    1
);

$dataPoints = $companies + $gaps + $surveyN + $waitlistN;
$cred = credibilityLevel($dataPoints);

// Opis słowny (bez generowania liczb przez AI)
$desc = "Wynik złożony z czterech wskaźników według jawnych wag: "
    . "konkurencja " . (WEIGHT_COMPETITION * 100) . "%, "
    . "potrzeba mieszkańców " . (WEIGHT_DEMAND * 100) . "%, "
    . "opinia społeczności " . (WEIGHT_COMMUNITY * 100) . "%, "
    . "gotowość do zakupu " . (WEIGHT_READINESS * 100) . "%. "
    . "Poziom wiarygodności: {$cred} (na podstawie liczby punktów danych: {$dataPoints}).";

jsonResponse([
    'title' => $title,
    'total' => $total,
    'credibility' => $cred,
    'description' => $desc,
    'indicators' => [
        'competition' => ['score' => round($competition, 1), 'source' => $sources['competition'], 'credibility' => credibilityLevel($companies)],
        'demand' => ['score' => round($demand, 1), 'source' => $sources['demand'], 'credibility' => credibilityLevel($gaps + $surveyN)],
        'community' => ['score' => round($community, 1), 'source' => $sources['community'], 'credibility' => $aiScore !== null ? 'srednia' : 'orientacyjnie'],
        'readiness' => ['score' => round($readiness, 1), 'source' => $sources['readiness'], 'credibility' => credibilityLevel($waitlistN)],
    ],
    'ai_score' => $aiScore,
    'weights' => [
        'competition' => WEIGHT_COMPETITION,
        'demand' => WEIGHT_DEMAND,
        'community' => WEIGHT_COMMUNITY,
        'readiness' => WEIGHT_READINESS,
    ],
]);
