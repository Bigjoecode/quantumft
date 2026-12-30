<?php
/**
 * Shared inquiry helpers (CSRF + storage).
 * Stored in the database (CSV backup if MySQL is down); staff are emailed.
 */

require_once __DIR__ . '/mailer.php';

/** Save an inquiry, then email staff. Email problems never block the form. */
function save_inquiry(array $r): bool
{
    $ok = store_inquiry($r);
    if ($ok) {
        try {
            notify_new_inquiry($r);
        } catch (Throwable $e) {
            // logged by the mailer where possible
        }
    }
    return $ok;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_valid(): bool
{
    return hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''));
}

function csrf_rotate(): void
{
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

/**
 * Append an inquiry to data/inquiries.csv.
 * Keys: department, name, email, phone, country, topic, message
 */
function store_inquiry(array $r): bool
{
    if (db_ready()) {
        try {
            $st = db()->prepare('INSERT INTO inquiries (department, name, email, phone, country, topic, message, ip) VALUES (?,?,?,?,?,?,?,?)');
            return $st->execute([
                mb_substr((string) ($r['department'] ?? ''), 0, 80),
                mb_substr((string) ($r['name'] ?? ''), 0, 160),
                mb_substr((string) ($r['email'] ?? ''), 0, 190),
                mb_substr((string) ($r['phone'] ?? ''), 0, 40),
                mb_substr((string) ($r['country'] ?? ''), 0, 80),
                mb_substr((string) ($r['topic'] ?? ''), 0, 200),
                (string) ($r['message'] ?? ''),
                (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ]);
        } catch (PDOException $e) {
            // fall through to the CSV backup
        }
    }
    $dir = __DIR__ . '/../data';
    if (!is_dir($dir) && !mkdir($dir, 0750, true)) {
        return false;
    }
    $file  = $dir . '/inquiries.csv';
    $isNew = !file_exists($file);
    $fh    = fopen($file, 'ab');
    if (!$fh || !flock($fh, LOCK_EX)) {
        return false;
    }
    if ($isNew) {
        fputcsv($fh, ['received', 'department', 'name', 'email', 'phone', 'country', 'topic', 'message', 'ip']);
    }
    // Stop cells being read as spreadsheet formulas.
    $safe = static fn($v): string => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;
    $ok = fputcsv($fh, array_map($safe, [
        date('c'),
        $r['department'] ?? '',
        $r['name'] ?? '',
        $r['email'] ?? '',
        $r['phone'] ?? '',
        $r['country'] ?? '',
        $r['topic'] ?? '',
        $r['message'] ?? '',
        $_SERVER['REMOTE_ADDR'] ?? '',
    ])) !== false;
    flock($fh, LOCK_UN);
    fclose($fh);
    return $ok;
}
