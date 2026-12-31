<?php
/**
 * tfl-gate.php — The Final Leap access gate, v1.
 *
 * One self-contained file, identical on every gated site. Behaviour is set by tfl-gate.config.php.
 *
 *  - mode "app"    : a PHP app calls tflg_enforce() at the very top of its bootstrap. Visitors without a valid
 *                    gate cookie are sent to this file's login page.
 *  - mode "static" : the site has no PHP of its own. .htaccess rewrites every request to this file, which checks
 *                    the cookie and then streams the requested file (whitelisted web file types only).
 *
 * Credentials: a user id and an access key. Only a bcrypt hash of the access key is stored. After login a signed,
 * expiring, HttpOnly cookie is issued. Failed logins are rate-limited per IP, with a timed lock-out.
 * Switch off for a site by setting 'enabled' => false in tfl-gate.config.php.
 * Change credentials with:  php tfl-gate.php --set-key   (prints a new key; paste the printed hash into the config)
 */
declare(strict_types=1);

/* PHP 7.4 compatibility (excellence runs on 7.4+). */
if (!function_exists('str_starts_with')) { function str_starts_with(string $h, string $n): bool { return $n === '' || strncmp($h, $n, strlen($n)) === 0; } }
if (!function_exists('str_ends_with')) { function str_ends_with(string $h, string $n): bool { return $n === '' || substr($h, -strlen($n)) === $n; } }
if (!function_exists('str_contains')) { function str_contains(string $h, string $n): bool { return $n === '' || strpos($h, $n) !== false; } }

function tflg_cfg(): array
{
    static $c = null;
    if ($c === null) {
        $f = __DIR__ . '/tfl-gate.config.php';
        $c = is_file($f) ? (array) (require $f) : [];
        $c += [
            'enabled' => true, 'site' => 'site', 'title' => 'Private workspace', 'user' => '', 'hash' => '',
            'secret' => '', 'mode' => 'app', 'base_path' => '', 'ttl' => 43200, 'exempt' => [],
            'max_fails' => 5, 'fail_window' => 900, 'lock_secs' => 900,
        ];
        // Mount path: '' for a (sub)domain root, '/clm' for a sub-folder. 'auto' works it out from the folder
        // this file sits in, so the same zip works at https://host/ and at https://host/clm/.
        if ($c['base_path'] === 'auto') {
            $dr = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
            $me = realpath(__DIR__);
            $b = '';
            if ($dr && $me && strncmp($me, $dr, strlen($dr)) === 0) $b = str_replace('\\', '/', substr($me, strlen($dr)));
            $c['base_path'] = rtrim($b, '/');
        }
    }
    return $c;
}

function tflg_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';
}

function tflg_url(string $q = ''): string
{
    return tflg_cfg()['base_path'] . '/tfl-gate.php' . ($q !== '' ? '?' . $q : '');
}

function tflg_cookie_name(): string
{
    return 'tflgate_' . preg_replace('/[^a-z0-9]/i', '', (string) tflg_cfg()['site']);
}

function tflg_sign(string $s): string
{
    return hash_hmac('sha256', $s, (string) tflg_cfg()['secret']);
}

function tflg_headers(bool $noStore = true): void
{
    if (headers_sent()) return;
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    if ($noStore) header('Cache-Control: no-store, private');
}

function tflg_valid(): bool
{
    $c = tflg_cfg();
    $v = (string) ($_COOKIE[tflg_cookie_name()] ?? '');
    if (!preg_match('/^(\d{9,11})\.([a-f0-9]{64})$/', $v, $m)) return false;
    if ((int) $m[1] < time()) return false;
    return hash_equals(tflg_sign('c|' . $c['site'] . '|' . $c['user'] . '|' . $m[1]), $m[2]);
}

function tflg_issue_cookie(): void
{
    $c = tflg_cfg();
    $exp = time() + (int) $c['ttl'];
    setcookie(tflg_cookie_name(), $exp . '.' . tflg_sign('c|' . $c['site'] . '|' . $c['user'] . '|' . $exp), [
        'expires' => $exp, 'path' => $c['base_path'] !== '' ? $c['base_path'] : '/',
        'secure' => tflg_https(), 'httponly' => true, 'samesite' => 'Lax',
    ]);
}

function tflg_clear_cookie(): void
{
    $c = tflg_cfg();
    setcookie(tflg_cookie_name(), '', [
        'expires' => 1, 'path' => $c['base_path'] !== '' ? $c['base_path'] : '/',
        'secure' => tflg_https(), 'httponly' => true, 'samesite' => 'Lax',
    ]);
}

function tflg_req_path(): string
{
    $p = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    return rawurldecode($p);
}

function tflg_exempt(string $path): bool
{
    foreach ((array) tflg_cfg()['exempt'] as $rx) {
        if (@preg_match($rx, $path) === 1) return true;
    }
    return false;
}

function tflg_safe_next(string $n): string
{
    $base = tflg_cfg()['base_path'];
    $ok = $n !== '' && $n[0] === '/' && !str_starts_with($n, '//') && !str_contains($n, '\\')
        && !preg_match('/[\x00-\x1f]/', $n) && !str_contains($n, 'tfl-gate.php')
        && ($base === '' || $n === $base || str_starts_with($n, $base . '/'));
    return $ok ? $n : ($base . '/');
}

/** Writable directory for rate-limit counters (never needs to be secret). */
function tflg_data_dir(): string
{
    $site = preg_replace('/[^a-z0-9]/i', '', (string) tflg_cfg()['site']);
    foreach ([dirname(__DIR__) . '/.tflgate_' . $site, __DIR__ . '/_gate_data', sys_get_temp_dir() . '/tflgate_' . $site] as $d) {
        if (!is_dir($d)) @mkdir($d, 0700, true);
        if (is_dir($d) && is_writable($d)) {
            if (!is_file($d . '/.htaccess')) @file_put_contents($d . '/.htaccess', "Require all denied\n");
            return $d;
        }
    }
    return sys_get_temp_dir();
}

function tflg_rl_file(): string
{
    return tflg_data_dir() . '/rl_' . sha1(tflg_cfg()['site'] . '|' . ($_SERVER['REMOTE_ADDR'] ?? '?')) . '.json';
}

/** @return array{fails:int[],until:int} */
function tflg_rl_read(): array
{
    $f = tflg_rl_file();
    $d = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
    $d = is_array($d) ? $d : [];
    $c = tflg_cfg();
    $fails = array_values(array_filter((array) ($d['fails'] ?? []), fn($t) => is_int($t) && $t > time() - (int) $c['fail_window']));
    return ['fails' => $fails, 'until' => (int) ($d['until'] ?? 0)];
}

function tflg_rl_write(array $d): void
{
    @file_put_contents(tflg_rl_file(), json_encode($d), LOCK_EX);
}

function tflg_norm_key(string $k): string
{
    return strtoupper(preg_replace('/[\s\-]+/', '', $k) ?? '');
}

function tflg_form_token(): string
{
    $t = (string) time();
    return $t . '.' . tflg_sign('f|' . $t);
}

function tflg_form_token_ok(string $tok): bool
{
    if (!preg_match('/^(\d{9,11})\.([a-f0-9]{64})$/', $tok, $m)) return false;
    $age = time() - (int) $m[1];
    return $age >= 0 && $age <= 7200 && hash_equals(tflg_sign('f|' . $m[1]), $m[2]);
}

function tflg_wants_json(): bool
{
    return stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false
        || strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
        || str_ends_with(tflg_req_path(), '/api.php');
}

/** Call at the very top of a PHP app's bootstrap. Returns normally only for authorised/exempt/CLI requests. */
function tflg_enforce(): void
{
    if (PHP_SAPI === 'cli') return;
    $c = tflg_cfg();
    if (empty($c['enabled'])) return;
    tflg_headers();
    if ($c['hash'] === '' || $c['secret'] === '' || $c['user'] === '') {
        http_response_code(503);
        exit('Access gate is not configured.');
    }
    if (tflg_exempt(tflg_req_path())) return;
    if (tflg_valid()) return;
    if (tflg_wants_json()) {
        http_response_code(401);
        header('Content-Type: application/json');
        exit('{"ok":false,"error":"login_required"}');
    }
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $next = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' ? tflg_safe_next($uri) : ($c['base_path'] . '/');
    header('Location: ' . tflg_url('_tflg=login&next=' . rawurlencode($next)), true, 302);
    exit;
}

function tflg_css(): void
{
    tflg_headers(false);
    header('Content-Type: text/css; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    echo <<<'CSS'
*{box-sizing:border-box}html,body{height:100%}
body{margin:0;font:16px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;color:#e8eefc;
background:radial-gradient(1200px 600px at 20% -10%,#1d4ed8 0,transparent 60%),radial-gradient(900px 500px at 110% 110%,#0ea5e9 0,transparent 55%),#0b1220;
display:flex;align-items:center;justify-content:center;padding:24px}
.card{width:100%;max-width:400px;background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.14);border-radius:16px;padding:32px 28px;backdrop-filter:blur(8px);box-shadow:0 20px 50px rgba(0,0,0,.35)}
.brand{font-size:13px;letter-spacing:.12em;text-transform:uppercase;color:#93c5fd;margin:0 0 6px;font-weight:600}
h1{font-size:22px;margin:0 0 4px;line-height:1.25}.sub{margin:0 0 22px;color:#b6c3df;font-size:14px}
label{display:block;font-size:13px;font-weight:600;margin:14px 0 6px;color:#d6e0f5}
input[type=text],input[type=password]{width:100%;padding:12px 14px;border-radius:10px;border:1px solid rgba(255,255,255,.22);background:rgba(8,14,28,.7);color:#fff;font-size:16px}
input:focus{outline:2px solid #60a5fa;outline-offset:1px}
button{margin-top:22px;width:100%;padding:13px;border:0;border-radius:10px;background:#2563eb;color:#fff;font-size:16px;font-weight:600;cursor:pointer}
button:hover{background:#1d4ed8}button:focus-visible{outline:2px solid #fff;outline-offset:2px}
.err{background:rgba(239,68,68,.16);border:1px solid rgba(248,113,113,.5);color:#fecaca;padding:10px 12px;border-radius:10px;font-size:14px;margin:0 0 6px}
.foot{margin-top:22px;font-size:12.5px;color:#93a4c6;text-align:center}.foot a{color:#bfdbfe}
CSS;
    exit;
}

function tflg_login_page(string $err, string $next, int $status = 200): void
{
    $c = tflg_cfg();
    tflg_headers();
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    $e = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $title = $e((string) $c['title']);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="robots" content="noindex,nofollow"><title>Sign in · ' . $title . '</title>'
        . '<link rel="stylesheet" href="' . $e(tflg_url('_tflg=css')) . '"></head><body><main class="card">'
        . '<p class="brand">The Final Leap</p><h1>' . $title . '</h1><p class="sub">Enter your user id and access key to continue.</p>'
        . ($err !== '' ? '<p class="err" role="alert">' . $e($err) . '</p>' : '')
        . '<form method="post" action="' . $e(tflg_url('_tflg=login')) . '" autocomplete="off">'
        . '<input type="hidden" name="t" value="' . $e(tflg_form_token()) . '">'
        . '<input type="hidden" name="next" value="' . $e($next) . '">'
        . '<label for="u">User id</label><input id="u" name="userid" type="text" required autofocus autocapitalize="none" spellcheck="false">'
        . '<label for="k">Access key</label><input id="k" name="accesskey" type="password" required autocapitalize="characters" spellcheck="false">'
        . '<button type="submit">Sign in</button></form>'
        . '<p class="foot">Need access? Contact <a href="https://thefinalleap.top/contact/">The Final Leap</a>.</p>'
        . '</main></body></html>';
    exit;
}

function tflg_login(): void
{
    $c = tflg_cfg();
    $next = tflg_safe_next((string) ($_REQUEST['next'] ?? ''));
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        if (tflg_valid()) { header('Location: ' . $next, true, 302); exit; }
        tflg_login_page('', $next);
    }
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $h) {
        if (!empty($_SERVER[$h]) && strcasecmp((string) parse_url((string) $_SERVER[$h], PHP_URL_HOST), (string) parse_url('//' . $host, PHP_URL_HOST)) !== 0) {
            tflg_login_page('Request rejected. Please try again.', $next, 400);
        }
    }
    $rl = tflg_rl_read();
    if ($rl['until'] > time()) {
        $m = (int) ceil(($rl['until'] - time()) / 60);
        header('Retry-After: ' . ($rl['until'] - time()));
        tflg_login_page("Too many attempts. Try again in about {$m} minute" . ($m === 1 ? '' : 's') . '.', $next, 429);
    }
    if (!tflg_form_token_ok((string) ($_POST['t'] ?? ''))) {
        tflg_login_page('This form expired. Please try again.', $next, 400);
    }
    $u = strtolower(trim((string) ($_POST['userid'] ?? '')));
    $k = tflg_norm_key((string) ($_POST['accesskey'] ?? ''));
    $okUser = hash_equals(strtolower((string) $c['user']), $u);
    // always run the hash check so timing does not reveal whether the user id was right
    $okKey = password_verify($k, (string) $c['hash']);
    if ($okUser && $okKey && strlen($k) <= 128) {
        tflg_rl_write(['fails' => [], 'until' => 0]);
        session_write_close();
        tflg_issue_cookie();
        header('Location: ' . $next, true, 302);
        exit;
    }
    $rl['fails'][] = time();
    if (count($rl['fails']) >= (int) $c['max_fails']) { $rl['until'] = time() + (int) $c['lock_secs']; $rl['fails'] = []; }
    tflg_rl_write($rl);
    usleep(500000);
    tflg_login_page('That user id or access key is not correct.', $next, 401);
}

function tflg_mime(string $ext): ?string
{
    static $m = [
        'html' => 'text/html; charset=utf-8', 'htm' => 'text/html; charset=utf-8', 'css' => 'text/css; charset=utf-8',
        'js' => 'application/javascript; charset=utf-8', 'mjs' => 'application/javascript; charset=utf-8',
        'json' => 'application/json; charset=utf-8', 'webmanifest' => 'application/manifest+json',
        'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp',
        'svg' => 'image/svg+xml', 'ico' => 'image/x-icon', 'woff' => 'font/woff', 'woff2' => 'font/woff2',
        'ttf' => 'font/ttf', 'otf' => 'font/otf', 'map' => 'application/json',
    ];
    return $m[$ext] ?? null;
}

function tflg_404(): void
{
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Not found');
}

/** Static mode: stream a whitelisted file from this folder after the cookie check. */
function tflg_serve(): void
{
    $c = tflg_cfg();
    tflg_headers();
    if (empty($c['enabled'])) { /* gate off: still serve, no check */ }
    elseif ($c['hash'] === '' || $c['secret'] === '' || $c['user'] === '') { http_response_code(503); exit('Access gate is not configured.'); }
    elseif (!tflg_exempt(tflg_req_path()) && !tflg_valid()) {
        if (tflg_wants_json()) { http_response_code(401); header('Content-Type: application/json'); exit('{"ok":false,"error":"login_required"}'); }
        $next = tflg_safe_next((string) ($_SERVER['REQUEST_URI'] ?? '/'));
        header('Location: ' . tflg_url('_tflg=login&next=' . rawurlencode($next)), true, 302);
        exit;
    }
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['GET', 'HEAD'], true)) { http_response_code(405); header('Allow: GET, HEAD'); exit; }
    $path = tflg_req_path();
    $base = $c['base_path'];
    if ($base !== '') {
        if ($path === $base) { header('Location: ' . $base . '/', true, 301); exit; }
        if (!str_starts_with($path, $base . '/')) tflg_404();
        $path = substr($path, strlen($base));
    }
    if ($path === '' || str_contains($path, "\0") || str_contains($path, '\\')) tflg_404();
    $segs = explode('/', $path);
    foreach ($segs as $s) {
        if ($s === '..' || ($s !== '' && $s[0] === '.')) tflg_404();
    }
    $root = realpath(__DIR__);
    $full = realpath($root . $path);
    if ($full !== false && is_dir($full)) {
        if (substr($path, -1) !== '/') { header('Location: ' . $base . $path . '/' . (isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''), true, 301); exit; }
        $full = realpath($full . '/index.html');
    }
    if ($full === false || !is_file($full) || !str_starts_with($full, $root . DIRECTORY_SEPARATOR)) tflg_404();
    $rel = substr($full, strlen($root) + 1);
    if (preg_match('#^(tfl-gate[^/]*|_gate_data)(/|$)#', $rel)) tflg_404();
    $mime = tflg_mime(strtolower(pathinfo($full, PATHINFO_EXTENSION)));
    if ($mime === null) tflg_404();
    $mt = (int) filemtime($full);
    $etag = '"' . dechex($mt) . '-' . dechex((int) filesize($full)) . '"';
    header('Content-Type: ' . $mime);
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('ETag: ' . $etag);
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mt) . ' GMT');
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) { http_response_code(304); exit; }
    header('Content-Length: ' . filesize($full));
    if ($method !== 'HEAD') readfile($full);
    exit;
}

function tflg_main(): void
{
    $c = tflg_cfg();
    $a = (string) ($_GET['_tflg'] ?? '');
    if ($a === 'css') tflg_css();
    if ($a === 'logout') {
        tflg_headers();
        tflg_clear_cookie();
        header('Location: ' . tflg_url(), true, 302);
        exit;
    }
    if ($a === 'login' || ($c['mode'] === 'app') || isset($_GET['next'])) {
        if (empty($c['enabled'])) { header('Location: ' . $c['base_path'] . '/', true, 302); exit; }
        if ($c['hash'] === '' || $c['secret'] === '') { http_response_code(503); exit('Access gate is not configured.'); }
        tflg_login();
    }
    tflg_serve();
}

/* CLI helper: php tfl-gate.php --set-key  → prints a fresh key and its hash */
if (PHP_SAPI === 'cli' && isset($argv[1]) && $argv[1] === '--set-key' && realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    $al = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $g = [];
    for ($i = 0; $i < 4; $i++) { $s = ''; for ($j = 0; $j < 4; $j++) $s .= $al[random_int(0, 31)]; $g[] = $s; }
    $key = implode('-', $g);
    echo "access key : $key\nhash       : " . password_hash(tflg_norm_key($key), PASSWORD_BCRYPT, ['cost' => 12]) . "\n";
    exit;
}

if (PHP_SAPI !== 'cli' && (defined('TFLG_RUN') || realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__)) {
    tflg_main();
}
