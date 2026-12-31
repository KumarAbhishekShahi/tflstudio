<?php
declare(strict_types=1);

/* Access gate (login). Runs first; see tfl-gate.php and tfl-gate.config.php. */
require __DIR__ . '/../tfl-gate.php';
tflg_enforce();

$CONFIG = require __DIR__ . '/../config.php';
define('PREVIEW', getenv('LEAP_PREVIEW') === '1');

if (!empty($CONFIG['debug'])) { ini_set('display_errors', '1'); error_reporting(E_ALL); }
else { ini_set('display_errors', '0'); }

date_default_timezone_set('Asia/Kolkata');

if (session_status() !== PHP_SESSION_ACTIVE) {
    // Also trust X-Forwarded-Proto so cookies are marked Secure behind reverse proxies
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
           || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    session_name('leapsid');
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

/* ---------------- database ---------------- */
function db(): PDO {
    static $pdo = null;
    global $CONFIG;
    if ($pdo) return $pdo;
    $dsn = $CONFIG['db_dsn'];
    if (str_starts_with($dsn, 'sqlite:')) {
        $dir = dirname(substr($dsn, 7));
        if (!is_dir($dir)) mkdir($dir, 0775, true);
    }
    $pdo = new PDO($dsn, $CONFIG['db_user'] ?: null, $CONFIG['db_pass'] ?: null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    if (str_starts_with($dsn, 'sqlite:')) { $pdo->exec('PRAGMA foreign_keys = ON'); $pdo->exec('PRAGMA journal_mode = WAL'); }
    migrate($pdo);
    return $pdo;
}

function migrate(PDO $pdo): void {
    $isMy = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
    $id = $isMy ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $txt = $isMy ? 'VARCHAR(255)' : 'TEXT';
    $long = 'TEXT';
    $tables = [
        "CREATE TABLE IF NOT EXISTS parents (id $id, name $txt NOT NULL, email $txt NOT NULL UNIQUE, phone $txt NOT NULL, city $txt, password_hash $txt NOT NULL, consent_at $txt NOT NULL, created_at $txt NOT NULL)",
        "CREATE TABLE IF NOT EXISTS children (id $id, parent_id INT NOT NULL, nickname $txt NOT NULL, band $txt NOT NULL, school $txt, show_on_board INT NOT NULL DEFAULT 0, created_at $txt NOT NULL, FOREIGN KEY (parent_id) REFERENCES parents(id) ON DELETE CASCADE)",
        "CREATE TABLE IF NOT EXISTS scores (id $id, child_id INT NOT NULL, game $txt NOT NULL, band $txt NOT NULL, score INT NOT NULL, created_at $txt NOT NULL, FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE)",
        "CREATE TABLE IF NOT EXISTS plays (id $id, game $txt NOT NULL, created_at $txt NOT NULL)",
        "CREATE TABLE IF NOT EXISTS enquiries (id $id, type $txt NOT NULL, name $txt NOT NULL, phone $txt NOT NULL, email $txt, org $txt, child_age $txt, area $txt, message $long, status $txt NOT NULL DEFAULT 'new', created_at $txt NOT NULL)",
        "CREATE TABLE IF NOT EXISTS pledges (id $id, org $txt NOT NULL, name $txt NOT NULL, email $txt NOT NULL, phone $txt, amount INT NOT NULL, focus $txt, message $long, created_at $txt NOT NULL)",
        "CREATE TABLE IF NOT EXISTS questions (id $id, child_id INT, nickname $txt NOT NULL, band $txt NOT NULL, question $long NOT NULL, answer $long, approved INT NOT NULL DEFAULT 0, created_at $txt NOT NULL)",
    ];
    foreach ($tables as $sql) $pdo->exec($sql);
}

/* ---------------- helpers ---------------- */
function h(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function now(): string { return date('Y-m-d H:i:s'); }
function cfg(string $k) { global $CONFIG; return $CONFIG[$k] ?? null; }
function inr($n): string {
    $n = (string)round((float)$n);
    $neg = str_starts_with($n, '-'); if ($neg) $n = substr($n, 1);
    if (strlen($n) > 3) { $last = substr($n, -3); $rest = substr($n, 0, -3); $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest); $n = $rest . ',' . $last; }
    return ($neg ? '-' : '') . $n;
}
function redirect(string $to): never { header('Location: ' . $to); exit; }
function post(string $k, int $max = 500): string { return mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max); }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }
function csrf_ok(): bool {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    return is_string($t) && hash_equals(csrf_token(), $t);
}
function honeypot_tripped(): bool { return !empty($_POST['website']); }
function honeypot_field(): string { return '<div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>'; }

function flash(?string $msg = null, string $kind = 'ok'): ?array {
    if ($msg !== null) { $_SESSION['flash'] = ['m' => $msg, 'k' => $kind]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

/* ---------------- auth ---------------- */
function current_parent(): ?array {
    if (empty($_SESSION['parent_id'])) return null;
    static $p = false;
    if ($p === false) {
        $st = db()->prepare('SELECT id, name, email, phone, city, created_at FROM parents WHERE id = ?');
        $st->execute([$_SESSION['parent_id']]);
        $p = $st->fetch() ?: null;
        if (!$p) unset($_SESSION['parent_id']);
    }
    return $p;
}
function require_parent(): array {
    $p = current_parent();
    if (!$p) { flash('Please log in first.', 'warn'); redirect('login.php'); }
    return $p;
}
function children_of(int $pid): array {
    $st = db()->prepare('SELECT * FROM children WHERE parent_id = ? ORDER BY id');
    $st->execute([$pid]);
    return $st->fetchAll();
}
function active_child(): ?array {
    $p = current_parent(); if (!$p) return null;
    $cid = (int)($_SESSION['child_id'] ?? 0);
    foreach (children_of((int)$p['id']) as $c) if ((int)$c['id'] === $cid) return $c;
    $kids = children_of((int)$p['id']);
    if ($kids) { $_SESSION['child_id'] = (int)$kids[0]['id']; return $kids[0]; }
    return null;
}
function is_admin(): bool { return !empty($_SESSION['is_admin']); }

/* ---------------- stats ---------------- */
function site_stats(): array {
    try {
        $d = db();
        return [
            'plays'    => (int)$d->query('SELECT COUNT(*) FROM plays')->fetchColumn(),
            'families' => (int)$d->query('SELECT COUNT(*) FROM parents')->fetchColumn(),
            'explorers'=> (int)$d->query('SELECT COUNT(*) FROM children')->fetchColumn(),
            'questions'=> (int)$d->query('SELECT COUNT(*) FROM questions')->fetchColumn(),
            'schools'  => (int)$d->query("SELECT COUNT(DISTINCT LOWER(TRIM(school))) FROM children WHERE school IS NOT NULL AND school <> ''")->fetchColumn(),
        ];
    } catch (Throwable $e) { return ['plays' => 0, 'families' => 0, 'explorers' => 0, 'questions' => 0, 'schools' => 0]; }
}

require_once __DIR__ . '/content.php';
require_once __DIR__ . '/art.php';
require_once __DIR__ . '/layout.php';
