<?php
require_once __DIR__ . '/../config.php';
session_start();

$pdo = getPdo();
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

if (($input['action'] ?? '') === 'login') {
    $pass = (string)($input['password'] ?? '');
    if (hash_equals(ADMIN_PASSWORD, $pass)) {
        $_SESSION['admin_ok'] = true;
        jsonResponse(['ok' => true]);
    }
    jsonResponse(['error' => 'Błędne hasło'], 401);
}

if (($input['action'] ?? '') === 'logout') {
    unset($_SESSION['admin_ok']);
    jsonResponse(['ok' => true]);
}

if (empty($_SESSION['admin_ok'])) {
    jsonResponse(['error' => 'Brak autoryzacji', 'need_login' => true], 401);
}

$action = $input['action'] ?? $_GET['action'] ?? 'dashboard';

if ($action === 'dashboard') {
    jsonResponse([
        'companies' => (int)$pdo->query('SELECT COUNT(*) FROM companies')->fetchColumn(),
        'gaps' => (int)$pdo->query('SELECT COUNT(*) FROM market_gaps')->fetchColumn(),
        'posts' => (int)$pdo->query('SELECT COUNT(*) FROM forum_posts')->fetchColumn(),
        'reports' => (int)$pdo->query("SELECT COUNT(*) FROM moderation_reports WHERE status='new'")->fetchColumn(),
        'survey' => (int)$pdo->query('SELECT COUNT(*) FROM survey_responses')->fetchColumn(),
        'waitlist' => (int)$pdo->query('SELECT COUNT(*) FROM waitlist')->fetchColumn(),
    ]);
}

if ($action === 'reports') {
    $rows = $pdo->query(
        "SELECT r.id, r.post_id, r.reason, r.status, r.created_at, p.title
         FROM moderation_reports r
         LEFT JOIN forum_posts p ON p.id = r.post_id
         ORDER BY r.created_at DESC LIMIT 50"
    )->fetchAll();
    jsonResponse(['reports' => $rows]);
}

if ($action === 'resolve_report') {
    $id = (int)($input['id'] ?? 0);
    $status = $input['status'] ?? 'reviewed';
    $hide = !empty($input['hide_post']);
    $pdo->prepare('UPDATE moderation_reports SET status = ? WHERE id = ?')->execute([$status, $id]);
    if ($hide) {
        $pid = $pdo->prepare('SELECT post_id FROM moderation_reports WHERE id = ?');
        $pid->execute([$id]);
        $postId = $pid->fetchColumn();
        if ($postId) {
            $pdo->prepare('UPDATE forum_posts SET is_hidden = 1 WHERE id = ?')->execute([$postId]);
        }
    }
    jsonResponse(['ok' => true]);
}

if ($action === 'companies') {
    $rows = $pdo->query(
        'SELECT c.id, c.name, c.pkd_code, c.address, c.is_active, c.is_suspicious, s.name AS source
         FROM companies c LEFT JOIN data_sources s ON s.id = c.source_id
         ORDER BY c.id DESC LIMIT 100'
    )->fetchAll();
    jsonResponse(['companies' => $rows]);
}

if ($action === 'toggle_company') {
    $id = (int)($input['id'] ?? 0);
    $pdo->prepare('UPDATE companies SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
    jsonResponse(['ok' => true]);
}

if ($action === 'posts') {
    $rows = $pdo->query(
        'SELECT p.id, p.title, p.body, p.upvotes, p.downvotes, p.is_hidden, p.is_reported, p.created_at,
                u.nickname
         FROM forum_posts p
         LEFT JOIN forum_users u ON u.id = p.user_id
         ORDER BY p.created_at DESC
         LIMIT 200'
    )->fetchAll();
    jsonResponse(['posts' => $rows]);
}

if ($action === 'delete_post') {
    $id = (int)($input['id'] ?? 0);
    if ($id < 1) {
        jsonResponse(['error' => 'Brak ID posta'], 400);
    }
    // Twarde usunięcie – komentarze, głosy i ocena AI znikają przez ON DELETE CASCADE
    $stmt = $pdo->prepare('DELETE FROM forum_posts WHERE id = ?');
    $stmt->execute([$id]);
    if ($stmt->rowCount() < 1) {
        jsonResponse(['error' => 'Post nie istnieje'], 404);
    }
    jsonResponse(['ok' => true]);
}

if ($action === 'hide_post') {
    $id = (int)($input['id'] ?? 0);
    if ($id < 1) {
        jsonResponse(['error' => 'Brak ID posta'], 400);
    }
    $pdo->prepare('UPDATE forum_posts SET is_hidden = 1 WHERE id = ?')->execute([$id]);
    jsonResponse(['ok' => true]);
}

if ($action === 'unhide_post') {
    $id = (int)($input['id'] ?? 0);
    if ($id < 1) {
        jsonResponse(['error' => 'Brak ID posta'], 400);
    }
    $pdo->prepare('UPDATE forum_posts SET is_hidden = 0 WHERE id = ?')->execute([$id]);
    jsonResponse(['ok' => true]);
}

jsonResponse(['error' => 'Nieznana akcja'], 400);
