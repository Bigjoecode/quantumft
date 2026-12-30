<?php
/** Staff "forgot password": emails a one-hour reset link. */
require_once __DIR__ . '/_boot.php';

if (!db_ready()) {
    redirect('setup.php');
}
ensure_schema();
if (current_user()) {
    redirect('account.php');
}

$sent = false;
$error = '';
$email = strtolower(post('email'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (recent_fail_count() >= LOGIN_MAX_FAILS) {
        $error = 'Too many requests. Please wait ' . LOGIN_WINDOW_MIN . ' minutes and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter the email address you sign in with.';
    } else {
        // Every request counts toward the rate limit, so the form can't be used to flood inboxes.
        record_fail('reset:' . $email);
        $st = db()->prepare('SELECT id, name, email FROM users WHERE email = ? AND active = 1');
        $st->execute([$email]);
        if ($row = $st->fetch()) {
            $token = bin2hex(random_bytes(24));
            db()->prepare('UPDATE users SET reset_hash = ?, reset_expires = (NOW() + INTERVAL ' . RESET_LINK_MINUTES . ' MINUTE) WHERE id = ?')
                ->execute([hash('sha256', $token), $row['id']]);
            $link = absolute_url('admin/reset.php?token=' . $token);
            [$text, $html] = email_body(
                'Reset your admin password',
                [
                    'Hello ' . explode(' ', $row['name'])[0] . ',',
                    'Someone asked to reset the password for your ' . SITE_NAME . ' admin account. If it was you, use the button below. The link works once and expires in ' . RESET_LINK_MINUTES . ' minutes.',
                    'If you did not ask for this, you can ignore this email. Your password will not change. If two-factor sign-in is on, you will still need your authenticator app after resetting.',
                ],
                ['Requested from' => (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 'Time' => date('M j, Y g:ia T')],
                ['Choose a new password', $link],
                'Security notice from ' . SITE_NAME . '. Never forward this email.'
            );
            send_mail($row['email'], 'Reset your ' . SITE_NAME . ' admin password', $text, $html);
        }
        csrf_rotate();
        $sent = true; // same answer whether or not the address exists
    }
}

admin_head('Forgot password');
?>
<div class="auth">
  <div class="auth-card">
    <div class="auth-brand"><span class="mark">Q</span><div><strong>QFT Admin</strong><small>Staff console</small></div></div>
    <h2>Forgot your password?</h2>
    <?php if ($sent): ?>
      <div class="flash flash-ok">If <?= e($email) ?> belongs to an active staff account, a reset link is on its way. It expires in <?= RESET_LINK_MINUTES ?> minutes.</div>
      <p class="muted">Nothing arrived? Check your spam folder, or ask an administrator to set a temporary password for you under Staff Users.</p>
    <?php else: ?>
      <p class="muted">Enter the email you sign in with and we'll send you a link to choose a new password.</p>
      <?php if ($error): ?><div class="flash flash-err"><?= e($error) ?></div><?php endif; ?>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <label>Email<input name="email" type="email" required autofocus autocomplete="username" value="<?= e($email) ?>"></label>
        <button class="btn btn-primary" type="submit">Send reset link</button>
      </form>
    <?php endif; ?>
    <a class="back" href="<?= e(admin_url('login.php')) ?>">← Back to sign in</a>
  </div>
</div>
<?php admin_foot();
