<?php
require_once __DIR__ . '/_boot.php';

if (!db_ready()) {
    http_response_code(503);
    exit('The family portal is not available yet.');
}
ensure_schema();
if (current_member()) {
    portal_redirect('index.php');
}

$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = db();
    $st = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)');
    $st->execute([$ip]);
    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif ((int) $st->fetchColumn() >= PORTAL_MAX_FAILS) {
        $error = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } else {
        $st = $pdo->prepare('SELECT id, password_hash FROM members WHERE email = ? AND active = 1 AND password_hash IS NOT NULL');
        $st->execute([$email]);
        $row = $st->fetch();
        $hash = $row['password_hash'] ?? password_hash('timing-dummy', PASSWORD_DEFAULT);
        if (password_verify((string) ($_POST['password'] ?? ''), $hash) && $row) {
            unset($_SESSION['digital_asset_account_id'], $_SESSION['uid'], $_SESSION['admin_seen']);
            session_regenerate_id(true);
            $_SESSION['member_id'] = (int) $row['id'];
            $_SESSION['member_seen'] = time();
            csrf_rotate();
            $pdo->prepare('UPDATE members SET last_login_at = NOW() WHERE id = ?')->execute([$row['id']]);
            $pdo->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
            portal_redirect('index.php');
        }
        $pdo->prepare('INSERT INTO login_attempts (ip, email) VALUES (?, ?)')->execute([$ip, mb_substr('portal:' . $email, 0, 190)]);
        $error = 'Incorrect email or password.';
    }
}

portal_head('Sign in');
?>
<div class="auth-box">
  <div class="card">
    <div class="auth-brand"><span class="logo-mark"><?= icon('tree') ?></span><div><strong>Family Portal</strong><small>Quantum Family Trust</small></div></div>
    <h1>Welcome back</h1>
    <p class="muted">For beneficiaries, trustees and the protector of the trust. Access is by invitation from the trustees.</p>
    <?php if ($error): ?><div class="alert alert-err"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form" style="margin-top:1.2rem">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" required autofocus autocomplete="username" value="<?= e($email) ?>"></div>
      <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
      <button class="btn btn-primary" type="submit">Sign in <?= icon('arrow') ?></button>
    </form>
    <p class="price-note" style="margin-top:1.4rem">Forgotten your password? Ask a trustee to send you a new invitation link.</p>
  </div>
</div>
<?php portal_foot();
