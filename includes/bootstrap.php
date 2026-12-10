<?php
/**
 * HUMANITARIAN360 - application bootstrap.
 * Loaded by every page and API endpoint. Provides: config, PDO, session, CSRF,
 * authentication, role-based permissions, audit log, notifications and helpers.
 */
declare(strict_types=1);

define('H360_ROOT', dirname(__DIR__));
$GLOBALS['H360_CONFIG'] = require H360_ROOT . '/config/config.php';

/* ------------------------------------------------------------------ config */
function cfg(string $path, mixed $default = null): mixed
{
    $node = $GLOBALS['H360_CONFIG'];
    foreach (explode('.', $path) as $key) {
        if (!is_array($node) || !array_key_exists($key, $node)) {
            return $default;
        }
        $node = $node[$key];
    }
    return $node;
}

date_default_timezone_set((string) cfg('app.timezone', 'UTC'));
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', cfg('app.env') === 'local' && PHP_SAPI === 'cli' ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', H360_ROOT . '/storage/logs/php-error.log');

/* ----------------------------------------------------------------- helpers */
function e(mixed $v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $cfg = cfg('app.base_path', 'auto');
    if ($cfg !== 'auto' && $cfg !== null) {
        return $base = rtrim((string) $cfg, '/');
    }
    $doc  = rtrim(str_replace('\\', '/', (string) (realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '')), '/');
    $root = str_replace('\\', '/', H360_ROOT);
    if ($doc !== '' && str_starts_with(strtolower($root), strtolower($doc))) {
        return $base = rtrim(substr($root, strlen($doc)), '/');
    }
    return $base = '';
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = H360_ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function money(float|int|string|null $n, bool $symbol = true): string
{
    $s = number_format((float) $n, 2);
    return $symbol ? setting('currency_symbol', 'Rs.') . ' ' . $s : $s;
}

function fmt_date(?string $d, string $fmt = 'd M Y'): string
{
    if (!$d || str_starts_with($d, '0000')) {
        return '—';
    }
    $t = strtotime($d);
    return $t ? date($fmt, $t) : '—';
}

function label(?string $v): string
{
    return $v === null || $v === '' ? '—' : ucwords(str_replace('_', ' ', $v));
}

/* ---------------------------------------------------------------- database */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $c = cfg('db');
    $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset={$c['charset']}";
    $mode = "ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION";
    try {
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET sql_mode='{$mode}', time_zone='" . date('P') . "', NAMES utf8mb4",
        ]);
    } catch (PDOException $ex) {
        error_log('DB connection failed: ' . $ex->getMessage());
        if (defined('H360_API') || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
            json_out(['ok' => false, 'message' => 'Database connection failed. Check config/config.php.'], 500);
        }
        http_response_code(500);
        exit('<h2 style="font-family:sans-serif">Database connection failed</h2><p style="font-family:sans-serif">Check the credentials in <code>config/config.php</code> and make sure the <code>humanitarian360</code> database has been imported.</p>');
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function fetch_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function fetch_one(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function fetch_val(string $sql, array $params = []): mixed
{
    $r = q($sql, $params)->fetchColumn();
    return $r === false ? null : $r;
}

/* ---------------------------------------------------------------- settings */
function setting(string $key, ?string $default = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (fetch_all('SELECT skey, svalue FROM settings') as $r) {
                $cache[$r['skey']] = $r['svalue'];
            }
        } catch (Throwable) {
        }
    }
    return array_key_exists($key, $cache) && $cache[$key] !== null ? (string) $cache[$key] : $default;
}

function set_setting(string $key, ?string $value): void
{
    q('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)', [$key, $value]);
}

/* ----------------------------------------------------------------- session */
function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; font-src 'self' data:; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_name((string) cfg('app.session_name', 'H360SESSID'));
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => (base_path() ?: '') . '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    $now = time();
    $fp  = hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|h360');
    if (isset($_SESSION['uid'])) {
        $expired = isset($_SESSION['last_seen']) && ($now - (int) $_SESSION['last_seen']) > (int) cfg('app.session_lifetime', 7200);
        $hijack  = isset($_SESSION['fp']) && !hash_equals((string) $_SESSION['fp'], $fp);
        if ($expired || $hijack) {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['flash_msg'] = ['warning', $expired ? 'Your session expired. Please sign in again.' : 'Session could not be verified. Please sign in again.'];
        }
    }
    $_SESSION['fp'] = $fp;
    $_SESSION['last_seen'] = $now;
}

send_security_headers();
start_session();

/* -------------------------------------------------------------------- CSRF */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
}

function csrf_require(): void
{
    if (!csrf_valid()) {
        if (defined('H360_API')) {
            json_out(['ok' => false, 'message' => 'Security token expired. Please refresh the page and try again.'], 419);
        }
        http_response_code(419);
        exit('Security token invalid or expired. Go back, refresh the page and try again.');
    }
}

/* ------------------------------------------------------------------- flash */
function flash(string $type, string $msg): void
{
    $_SESSION['flash_msg'] = [$type, $msg];
}

function take_flash(): ?array
{
    $f = $_SESSION['flash_msg'] ?? null;
    unset($_SESSION['flash_msg']);
    return $f;
}

/* -------------------------------------------------------------------- auth */
const ROLES = ['admin' => 'Administrator', 'manager' => 'Manager', 'staff' => 'Staff', 'volunteer' => 'Volunteer', 'donor' => 'Donor'];

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (!empty($_SESSION['uid'])) {
        $row = fetch_one('SELECT id, name, email, role, phone, avatar, status, last_login_at, created_at FROM users WHERE id = ?', [$_SESSION['uid']]);
        if ($row && $row['status'] === 'active') {
            $user = $row;
        } else {
            unset($_SESSION['uid']);
        }
    }
    return $user;
}

function user_id(): int
{
    return (int) (current_user()['id'] ?? 0);
}

function user_role(): string
{
    return (string) (current_user()['role'] ?? '');
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        if (defined('H360_API')) {
            json_out(['ok' => false, 'message' => 'Your session has expired. Please sign in again.', 'login' => true], 401);
        }
        redirect('login.php');
    }
    return $u;
}

function perm_matrix(): array
{
    static $m = null;
    if ($m === null) {
        $m = [];
        foreach (fetch_all('SELECT role, module, can_view, can_create, can_edit, can_delete FROM role_permissions') as $r) {
            $m[$r['role']][$r['module']] = ['view' => (bool) $r['can_view'], 'create' => (bool) $r['can_create'], 'edit' => (bool) $r['can_edit'], 'delete' => (bool) $r['can_delete']];
        }
    }
    return $m;
}

/** Permission check. Administrators always have full access to prevent lock-out. */
function can(string $module, string $action = 'view'): bool
{
    $u = current_user();
    if (!$u) {
        return false;
    }
    if ($u['role'] === 'admin') {
        return true;
    }
    return perm_matrix()[$u['role']][$module][$action] ?? false;
}

function require_perm(string $module, string $action = 'view'): void
{
    require_login();
    if (!can($module, $action)) {
        if (defined('H360_API')) {
            json_out(['ok' => false, 'message' => 'You do not have permission to do that.'], 403);
        }
        http_response_code(403);
        render_error_page(403, 'Access denied', 'Your role does not have permission to open this page.');
    }
}

function render_error_page(int $code, string $title, string $msg): never
{
    require_once __DIR__ . '/layout.php';
    page_start(['title' => $title, 'active' => '']);
    echo '<div class="empty-state card-soft"><div class="empty-icon"><i class="bi bi-shield-lock"></i></div><h3>' . e($title) . '</h3><p>' . e($msg) . '</p><a class="btn btn-primary" href="' . e(url('dashboard.php')) . '"><i class="bi bi-house"></i> Back to dashboard</a></div>';
    page_end();
    exit;
}

function password_policy_error(string $pw): ?string
{
    if (strlen($pw) < 8) {
        return 'Password must be at least 8 characters.';
    }
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
        return 'Password must contain both letters and numbers.';
    }
    return null;
}

function log_login(?int $uid, string $email, bool $ok, ?string $reason = null): void
{
    try {
        q('INSERT INTO login_history (user_id, email, ip_address, user_agent, success, reason) VALUES (?,?,?,?,?,?)', [
            $uid, mb_substr($email, 0, 190), client_ip(), mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255), $ok ? 1 : 0, $reason,
        ]);
    } catch (Throwable $ex) {
        error_log('login log failed: ' . $ex->getMessage());
    }
}

/** Returns null on success or an error message. */
function attempt_login(string $email, string $password): ?string
{
    $email = strtolower(trim($email));
    $max   = (int) cfg('app.max_login_fails', 5);
    $mins  = (int) cfg('app.lock_minutes', 15);
    $fails = (int) fetch_val(
        'SELECT COUNT(*) FROM login_history WHERE success = 0 AND created_at > (NOW() - INTERVAL ' . $mins . ' MINUTE) AND (email = ? OR ip_address = ?)',
        [$email, client_ip()]
    );
    if ($fails >= $max) {
        log_login(null, $email, false, 'locked');
        return "Too many failed attempts. Please wait {$mins} minutes and try again.";
    }
    $user = fetch_one('SELECT * FROM users WHERE email = ?', [$email]);
    // Always run a hash verification to keep timing similar for unknown accounts.
    $hash = $user['password_hash'] ?? password_hash('dummy-password', PASSWORD_DEFAULT);
    $ok   = password_verify($password, $hash);
    if (!$user || !$ok) {
        log_login($user ? (int) $user['id'] : null, $email, false, 'bad_credentials');
        return 'Incorrect email or password.';
    }
    if ($user['status'] !== 'active') {
        log_login((int) $user['id'], $email, false, 'inactive');
        return $user['status'] === 'pending' ? 'Your account is awaiting approval by an administrator.' : 'This account has been deactivated.';
    }
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $user['id'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    $_SESSION['fp'] = hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|h360');
    q('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
    log_login((int) $user['id'], $email, true);
    audit('login', 'user', (int) $user['id'], 'Signed in', (int) $user['id']);
    return null;
}

function logout_user(): void
{
    if (!empty($_SESSION['uid'])) {
        audit('logout', 'user', (int) $_SESSION['uid'], 'Signed out');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ------------------------------------------------------------------- audit */
function audit(string $action, ?string $entity = null, ?int $entityId = null, ?string $summary = null, ?int $uid = null): void
{
    try {
        q('INSERT INTO audit_logs (user_id, action, entity, entity_id, summary, ip_address) VALUES (?,?,?,?,?,?)', [
            $uid ?? ($_SESSION['uid'] ?? null), $action, $entity, $entityId, $summary !== null ? mb_substr($summary, 0, 255) : null, client_ip(),
        ]);
    } catch (Throwable $ex) {
        error_log('audit failed: ' . $ex->getMessage());
    }
}

/* ----------------------------------------------------------- notifications */
function notify_user(int $uid, string $type, string $title, string $message = '', string $link = '', bool $email = true): void
{
    try {
        q('INSERT INTO notifications (user_id, type, title, message, link) VALUES (?,?,?,?,?)', [$uid, $type, mb_substr($title, 0, 150), mb_substr($message, 0, 500), $link !== '' ? mb_substr($link, 0, 255) : null]);
        if ($email && setting('mail_enabled', '0') === '1') {
            $addr = fetch_one('SELECT email, name FROM users WHERE id = ? AND status = "active"', [$uid]);
            if ($addr) {
                require_once __DIR__ . '/mailer.php';
                send_mail($addr['email'], $title, '<p>Hello ' . e($addr['name']) . ',</p><p>' . e($message) . '</p>' . ($link ? '<p><a href="' . e(absolute_url($link)) . '">Open in HUMANITARIAN360</a></p>' : ''));
            }
        }
    } catch (Throwable $ex) {
        error_log('notify failed: ' . $ex->getMessage());
    }
}

/** Notify every active user holding one of the roles (optionally excluding the actor). */
function notify_roles(array $roles, string $type, string $title, string $message = '', string $link = '', bool $excludeSelf = true): void
{
    if (!$roles) {
        return;
    }
    $in = implode(',', array_fill(0, count($roles), '?'));
    $rows = fetch_all("SELECT id FROM users WHERE status = 'active' AND role IN ($in)", array_values($roles));
    foreach ($rows as $r) {
        if ($excludeSelf && (int) $r['id'] === user_id()) {
            continue;
        }
        notify_user((int) $r['id'], $type, $title, $message, $link);
    }
}

function absolute_url(string $path): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . (str_starts_with($path, '/') ? $path : url($path));
}

/* ----------------------------------------------------------------- uploads */
/** Validates and stores an uploaded image. Returns the stored relative path (under uploads/) or throws. */
function store_image_upload(array $file, string $subdir, int $maxBytes = 0): string
{
    $maxBytes = $maxBytes ?: (int) cfg('app.upload_max_bytes', 2097152);
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The file could not be uploaded.');
    }
    if ($file['size'] > $maxBytes) {
        throw new RuntimeException('File is too large (max ' . round($maxBytes / 1048576, 1) . ' MB).');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Invalid upload.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $ext   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Only JPG, PNG or WEBP images are allowed.');
    }
    $dir = H360_ROOT . '/uploads/' . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('Upload folder is not writable.');
    }
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Could not save the uploaded file.');
    }
    return $subdir . '/' . $name;
}

/* ------------------------------------------------------------------ misc */
function org_name(): string
{
    return setting('org_name', 'HUMANITARIAN360') ?? 'HUMANITARIAN360';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $s = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $s .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $s ?: '?';
}

/** Generates sequential codes such as BEN-000123 using the highest existing numeric suffix. */
function next_code(string $table, string $column, string $prefix, int $pad = 5): string
{
    $max = (int) fetch_val("SELECT MAX(CAST(SUBSTRING($column, ?) AS UNSIGNED)) FROM $table WHERE $column LIKE ?", [strlen($prefix) + 1, $prefix . '%']);
    return $prefix . str_pad((string) ($max + 1), $pad, '0', STR_PAD_LEFT);
}
