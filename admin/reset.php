<?php
/** Staff password reset from an emailed link. Two-factor sign-in (if on) is still required afterwards. */
require_once __DIR__ . '/_boot.php';

if (!db_ready()) {
    redirect('setup.php');
}
ensure_schema();
header('Referrer-Policy: no-referrer');

$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$row = null;
if (preg_match('/^[a-f0-9]{48}$/', $token)) {
    $st = db()->prepare('SELECT id, name, email FROM users WHERE reset_hash = ? AND reset_expires > NOW() AND active = 1');
    $st->execute([hash('sha256', $token)]);
    $row = $st->fetch() ?: null;
}
$error = '';

if ($row && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $new = (string) ($_POST['new'] ?? '');
    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (mb_strlen($new) < 12) {
        $error = 'Your new password must be at least 12 characters.';
    } elseif ($new !== (string) ($_POST['new2'] ?? '')) {
        $error = 'The two passwords do not match.';
    } else {
        db()->prepare('UPDATE users SET password_hash = ?, reset_hash = NULL, reset_expires = NULL WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $row['id']]);
        [$text, $html] = email_body(
            'Your admin password was changed',
            ['Hello ' . explode(' ', $row['name'])[0] . ',', 'The password for your ' . SITE_NAME . ' admin account was just changed using a reset link.', 'If this was not you, contact another administrator immediately so they can lock the account.'],
            ['Changed from' => (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 'Time' => date('M j, Y g:ia T')],
            null,
            'Security notice from ' . SITE_NAME . '.'
        );
        send_mail($row['email'], 'Your ' . SITE_NAME . ' admin password was changed', $text, $html);
        unset($_SESSION['uid'], $_SESSION['mfa']);
        session_regenerate_id(true);
        csrf_rotate();
        flash('Password changed. Please sign in with your new password.');
        redirect('login.php');
    }
}

admin_head('Choose a new password');
?>
<div class="auth">
  <div class="auth-card">
    <div class="auth-brand"><span class="mark">Q</span><div><strong>QFT Admin</strong><small>Staff console</small></div></div>
    <?php if (!$row): ?>
      <h2>Link expired</h2>
      <p class="muted">This reset link is not valid. It may have expired after <?= RESET_LINK_MINUTES ?> minutes, or already been used.</p>
      <p><a class="btn btn-primary" href="<?= e(admin_url('forgot.php')) ?>">Request a new link</a></p>
    <?php else: ?>
      <h2>Choose a new password</h2>
      <p class="muted">For <?= e($row['email']) ?>. Use at least 12 characters. A short phrase works well.</p>
      <?php if ($error): ?><div class="flash flash-err"><?= e($error) ?></div><?php endif; ?>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <input type="text" name="username" value="<?= e($row['email']) ?>" autocomplete="username" hidden>
        <label>New password<input name="new" type="password" required minlength="12" autofocus autocomplete="new-password"></label>
        <label>Confirm new password<input name="new2" type="password" required minlength="12" autocomplete="new-password"></label>
        <button class="btn btn-primary" type="submit">Save new password</button>
      </form>
    <?php endif; ?>
    <a class="back" href="<?= e(admin_url('login.php')) ?>">← Back to sign in</a>
  </div>
</div>
<?php admin_foot();
