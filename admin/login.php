<?php
require_once __DIR__ . '/_boot.php';

if (!db_ready()) {
    redirect('setup.php');
}
ensure_schema();
if (current_user()) {
    redirect('index.php');
}

$email = strtolower(post('email'));
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = db();
    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif (recent_fail_count() >= LOGIN_MAX_FAILS) {
        $error = 'Too many failed attempts. Please wait ' . LOGIN_WINDOW_MIN . ' minutes and try again.';
    } else {
        $st = $pdo->prepare('SELECT id, password_hash, totp_enabled FROM users WHERE email = ? AND active = 1');
        $st->execute([$email]);
        $row = $st->fetch();
        // Verify against a dummy hash when the user doesn't exist, to keep timing similar.
        $hash = $row['password_hash'] ?? password_hash('timing-dummy', PASSWORD_DEFAULT);
        if (password_verify((string) ($_POST['password'] ?? ''), $hash) && $row) {
            if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash((string) $_POST['password'], PASSWORD_DEFAULT), $row['id']]);
            }
            if ($row['totp_enabled']) {
                session_regenerate_id(true);
                $_SESSION['mfa'] = ['uid' => (int) $row['id'], 'at' => time(), 'tries' => 0];
                csrf_rotate();
                redirect('verify.php');
            }
            complete_admin_login((int) $row['id']);
        }
        record_fail($email);
        $error = 'Incorrect email or password.';
    }
}

admin_head('Sign in');
?>
<div class="auth">
  <div class="auth-card">
    <div class="auth-brand"><span class="mark">Q</span><div><strong>QFT Admin</strong><small>Staff console</small></div></div>
    <h2>Sign in</h2>
    <p class="muted">For trustees and staff of the Quantum Family Trust only.</p>
    <?php if ($error): ?><div class="flash flash-err"><?= e($error) ?></div><?php endif; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Email<input name="email" type="email" required autofocus autocomplete="username" value="<?= e($email) ?>"></label>
      <label>Password<input name="password" type="password" required autocomplete="current-password"></label>
      <button class="btn btn-primary" type="submit">Sign in</button>
    </form>
    <p class="auth-alt"><a href="<?= e(admin_url('forgot.php')) ?>">Forgot your password?</a></p>
    <a class="back" href="<?= e(base_url('index.php')) ?>">← Back to website</a>
  </div>
</div>
<?php admin_foot();
