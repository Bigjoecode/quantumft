<?php
require_once __DIR__ . '/_boot.php';
$m = require_member();
$pdo = db();
$vis = announcements_visible_sql($m);

$upcoming = $pdo->query("SELECT id, title, body, meeting_at, location FROM announcements WHERE $vis AND kind = 'meeting' AND meeting_at >= NOW() ORDER BY meeting_at ASC")->fetchAll();
$posts = $pdo->query("SELECT id, kind, title, body, meeting_at, location, visibility, pinned, author, created_at FROM announcements WHERE $vis ORDER BY pinned DESC, created_at DESC LIMIT 100")->fetchAll();

portal_head('Announcements', 'news', $m);
?>
<div class="p-head"><div><h1>Announcements &amp; meetings</h1><p>News from the trustees, family meeting notices and meeting notes.</p></div></div>

<div class="p-grid">
  <section class="p-panel">
    <?php if (!$posts): ?><p class="p-empty">No announcements yet.</p><?php endif; ?>
    <?php foreach ($posts as $p): ?>
      <article class="post" id="post-<?= (int) $p['id'] ?>">
        <div class="post-meta">
          <?php if ($p['pinned']): ?><span class="tag tag-pin">Pinned</span><?php endif; ?>
          <?php if ($p['kind'] === 'meeting'): ?><span class="tag tag-meet">Meeting</span><?php endif; ?>
          <?php if ($p['visibility'] === 'trustees'): ?><span class="tag">Trustees only</span><?php endif; ?>
          <span><?= e(date('M j, Y', strtotime($p['created_at']))) ?><?= $p['author'] ? ' · ' . e($p['author']) : '' ?></span>
        </div>
        <h3><?= e($p['title']) ?></h3>
        <?php if ($p['kind'] === 'meeting' && $p['meeting_at']): ?>
          <p class="muted" style="margin:.2rem 0 .8rem"><?= icon('clock', 'ic ic-sm') ?> <?= e(date('l, F j, Y \a\t g:ia', strtotime($p['meeting_at']))) ?><?= $p['location'] ? ' · ' . e($p['location']) : '' ?></p>
        <?php endif; ?>
        <div class="body"><?php foreach (text_paras($p['body']) as $para): ?><p><?= nl2br(e($para)) ?></p><?php endforeach; ?></div>
      </article>
    <?php endforeach; ?>
  </section>
  <aside>
    <section class="p-panel">
      <div class="p-panel-head"><h2>Upcoming meetings</h2></div>
      <?php if (!$upcoming): ?><p class="p-empty">No meetings scheduled.</p><?php endif; ?>
      <?php foreach ($upcoming as $u): $t = strtotime($u['meeting_at']); ?>
        <a class="meeting" style="margin-bottom:.7rem" href="#post-<?= (int) $u['id'] ?>">
          <div class="date"><b><?= date('j', $t) ?></b><span><?= date('M', $t) ?></span></div>
          <div><strong><?= e($u['title']) ?></strong><br><small class="muted"><?= e(date('g:ia', $t)) ?><?= $u['location'] ? ' · ' . e($u['location']) : '' ?></small></div>
        </a>
      <?php endforeach; ?>
    </section>
  </aside>
</div>
<?php portal_foot();
