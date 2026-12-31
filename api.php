<?php
require __DIR__ . '/inc/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out(array $d, int $code = 200): never { http_response_code($code); echo json_encode($d); exit; }

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'play': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) out(['ok' => false, 'error' => 'Bad request'], 400);
            $g = (string)($_POST['game'] ?? '');
            if (!game_def($g)) out(['ok' => false, 'error' => 'Unknown game'], 400);
            $_SESSION['plays_today'] = ($_SESSION['plays_today'] ?? 0) + 1;
            if ($_SESSION['plays_today'] <= 300) db()->prepare('INSERT INTO plays (game, created_at) VALUES (?, ?)')->execute([$g, now()]);
            out(['ok' => true]);
        }
        case 'save_score': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok()) out(['ok' => false, 'error' => 'Bad request'], 400);
            $child = active_child();
            if (!$child) out(['ok' => false, 'error' => 'login', 'message' => 'Ask a grown-up to register and add your explorer profile to save scores.'], 401);
            $g = (string)($_POST['game'] ?? '');
            if (!game_def($g)) out(['ok' => false, 'error' => 'Unknown game'], 400);
            $score = (int)($_POST['score'] ?? -1);
            $max = game_def($g)[2];
            if ($score < 0 || $score > $max) out(['ok' => false, 'error' => 'Score out of range'], 400);
            // simple flood control: at most one save per game every 10 seconds
            $key = 'last_save_' . $g;
            if (!empty($_SESSION[$key]) && time() - $_SESSION[$key] < 10) out(['ok' => false, 'error' => 'Too fast', 'message' => 'Saved a moment ago. Play again to beat it!'], 429);
            $_SESSION[$key] = time();
            db()->prepare('INSERT INTO scores (child_id, game, band, score, created_at) VALUES (?, ?, ?, ?, ?)')
                ->execute([$child['id'], $g, game_def($g)[1], $score, now()]);
            $st = db()->prepare('SELECT MAX(score) FROM scores WHERE child_id = ? AND game = ?');
            $st->execute([$child['id'], $g]);
            out(['ok' => true, 'best' => (int)$st->fetchColumn(), 'nickname' => $child['nickname'], 'on_board' => (int)$child['show_on_board'] === 1]);
        }
        case 'leaderboard': {
            $g = (string)($_GET['game'] ?? '');
            if (!game_def($g)) out(['ok' => false, 'error' => 'Unknown game'], 400);
            $since = ($_GET['period'] ?? 'all') === 'week' ? date('Y-m-d H:i:s', strtotime('-7 days')) : '1970-01-01';
            $st = db()->prepare('SELECT c.nickname, c.band, MAX(s.score) AS best, MIN(s.created_at) AS first_at
                FROM scores s JOIN children c ON c.id = s.child_id
                WHERE s.game = ? AND s.created_at >= ? AND c.show_on_board = 1
                GROUP BY c.id, c.nickname, c.band ORDER BY best DESC, first_at ASC LIMIT 20');
            $st->execute([$g, $since]);
            out(['ok' => true, 'rows' => $st->fetchAll()]);
        }
        case 'my_best': {
            $child = active_child();
            if (!$child) out(['ok' => true, 'best' => (object)[]]);
            $st = db()->prepare('SELECT game, MAX(score) AS best FROM scores WHERE child_id = ? GROUP BY game');
            $st->execute([$child['id']]);
            $b = []; foreach ($st->fetchAll() as $r) $b[$r['game']] = (int)$r['best'];
            out(['ok' => true, 'best' => (object)$b]);
        }
        case 'stats':
            out(['ok' => true] + site_stats());
        default:
            out(['ok' => false, 'error' => 'Unknown action'], 404);
    }
} catch (Throwable $e) {
    out(['ok' => false, 'error' => cfg('debug') ? $e->getMessage() : 'Server error'], 500);
}
