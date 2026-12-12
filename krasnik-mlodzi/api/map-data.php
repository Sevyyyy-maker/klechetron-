<?php
require_once __DIR__ . '/../config.php';

try {
    $pdo = getPdo();
    $industry = $_GET['industry'] ?? null;

    $sql = 'SELECT c.id, c.name, c.pkd_code, c.address, c.lat, c.lng, i.name AS industry_name, s.name AS source_name
            FROM companies c
            LEFT JOIN industries i ON i.id = c.industry_id
            LEFT JOIN data_sources s ON s.id = c.source_id
            WHERE c.is_active = 1 AND c.lat IS NOT NULL AND c.lng IS NOT NULL';
    $params = [];
    if ($industry) {
        $sql .= ' AND c.pkd_code = ?';
        $params[] = $industry;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $companies = $stmt->fetchAll();

    $gaps = $pdo->query(
        'SELECT g.id, g.area_name, g.description, g.severity, g.lat, g.lng, g.radius_m,
                i.name AS industry_name, s.name AS source_name
         FROM market_gaps g
         LEFT JOIN industries i ON i.id = g.industry_id
         LEFT JOIN data_sources s ON s.id = g.source_id
         WHERE g.lat IS NOT NULL'
    )->fetchAll();

    $hotspots = $pdo->query(
        'SELECT id, name, lat, lng, score, traffic_level, competition_level, description
         FROM hotspots'
    )->fetchAll();

    $industries = $pdo->query('SELECT id, pkd_code, name FROM industries ORDER BY name')->fetchAll();

    jsonResponse([
        'companies' => $companies,
        'gaps' => $gaps,
        'hotspots' => $hotspots,
        'industries' => $industries,
        'center' => ['lat' => 50.9233, 'lng' => 22.2270],
    ]);
} catch (Throwable $e) {
    jsonResponse(['error' => 'Błąd mapy', 'detail' => $e->getMessage()], 500);
}
