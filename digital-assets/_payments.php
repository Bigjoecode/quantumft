<?php
require_once __DIR__ . '/_account.php';

function digital_payments_ready(): bool
{
    static $ready = null;
    if ($ready !== null) return $ready;
    if (!asset_accounts_ready()) return $ready = false;
    try {
        $pdo = db();
        $pdo->exec("CREATE TABLE IF NOT EXISTS digital_payment_methods (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(80) NOT NULL,
            asset_symbol VARCHAR(16) NOT NULL,
            network VARCHAR(100) NOT NULL,
            address VARCHAR(255) NOT NULL,
            instructions VARCHAR(500) NOT NULL DEFAULT '',
            active TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 100,
            seed_key VARCHAR(32) NULL UNIQUE,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_digital_payment_methods_active (active, sort_order, id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS digital_deposit_requests (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            request_no VARCHAR(32) NOT NULL UNIQUE,
            account_id INT UNSIGNED NOT NULL,
            payment_method_id INT UNSIGNED NULL,
            method_name VARCHAR(80) NOT NULL,
            asset_symbol VARCHAR(16) NOT NULL,
            network VARCHAR(100) NOT NULL,
            receiving_address VARCHAR(255) NOT NULL,
            amount_usd DECIMAL(18,2) NOT NULL,
            credited_amount_usd DECIMAL(18,2) NULL,
            transaction_hash VARCHAR(190) NOT NULL DEFAULT '',
            proof_file VARCHAR(100) NOT NULL,
            proof_mime VARCHAR(80) NOT NULL,
            status VARCHAR(24) NOT NULL DEFAULT 'pending_review',
            review_note VARCHAR(500) NOT NULL DEFAULT '',
            reviewed_by INT UNSIGNED NULL,
            reviewed_at DATETIME NULL,
            credited_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_digital_deposit_account (account_id, created_at),
            INDEX idx_digital_deposit_status (status, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS digital_account_ledger (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            request_id BIGINT UNSIGNED NOT NULL,
            account_id INT UNSIGNED NOT NULL,
            reference VARCHAR(32) NOT NULL,
            asset_symbol VARCHAR(16) NOT NULL,
            amount_usd DECIMAL(18,2) NOT NULL,
            details VARCHAR(255) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_digital_ledger_request (request_id),
            INDEX idx_digital_ledger_account (account_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        if (!(int) $pdo->query('SELECT COUNT(*) FROM digital_payment_methods')->fetchColumn()) {
            $seed = [
                ['Bitcoin', 'BTC', 'Bitcoin network', 'bc1qar3fqkpw0afjqz5tnlz5nwput9jea3kflae86k', 'Send BTC on the Bitcoin network only.', 1, 10],
                ['Stellar', 'XLM', 'Stellar network', 'GD3ZY6SWLR73BBMPIPND4LXGP3LZAE36IJ25T5DLWXZ4RE2BPLL5JBR3', 'If your sending wallet requests a memo, confirm it with support before sending.', 1, 20],
                ['XRP', 'XRP', 'XRP Ledger', 'rst93op3mzBZL1DXnH9d6QubHgMJR61Bje', 'If your sending wallet requests a destination tag, confirm it with support before sending.', 1, 30],
                ['Tether', 'USDT', 'Network must be confirmed', 'TGfNLUCQVUj7h3x7dsmKRp5BKDeCYf74HC', 'Disabled until an administrator confirms the exact USDT network.', 0, 40],
                ['Ethereum', 'ETH', 'Ethereum network', '0x920fF6FCe2ED4d9f39c2A4d98316659c265f1F56', 'Send ETH on the Ethereum network only.', 1, 50],
                ['Solana', 'SOL', 'Solana network', '9hn3q9fdKcwj2UqLR2VCKPZkZFLrTJSBUES6Cq7tcHWL', 'Send SOL on the Solana network only.', 1, 60],
            ];
            $insert = $pdo->prepare('INSERT IGNORE INTO digital_payment_methods (name, asset_symbol, network, address, instructions, active, sort_order, seed_key) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($seed as $method) $insert->execute([...$method, 'default-' . $method[1]]);
        }
        return $ready = true;
    } catch (Throwable $e) {
        return $ready = false;
    }
}

function digital_payment_methods(bool $activeOnly = true): array
{
    if (!digital_payments_ready()) return [];
    $sql = 'SELECT * FROM digital_payment_methods' . ($activeOnly ? ' WHERE active = 1' : '') . ' ORDER BY sort_order, name, id';
    return db()->query($sql)->fetchAll() ?: [];
}

function digital_payment_method(int $id, bool $activeOnly = true): ?array
{
    if (!digital_payments_ready()) return null;
    $st = db()->prepare('SELECT * FROM digital_payment_methods WHERE id = ?' . ($activeOnly ? ' AND active = 1' : '') . ' LIMIT 1');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function digital_deposit_requests_for_account(int $accountId, int $limit = 100): array
{
    if (!digital_payments_ready()) return [];
    $limit = max(1, min(200, $limit));
    $st = db()->prepare('SELECT id, request_no, method_name, asset_symbol, network, amount_usd, credited_amount_usd, transaction_hash, status, review_note, created_at, reviewed_at FROM digital_deposit_requests WHERE account_id = ? ORDER BY id DESC LIMIT ' . $limit);
    $st->execute([$accountId]);
    return $st->fetchAll() ?: [];
}

function digital_deposit_balance_usd(int $accountId): float
{
    if (!digital_payments_ready()) return 0.0;
    $st = db()->prepare('SELECT COALESCE(SUM(amount_usd), 0) FROM digital_account_ledger WHERE account_id = ?');
    $st->execute([$accountId]);
    return (float) $st->fetchColumn();
}

function digital_account_ledger_for_account(int $accountId, int $limit = 5): array
{
    if (!digital_payments_ready()) return [];
    $limit = max(1, min(100, $limit));
    $st = db()->prepare('SELECT reference, asset_symbol, amount_usd, details, created_at FROM digital_account_ledger WHERE account_id = ? ORDER BY id DESC LIMIT ' . $limit);
    $st->execute([$accountId]);
    return $st->fetchAll() ?: [];
}

function digital_account_ledger_today_count(int $accountId): int
{
    if (!digital_payments_ready()) return 0;
    $st = db()->prepare('SELECT COUNT(*) FROM digital_account_ledger WHERE account_id = ? AND created_at >= CURRENT_DATE()');
    $st->execute([$accountId]);
    return (int) $st->fetchColumn();
}

function digital_deposit_pending_usd(int $accountId): float
{
    if (!digital_payments_ready()) return 0.0;
    $st = db()->prepare("SELECT COALESCE(SUM(amount_usd), 0) FROM digital_deposit_requests WHERE account_id = ? AND status = 'pending_review'");
    $st->execute([$accountId]);
    return (float) $st->fetchColumn();
}

function digital_deposit_submit(array $account, int $methodId, string $amountInput, string $transactionHash, array $upload): string
{
    $method = digital_payment_method($methodId);
    if (!$method) throw new RuntimeException('Choose an active payment method.');
    $amountInput = trim($amountInput);
    if (!preg_match('/^\d{1,9}(?:\.\d{1,2})?$/', $amountInput)) throw new RuntimeException('Enter a valid USD amount with up to two decimal places.');
    $amount = (float) $amountInput;
    if ($amount < 1 || $amount > 1000000) throw new RuntimeException('Enter an amount between $1.00 and $1,000,000.00.');
    $transactionHash = trim($transactionHash);
    if (strlen($transactionHash) > 190 || preg_match('/[\x00-\x1F\x7F]/', $transactionHash)) throw new RuntimeException('The transaction ID is too long or contains invalid characters.');
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])) {
        throw new RuntimeException('Upload a screenshot or PDF showing the payment.');
    }
    if ((int) $upload['size'] < 1 || (int) $upload['size'] > 1024 * 1024) throw new RuntimeException('Payment proof must be 1 MB or smaller.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']) ?: '';
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];
    if (!isset($types[$mime])) throw new RuntimeException('Payment proof must be a PNG, JPG, WebP, or PDF file.');
    if (str_starts_with($mime, 'image/') && @getimagesize($upload['tmp_name']) === false) throw new RuntimeException('The uploaded image could not be verified.');
    if ($mime === 'application/pdf' && file_get_contents($upload['tmp_name'], false, null, 0, 5) !== '%PDF-') throw new RuntimeException('The uploaded PDF could not be verified.');

    $dir = dirname(__DIR__) . '/data/deposit-proofs';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) throw new RuntimeException('Secure proof storage is unavailable. Contact support.');
    @chmod($dir, 0700);
    $proof = 'proof-' . bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if (!move_uploaded_file($upload['tmp_name'], $dir . '/' . $proof)) throw new RuntimeException('The payment proof could not be stored. Please try again.');
    @chmod($dir . '/' . $proof, 0600);

    $requestNo = 'DEP-' . strtoupper(bin2hex(random_bytes(6)));
    try {
        $st = db()->prepare('INSERT INTO digital_deposit_requests (request_no, account_id, payment_method_id, method_name, asset_symbol, network, receiving_address, amount_usd, transaction_hash, proof_file, proof_mime) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([$requestNo, (int) $account['id'], (int) $method['id'], $method['name'], $method['asset_symbol'], $method['network'], $method['address'], number_format($amount, 2, '.', ''), $transactionHash, $proof, $mime]);
    } catch (Throwable $e) {
        @unlink($dir . '/' . $proof);
        throw new RuntimeException('The deposit request could not be saved. Please try again.');
    }
    return $requestNo;
}

function digital_deposit_review(int $requestId, int $reviewerId, string $decision, string $note, string $verifiedAmount = ''): bool
{
    if (!digital_payments_ready() || !in_array($decision, ['approved', 'rejected'], true)) return false;
    $note = mb_substr(trim($note), 0, 500);
    $creditAmount = null;
    if ($decision === 'approved') {
        $verifiedAmount = trim($verifiedAmount);
        if (!preg_match('/^\d{1,9}(?:\.\d{1,2})?$/', $verifiedAmount) || (float) $verifiedAmount < 1 || (float) $verifiedAmount > 1000000) return false;
        $creditAmount = number_format((float) $verifiedAmount, 2, '.', '');
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT * FROM digital_deposit_requests WHERE id = ? FOR UPDATE');
        $st->execute([$requestId]);
        $request = $st->fetch();
        if (!$request || $request['status'] !== 'pending_review') {
            $pdo->rollBack();
            return false;
        }
        $st = $pdo->prepare('UPDATE digital_deposit_requests SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = NOW(), credited_amount_usd = ?, credited_at = ? WHERE id = ? AND status = \'pending_review\'');
        $st->execute([$decision, $note, $reviewerId, $creditAmount, $decision === 'approved' ? date('Y-m-d H:i:s') : null, $requestId]);
        if ($decision === 'approved') {
            $st = $pdo->prepare('INSERT INTO digital_account_ledger (request_id, account_id, reference, asset_symbol, amount_usd, details) VALUES (?, ?, ?, ?, ?, ?)');
            $st->execute([(int) $request['id'], (int) $request['account_id'], $request['request_no'], $request['asset_symbol'], $creditAmount, 'Verified deposit · ' . $request['method_name']]);
        }
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return false;
    }
}
