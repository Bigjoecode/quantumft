<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();

$statuses = ['new', 'contacted', 'closed', 'spam'];
$status = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$dept   = (string) ($_GET['dept'] ?? '');
$q      = trim((string) ($_GET['q'] ?? ''));
$page   = max(1, (int) ($_GET['page'] ?? 1));
$per    = 25;

$where = [];
$args  = [];
if ($status !== '') { $where[] = 'status = ?'; $args[] = $status; }
if ($dept !== '')   { $where[] = 'department = ?'; $args[] = $dept; }
if ($q !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR message LIKE ? OR topic LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($args, $like, $like, $like, $like);
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare("SELECT COUNT(*) FROM inquiries $sqlWhere");
$st->execute($args);
$total = (int) $st->fetchColumn();
$pages = max(1, (int) ceil($total / $per));
$page  = min($page, $pages);

$st = $pdo->prepare("SELECT id, department, name, email, phone, country, topic, status, created_at FROM inquiries $sqlWhere ORDER BY created_at DESC LIMIT $per OFFSET " . (($page - 1) * $per));
$st->execute($args);
$rows = $st->fetchAll();

$depts = $pdo->query('SELECT DISTINCT department FROM inquiries ORDER BY department')->fetchAll(PDO::FETCH_COLUMN);
$qs = static fn(array $over) => http_build_query(array_filter(array_merge(['status' => $status, 'dept' => $dept, 'q' => $q], $over), static fn($v) => $v !== '' && $v !== null));

admin_head('Inquiries', 'inquiries', $u);
?>
<form class="filters" method="get">
  <div class="seg">
    <a href="?<?= e($qs(['status' => '', 'page' => null])) ?>" class="<?= $status === '' ? 'on' : '' ?>">All</a>
    <?php foreach ($statuses as $s): ?><a href="?<?= e($qs(['status' => $s, 'page' => null])) ?>" class="<?= $status === $s ? 'on' : '' ?>"><?= e(ucfirst($s)) ?></a><?php endforeach; ?>
  </div>
  <input type="hidden" name="status" value="<?= e($status) ?>">
  <select name="dept" onchange="this.form.submit()">
    <option value="">All departments</option>
    <?php foreach ($depts as $d): ?><option<?= $d === $dept ? ' selected' : '' ?>><?= e($d) ?></option><?php endforeach; ?>
  </select>
  <input type="search" name="q" placeholder="Search name, email, message…" value="<?= e($q) ?>">
  <button class="btn" type="submit">Search</button>
  <a class="btn" href="<?= e(admin_url('export.php?' . $qs([]))) ?>">Export CSV</a>
</form>

<section class="panel">
  <?php if (!$rows): ?>
    <p class="empty">No inquiries match these filters.</p>
  <?php else: ?>
  <table class="tbl">
    <thead><tr><th>Received</th><th>Name</th><th>Department</th><th>Topic / country</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr class="row-link" onclick="location.href='<?= e(admin_url('inquiry.php?id=' . $r['id'])) ?>'">
        <td class="nowrap"><?= e(date('M j, Y g:ia', strtotime($r['created_at']))) ?></td>
        <td><a href="<?= e(admin_url('inquiry.php?id=' . $r['id'])) ?>"><strong><?= e($r['name']) ?></strong></a><br><small class="muted"><?= e($r['email']) ?><?= $r['phone'] ? ' · ' . e($r['phone']) : '' ?></small></td>
        <td><?= e($r['department']) ?></td>
        <td><small><?= e($r['topic'] ?: '—') ?><br><span class="muted"><?= e($r['country']) ?></span></small></td>
        <td><?= status_badge($r['status']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
  <div class="pager">
    <span class="muted"><?= $total ?> result<?= $total === 1 ? '' : 's' ?></span>
    <?php if ($pages > 1): ?>
      <span>
        <?php if ($page > 1): ?><a class="btn" href="?<?= e($qs(['page' => $page - 1])) ?>">← Prev</a><?php endif; ?>
        Page <?= $page ?> of <?= $pages ?>
        <?php if ($page < $pages): ?><a class="btn" href="?<?= e($qs(['page' => $page + 1])) ?>">Next →</a><?php endif; ?>
      </span>
    <?php endif; ?>
  </div>
</section>
<?php admin_foot();
