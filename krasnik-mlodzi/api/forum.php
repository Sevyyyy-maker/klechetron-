<?php
require_once __DIR__ . '/../config.php';

$pdo = getPdo();
$method = $_SERVER['REQUEST_METHOD'];

function getOrCreateUser(PDO $pdo): int {
    $dh = deviceHash();
    $stmt = $pdo->prepare('SELECT id FROM forum_users WHERE device_hash = ?');
    $stmt->execute([$dh]);
    $id = $stmt->fetchColumn();
    if ($id) return (int)$id;

    $nick = 'Gość' . substr($dh, 0, 6);
    $ip = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
    $pdo->prepare('INSERT INTO forum_users (nickname, device_hash, ip_hash) VALUES (?,?,?)')
        ->execute([$nick, $dh, $ip]);
    return (int)$pdo->lastInsertId();
}

if ($method === 'GET') {
    $sort = $_GET['sort'] ?? 'newest';
    $order = 'p.created_at DESC';
    if ($sort === 'votes') $order = '(p.upvotes - p.downvotes) DESC, p.created_at DESC';
    if ($sort === 'ai') $order = 'COALESCE(a.score, 0) DESC, p.created_at DESC';

    $sql = "SELECT p.id, p.title, p.body, p.upvotes, p.downvotes, p.created_at,
                   u.nickname, i.name AS industry_name,
                   a.score AS ai_score, a.justification AS ai_justification, a.credibility AS ai_cred
            FROM forum_posts p
            LEFT JOIN forum_users u ON u.id = p.user_id
            LEFT JOIN industries i ON i.id = p.industry_id
            LEFT JOIN ai_post_scores a ON a.post_id = p.id
            WHERE p.is_hidden = 0
            ORDER BY $order
            LIMIT 100";
    $posts = $pdo->query($sql)->fetchAll();
    jsonResponse(['posts' => $posts]);
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $action = $input['action'] ?? 'create';

    if ($action === 'create') {
        $title = trim((string)($input['title'] ?? ''));
        $body = trim((string)($input['body'] ?? ''));
        $industryId = isset($input['industry_id']) ? (int)$input['industry_id'] : null;
        $nickname = trim((string)($input['nickname'] ?? ''));

        if (mb_strlen($title) < 5 || mb_strlen($body) < 20) {
            jsonResponse(['error' => 'Tytuł min. 5 znaków, opis min. 20 znaków'], 400);
        }

        $uid = getOrCreateUser($pdo);
        if ($nickname !== '') {
            $pdo->prepare('UPDATE forum_users SET nickname = ? WHERE id = ?')->execute([mb_substr($nickname, 0, 60), $uid]);
        }

        $pdo->prepare('INSERT INTO forum_posts (user_id, title, body, industry_id) VALUES (?,?,?,?)')
            ->execute([$uid, $title, $body, $industryId ?: null]);
        $postId = (int)$pdo->lastInsertId();

        // Prosta ocena AI (bez zewnętrznego API – deterministyczna na podstawie danych)
        $comp = (int)$pdo->query('SELECT COUNT(*) FROM companies WHERE is_active=1')->fetchColumn();
        $gaps = (int)$pdo->query('SELECT COUNT(*) FROM market_gaps')->fetchColumn();
        $score = min(100, max(20, 50 + ($gaps * 5) - (int)($comp / 3)));
        $just = "Ocena orientacyjna na podstawie liczby luk ({$gaps}) i firm w bazie ({$comp}). To nie jest ostateczny werdykt.";
        $risks = 'Ograniczona liczba danych lokalnych; warto uzupełnić ankietą i obserwacją rynku.';
        $cred = credibilityLevel($comp + $gaps);

        $pdo->prepare('INSERT INTO ai_post_scores (post_id, score, justification, risks, credibility) VALUES (?,?,?,?,?)')
            ->execute([$postId, $score, $just, $risks, $cred]);

        jsonResponse(['ok' => true, 'id' => $postId, 'ai_score' => $score]);
    }

    if ($action === 'vote') {
        $postId = (int)($input['post_id'] ?? 0);
        $vote = (int)($input['vote'] ?? 0);
        if (!$postId || !in_array($vote, [1, -1], true)) {
            jsonResponse(['error' => 'Nieprawidłowy głos'], 400);
        }
        $uid = getOrCreateUser($pdo);

        $check = $pdo->prepare('SELECT id, vote FROM forum_votes WHERE post_id = ? AND user_id = ?');
        $check->execute([$postId, $uid]);
        $existing = $check->fetch();

        if ($existing) {
            if ((int)$existing['vote'] === $vote) {
                jsonResponse(['error' => 'Już oddano ten głos'], 400);
            }
            $pdo->prepare('UPDATE forum_votes SET vote = ? WHERE id = ?')->execute([$vote, $existing['id']]);
            if ($vote === 1) {
                $pdo->prepare('UPDATE forum_posts SET upvotes = upvotes + 1, downvotes = GREATEST(0, downvotes - 1) WHERE id = ?')->execute([$postId]);
            } else {
                $pdo->prepare('UPDATE forum_posts SET downvotes = downvotes + 1, upvotes = GREATEST(0, upvotes - 1) WHERE id = ?')->execute([$postId]);
            }
        } else {
            $pdo->prepare('INSERT INTO forum_votes (post_id, user_id, vote) VALUES (?,?,?)')->execute([$postId, $uid, $vote]);
            if ($vote === 1) {
                $pdo->prepare('UPDATE forum_posts SET upvotes = upvotes + 1 WHERE id = ?')->execute([$postId]);
            } else {
                $pdo->prepare('UPDATE forum_posts SET downvotes = downvotes + 1 WHERE id = ?')->execute([$postId]);
            }
        }
        jsonResponse(['ok' => true]);
    }

    if ($action === 'report') {
        $postId = (int)($input['post_id'] ?? 0);
        $reason = trim((string)($input['reason'] ?? 'Zgłoszenie użytkownika'));
        if (!$postId) jsonResponse(['error' => 'Brak ID'], 400);
        $pdo->prepare('INSERT INTO moderation_reports (post_id, reason, reporter_hash) VALUES (?,?,?)')
            ->execute([$postId, $reason, deviceHash()]);
        $pdo->prepare('UPDATE forum_posts SET is_reported = 1 WHERE id = ?')->execute([$postId]);
        jsonResponse(['ok' => true]);
    }

    if ($action === 'comment') {
        $postId = (int)($input['post_id'] ?? 0);
        $body = trim((string)($input['body'] ?? ''));
        if (!$postId || mb_strlen($body) < 3) jsonResponse(['error' => 'Nieprawidłowy komentarz'], 400);
        $uid = getOrCreateUser($pdo);
        $pdo->prepare('INSERT INTO forum_comments (post_id, user_id, body) VALUES (?,?,?)')
            ->execute([$postId, $uid, $body]);
        jsonResponse(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
    }

    jsonResponse(['error' => 'Nieznana akcja'], 400);
}

jsonResponse(['error' => 'Metoda niedozwolona'], 405);
