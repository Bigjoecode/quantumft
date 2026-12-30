<?php
require_once __DIR__ . '/_boot.php';
$m = require_member();
$pdo = db();

[$docSql, $docArgs] = documents_visible_sql($m);
$st = $pdo->prepare("SELECT d.id, d.title, d.category, d.created_at, d.mime FROM documents d WHERE $docSql ORDER BY d.created_at DESC LIMIT 5");
$st->execute($docArgs);
$docs = $st->fetchAll();

$annVis = announcements_visible_sql($m);
$posts = $pdo->query("SELECT id, kind, title, body, meeting_at, pinned, created_at FROM announcements WHERE $annVis ORDER BY pinned DESC, created_at DESC LIMIT 3")->fetchAll();
$meeting = $pdo->query("SELECT title, meeting_at, location FROM announcements WHERE $annVis AND kind = 'meeting' AND meeting_at >= NOW() ORDER BY meeting_at ASC LIMIT 1")->fetch();

$st = $pdo->prepare('SELECT id, purpose, amount, currency, status, created_at FROM distribution_requests WHERE member_id = ? ORDER BY created_at DESC LIMIT 4');
$st->execute([$m['id']]);
$reqs = $st->fetchAll();

portal_head('Overview', 'home', $m);
?>
<div class="p-head">
  <div>
    <span class="role-chip"><?= icon('user', 'ic ic-sm') ?><?= e(PORTAL_ROLES[$m['role']] ?? $m['role']) ?><?= $m['relationship'] ? ' · ' . e($m['relationship']) : '' ?></span>
    <h1 style="margin-top:.8rem">Hello, <?= e(explode(' ', $m['name'])[0]) ?>.</h1>
    <p>Your private space for the family trust's documents, news and requests.</p>
  </div>
  <a class="btn btn-primary" href="<?= e(portal_url('requests.php#new')) ?>">New distribution request <?= icon('arrow') ?></a>
</div>

<div class="p-grid">
  <div>
    <?php if ($meeting): $t = strtotime($meeting['meeting_at']); ?>
      <div class="meeting" style="margin-bottom:1rem">
        <div class="date"><b><?= date('j', $t) ?></b><span><?= date('M Y', $t) ?></span></div>
        <div><span class="tag tag-meet">Next family meeting</span><h3 style="margin:.5rem 0 .15rem;font-size:1.15rem"><?= e($meeting['title']) ?></h3><small class="muted"><?= e(date('l, g:ia', $t)) ?><?= $meeting['location'] ? ' · ' . e($meeting['location']) : '' ?></small></div>
      </div>
    <?php endif; ?>

    <section class="p-panel">
      <div class="p-panel-head"><h2>Latest from the trustees</h2><a href="<?= e(portal_url('announcements.php')) ?>">All announcements →</a></div>
      <?php if (!$posts): ?><p class="p-empty">No announcements yet.</p><?php endif; ?>
      <?php foreach ($posts as $p): ?>
        <article class="post">
          <div class="post-meta">
            <?php if ($p['pinned']): ?><span class="tag tag-pin">Pinned</span><?php endif; ?>
            <?php if ($p['kind'] === 'meeting'): ?><span class="tag tag-meet">Meeting</span><?php endif; ?>
            <span><?= e(date('M j, Y', strtotime($p['created_at']))) ?></span>
          </div>
          <h3><?= e($p['title']) ?></h3>
          <div class="body"><p><?= nl2br(e(mb_strimwidth($p['body'], 0, 320, '…'))) ?></p></div>
        </article>
      <?php endforeach; ?>
    </section>
  </div>

  <div>
    <section class="p-panel">
      <div class="p-panel-head"><h2>Recent documents</h2><a href="<?= e(portal_url('documents.php')) ?>">All →</a></div>
      <?php if (!$docs): ?><p class="p-empty">No documents shared with you yet.</p><?php endif; ?>
      <?php foreach ($docs as $d): ?>
        <a class="list-row" href="<?= e(portal_url('document.php?id=' . $d['id'])) ?>" target="_blank" rel="noopener">
          <span class="ico"><?= icon('doc') ?></span>
          <span class="meta"><strong><?= e($d['title']) ?></strong><small><?= e($d['category']) ?> · <?= e(date('M j, Y', strtotime($d['created_at']))) ?></small></span>
        </a>
      <?php endforeach; ?>
    </section>

    <section class="p-panel">
      <div class="p-panel-head"><h2>My requests</h2><a href="<?= e(portal_url('requests.php')) ?>">All →</a></div>
      <?php if (!$reqs): ?><p class="p-empty">You haven't made any requests.</p><?php endif; ?>
      <?php foreach ($reqs as $r): ?>
        <a class="list-row" href="<?= e(portal_url('requests.php#req-' . $r['id'])) ?>">
          <span class="meta"><strong><?= e(REQUEST_PURPOSES[$r['purpose']] ?? $r['purpose']) ?> · <?= e(fmt_money($r['amount'], $r['currency'])) ?></strong><small><?= e(date('M j, Y', strtotime($r['created_at']))) ?></small></span>
          <?= request_badge($r['status']) ?>
        </a>
      <?php endforeach; ?>
    </section>
  </div>
</div>
<?php portal_foot();
