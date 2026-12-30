<?php
require_once __DIR__ . '/_boot.php';
$m = require_member();
$pdo = db();

[$docSql, $docArgs] = documents_visible_sql($m);
$cat = (string) ($_GET['cat'] ?? '');

$st = $pdo->prepare("SELECT DISTINCT d.category FROM documents d WHERE $docSql ORDER BY d.category");
$st->execute($docArgs);
$cats = $st->fetchAll(PDO::FETCH_COLUMN);

$sql = "SELECT d.id, d.title, d.category, d.description, d.original_name, d.size, d.visibility, d.created_at FROM documents d WHERE $docSql";
$args = $docArgs;
if ($cat !== '' && in_array($cat, $cats, true)) {
    $sql .= ' AND d.category = ?';
    $args[] = $cat;
}
$st = $pdo->prepare($sql . ' ORDER BY d.created_at DESC');
$st->execute($args);
$docs = $st->fetchAll();

portal_head('Documents', 'docs', $m);
?>
<div class="p-head"><div><h1>Documents</h1><p>Trust documents the trustees have shared with you. Downloads are private to your account.</p></div></div>

<?php if ($cats): ?>
<div class="filters-row">
  <a class="pill pill-muted"<?= $cat === '' ? ' style="border-color:var(--accent-line);color:var(--text)"' : '' ?> href="<?= e(portal_url('documents.php')) ?>">All</a>
  <?php foreach ($cats as $c): ?>
    <a class="pill pill-muted"<?= $c === $cat ? ' style="border-color:var(--accent-line);color:var(--text)"' : '' ?> href="<?= e(portal_url('documents.php?cat=' . urlencode($c))) ?>"><?= e($c) ?></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<section class="p-panel">
  <?php if (!$docs): ?><p class="p-empty">No documents here yet.</p><?php endif; ?>
  <?php foreach ($docs as $d): ?>
    <div class="list-row">
      <span class="ico"><?= icon('doc') ?></span>
      <span class="meta">
        <strong><?= e($d['title']) ?></strong>
        <small><?= e($d['category']) ?> · <?= e(date('M j, Y', strtotime($d['created_at']))) ?> · <?= e(fmt_size((int) $d['size'])) ?><?= $d['visibility'] === 'trustees' ? ' · Trustees only' : ($d['visibility'] === 'selected' ? ' · Shared with you' : '') ?></small>
        <?php if ($d['description']): ?><p><?= e($d['description']) ?></p><?php endif; ?>
      </span>
      <a class="btn btn-ghost btn-sm" href="<?= e(portal_url('document.php?id=' . $d['id'])) ?>" target="_blank" rel="noopener">Open</a>
    </div>
  <?php endforeach; ?>
</section>
<?php portal_foot();
