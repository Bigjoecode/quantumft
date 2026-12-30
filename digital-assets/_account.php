<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/inquiry.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

function asset_account_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    $publicRoutes = [
        'login.php' => 'login.html',
        'register.php' => 'register.html',
        'dashboard.php' => 'dashboard.html',
        'logout.php' => 'logout.php',
        'deposit.php' => 'deposit.html',
        'deposit-now.php' => 'deposit-now.html',
        'wallets.php' => 'wallets.html',
        'withdraw.php' => 'withdraw.html',
        'withdraw-now.php' => 'withdraw-now.html',
        'transfer.php' => 'transfer.html',
        'transfer-now.php' => 'transfer-now.html',
        'fdr.php' => 'fdr.html',
        'fdr-plans.php' => 'fdr-plans.html',
        'dps.php' => 'dps.html',
        'dps-plans.php' => 'dps-plans.html',
        'transactions.php' => 'transactions.html',
        'statement.php' => 'statement.html',
        'referral.php' => 'referral.html',
        'support.php' => 'support.html',
        'account-level.php' => 'account-level.html',
        'settings.php' => 'settings.html',
    ];
    return isset($publicRoutes[$path])
        ? base_url('digital/user/' . $publicRoutes[$path])
        : base_url('digital-assets/' . $path);
}

function asset_accounts_ready(): bool
{
    if (!db_ready()) return false;
    try {
        ensure_schema();
        db()->exec("CREATE TABLE IF NOT EXISTS digital_asset_accounts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            member_id INT UNSIGNED NULL,
            password_hash VARCHAR(255) NOT NULL,
            active TINYINT(1) NOT NULL DEFAULT 1,
            demo_mode TINYINT(1) NOT NULL DEFAULT 0,
            last_login_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_digital_asset_member (member_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if (!db()->query("SHOW COLUMNS FROM digital_asset_accounts LIKE 'member_id'")->fetch()) {
            db()->exec('ALTER TABLE digital_asset_accounts ADD member_id INT UNSIGNED NULL AFTER email');
        }
        if (!db()->query("SHOW INDEX FROM digital_asset_accounts WHERE Key_name = 'uq_digital_asset_member'")->fetch()) {
            db()->exec('ALTER TABLE digital_asset_accounts ADD UNIQUE KEY uq_digital_asset_member (member_id)');
        }
        if (!db()->query("SHOW COLUMNS FROM digital_asset_accounts LIKE 'demo_mode'")->fetch()) {
            db()->exec('ALTER TABLE digital_asset_accounts ADD demo_mode TINYINT(1) NOT NULL DEFAULT 0 AFTER active');
        }
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/** Reuse a Family Portal identity for the Digital Assets area. */
function asset_account_for_trust_member(int $memberId): ?int
{
    if (!asset_accounts_ready()) return null;
    $st = db()->prepare('SELECT id, name, email, password_hash FROM members WHERE id = ? AND active = 1 AND password_hash IS NOT NULL');
    $st->execute([$memberId]);
    $member = $st->fetch();
    if (!$member) return null;

    $st = db()->prepare('SELECT id, member_id, active FROM digital_asset_accounts WHERE member_id = ? OR email = ? LIMIT 1');
    $st->execute([$memberId, $member['email']]);
    $existing = $st->fetch();
    if ($existing) {
        if (!(int) $existing['active'] || ($existing['member_id'] !== null && (int) $existing['member_id'] !== $memberId)) return null;
        try {
            $st = db()->prepare('UPDATE digital_asset_accounts SET member_id = ?, name = ?, password_hash = ? WHERE id = ?');
            $st->execute([$memberId, $member['name'], $member['password_hash'], $existing['id']]);
            return (int) $existing['id'];
        } catch (PDOException $e) {
            return null;
        }
    }

    try {
        $st = db()->prepare('INSERT INTO digital_asset_accounts (name, email, member_id, password_hash) VALUES (?, ?, ?, ?)');
        $st->execute([$member['name'], $member['email'], $memberId, $member['password_hash']]);
        return (int) db()->lastInsertId();
    } catch (PDOException $e) {
        $st = db()->prepare('SELECT id FROM digital_asset_accounts WHERE member_id = ?');
        $st->execute([$memberId]);
        $id = $st->fetchColumn();
        return $id ? (int) $id : null;
    }
}

function asset_account_current(): ?array
{
    static $loaded = false;
    static $account = null;
    if ($loaded) return $account;
    $loaded = true;
    if (empty($_SESSION['digital_asset_account_id']) && !empty($_SESSION['member_id'])) {
        $linkedId = asset_account_for_trust_member((int) $_SESSION['member_id']);
        if ($linkedId) asset_account_begin_session($linkedId);
    }
    if (!empty($_SESSION['digital_asset_account_id']) && asset_accounts_ready()) {
        $st = db()->prepare('SELECT id, name, email, demo_mode, created_at, last_login_at FROM digital_asset_accounts WHERE id = ? AND active = 1');
        $st->execute([(int) $_SESSION['digital_asset_account_id']]);
        $account = $st->fetch() ?: null;
    }
    return $account;
}

function asset_demo_ready(): bool
{
    if (!asset_accounts_ready()) return false;
    try {
        db()->exec("CREATE TABLE IF NOT EXISTS digital_asset_demo_transactions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            account_id INT UNSIGNED NOT NULL,
            reference VARCHAR(24) NOT NULL UNIQUE,
            kind VARCHAR(24) NOT NULL,
            wallet VARCHAR(16) NOT NULL DEFAULT 'USD',
            amount DECIMAL(18,2) NOT NULL DEFAULT 0.00,
            details VARCHAR(190) NOT NULL DEFAULT '',
            status VARCHAR(24) NOT NULL DEFAULT 'Simulated',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_demo_account_created (account_id, created_at),
            INDEX idx_demo_account_kind (account_id, kind)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        db()->exec("CREATE TABLE IF NOT EXISTS digital_asset_demo_wallets (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            account_id INT UNSIGNED NOT NULL,
            currency VARCHAR(8) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_demo_account_currency (account_id, currency)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function asset_demo_transaction_create(array $account, string $kind, string $wallet, float $amount, string $details = ''): ?string
{
    if (empty($account['demo_mode']) || !asset_demo_ready() || $amount <= 0 || $amount > 1000000) return null;
    if (!in_array($kind, ['deposit', 'withdrawal', 'transfer', 'fdr', 'dps'], true)) return null;
    if (!in_array($wallet, ['USD', 'EUR', 'GBP', 'BTC', 'XLM', 'XRP', 'ETH', 'SOL', 'USDT'], true)) return null;
    $reference = 'DEMO-' . strtoupper(bin2hex(random_bytes(5)));
    $st = db()->prepare('INSERT INTO digital_asset_demo_transactions (account_id, reference, kind, wallet, amount, details, status) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $st->execute([(int) $account['id'], $reference, $kind, $wallet, number_format($amount, 2, '.', ''), mb_substr($details, 0, 190), 'Simulated']);
    return $reference;
}

function asset_demo_transactions(int $accountId, ?string $kind = null, int $limit = 30): array
{
    if (!asset_demo_ready()) return [];
    $limit = max(1, min(100, $limit));
    if ($kind !== null) {
        $st = db()->prepare('SELECT reference, kind, wallet, amount, details, status, created_at FROM digital_asset_demo_transactions WHERE account_id = ? AND kind = ? ORDER BY id DESC LIMIT ' . $limit);
        $st->execute([$accountId, $kind]);
    } else {
        $st = db()->prepare('SELECT reference, kind, wallet, amount, details, status, created_at FROM digital_asset_demo_transactions WHERE account_id = ? ORDER BY id DESC LIMIT ' . $limit);
        $st->execute([$accountId]);
    }
    return $st->fetchAll() ?: [];
}

function asset_demo_wallets(int $accountId): array
{
    if (!asset_demo_ready()) return [];
    $st = db()->prepare('SELECT currency, created_at FROM digital_asset_demo_wallets WHERE account_id = ? ORDER BY id');
    $st->execute([$accountId]);
    return $st->fetchAll() ?: [];
}

function asset_demo_wallet_create(int $accountId, string $currency): bool
{
    if (!asset_demo_ready() || !in_array($currency, ['USD', 'EUR', 'GBP'], true)) return false;
    try {
        $st = db()->prepare('INSERT INTO digital_asset_demo_wallets (account_id, currency) VALUES (?, ?)');
        $st->execute([$accountId, $currency]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

function asset_account_require(): array
{
    $account = asset_account_current();
    if (!$account) {
        header('Location: ' . asset_account_url('login.php'));
        exit;
    }
    return $account;
}

function asset_account_begin_session(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['digital_asset_account_id'] = $id;
    csrf_rotate();
}

function asset_account_head(string $title, string $active = '', string $bodyClass = ''): void
{
    global $SITES;
    $site = 'crypto';
    $pageTitle = $title;
    $pageDesc = 'Your private QFT Digital Assets account.';
    $bodyClass = trim($bodyClass);
    require __DIR__ . '/../includes/header.php';
}

function asset_account_foot(): void
{
    require __DIR__ . '/../includes/footer.php';
}
