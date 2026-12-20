<?php
declare(strict_types=1);

/**
 * Watoto Kenya ODV — Back office
 * Nucleo: costanti, configurazione, database, sessione, sicurezza, utilità.
 * Richiede PHP 8.3+ e MySQL/MariaDB (PDO).
 */

define('ADMIN_DIR', dirname(__DIR__));
define('SITE_ROOT', dirname(ADMIN_DIR));
define('CFG_FILE', ADMIN_DIR . '/storage/config.php');
const APP_VERSION = '1.0.0';

mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Rome');

if (PHP_VERSION_ID < 80300) {
    http_response_code(500);
    exit('Questo back office richiede PHP 8.3 o superiore (versione attuale: ' . PHP_VERSION . ').');
}

/* ------------------------------------------------------------------ utilità */

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

/** URL pubblico della cartella del sito (radice che contiene /admin), senza slash finale. */
function site_url(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/admin/index.php');
    $adminPath = rtrim(dirname($script), '/');
    $sitePath = rtrim(dirname($adminPath), '/');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return (is_https() ? 'https' : 'http') . '://' . $host . $sitePath;
}

function admin_path(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/admin/index.php');
    return rtrim(dirname($script), '/');
}

function url(string $page = 'dashboard', array $q = []): string
{
    $q = ['p' => $page] + $q;
    return 'index.php?' . http_build_query($q);
}

function slugify(string $s): string
{
    $s = mb_strtolower(trim($s));
    $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
    if ($t !== false && $t !== '') {
        $s = $t;
    }
    $s = preg_replace('~[^a-z0-9]+~', '-', $s) ?? '';
    $s = trim($s, '-');
    return mb_substr($s, 0, 70) ?: 'senza-titolo';
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function fmt_dt(?string $dt): string
{
    if (!$dt) {
        return '—';
    }
    $t = strtotime($dt);
    return $t ? date('d/m/Y H:i', $t) : $dt;
}

function human_size(int $b): string
{
    if ($b < 1024) {
        return $b . ' B';
    }
    if ($b < 1048576) {
        return round($b / 1024) . ' KB';
    }
    return round($b / 1048576, 1) . ' MB';
}

/* ------------------------------------------------------------ configurazione */

function config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        if (!is_file(CFG_FILE)) {
            $cfg = [];
        } else {
            $cfg = require CFG_FILE;
            if (!is_array($cfg)) {
                $cfg = [];
            }
        }
    }
    return $cfg;
}

function is_installed(): bool
{
    return !empty(config()['db']['name']) && is_file(CFG_FILE);
}

/* ------------------------------------------------------------------ database */

final class DB
{
    private static ?PDO $pdo = null;

    public static function connect(array $c): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $c['host'],
            (int)($c['port'] ?? 3306),
            $c['name']
        );
        return new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4, time_zone = '+00:00'",
        ]);
    }

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = self::connect(config()['db']);
        }
        return self::$pdo;
    }

    /** Sostituisce {p} con il prefisso delle tabelle. */
    public static function sql(string $sql): string
    {
        return str_replace('{p}', config()['db']['prefix'] ?? 'wk_', $sql);
    }

    public static function q(string $sql, array $params = []): PDOStatement
    {
        $st = self::pdo()->prepare(self::sql($sql));
        $st->execute($params);
        return $st;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::q($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $r = self::q($sql, $params)->fetch();
        return $r === false ? null : $r;
    }

    public static function val(string $sql, array $params = []): mixed
    {
        $r = self::q($sql, $params)->fetchColumn();
        return $r === false ? null : $r;
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql = 'INSERT INTO {p}' . $table . ' (' . implode(',', array_map(fn($c) => "`$c`", $cols)) . ') VALUES ('
            . implode(',', array_fill(0, count($cols), '?')) . ')';
        self::q($sql, array_values($data));
        return (int)self::pdo()->lastInsertId();
    }

    public static function schema(string $prefix): array
    {
        $p = $prefix;
        $o = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        return [
            "CREATE TABLE IF NOT EXISTS `{$p}users` (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                email VARCHAR(190) NOT NULL,
                name VARCHAR(120) NOT NULL,
                role VARCHAR(20) NOT NULL DEFAULT 'editor',
                pass_hash VARCHAR(255) NOT NULL,
                active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                last_login_at DATETIME NULL,
                UNIQUE KEY uq_email (email)
            ) $o",
            "CREATE TABLE IF NOT EXISTS `{$p}login_attempts` (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                ip VARCHAR(45) NOT NULL,
                email VARCHAR(190) NOT NULL,
                ok TINYINT(1) NOT NULL DEFAULT 0,
                at DATETIME NOT NULL,
                KEY ix_ip_at (ip, at)
            ) $o",
            "CREATE TABLE IF NOT EXISTS `{$p}revisions` (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                path VARCHAR(255) NOT NULL,
                content MEDIUMBLOB NOT NULL,
                size INT UNSIGNED NOT NULL DEFAULT 0,
                user_id INT UNSIGNED NULL,
                note VARCHAR(190) NULL,
                created_at DATETIME NOT NULL,
                KEY ix_path (path, id)
            ) $o",
            "CREATE TABLE IF NOT EXISTS `{$p}changelog` (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                user_id INT UNSIGNED NULL,
                user_name VARCHAR(120) NOT NULL,
                action VARCHAR(40) NOT NULL,
                target VARCHAR(255) NOT NULL DEFAULT '',
                lang VARCHAR(5) NOT NULL DEFAULT '',
                summary VARCHAR(500) NOT NULL DEFAULT '',
                revision_id INT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                KEY ix_created (created_at),
                KEY ix_target (target)
            ) $o",
            "CREATE TABLE IF NOT EXISTS `{$p}page_state` (
                path VARCHAR(190) NOT NULL PRIMARY KEY,
                pair_path VARCHAR(190) NULL,
                lang VARCHAR(5) NOT NULL DEFAULT '',
                needs_review TINYINT(1) NOT NULL DEFAULT 0,
                last_edit_at DATETIME NULL,
                last_edit_by VARCHAR(120) NULL
            ) $o",
            "CREATE TABLE IF NOT EXISTS `{$p}settings` (
                k VARCHAR(100) NOT NULL PRIMARY KEY,
                v TEXT NULL
            ) $o",
        ];
    }
}

function setting(string $key, ?string $default = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (DB::all('SELECT k, v FROM {p}settings') as $r) {
                $cache[$r['k']] = $r['v'];
            }
        } catch (Throwable) {
        }
    }
    return $cache[$key] ?? $default;
}

function set_setting(string $key, string $value): void
{
    DB::q('INSERT INTO {p}settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$key, $value]);
}

function base_url(): string
{
    return rtrim(setting('base_url', 'https://www.watotokenya.org') ?? '', '/');
}

/* ------------------------------------------------------------------ sessione */

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('wkadmin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => admin_path() . '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
    // scadenza per inattività: 3 ore
    if (isset($_SESSION['last']) && time() - (int)$_SESSION['last'] > 10800) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last'] = time();
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(?string $token): bool
{
    start_session();
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function send_security_headers(bool $noCache = true): void
{
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; media-src 'self' blob:; font-src 'self'; style-src 'self'; script-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
    if ($noCache) {
        header('Cache-Control: no-store, max-age=0');
    }
}

/* -------------------------------------------------------------- autenticazione */

function current_user(): ?array
{
    static $u = false;
    if ($u !== false) {
        return $u;
    }
    start_session();
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $row = DB::one('SELECT id, email, name, role, active FROM {p}users WHERE id = ?', [(int)$_SESSION['uid']]);
        if ($row && (int)$row['active'] === 1) {
            $u = $row;
        } else {
            $_SESSION = [];
        }
    }
    return $u;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        header('Location: login.php');
        exit;
    }
    return $u;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function login_blocked(string $email): bool
{
    $since = date('Y-m-d H:i:s', time() - 900);
    $n = (int)DB::val('SELECT COUNT(*) FROM {p}login_attempts WHERE ok = 0 AND at > ? AND (ip = ? OR email = ?)', [$since, client_ip(), $email]);
    return $n >= 6;
}

function attempt_login(string $email, string $password): ?string
{
    $email = mb_strtolower(trim($email));
    if (login_blocked($email)) {
        return 'Troppi tentativi falliti. Riprova tra 15 minuti.';
    }
    $u = DB::one('SELECT * FROM {p}users WHERE email = ?', [$email]);
    $ok = $u && (int)$u['active'] === 1 && password_verify($password, $u['pass_hash']);
    DB::insert('login_attempts', ['ip' => client_ip(), 'email' => $email, 'ok' => $ok ? 1 : 0, 'at' => now()]);
    if (!$ok) {
        if (!$u) {
            password_verify($password, '$2y$10$abcdefghijklmnopqrstuuJ3bQ5mZ5Zk3kQ0Qn7v3m0fW8mY5xk3G'); // tempo costante
        }
        return 'Email o password non corretti.';
    }
    start_session();
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
    DB::q('UPDATE {p}users SET last_login_at = ? WHERE id = ?', [now(), $u['id']]);
    if (password_needs_rehash($u['pass_hash'], PASSWORD_DEFAULT)) {
        DB::q('UPDATE {p}users SET pass_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    }
    DB::q('DELETE FROM {p}login_attempts WHERE at < ?', [date('Y-m-d H:i:s', time() - 86400 * 7)]);
    log_change('login', '', '', 'Accesso al pannello', null, (int)$u['id'], (string)$u['name']);
    return null;
}

function check_password_strength(string $p): ?string
{
    if (mb_strlen($p) < 10) {
        return 'La password deve avere almeno 10 caratteri.';
    }
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) {
        return 'La password deve contenere almeno una lettera e un numero.';
    }
    return null;
}

/* ----------------------------------------------------------------- changelog */

function log_change(string $action, string $target, string $lang, string $summary, ?int $revisionId = null, ?int $userId = null, ?string $userName = null): void
{
    try {
        $u = current_user();
        DB::insert('changelog', [
            'user_id' => $userId ?? ($u['id'] ?? null),
            'user_name' => $userName ?? ($u['name'] ?? 'sistema'),
            'action' => $action,
            'target' => mb_substr($target, 0, 255),
            'lang' => $lang,
            'summary' => mb_substr($summary, 0, 500),
            'revision_id' => $revisionId,
            'created_at' => now(),
        ]);
    } catch (Throwable) {
    }
}

function action_label(string $a): string
{
    return [
        'login' => 'Accesso', 'page.save' => 'Pagina modificata', 'page.restore' => 'Versione ripristinata',
        'slides.save' => 'Slide aggiornate', 'media.upload' => 'Foto caricata', 'media.delete' => 'Foto eliminata',
        'news.create' => 'Notizia creata', 'news.update' => 'Notizia modificata', 'news.delete' => 'Notizia eliminata',
        'footer.save' => 'Piè di pagina modificato', 'user.create' => 'Utente creato', 'user.update' => 'Utente modificato',
        'user.delete' => 'Utente eliminato', 'settings.save' => 'Impostazioni salvate', 'sitemap.rebuild' => 'Sitemap rigenerata',
        'doc.upload' => 'Documento caricato', 'doc.delete' => 'Documento eliminato', 'install' => 'Installazione',
    ][$a] ?? $a;
}

/* ----------------------------------------------------------------- risposte */

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function write_atomic(string $file, string $content): void
{
    $dir = dirname($file);
    $tmp = tempnam($dir, '.wk');
    if ($tmp === false) {
        throw new RuntimeException('Impossibile scrivere in ' . basename($dir) . ' (permessi?).');
    }
    if (file_put_contents($tmp, $content) === false) {
        @unlink($tmp);
        throw new RuntimeException('Scrittura del file non riuscita.');
    }
    $perm = is_file($file) ? (fileperms($file) & 0777) : 0644;
    @chmod($tmp, $perm ?: 0644);
    if (!@rename($tmp, $file)) {
        @unlink($tmp);
        throw new RuntimeException('Impossibile sostituire il file (permessi?).');
    }
}
