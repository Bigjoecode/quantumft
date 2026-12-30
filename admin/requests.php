<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();

$status = array_key_exists($_GET['status'] ?? '', REQUEST_STATUSES) ? $_GET['status'] : '';
$open = !isset($_GET['status']);
$where = $status !== '' ? 'WHERE r.status = ?' : ($open ? "WHERE r.status IN ('submitted','under_review','more_info')" : '');
$st = $pdo->prepare("SELECT r.*, m.name, m.relationship FROM distribution_requests r JOIN members m ON m.id = r.member_id $where ORDER BY r.created_at DESC LIMIT 200");
$st->execute($status !== '' ? [$status] : []);
$rows = $st->fetchAll();

admin_head('Distribution Requests', 'requests', $u);
?>
<div class="filters">
  <div class="seg">
    <a href="?" class="<?= $open ? 'on' : '' ?>">Open</a>
    <?php foreach (REQUEST_STATUSES as $k => $label): ?><a href="?status=<?= e($k) ?>" class="<?= $status === $k ? 'on' : '' ?>"><?= e($label) ?></a><?php endforeach; ?>
    <a href="?status=" class="<?= !$open && $status === '' ? 'on' : '' ?>">All</a>
  </div>
</div>
<section class="panel">
  <?php if (!$rows): ?><p class="empty">No requests here.</p><?php else: ?>
  <table class="tbl">
    <thead><tr><th>Received</th><th>Member</th><th>Purpose</th><th>Amount</th><th>Needed by</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="row-link" onclick="location.href='<?= e(admin_url('request.php?id=' . $r['id'])) ?>'">
        <td class="nowrap"><?= e(date('M j, Y', strtotime($r['created_at']))) ?></td>
        <td><a href="<?= e(admin_url('request.php?id=' . $r['id'])) ?>"><strong><?= e($r['name']) ?></strong></a><br><small class="muted"><?= e($r['relationship']) ?></small></td>
        <td><?= e(REQUEST_PURPOSES[$r['purpose']] ?? $r['purpose']) ?></td>
        <td class="num"><?= e(fmt_money($r['amount'], $r['currency'])) ?></td>
        <td class="nowrap"><?= $r['needed_by'] ? e(date('M j, Y', strtotime($r['needed_by']))) : '—' ?></td>
        <td><?= request_badge($r['status']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
<?php admin_foot();
