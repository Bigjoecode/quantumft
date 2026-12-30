<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
require_admin($u);
$pdo = db();

$activeAdmins = static fn(): int => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND active = 1")->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'add') {
        $name = post('name');
        $email = strtolower(post('email'));
        $role = post('role') === 'admin' ? 'admin' : 'editor';
        $pw = (string) ($_POST['password'] ?? '');
        $ok = true;
        if ($name === '') { flash('Name is required.', 'err'); $ok = false; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('Enter a valid email.', 'err'); $ok = false; }
        if (mb_strlen($pw) < 12) { flash('Temporary password must be at least 12 characters.', 'err'); $ok = false; }
        if ($ok) {
            try {
                $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,?)')
                    ->execute([mb_substr($name, 0, 120), $email, password_hash($pw, PASSWORD_DEFAULT), $role]);
                flash("$name was added. Share the temporary password with them securely and ask them to change it under My Account.");
            } catch (PDOException $e) {
                flash('A user with that email already exists.', 'err');
            }
        }
    } elseif ($id === (int) $u['id'] && in_array($action, ['toggle', 'role'], true)) {
        flash('You cannot change your own access here.', 'err');
    } elseif ($action === 'toggle') {
        $st = $pdo->prepare('SELECT role, active FROM users WHERE id = ?');
        $st->execute([$id]);
        $t = $st->fetch();
        if ($t && $t['role'] === 'admin' && $t['active'] && $activeAdmins() <= 1) {
            flash('You cannot deactivate the last administrator.', 'err');
        } elseif ($t) {
            $pdo->prepare('UPDATE users SET active = 1 - active WHERE id = ?')->execute([$id]);
            flash('Access updated.');
        }
    } elseif ($action === 'role') {
        $role = post('role') === 'admin' ? 'admin' : 'editor';
        if ($role === 'editor') {
            $st = $pdo->prepare("SELECT role FROM users WHERE id = ? AND active = 1");
            $st->execute([$id]);
            if ($st->fetchColumn() === 'admin' && $activeAdmins() <= 1) {
                flash('You cannot remove the last administrator.', 'err');
                redirect('users.php');
            }
        }
        $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $id]);
        flash('Role updated.');
    } elseif ($action === 'reset') {
        $pw = (string) ($_POST['password'] ?? '');
        if (mb_strlen($pw) < 12) {
            flash('New password must be at least 12 characters.', 'err');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
            flash('Password reset.');
        }
    } elseif ($action === 'reset_2fa' && $id !== (int) $u['id']) {
        $pdo->prepare('UPDATE users SET totp_enabled = 0, totp_secret = NULL, totp_last_step = NULL, recovery_codes = NULL WHERE id = ?')->execute([$id]);
        flash('Two-factor sign-in was reset. They can sign in with their password and set it up again under My Account.');
    }
    redirect('users.php');
}

$rows = $pdo->query('SELECT id, name, email, role, active, totp_enabled, last_login_at, created_at FROM users ORDER BY active DESC, name')->fetchAll();
admin_head('Staff Users', 'users', $u);
?>
<p class="muted"><strong>Administrators</strong> can manage users and delete inquiries. <strong>Editors</strong> can manage inquiries and website content.</p>
<div class="cols">
  <section class="panel">
    <table class="tbl">
      <thead><tr><th>Name</th><th>Role</th><th>2FA</th><th>Last sign-in</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): $self = (int) $r['id'] === (int) $u['id']; ?>
        <tr class="<?= $r['active'] ? '' : 'is-off' ?>">
          <td><strong><?= e($r['name']) ?></strong><?= $self ? ' <small class="muted">(you)</small>' : '' ?><br><small class="muted"><?= e($r['email']) ?></small><?= $r['active'] ? '' : '<br><span class="badge badge-spam">Deactivated</span>' ?></td>
          <td>
            <?php if ($self): ?><?= e(ucfirst($r['role'])) ?><?php else: ?>
            <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <select name="role" onchange="this.form.submit()"><option value="editor"<?= $r['role'] === 'editor' ? ' selected' : '' ?>>Editor</option><option value="admin"<?= $r['role'] === 'admin' ? ' selected' : '' ?>>Admin</option></select>
            </form>
            <?php endif; ?>
          </td>
          <td><?= $r['totp_enabled'] ? '<span class="badge badge-closed">On</span>' : '<span class="badge badge-new">Off</span>' ?></td>
          <td class="nowrap"><small><?= $r['last_login_at'] ? e(date('M j, Y g:ia', strtotime($r['last_login_at']))) : 'Never' ?></small></td>
          <td class="actions">
            <?php if (!$self): ?>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm"><?= $r['active'] ? 'Deactivate' : 'Reactivate' ?></button></form>
              <details class="reset"><summary class="btn btn-sm">Reset password</summary>
                <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="password" name="password" minlength="12" placeholder="New password (12+)" required autocomplete="new-password"><button class="btn btn-sm btn-primary">Set</button></form>
              </details>
              <?php if ($r['totp_enabled']): ?><form method="post" data-confirm="Reset two-factor sign-in for <?= e($r['name']) ?>? Only do this after confirming who they are, e.g. by phone."><?= csrf_field() ?><input type="hidden" name="action" value="reset_2fa"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm">Reset 2FA</button></form><?php endif; ?>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>
  <section class="panel">
    <div class="panel-head"><h2>Add a staff user</h2></div>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <label>Name<input name="name" required maxlength="120"></label>
      <label>Email<input name="email" type="email" required autocomplete="off"></label>
      <label>Role<select name="role"><option value="editor">Editor</option><option value="admin">Admin</option></select></label>
      <label>Temporary password <small>(12+ characters)</small><input name="password" type="password" required minlength="12" autocomplete="new-password"></label>
      <button class="btn btn-primary" type="submit">Add user</button>
    </form>
  </section>
</div>
<?php admin_foot();
