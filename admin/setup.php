<?php
/**
 * One-time setup: creates the database + tables, loads the default content,
 * and creates the first administrator. Locked once any user exists.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/inquiry.php';
require_once __DIR__ . '/../includes/schema.php';
define('QFT_DEFAULTS_ONLY', true);
require_once __DIR__ . '/../includes/legal-data.php';
require_once __DIR__ . '/_boot.php';

$cfg = require __DIR__ . '/../includes/db-config.php';
$errors = [];

// Already set up?
if (db_ready() && (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    flash('Setup is already complete. Please sign in.');
    redirect('login.php');
}

$name = post('name');
$email = post('email');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) $errors[] = 'Session expired, please try again.';
    if ($name === '' || mb_strlen($name) > 120) $errors[] = 'Enter your name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    $pw = (string) ($_POST['password'] ?? '');
    if (mb_strlen($pw) < 12) $errors[] = 'Password must be at least 12 characters.';
    if ($pw !== (string) ($_POST['password2'] ?? '')) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        try {
            $srv = db_server();
            $dbName = str_replace('`', '', $cfg['name']);
            $srv->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $srv->exec("USE `$dbName`");
            install_schema($srv);
            seed_content($srv, $PRACTICE_AREAS, $OFFICES, $NEWS);
            if ((int) $srv->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
                $st = $srv->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'admin')");
                $st->execute([$name, strtolower($email), password_hash($pw, PASSWORD_DEFAULT)]);
            }
            csrf_rotate();
            flash('Setup complete. Sign in with the account you just created.');
            redirect('login.php');
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage() . '. Check that MySQL is running in the XAMPP Control Panel and that includes/db-config.php is correct.';
        }
    }
}

admin_head('Set up the admin');
?>
<div class="auth">
  <div class="auth-card">
    <div class="auth-brand"><span class="mark">Q</span><div><strong>QFT Admin</strong><small>First-time setup</small></div></div>
    <h2>Create the administrator</h2>
    <p class="muted">This creates the <code><?= e($cfg['name']) ?></code> database, loads the current website content, and creates your first admin account. This page locks itself afterwards.</p>
    <?php foreach ($errors as $er): ?><div class="flash flash-err"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <label>Your name<input name="name" required maxlength="120" value="<?= e($name) ?>"></label>
      <label>Email<input name="email" type="email" required value="<?= e($email) ?>" autocomplete="username"></label>
      <label>Password <small>(12+ characters)</small><input name="password" type="password" required minlength="12" autocomplete="new-password"></label>
      <label>Confirm password<input name="password2" type="password" required minlength="12" autocomplete="new-password"></label>
      <button class="btn btn-primary" type="submit">Run setup</button>
    </form>
  </div>
</div>
<?php admin_foot();
