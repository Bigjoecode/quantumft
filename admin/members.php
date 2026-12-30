<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();
$beneficiaryOnly = !empty($beneficiaryOnly);
$membersPage = $beneficiaryOnly ? 'beneficiaries.php' : 'members.php';
$inviteLink = null;
$inviteFor = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'add' || $action === 'update') {
        $name = post('name');
        $email = strtolower(post('email'));
        $rel = mb_substr(post('relationship'), 0, 120);
        $role = $beneficiaryOnly ? 'beneficiary' : (array_key_exists(post('role'), PORTAL_ROLES) ? post('role') : 'beneficiary');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('Enter a name and a valid email.', 'err');
            redirect($membersPage . ($id ? '?edit=' . $id : ''));
        }
        try {
            if ($action === 'add') {
                $pdo->prepare('INSERT INTO members (name, email, relationship, role) VALUES (?,?,?,?)')->execute([mb_substr($name, 0, 120), $email, $rel, $role]);
                $id = (int) $pdo->lastInsertId();
                $inviteLink = create_member_invite($id);
                $inviteFor = $name;
                $mailed = !empty($_POST['send_email']) && notify_invite($email, $name, $inviteLink, false);
                flash($mailed ? "$name was added and the invitation was emailed to $email. The link is also shown below." : "$name was added. Copy the invitation link below and send it to them privately.");
            } else {
                $pdo->prepare('UPDATE members SET name=?, email=?, relationship=?, role=? WHERE id=?')->execute([mb_substr($name, 0, 120), $email, $rel, $role, $id]);
                flash('Member updated.');
                redirect($membersPage);
            }
        } catch (PDOException $e) {
            flash('A member with that email already exists.', 'err');
            redirect($membersPage);
        }
    } elseif ($action === 'invite') {
        $st = $pdo->prepare('SELECT name, email FROM members WHERE id = ? AND active = 1' . ($beneficiaryOnly ? " AND role = 'beneficiary'" : ''));
        $st->execute([$id]);
        if ($mrow = $st->fetch()) {
            $n = $mrow['name'];
            $inviteLink = create_member_invite($id);
            $inviteFor = (string) $n;
            $mailed = !empty($_POST['send_email']) && notify_invite($mrow['email'], $n, $inviteLink, true);
            flash("A new link was created for $n" . ($mailed ? " and emailed to {$mrow['email']}" : '') . ". Any earlier link no longer works. If they already had a password, it stays valid until they set a new one.");
        }
    } elseif ($action === 'toggle') {
        $pdo->prepare('UPDATE members SET active = 1 - active, invite_hash = NULL, invite_expires = NULL WHERE id = ?' . ($beneficiaryOnly ? " AND role = 'beneficiary'" : ''))->execute([$id]);
        flash('Portal access updated.');
        redirect($membersPage);
    } elseif ($action === 'delete' && $u['role'] === 'admin') {
        $pdo->prepare('DELETE FROM members WHERE id = ?' . ($beneficiaryOnly ? " AND role = 'beneficiary'" : ''))->execute([$id]);
        flash('Member deleted, together with their requests.');
        redirect($membersPage);
    }
}

$edit = null;
if (!empty($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM members WHERE id = ?' . ($beneficiaryOnly ? " AND role = 'beneficiary'" : ''));
    $st->execute([(int) $_GET['edit']]);
    $edit = $st->fetch() ?: null;
}
$rows = $pdo->query('SELECT m.*, (SELECT COUNT(*) FROM distribution_requests r WHERE r.member_id = m.id) AS req_count FROM members m' . ($beneficiaryOnly ? " WHERE m.role = 'beneficiary'" : '') . ' ORDER BY m.active DESC, m.name')->fetchAll();

$mailOn = mail_settings()['mode'] !== 'off';
admin_head($beneficiaryOnly ? 'Trust Beneficiaries' : 'Family Members', $beneficiaryOnly ? 'beneficiaries' : 'members', $u);
?>
<?php if ($inviteLink): ?>
  <div class="panel" style="border-color:#ffa58260">
    <div class="panel-head"><h2>Invitation link for <?= e($inviteFor) ?></h2><span class="muted">Valid <?= INVITE_DAYS ?> days · single use</span></div>
    <div style="display:flex;gap:.5rem"><input id="invite" readonly value="<?= e($inviteLink) ?>" onclick="this.select()"><button class="btn btn-primary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('invite').value);this.textContent='Copied'">Copy</button></div>
    <p class="muted" style="margin:.7rem 0 0;font-size:.85rem">This link is shown only once. If it was not emailed, send it to them privately. It lets them choose their own password.</p>
  </div>
<?php endif; ?>

<p class="muted"><?= $beneficiaryOnly ? 'Add and manage trust beneficiaries here. Each record can receive a private portal invitation.' : 'Family members sign in at <a href="' . e(base_url('portal/login.php')) . '" target="_blank" rel="noopener">' . e(base_url('portal/')) . '</a>. Trustees and the protector also see trustee-only documents and announcements.' ?></p>
<div class="cols">
  <section class="panel">
    <?php if (!$rows): ?><p class="empty">No family members yet. Add the first one on the right.</p><?php else: ?>
    <table class="tbl">
      <thead><tr><th>Member</th><th>Role</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r):
          $status = !$r['active'] ? '<span class="badge badge-spam">Deactivated</span>'
              : ($r['password_hash'] ? '<span class="badge badge-closed">Active</span>' : '<span class="badge badge-new">Invited</span>'); ?>
        <tr class="<?= $r['active'] ? '' : 'is-off' ?>">
          <td><strong><?= e($r['name']) ?></strong><br><small class="muted"><?= e($r['email']) ?><?= $r['relationship'] ? ' · ' . e($r['relationship']) : '' ?></small></td>
          <td><?= e(PORTAL_ROLES[$r['role']] ?? $r['role']) ?></td>
          <td><?= $status ?><br><small class="muted"><?= $r['last_login_at'] ? 'Last in ' . e(date('M j', strtotime($r['last_login_at']))) : '' ?><?= $r['req_count'] ? ' · ' . (int) $r['req_count'] . ' req.' : '' ?></small></td>
          <td class="actions">
            <a class="btn btn-sm" href="?edit=<?= (int) $r['id'] ?>">Edit</a>
            <?php if ($r['active']): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="invite"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><?php if ($mailOn): ?><input type="hidden" name="send_email" value="1"><?php endif; ?><button class="btn btn-sm"><?= ($r['password_hash'] ? 'Reset link' : 'New invite') . ($mailOn ? ' + email' : '') ?></button></form>
            <?php endif; ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm"><?= $r['active'] ? 'Deactivate' : 'Reactivate' ?></button></form>
            <?php if ($u['role'] === 'admin'): ?>
            <form method="post" data-confirm="Delete <?= e($r['name']) ?> and all their requests?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>

  <section class="panel">
    <div class="panel-head"><h2><?= $edit ? ($beneficiaryOnly ? 'Edit beneficiary' : 'Edit member') : ($beneficiaryOnly ? 'Add a beneficiary' : 'Add a family member') ?></h2><?php if ($edit): ?><a href="<?= e($membersPage) ?>">Cancel</a><?php endif; ?></div>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="<?= $edit ? 'update' : 'add' ?>">
      <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
      <label>Full name<input name="name" required maxlength="120" value="<?= e($edit['name'] ?? '') ?>"></label>
      <label>Email<input name="email" type="email" required value="<?= e($edit['email'] ?? '') ?>"></label>
      <label>Relationship <small>(e.g. "Daughter of the settlor")</small><input name="relationship" maxlength="120" value="<?= e($edit['relationship'] ?? '') ?>"></label>
      <?php if ($beneficiaryOnly): ?><input type="hidden" name="role" value="beneficiary"><label>Role<input value="Beneficiary" disabled></label><?php else: ?><label>Role
        <select name="role"><?php foreach (PORTAL_ROLES as $k => $label): ?><option value="<?= e($k) ?>"<?= ($edit['role'] ?? 'beneficiary') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
      </label><?php endif; ?>
      <?php if (!$edit && $mailOn): ?><label class="checkline"><input type="checkbox" name="send_email" value="1" checked> Email the invitation to them now</label><?php endif; ?>
      <button class="btn btn-primary" type="submit"><?= $edit ? 'Save changes' : 'Add & create invitation link' ?></button>
    </form>
  </section>
</div>
<?php admin_foot();
