<?php
require_once __DIR__ . '/_boot.php';
require_once __DIR__ . '/../digital-assets/_payments.php';
$u = require_login();
$pdo = db();
$pendingDigitalDeposits = digital_payments_ready() ? (int) $pdo->query("SELECT COUNT(*) FROM digital_deposit_requests WHERE status = 'pending_review'")->fetchColumn() : 0;

$counts = $pdo->query("SELECT
    SUM(status = 'new') AS new_count,
    SUM(status = 'contacted') AS contacted,
    SUM(created_at >= NOW() - INTERVAL 30 DAY) AS last30,
    COUNT(*) AS total
  FROM inquiries")->fetch();
$byDept = $pdo->query("SELECT department, COUNT(*) c FROM inquiries GROUP BY department ORDER BY c DESC")->fetchAll();
$recent = $pdo->query("SELECT id, department, name, email, status, created_at FROM inquiries ORDER BY created_at DESC LIMIT 8")->fetchAll();
$attys  = $pdo->query("SELECT COUNT(*) total, SUM(published) pub FROM attorneys")->fetch();
$news   = (int) $pdo->query("SELECT COUNT(*) FROM news WHERE published = 1")->fetchColumn();

admin_head('Dashboard', 'dashboard', $u);
?>
<p class="lede">Welcome back, <?= e(explode(' ', $u['name'])[0]) ?>.</p>

<div class="stats">
  <a class="stat stat-hot" href="<?= e(admin_url('inquiries.php?status=new')) ?>"><span>New inquiries</span><strong><?= (int) $counts['new_count'] ?></strong></a>
  <a class="stat" href="<?= e(admin_url('inquiries.php?status=contacted')) ?>"><span>Awaiting follow-up</span><strong><?= (int) $counts['contacted'] ?></strong></a>
  <div class="stat"><span>Inquiries, last 30 days</span><strong><?= (int) $counts['last30'] ?></strong></div>
  <a class="stat" href="<?= e(admin_url('attorneys.php')) ?>"><span>Attorneys published</span><strong><?= (int) $attys['pub'] ?><small> / <?= (int) $attys['total'] ?></small></strong></a>
  <a class="stat" href="<?= e(admin_url('news.php')) ?>"><span>Articles live</span><strong><?= $news ?></strong></a>
  <a class="stat<?= open_request_count() ? ' stat-hot' : '' ?>" href="<?= e(admin_url('requests.php')) ?>"><span>Open family requests</span><strong><?= open_request_count() ?></strong></a>
  <a class="stat" href="<?= e(admin_url('members.php')) ?>"><span>Family members</span><strong><?= (int) $pdo->query('SELECT COUNT(*) FROM members WHERE active = 1')->fetchColumn() ?></strong></a>
  <a class="stat<?= $pendingDigitalDeposits ? ' stat-hot' : '' ?>" href="<?= e(admin_url('deposit-requests.php')) ?>"><span>Digital deposits pending review</span><strong><?= $pendingDigitalDeposits ?></strong></a>
</div>

<div class="cols">
  <section class="panel">
    <div class="panel-head"><h2>Latest inquiries</h2><a href="<?= e(admin_url('inquiries.php')) ?>">View all →</a></div>
    <?php if (!$recent): ?>
      <p class="empty">No inquiries yet. Submissions from the website's contact and consultation forms will appear here.</p>
    <?php else: ?>
    <table class="tbl">
      <thead><tr><th>Received</th><th>Name</th><th>Department</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($recent as $r): ?>
        <tr onclick="location.href='<?= e(admin_url('inquiry.php?id=' . $r['id'])) ?>'" class="row-link">
          <td class="nowrap"><?= e(date('M j, g:ia', strtotime($r['created_at']))) ?></td>
          <td><strong><?= e($r['name']) ?></strong><br><small class="muted"><?= e($r['email']) ?></small></td>
          <td><?= e($r['department']) ?></td>
          <td><?= status_badge($r['status']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>

  <section class="panel">
    <div class="panel-head"><h2>By department</h2></div>
    <?php if (!$byDept): ?><p class="empty">Nothing yet.</p><?php endif; ?>
    <?php $max = max(array_column($byDept, 'c') ?: [1]); foreach ($byDept as $d): ?>
      <div class="bar-row">
        <div class="bar-label"><span><?= e($d['department']) ?></span><span class="num"><?= (int) $d['c'] ?></span></div>
        <div class="bar"><span style="width:<?= round($d['c'] / $max * 100) ?>%"></span></div>
      </div>
    <?php endforeach; ?>
    <div class="panel-head" style="margin-top:1.8rem"><h2>Quick actions</h2></div>
    <div class="quick">
      <a class="btn" href="<?= e(admin_url('attorney-edit.php')) ?>">+ Add attorney</a>
      <a class="btn" href="<?= e(admin_url('news-edit.php')) ?>">+ Write article</a>
      <a class="btn" href="<?= e(admin_url('settings.php')) ?>">Contact details</a>
    </div>
  </section>
</div>
<?php admin_foot();
