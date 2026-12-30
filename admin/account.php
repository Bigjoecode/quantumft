<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();

$st = $pdo->prepare('SELECT password_hash, totp_enabled, totp_secret, recovery_codes FROM users WHERE id = ?');
$st->execute([$u['id']]);
$sec = $st->fetch();
$required = (load_settings()['require_2fa'] ?? '1') === '1';
$checkPassword = static fn(): bool => password_verify((string) ($_POST['current'] ?? ''), (string) $sec['password_hash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = $_POST['action'] ?? '';
    $anchor = '';
    if ($action === 'profile') {
        $name = post('name');
        if ($name === '' || mb_strlen($name) > 120) {
            flash('Enter your name.', 'err');
        } else {
            $pdo->prepare('UPDATE users SET name = ? WHERE id = ?')->execute([$name, $u['id']]);
            flash('Profile updated.');
        }
    } elseif ($action === 'password') {
        $new = (string) ($_POST['new'] ?? '');
        if (!$checkPassword()) {
            flash('Your current password is incorrect.', 'err');
        } elseif (mb_strlen($new) < 12) {
            flash('New password must be at least 12 characters.', 'err');
        } elseif ($new !== (string) ($_POST['new2'] ?? '')) {
            flash('New passwords do not match.', 'err');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ?, reset_hash = NULL, reset_expires = NULL WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
            flash('Password changed.');
        }
    } elseif ($action === 'totp_start' && !$sec['totp_enabled']) {
        $_SESSION['totp_setup'] = ['secret' => totp_new_secret(), 'at' => time()];
        $anchor = '#two-factor';
    } elseif ($action === 'totp_cancel') {
        unset($_SESSION['totp_setup']);
        $anchor = '#two-factor';
    } elseif ($action === 'totp_enable' && !$sec['totp_enabled'] && !empty($_SESSION['totp_setup'])) {
        $secret = $_SESSION['totp_setup']['secret'];
        $anchor = '#two-factor';
        if (!$checkPassword()) {
            flash('Your current password is incorrect.', 'err');
        } elseif (($step = totp_verify($secret, post('code'))) === null) {
            flash('That code did not match. Make sure you scanned the code shown here, then enter the newest 6-digit code.', 'err');
        } else {
            [$codes, $json] = recovery_codes_new();
            $pdo->prepare('UPDATE users SET totp_secret = ?, totp_enabled = 1, totp_last_step = ?, recovery_codes = ? WHERE id = ?')
                ->execute([$secret, $step, $json, $u['id']]);
            unset($_SESSION['totp_setup']);
            $_SESSION['show_codes'] = $codes;
            session_regenerate_id(true);
            flash('Two-factor sign-in is on. Save your recovery codes now – they are shown only once.');
        }
    } elseif ($action === 'codes_new' && $sec['totp_enabled']) {
        $anchor = '#two-factor';
        if (!$checkPassword()) {
            flash('Your current password is incorrect.', 'err');
        } else {
            [$codes, $json] = recovery_codes_new();
            $pdo->prepare('UPDATE users SET recovery_codes = ? WHERE id = ?')->execute([$json, $u['id']]);
            $_SESSION['show_codes'] = $codes;
            flash('New recovery codes created. Your old codes no longer work.');
        }
    } elseif ($action === 'totp_disable' && $sec['totp_enabled']) {
        $anchor = '#two-factor';
        if ($required) {
            flash('Two-factor sign-in is required for all staff, so it cannot be turned off.', 'err');
        } elseif (!$checkPassword()) {
            flash('Your current password is incorrect.', 'err');
        } elseif (totp_verify((string) $sec['totp_secret'], post('code')) === null && recovery_code_use($sec['recovery_codes'], post('code')) === null) {
            flash('That code is not correct.', 'err');
        } else {
            $pdo->prepare('UPDATE users SET totp_enabled = 0, totp_secret = NULL, totp_last_step = NULL, recovery_codes = NULL WHERE id = ?')->execute([$u['id']]);
            flash('Two-factor sign-in is now off. Your account is protected by your password only.');
        }
    }
    redirect('account.php' . $anchor);
}

$setup = $_SESSION['totp_setup'] ?? null;
if ($setup && time() - $setup['at'] > 900) {
    $setup = null;
    unset($_SESSION['totp_setup']);
}
$showCodes = $_SESSION['show_codes'] ?? null;
unset($_SESSION['show_codes']);

admin_head('My Account', 'account', $u);
?>
<div class="cols">
  <section class="panel">
    <div class="panel-head"><h2>Profile</h2></div>
    <form method="post" class="form">
      <?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <label>Name<input name="name" required maxlength="120" value="<?= e($u['name']) ?>"></label>
      <label>Email<input value="<?= e($u['email']) ?>" disabled></label>
      <label>Role<input value="<?= e(ucfirst($u['role'])) ?>" disabled></label>
      <button class="btn btn-primary" type="submit">Save</button>
    </form>
  </section>
  <section class="panel">
    <div class="panel-head"><h2>Change password</h2></div>
    <form method="post" class="form">
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <label>Current password<input name="current" type="password" required autocomplete="current-password"></label>
      <label>New password <small>(12+ characters)</small><input name="new" type="password" required minlength="12" autocomplete="new-password"></label>
      <label>Confirm new password<input name="new2" type="password" required minlength="12" autocomplete="new-password"></label>
      <button class="btn btn-primary" type="submit">Change password</button>
    </form>
  </section>
</div>

<section class="panel" id="two-factor">
  <div class="panel-head">
    <h2>Two-factor sign-in</h2>
    <?= $sec['totp_enabled'] ? '<span class="badge badge-closed">On</span>' : '<span class="badge badge-spam">Off</span>' ?>
  </div>

  <?php if ($showCodes): ?>
    <div class="codes-box">
      <h3>Your recovery codes</h3>
      <p class="muted">If you lose your phone, each of these codes lets you sign in once. Store them somewhere safe, like a password manager or a printed copy in a locked drawer. <strong>They will not be shown again.</strong></p>
      <ol class="codes" id="codes"><?php foreach ($showCodes as $c): ?><li><?= e($c) ?></li><?php endforeach; ?></ol>
      <div class="codes-actions">
        <button class="btn btn-sm" type="button" onclick="navigator.clipboard.writeText(<?= e(json_encode(implode("\n", $showCodes))) ?>);this.textContent='Copied'">Copy</button>
        <a class="btn btn-sm" download="qft-admin-recovery-codes.txt" href="data:text/plain;charset=utf-8,<?= rawurlencode(SITE_NAME . " admin recovery codes for " . $u['email'] . "\nEach code works once.\n\n" . implode("\n", $showCodes) . "\n") ?>">Download</a>
        <button class="btn btn-sm" type="button" onclick="window.print()">Print</button>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($sec['totp_enabled']): ?>
    <p class="muted">When you sign in, you'll be asked for a 6-digit code from your authenticator app after your password. Recovery codes left: <strong><?= recovery_codes_left($sec['recovery_codes']) ?> of <?= RECOVERY_CODE_COUNT ?></strong>.</p>
    <div class="cols">
      <form method="post" class="form">
        <?= csrf_field() ?><input type="hidden" name="action" value="codes_new">
        <h3>New recovery codes</h3>
        <p class="muted" style="margin:0">Replaces all your current recovery codes.</p>
        <label>Current password<input name="current" type="password" required autocomplete="current-password"></label>
        <button class="btn" type="submit">Create new codes</button>
      </form>
      <?php if (!$required): ?>
      <form method="post" class="form" data-confirm="Turn off two-factor sign-in? Your account will be protected by your password only.">
        <?= csrf_field() ?><input type="hidden" name="action" value="totp_disable">
        <h3>Turn off</h3>
        <label>Current password<input name="current" type="password" required autocomplete="current-password"></label>
        <label>Code from your app, or a recovery code<input name="code" required autocomplete="one-time-code"></label>
        <button class="btn btn-danger" type="submit">Turn off two-factor</button>
      </form>
      <?php else: ?>
      <p class="muted">Two-factor sign-in is required for all staff, so it can't be turned off. If you get a new phone, ask an administrator to reset your two-factor sign-in under Staff Users, then set it up again.</p>
      <?php endif; ?>
    </div>

  <?php elseif ($setup): ?>
    <div class="totp-setup">
      <div class="totp-qr"><?= qr_svg(totp_uri($setup['secret'], $u['email'], SITE_NAME), 4) ?></div>
      <div>
        <ol class="steps-list">
          <li>Install an authenticator app on your phone, for example Google Authenticator, Microsoft Authenticator, Authy or 1Password.</li>
          <li>In the app, add an account and <strong>scan this QR code</strong>. If you can't scan it, choose "enter a setup key" and type:
            <code class="secret"><?= e(trim(chunk_split($setup['secret'], 4, ' '))) ?></code>
            <small class="muted">Account: <?= e($u['email']) ?> · Time-based</small></li>
          <li>Enter the 6-digit code the app shows, and your password, to finish.</li>
        </ol>
        <form method="post" class="form">
          <?= csrf_field() ?><input type="hidden" name="action" value="totp_enable">
          <div class="grid-2">
            <label>6-digit code<input name="code" required inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7" autocomplete="one-time-code" class="code-input"></label>
            <label>Current password<input name="current" type="password" required autocomplete="current-password"></label>
          </div>
          <div style="display:flex;gap:.5rem;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit">Turn on two-factor</button>
          </div>
        </form>
        <form method="post" style="margin-top:.6rem"><?= csrf_field() ?><input type="hidden" name="action" value="totp_cancel"><button class="btn btn-sm" type="submit">Cancel</button></form>
      </div>
    </div>

  <?php else: ?>
    <p class="muted">Add a second step to signing in: after your password, you'll enter a 6-digit code from an app on your phone. Even if someone learns your password, they can't sign in without your phone. Recommended for every trustee and staff member.</p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="totp_start"><button class="btn btn-primary" type="submit">Set up two-factor sign-in</button></form>
  <?php endif; ?>
</section>
<?php admin_foot();
