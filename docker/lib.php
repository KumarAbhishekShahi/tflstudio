<?php
/*
 * Helpers for the Docker-only config files and docker/init.php. LOCAL TESTING ONLY.
 * Every value comes from an environment variable set in docker-compose.yml, with a safe local default.
 * Keys the app needs (signing, encryption) are generated once and kept in the "secrets" volume,
 * so they survive container rebuilds. Nothing here is a production secret.
 */
declare(strict_types=1);

if (!function_exists('dk_env')) {
    function dk_env(string $name, string $default = ''): string
    {
        $v = getenv($name);
        return ($v === false || $v === '') ? $default : (string) $v;
    }

    function dk_bool(string $name, bool $default = false): bool
    {
        $v = getenv($name);
        if ($v === false || $v === '') return $default;
        return in_array(strtolower((string) $v), ['1', 'true', 'yes', 'on'], true);
    }

    /** A random key made on first use and stored in /var/lib/app-secrets (a Docker volume). */
    function dk_key(string $name, int $bytes = 32, string $format = 'hex'): string
    {
        $dir = '/var/lib/app-secrets';
        $file = $dir . '/' . preg_replace('/[^a-z0-9_.-]/i', '', $name);
        if (is_file($file)) {
            $v = trim((string) file_get_contents($file));
            if ($v !== '') return $v;
        }
        $raw = random_bytes($bytes);
        $v = $format === 'base64' ? base64_encode($raw) : bin2hex($raw);
        if (!is_dir($dir)) @mkdir($dir, 0770, true);
        @file_put_contents($file, $v, LOCK_EX);
        return $v;
    }

    /** Wait (up to ~90 s) for the database container, then return a PDO connection. */
    function dk_pdo(bool $wait = true): PDO
    {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            dk_env('DB_HOST', 'db'), dk_env('DB_PORT', '3306'), dk_env('DB_NAME', 'app'));
        $tries = $wait ? 45 : 1;
        for ($i = 1; ; $i++) {
            try {
                return new PDO($dsn, dk_env('DB_USER', 'app'), dk_env('DB_PASS', 'app'),
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
            } catch (PDOException $e) {
                if ($i >= $tries) {
                    fwrite(STDERR, "[docker] database not reachable: {$e->getMessage()}\n");
                    exit(1);
                }
                if ($i === 1) echo "[docker] waiting for the database...\n";
                sleep(2);
            }
        }
    }

    function dk_say(string $msg): void
    {
        echo "[docker] {$msg}\n";
    }
}
