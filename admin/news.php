<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare('DELETE FROM news WHERE id = ?')->execute([$id]);
        flash('Article deleted.');
    } elseif (($_POST['action'] ?? '') === 'toggle') {
        $pdo->prepare('UPDATE news SET published = 1 - published WHERE id = ?')->execute([$id]);
        flash('Visibility updated.');
    }
    redirect('news.php');
}

$rows = $pdo->query('SELECT id, slug, title, category, published_at, published FROM news ORDER BY published_at DESC, id DESC')->fetchAll();
admin_head('Legal News', 'news', $u);
?>
<div class="toolbar"><p class="muted">Articles appear under <strong>Legal → Legal News</strong>. Future-dated articles go live on their date.</p><a class="btn btn-primary" href="<?= e(admin_url('news-edit.php')) ?>">+ Write article</a></div>
<section class="panel">
<?php if (!$rows): ?><p class="empty">No articles yet.</p><?php else: ?>
  <table class="tbl">
    <thead><tr><th>Date</th><th>Title</th><th>Category</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
        $live = $r['published'] && $r['published_at'] <= date('Y-m-d'); ?>
      <tr>
        <td class="nowrap"><?= e(date('M j, Y', strtotime($r['published_at']))) ?></td>
        <td><a href="<?= e(admin_url('news-edit.php?id=' . $r['id'])) ?>"><strong><?= e($r['title']) ?></strong></a></td>
        <td><?= e($r['category']) ?></td>
        <td><?= $live ? '<span class="badge badge-closed">Live</span>' : ($r['published'] ? '<span class="badge badge-contacted">Scheduled</span>' : '<span class="badge badge-spam">Draft</span>') ?></td>
        <td class="actions">
          <a class="btn btn-sm" href="<?= e(admin_url('news-edit.php?id=' . $r['id'])) ?>">Edit</a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-sm"><?= $r['published'] ? 'Unpublish' : 'Publish' ?></button></form>
          <form method="post" data-confirm="Delete this article?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-danger">Delete</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</section>
<?php admin_foot();
