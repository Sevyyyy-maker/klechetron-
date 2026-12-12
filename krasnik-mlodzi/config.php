<?php
declare(strict_types=1);

function env(string $key, ?string $default = null): ?string {
    $v = getenv($key);
    if ($v === false || $v === '') {
        return $default;
    }
    return $v;
}

define('DB_HOST', env('DB_HOST', 'db'));
define('DB_NAME', env('DB_NAME', 'krasnik'));
define('DB_USER', env('DB_USER', 'krasnik'));
define('DB_PASS', env('DB_PASS', 'krasnik_secret'));
define('AI_API_KEY', env('AI_API_KEY', ''));
define('GOOGLE_MAPS_KEY', env('GOOGLE_MAPS_KEY', ''));
define('ADMIN_PASSWORD', env('ADMIN_PASSWORD', 'admin123'));

// Wagi wyniku (jawne)
define('WEIGHT_COMPETITION', 0.30);
define('WEIGHT_DEMAND', 0.30);
define('WEIGHT_COMMUNITY', 0.25);
define('WEIGHT_READINESS', 0.15);

function getPdo(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        exit;
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function deviceHash(): string {
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return hash('sha256', $ua . '|' . $ip);
}

function credibilityLevel(int $dataPoints): string {
    if ($dataPoints < 30) return 'orientacyjnie';
    if ($dataPoints <= 100) return 'srednia';
    return 'dobra';
}

function requireAdmin(): void {
    session_start();
    if (empty($_SESSION['admin_ok'])) {
        jsonResponse(['error' => 'Brak autoryzacji'], 401);
    }
}
