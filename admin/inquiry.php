<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM inquiries WHERE id = ?');
$st->execute([$id]);
$r = $st->fetch();
if (!$r) {
    flash('That inquiry no longer exists.', 'err');
    redirect('inquiries.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    if (($_POST['action'] ?? '') === 'delete') {
        if ($u['role'] !== 'admin') {
            flash('Only administrators can delete inquiries.', 'err');
            redirect('inquiry.php?id=' . $id);
        }
        $pdo->prepare('DELETE FROM inquiries WHERE id = ?')->execute([$id]);
        flash('Inquiry deleted.');
        redirect('inquiries.php');
    }
    $status = in_array(post('status'), ['new', 'contacted', 'closed', 'spam'], true) ? post('status') : $r['status'];
    $notes  = mb_substr((string) ($_POST['notes'] ?? ''), 0, 10000);
    $pdo->prepare('UPDATE inquiries SET status = ?, notes = ? WHERE id = ?')->execute([$status, $notes, $id]);
    flash('Inquiry updated.');
    redirect('inquiry.php?id=' . $id);
}

admin_head('Inquiry #' . $r['id'], 'inquiries', $u);
?>
<p><a href="<?= e(admin_url('inquiries.php')) ?>">← All inquiries</a></p>
<div class="cols">
  <section class="panel">
    <div class="panel-head"><h2><?= e($r['name']) ?></h2><?= status_badge($r['status']) ?></div>
    <dl class="dl">
      <dt>Department</dt><dd><?= e($r['department']) ?></dd>
      <dt>Email</dt><dd><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></dd>
      <dt>Phone</dt><dd><?= $r['phone'] ? '<a href="tel:' . e(preg_replace('/[^0-9+]/', '', $r['phone'])) . '">' . e($r['phone']) . '</a>' : '—' ?></dd>
      <dt>Country / location</dt><dd><?= e($r['country'] ?: '—') ?></dd>
      <?php if ($r['topic']): ?><dt>Topic</dt><dd><?= e($r['topic']) ?></dd><?php endif; ?>
      <dt>Received</dt><dd><?= e(date('l, F j, Y \a\t g:ia', strtotime($r['created_at']))) ?></dd>
      <dt>IP address</dt><dd class="mono"><?= e($r['ip']) ?></dd>
    </dl>
    <h3 class="sub">Message</h3>
    <div class="message"><?= nl2br(e($r['message'])) ?></div>
    <p style="margin-top:1.2rem"><a class="btn btn-primary" href="mailto:<?= e($r['email']) ?>?subject=<?= e(rawurlencode('Re: your inquiry to ' . $r['department'])) ?>">Reply by email</a></p>
  </section>

  <section class="panel">
    <div class="panel-head"><h2>Follow-up</h2></div>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
      <label>Status
        <select name="status">
          <?php foreach (['new', 'contacted', 'closed', 'spam'] as $s): ?><option value="<?= $s ?>"<?= $r['status'] === $s ? ' selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Internal notes <small>(staff only)</small><textarea name="notes" rows="8"><?= e($r['notes'] ?? '') ?></textarea></label>
      <button class="btn btn-primary" type="submit">Save</button>
    </form>
    <?php if ($u['role'] === 'admin'): ?>
    <form method="post" data-confirm="Delete this inquiry permanently?" style="margin-top:2rem">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
      <input type="hidden" name="action" value="delete">
      <button class="btn btn-danger" type="submit">Delete inquiry</button>
    </form>
    <?php endif; ?>
  </section>
</div>
<?php admin_foot();
