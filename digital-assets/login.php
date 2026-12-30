<?php
require_once __DIR__ . '/_account.php';
if (!asset_accounts_ready()) { http_response_code(503); exit('Account sign-in is temporarily unavailable. Please try again later.'); }
if (asset_account_current()) { header('Location: ' . asset_account_url('dashboard.php')); exit; }

// Reuse an existing Family Portal session without asking the member to sign in twice.
if (!empty($_SESSION['member_id'])) {
    $linkedAccountId = asset_account_for_trust_member((int) $_SESSION['member_id']);
    if ($linkedAccountId) {
        asset_account_begin_session($linkedAccountId);
        db()->prepare('UPDATE digital_asset_accounts SET last_login_at = NOW() WHERE id = ?')->execute([$linkedAccountId]);
        header('Location: ' . asset_account_url('dashboard.php'));
        exit;
    }
}

$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = db();
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)');
    $st->execute([$ip]);
    if (!csrf_valid()) $error = 'Your session expired. Please try again.';
    elseif ((int) $st->fetchColumn() >= 8) $error = 'Too many attempts. Please wait 15 minutes and try again.';
    else {
        $st = $pdo->prepare('SELECT id, password_hash, member_id FROM digital_asset_accounts WHERE email = ? AND active = 1');
        $st->execute([$email]);
        $assetAccount = $st->fetch();
        $st = $pdo->prepare('SELECT id, name, email, password_hash FROM members WHERE email = ? AND active = 1 AND password_hash IS NOT NULL');
        $st->execute([$email]);
        $member = $st->fetch();
        $password = (string) ($_POST['password'] ?? '');
        $memberHash = $member['password_hash'] ?? password_hash('timing-dummy', PASSWORD_DEFAULT);
        $memberAuthenticated = $member && password_verify($password, $memberHash);
        $legacyAuthenticated = $assetAccount && $assetAccount['member_id'] === null
            && password_verify($password, $assetAccount['password_hash']);

        if ($memberAuthenticated) {
            $accountId = asset_account_for_trust_member((int) $member['id']);
            if (!$accountId) {
                $error = 'Your Family Trust account could not be connected. Please contact a trustee.';
            } else {
                asset_account_begin_session($accountId);
                $pdo->prepare('UPDATE members SET last_login_at = NOW() WHERE id = ?')->execute([$member['id']]);
                $pdo->prepare('UPDATE digital_asset_accounts SET last_login_at = NOW() WHERE id = ?')->execute([$accountId]);
                $pdo->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
                header('Location: ' . asset_account_url('dashboard.php'));
                exit;
            }
        } elseif ($legacyAuthenticated) {
            asset_account_begin_session((int) $assetAccount['id']);
            $pdo->prepare('UPDATE digital_asset_accounts SET last_login_at = NOW() WHERE id = ?')->execute([$assetAccount['id']]);
            $pdo->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
            header('Location: ' . asset_account_url('dashboard.php'));
            exit;
        } else {
            $error = 'Incorrect email or password.';
        }
        if ($error !== '') {
            $pdo->prepare('INSERT INTO login_attempts (ip, email) VALUES (?, ?)')->execute([$ip, mb_substr('digital-assets:' . $email, 0, 190)]);
        }
    }
}
asset_account_head('Sign in');
?>
<section class="section" style="min-height:60vh">
  <div class="container" style="max-width:560px">
    <div class="card" style="padding:clamp(1.5rem,5vw,2.5rem)">
      <span class="eyebrow">QFT Digital Assets</span>
      <h1 style="font-size:2.5rem;margin-top:.5rem">Welcome back</h1>
      <p class="muted">Use the same email and password as your Family Trust Portal account.</p>
      <?php if ($error): ?><div class="alert alert-err"><?= e($error) ?></div><?php endif; ?>
      <form method="post" class="form" style="margin-top:1.4rem">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="username" required autofocus value="<?= e($email) ?>"></div>
        <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
        <button class="btn btn-primary" type="submit">Sign in <?= icon('arrow') ?></button>
      </form>
      <p class="price-note" style="margin:1.2rem 0 0">If you do not have a Family Trust Portal login, ask a trustee to invite you. You will use that same login here.</p>
    </div>
  </div>
</section>
<?php asset_account_foot();
