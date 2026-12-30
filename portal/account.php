<?php
require_once __DIR__ . '/_boot.php';
$m = require_member();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_csrf_or_fail();
    $st = $pdo->prepare('SELECT password_hash FROM members WHERE id = ?');
    $st->execute([$m['id']]);
    $new = (string) ($_POST['new'] ?? '');
    if (!password_verify((string) ($_POST['current'] ?? ''), (string) $st->fetchColumn())) {
        pflash('Your current password is incorrect.', 'err');
    } elseif (mb_strlen($new) < 10) {
        pflash('New password must be at least 10 characters.', 'err');
    } elseif ($new !== (string) ($_POST['new2'] ?? '')) {
        pflash('New passwords do not match.', 'err');
    } else {
        $pdo->prepare('UPDATE members SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $m['id']]);
        session_regenerate_id(true);
        pflash('Password changed.');
    }
    portal_redirect('account.php');
}

portal_head('Account', 'account', $m);
?>
<div class="p-head"><div><h1>Your account</h1><p>To change your name, email or role, contact a trustee.</p></div></div>
<div class="p-grid">
  <section class="p-panel">
    <div class="p-panel-head"><h2>Details</h2></div>
    <table style="min-width:0">
      <tbody>
        <tr><th>Name</th><td><?= e($m['name']) ?></td></tr>
        <tr><th>Email</th><td><?= e($m['email']) ?></td></tr>
        <tr><th>Role</th><td><?= e(PORTAL_ROLES[$m['role']] ?? $m['role']) ?></td></tr>
        <tr><th>Relationship</th><td><?= e($m['relationship'] ?: '—') ?></td></tr>
      </tbody>
    </table>
  </section>
  <section class="p-panel">
    <div class="p-panel-head"><h2>Change password</h2></div>
    <form method="post" class="form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="field"><label for="current">Current password</label><input id="current" name="current" type="password" required autocomplete="current-password"></div>
      <div class="field"><label for="new">New password <span>(10+ characters)</span></label><input id="new" name="new" type="password" required minlength="10" autocomplete="new-password"></div>
      <div class="field"><label for="new2">Confirm new password</label><input id="new2" name="new2" type="password" required minlength="10" autocomplete="new-password"></div>
      <button class="btn btn-primary" type="submit">Change password</button>
    </form>
  </section>
</div>
<?php portal_foot();
