<?php
require_once __DIR__ . '/../config.php';

try {
    $pdo = getPdo();
    $companies = (int)$pdo->query('SELECT COUNT(*) FROM companies WHERE is_active = 1')->fetchColumn();
    $gaps = (int)$pdo->query('SELECT COUNT(*) FROM market_gaps')->fetchColumn();
    $hotspots = (int)$pdo->query('SELECT COUNT(*) FROM hotspots')->fetchColumn();
    $survey = (int)$pdo->query('SELECT COUNT(*) FROM survey_responses')->fetchColumn();
    $posts = (int)$pdo->query('SELECT COUNT(*) FROM forum_posts WHERE is_hidden = 0')->fetchColumn();

    jsonResponse([
        'companies' => $companies,
        'gaps' => $gaps,
        'hotspots' => $hotspots,
        'survey_responses' => $survey,
        'posts' => $posts,
    ]);
} catch (Throwable $e) {
    jsonResponse(['error' => 'Błąd bazy danych', 'detail' => $e->getMessage()], 500);
}
