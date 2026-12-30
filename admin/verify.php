<?php
/** Second sign-in step: authenticator code or recovery code. */
require_once __DIR__ . '/_boot.php';

if (!db_ready()) {
    redirect('setup.php');
}
if (current_user()) {
    redirect('index.php');
}
$mfa = $_SESSION['mfa'] ?? null;
if (!$mfa || time() - (int) $mfa['at'] > MFA_PENDING_SECONDS) {
    unset($_SESSION['mfa']);
    flash('Please sign in again.', 'err');
    redirect('login.php');
}

$pdo = db();
$st = $pdo->prepare('SELECT id, name, totp_secret, totp_last_step, recovery_codes FROM users WHERE id = ? AND active = 1 AND totp_enabled = 1');
$st->execute([$mfa['uid']]);
$user = $st->fetch();
if (!$user) {
    unset($_SESSION['mfa']);
    redirect('login.php');
}

$useRecovery = isset($_GET['recovery']) || post('mode') === 'recovery';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (recent_fail_count() >= LOGIN_MAX_FAILS) {
        $error = 'Too many failed attempts. Please wait ' . LOGIN_WINDOW_MIN . ' minutes and try again.';
    } else {
        $code = post('code');
        if ($useRecovery) {
            $left = recovery_code_use($user['recovery_codes'], $code);
            if ($left !== null) {
                $pdo->prepare('UPDATE users SET recovery_codes = ? WHERE id = ?')->execute([$left, $user['id']]);
                $remaining = recovery_codes_left($left);
                flash("You signed in with a recovery code. You have $remaining left." . ($remaining <= 3 ? ' Create new codes under My Account soon.' : ''), $remaining <= 3 ? 'err' : 'ok');
                complete_admin_login((int) $user['id']);
            }
        } else {
            $step = totp_verify((string) $user['totp_secret'], $code, $user['totp_last_step'] !== null ? (int) $user['totp_last_step'] : null);
            if ($step !== null) {
                $pdo->prepare('UPDATE users SET totp_last_step = ? WHERE id = ?')->execute([$step, $user['id']]);
                complete_admin_login((int) $user['id']);
            }
        }
        record_fail('2fa:' . $user['id']);
        $_SESSION['mfa']['tries'] = ++$mfa['tries'];
        if ($mfa['tries'] >= 5) {
            unset($_SESSION['mfa']);
            flash('Too many incorrect codes. Please sign in again.', 'err');
            redirect('login.php');
        }
        $error = $useRecovery ? 'That recovery code is not valid or has already been used.' : 'That code is not correct. Check the time on your phone is set automatically, and try the newest code.';
    }
}

admin_head('Two-factor sign-in');
?>
<div class="auth">
  <div class="auth-card">
    <div class="auth-brand"><span class="mark">Q</span><div><strong>QFT Admin</strong><small>Staff console</small></div></div>
    <h2>Two-factor sign-in</h2>
    <?php if ($useRecovery): ?>
      <p class="muted">Enter one of the recovery codes you saved when you turned on two-factor sign-in. Each code works once.</p>
    <?php else: ?>
      <p class="muted">Open your authenticator app and enter the 6-digit code for <strong><?= e(SITE_NAME) ?></strong>.</p>
    <?php endif; ?>
    <?php if ($error): ?><div class="flash flash-err"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="mode" value="<?= $useRecovery ? 'recovery' : 'totp' ?>">
      <?php if ($useRecovery): ?>
        <label>Recovery code<input name="code" required autofocus autocomplete="off" spellcheck="false" placeholder="xxxxx-xxxxx" class="code-input"></label>
      <?php else: ?>
        <label>Authentication code<input name="code" required autofocus inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" autocomplete="one-time-code" placeholder="123 456" class="code-input"></label>
      <?php endif; ?>
      <button class="btn btn-primary" type="submit">Verify</button>
    </form>
    <p class="auth-alt">
      <?php if ($useRecovery): ?><a href="<?= e(admin_url('verify.php')) ?>">Use my authenticator app instead</a>
      <?php else: ?><a href="<?= e(admin_url('verify.php?recovery=1')) ?>">Lost your phone? Use a recovery code</a><?php endif; ?>
    </p>
    <a class="back" href="<?= e(admin_url('logout.php')) ?>" onclick="event.preventDefault();document.getElementById('cancel-mfa').submit()">← Cancel and start again</a>
    <form id="cancel-mfa" method="post" action="<?= e(admin_url('logout.php')) ?>" hidden><?= csrf_field() ?></form>
  </div>
</div>
<?php admin_foot();
