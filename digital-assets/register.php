<?php
require_once __DIR__ . '/_account.php';
if (!asset_accounts_ready()) { http_response_code(503); exit('Account registration is temporarily unavailable. Please try again later.'); }
if (asset_account_current()) { header('Location: ' . asset_account_url('dashboard.php')); exit; }

$name = trim((string) ($_POST['name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    if (!csrf_valid()) $error = 'Your session expired. Please try again.';
    elseif (mb_strlen($name) < 2 || mb_strlen($name) > 120) $error = 'Enter your name (2 to 120 characters).';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) $error = 'Enter a valid email address.';
    elseif (strlen($password) < 12 || strlen($password) > 200) $error = 'Choose a password between 12 and 200 characters.';
    else {
        try {
            $st = db()->prepare('INSERT INTO digital_asset_accounts (name, email, password_hash) VALUES (?, ?, ?)');
            $st->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            asset_account_begin_session((int) db()->lastInsertId());
            header('Location: ' . asset_account_url('dashboard.php'));
            exit;
        } catch (PDOException $e) {
            $error = $e->getCode() === '23000' ? 'An account already exists for this email. Sign in instead.' : 'We could not create your account right now. Please try again.';
        }
    }
}
asset_account_head('Create your account');
?>
<section class="section" style="min-height:60vh">
  <div class="container" style="max-width:560px">
    <div class="card" style="padding:clamp(1.5rem,5vw,2.5rem)">
      <span class="eyebrow">QFT Digital Assets</span>
      <h1 style="font-size:2.5rem;margin-top:.5rem">Create your account</h1>
      <p class="muted">Set up a private account to access your digital assets dashboard.</p>
      <?php if ($error): ?><div class="alert alert-err"><?= e($error) ?></div><?php endif; ?>
      <form method="post" class="form" style="margin-top:1.4rem">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="field"><label for="name">Full name</label><input id="name" name="name" autocomplete="name" maxlength="120" required value="<?= e($name) ?>"></div>
        <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" maxlength="190" required value="<?= e($email) ?>"></div>
        <div class="field"><label for="password">Password <span>(at least 12 characters)</span></label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="200" required></div>
        <button class="btn btn-primary" type="submit">Create account <?= icon('arrow') ?></button>
      </form>
      <p style="margin:1.2rem 0 0">Already registered? <a class="accent" href="<?= e(asset_account_url('login.php')) ?>">Sign in</a></p>
      <p class="price-note" style="margin-top:1rem">Creating an account does not open a custody account or grant trading access.</p>
    </div>
  </div>
</section>
<?php asset_account_foot();
