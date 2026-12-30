<?php
/** Invitation link: a new (or reset) member sets their password. */
require_once __DIR__ . '/_boot.php';

if (!db_ready()) {
    http_response_code(503);
    exit('The family portal is not available yet.');
}
ensure_schema();
$pdo = db();
$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$member = null;
if (preg_match('/^[a-f0-9]{48}$/', $token)) {
    $st = $pdo->prepare('SELECT id, name, email FROM members WHERE invite_hash = ? AND invite_expires > NOW() AND active = 1');
    $st->execute([hash('sha256', $token)]);
    $member = $st->fetch() ?: null;
}
$errors = [];

if ($member && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $pw = (string) ($_POST['password'] ?? '');
    if (!csrf_valid()) $errors[] = 'Your session expired. Please try again.';
    if (mb_strlen($pw) < 10) $errors[] = 'Choose a password of at least 10 characters.';
    if ($pw !== (string) ($_POST['password2'] ?? '')) $errors[] = 'The passwords do not match.';
    if (!$errors) {
        $pdo->prepare('UPDATE members SET password_hash = ?, invite_hash = NULL, invite_expires = NULL, last_login_at = NOW() WHERE id = ?')
            ->execute([password_hash($pw, PASSWORD_DEFAULT), $member['id']]);
        unset($_SESSION['digital_asset_account_id'], $_SESSION['uid'], $_SESSION['admin_seen']);
        session_regenerate_id(true);
        $_SESSION['member_id'] = (int) $member['id'];
        $_SESSION['member_seen'] = time();
        csrf_rotate();
        pflash('Your account is ready. Welcome to the Family Portal.');
        portal_redirect('index.php');
    }
}

portal_head('Set up your account');
?>
<div class="auth-box">
  <div class="card">
    <div class="auth-brand"><span class="logo-mark"><?= icon('tree') ?></span><div><strong>Family Portal</strong><small>Quantum Family Trust</small></div></div>
    <?php if (!$member): ?>
      <h1>Link expired</h1>
      <p class="muted">This invitation link is invalid, has already been used, or has expired (links last <?= INVITE_DAYS ?> days). Please ask a trustee for a new one.</p>
      <a class="btn btn-ghost" href="<?= e(portal_url('login.php')) ?>">Go to sign in</a>
    <?php else: ?>
      <h1>Welcome, <?= e(explode(' ', $member['name'])[0]) ?></h1>
      <p class="muted">Choose a password for <strong><?= e($member['email']) ?></strong>. You'll use it to sign in to the Family Portal.</p>
      <?php foreach ($errors as $er): ?><div class="alert alert-err"><?= e($er) ?></div><?php endforeach; ?>
      <form method="post" class="form" style="margin-top:1.2rem">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="field"><label for="password">New password <span>(10+ characters)</span></label><input id="password" name="password" type="password" required minlength="10" autocomplete="new-password"></div>
        <div class="field"><label for="password2">Confirm password</label><input id="password2" name="password2" type="password" required minlength="10" autocomplete="new-password"></div>
        <button class="btn btn-primary" type="submit">Create my account <?= icon('arrow') ?></button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php portal_foot();
