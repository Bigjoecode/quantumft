<?php
/** Database access + small text helpers. The public site falls back to built-in content if the DB is unavailable. */

function db(): ?PDO
{
    static $pdo = false;
    if ($pdo !== false) {
        return $pdo;
    }
    $c = require __DIR__ . '/db-config.php';
    try {
        $pdo = new PDO(
            "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4",
            $c['user'],
            $c['pass'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT            => 3,
            ]
        );
        $pdo->exec("SET time_zone = '" . date('P') . "'"); // keep MySQL times in step with PHP
    } catch (PDOException $e) {
        $pdo = null;
    }
    return $pdo;
}

/** Connect to the server without selecting a database (used by setup). */
function db_server(): PDO
{
    $c = require __DIR__ . '/db-config.php';
    return new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

/** True once setup has created the tables. */
function db_ready(): bool
{
    static $ready = null;
    if ($ready === null) {
        $ready = false;
        if ($pdo = db()) {
            try {
                $ready = (bool) $pdo->query("SHOW TABLES LIKE 'settings'")->fetchColumn();
            } catch (PDOException $e) {
                $ready = false;
            }
        }
    }
    return $ready;
}

/** Create any tables added since setup ran (all CREATE IF NOT EXISTS). */
function ensure_schema(): void
{
    static $done = false;
    if ($done || !db_ready()) {
        return;
    }
    $done = true;
    try {
        if (!db()->query("SHOW COLUMNS FROM users LIKE 'reset_expires'")->fetchColumn()
            || !db()->query("SHOW TABLES LIKE 'mail_log'")->fetchColumn()
            || !db()->query("SHOW TABLES LIKE 'distribution_requests'")->fetchColumn()
            || !db()->query("SHOW TABLES LIKE 'trust_reviews'")->fetchColumn()) {
            require_once __DIR__ . '/schema.php';
            install_schema(db());
        }
    } catch (PDOException $e) {
        // leave as-is; pages will report the error
    }
}

function load_settings(): array
{
    if (!db_ready()) {
        return [];
    }
    try {
        return db()->query('SELECT k, v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
    } catch (PDOException $e) {
        return [];
    }
}

/** Newline-separated text → trimmed non-empty lines. */
function text_lines(?string $s): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $s) ?: []), 'strlen'));
}

/** Blank-line-separated text → paragraphs. */
function text_paras(?string $s): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', trim((string) $s)) ?: []), 'strlen'));
}

function slugify(string $s): string
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s), '-'));
    return $s !== '' ? substr($s, 0, 80) : 'item-' . bin2hex(random_bytes(3));
}
