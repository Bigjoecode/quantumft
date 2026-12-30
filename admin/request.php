<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$st = $pdo->prepare('SELECT r.*, m.name, m.email, m.relationship, m.role FROM distribution_requests r JOIN members m ON m.id = r.member_id WHERE r.id = ?');
$st->execute([$id]);
$r = $st->fetch();
if (!$r) {
    flash('Request not found.', 'err');
    redirect('requests.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $status = array_key_exists(post('status'), REQUEST_STATUSES) ? post('status') : $r['status'];
    $response = mb_substr(trim((string) ($_POST['response'] ?? '')), 0, 5000);
    if (in_array($status, ['approved', 'declined', 'more_info'], true) && $response === '') {
        flash('Add a response for the member explaining the decision or what you need.', 'err');
        redirect('request.php?id=' . $id);
    }
    $pdo->prepare('UPDATE distribution_requests SET status = ?, response = ?, decided_by = ? WHERE id = ?')
        ->execute([$status, $response, $u['name'], $id]);
    $msg = 'Request updated. The member will see the new status in the portal.';
    if ($status !== $r['status'] || $response !== (string) $r['response']) {
        try {
            if (notify_request_update($r['email'], $r['name'], $id, REQUEST_STATUSES[$status])) {
                $msg .= ' They were also notified by email.';
            }
        } catch (Throwable $e) {
        }
    }
    flash($msg);
    redirect('request.php?id=' . $id);
}

$st = $pdo->prepare('SELECT id, purpose, amount, currency, status, created_at FROM distribution_requests WHERE member_id = ? AND id <> ? ORDER BY created_at DESC LIMIT 10');
$st->execute([$r['member_id'], $id]);
$history = $st->fetchAll();

admin_head('Request #' . $r['id'], 'requests', $u);
?>
<p><a href="<?= e(admin_url('requests.php')) ?>">← All requests</a></p>
<div class="cols">
  <section class="panel">
    <div class="panel-head"><h2><?= e(REQUEST_PURPOSES[$r['purpose']] ?? $r['purpose']) ?> · <?= e(fmt_money($r['amount'], $r['currency'])) ?></h2><?= request_badge($r['status']) ?></div>
    <dl class="dl">
      <dt>Member</dt><dd><?= e($r['name']) ?> <span class="muted">(<?= e(PORTAL_ROLES[$r['role']] ?? $r['role']) ?><?= $r['relationship'] ? ', ' . e($r['relationship']) : '' ?>)</span></dd>
      <dt>Email</dt><dd><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></dd>
      <dt>Submitted</dt><dd><?= e(date('l, F j, Y g:ia', strtotime($r['created_at']))) ?></dd>
      <dt>Needed by</dt><dd><?= $r['needed_by'] ? e(date('F j, Y', strtotime($r['needed_by']))) : '—' ?></dd>
      <?php if ($r['decided_by']): ?><dt>Last updated by</dt><dd><?= e($r['decided_by']) ?></dd><?php endif; ?>
    </dl>
    <h3 class="sub">Details from the member</h3>
    <div class="message"><?= nl2br(e($r['details'])) ?></div>
    <?php if ($history): ?>
      <h3 class="sub">Earlier requests from <?= e(explode(' ', $r['name'])[0]) ?></h3>
      <table class="tbl"><tbody>
        <?php foreach ($history as $h): ?>
          <tr class="row-link" onclick="location.href='?id=<?= (int) $h['id'] ?>'"><td><?= e(date('M j, Y', strtotime($h['created_at']))) ?></td><td><?= e(REQUEST_PURPOSES[$h['purpose']] ?? $h['purpose']) ?></td><td class="num"><?= e(fmt_money($h['amount'], $h['currency'])) ?></td><td><?= request_badge($h['status']) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table>
    <?php endif; ?>
  </section>

  <section class="panel">
    <div class="panel-head"><h2>Trustees' decision</h2></div>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
      <label>Status
        <select name="status"><?php foreach (REQUEST_STATUSES as $k => $label): ?><option value="<?= e($k) ?>"<?= $r['status'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
      </label>
      <label>Response to the member <small>(they will see this in the portal)</small><textarea name="response" rows="8"><?= e($r['response'] ?? '') ?></textarea></label>
      <button class="btn btn-primary" type="submit">Save decision</button>
    </form>
    <p class="muted" style="font-size:.84rem;margin-top:1rem">Record decisions here, but make payments through the trust's bank or custodian under your normal approval process. The portal never moves money.</p>
  </section>
</div>
<?php admin_foot();
