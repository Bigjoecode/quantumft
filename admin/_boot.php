<?php
/** Admin bootstrap: auth, CSRF, flash messages, helpers. */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/inquiry.php';
require_once __DIR__ . '/../includes/portal-common.php';
require_once __DIR__ . '/../includes/totp.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

const ADMIN_IDLE_SECONDS = 1800;   // sign out after 30 minutes idle
const LOGIN_MAX_FAILS    = 8;      // per IP per window
const LOGIN_WINDOW_MIN   = 15;
const MFA_PENDING_SECONDS = 300;   // time allowed to enter the 2FA code after the password
const RESET_LINK_MINUTES  = 60;

function admin_url(string $p = ''): string
{
    return base_url('admin/' . ltrim($p, '/'));
}

function redirect(string $adminPath): never
{
    header('Location: ' . admin_url($adminPath));
    exit;
}

function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function take_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (!empty($_SESSION['uid']) && db_ready()) {
        $st = db()->prepare('SELECT id, name, email, role, active, totp_enabled FROM users WHERE id = ? AND active = 1');
        $st->execute([$_SESSION['uid']]);
        $user = $st->fetch() ?: null;
    }
    return $user;
}

function require_login(): array
{
    if (!db_ready()) {
        redirect('setup.php');
    }
    ensure_schema();
    $last = $_SESSION['admin_seen'] ?? 0;
    if (!empty($_SESSION['uid']) && $last && time() - $last > ADMIN_IDLE_SECONDS) {
        unset($_SESSION['uid'], $_SESSION['admin_seen']);
        flash('You were signed out after 30 minutes of inactivity.', 'err');
    }
    $u = current_user();
    if (!$u) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('login.php');
    }
    $_SESSION['admin_seen'] = time();
    // Optional policy: every staff member must turn on two-factor sign-in.
    if (!$u['totp_enabled'] && (load_settings()['require_2fa'] ?? '1') === '1'
        && basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) !== 'account.php') {
        flash('Two-factor sign-in is required for all staff. Please turn it on below to continue.', 'err');
        redirect('account.php#two-factor');
    }
    return $u;
}

/** Failed attempts from this IP in the last LOGIN_WINDOW_MIN minutes (password, 2FA and reset requests share the limit). */
function recent_fail_count(): int
{
    $pdo = db();
    $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)')->execute();
    $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL ' . LOGIN_WINDOW_MIN . ' MINUTE)');
    $st->execute([(string) ($_SERVER['REMOTE_ADDR'] ?? '')]);
    return (int) $st->fetchColumn();
}

function record_fail(string $label): void
{
    db()->prepare('INSERT INTO login_attempts (ip, email) VALUES (?, ?)')
        ->execute([(string) ($_SERVER['REMOTE_ADDR'] ?? ''), mb_substr($label, 0, 190)]);
}

/** Finish signing a staff member in (after password, and 2FA if enabled). */
function complete_admin_login(int $uid): never
{
    session_regenerate_id(true);
    unset($_SESSION['mfa']);
    $_SESSION['uid'] = $uid;
    $_SESSION['admin_seen'] = time();
    csrf_rotate();
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$uid]);
    db()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([(string) ($_SERVER['REMOTE_ADDR'] ?? '')]);
    $to = (string) ($_SESSION['after_login'] ?? '');
    unset($_SESSION['after_login']);
    if ($to !== '' && str_starts_with($to, admin_url('')) && !str_contains($to, '://') && !str_contains($to, '\\')) {
        header('Location: ' . $to);
        exit;
    }
    redirect('index.php');
}

function require_admin(array $u): void
{
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        flash('Only administrators can open that page.', 'err');
        redirect('index.php');
    }
}

/** Reject POSTs without a valid CSRF token. */
function require_post_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
        http_response_code(400);
        flash('Your session token expired. Please try again.', 'err');
        redirect('index.php');
    }
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function post(string $k): string
{
    return trim((string) ($_POST[$k] ?? ''));
}

function status_badge(string $s): string
{
    return '<span class="badge badge-' . e($s) . '">' . e(ucfirst($s)) . '</span>';
}

function new_inquiry_count(): int
{
    try {
        return (int) db()->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}

/** Unique slug in a table. */
function unique_slug(string $table, string $base, ?int $exceptId = null): string
{
    $slug = slugify($base);
    $try  = $slug;
    $n    = 2;
    $st   = db()->prepare("SELECT COUNT(*) FROM `$table` WHERE slug = ? AND id <> ?");
    while (true) {
        $st->execute([$try, $exceptId ?? 0]);
        if (!(int) $st->fetchColumn()) {
            return $try;
        }
        $try = $slug . '-' . $n++;
    }
}

/**
 * Validate and store an uploaded image. Returns the web path (e.g. uploads/attorneys/x.jpg),
 * null when no file was sent, or throws RuntimeException with a user-facing message.
 */
function store_image_upload(string $field, string $folder, string $prefix): ?string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        throw new RuntimeException('The photo could not be uploaded. Please try again.');
    }
    if ($f['size'] > 4 * 1024 * 1024) {
        throw new RuntimeException('Photos must be 4 MB or smaller.');
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime  = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
    if (!isset($types[$mime]) || @getimagesize($f['tmp_name']) === false) {
        throw new RuntimeException('Photos must be JPG, PNG or WebP images.');
    }
    $dir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('The uploads folder is not writable.');
    }
    $name = slugify($prefix) . '-' . bin2hex(random_bytes(4)) . '.' . $types[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('The photo could not be saved.');
    }
    return 'uploads/' . $folder . '/' . $name;
}

/** Delete a previously uploaded file — only inside /uploads. */
function delete_upload(string $webPath): void
{
    if (!preg_match('#^uploads/[a-z0-9_-]+/[A-Za-z0-9._-]+$#', $webPath)) {
        return;
    }
    $full = realpath(__DIR__ . '/../' . $webPath);
    $root = realpath(__DIR__ . '/../uploads');
    if ($full && $root && str_starts_with($full, $root) && is_file($full)) {
        @unlink($full);
    }
}

require_once __DIR__ . '/_layout.php';

function open_request_count(): int
{
    try {
        return (int) db()->query("SELECT COUNT(*) FROM distribution_requests WHERE status IN ('submitted','under_review')")->fetchColumn();
    } catch (PDOException $e) {
        return 0;
    }
}
