<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        $st = $pdo->prepare('SELECT photo FROM attorneys WHERE id = ?');
        $st->execute([$id]);
        if ($photo = $st->fetchColumn()) {
            delete_upload((string) $photo);
        }
        $pdo->prepare('DELETE FROM attorneys WHERE id = ?')->execute([$id]);
        flash('Attorney removed.');
    } elseif (($_POST['action'] ?? '') === 'toggle') {
        $pdo->prepare('UPDATE attorneys SET published = 1 - published WHERE id = ?')->execute([$id]);
        flash('Visibility updated.');
    }
    redirect('attorneys.php');
}

$rows = $pdo->query('SELECT * FROM attorneys ORDER BY sort_order, name')->fetchAll();
admin_head('Attorneys', 'attorneys', $u);
?>
<div class="toolbar"><p class="muted">Only <strong>published</strong> attorneys appear on the Legal website. While none are published, the site shows "profile pending" role cards.</p><a class="btn btn-primary" href="<?= e(admin_url('attorney-edit.php')) ?>">+ Add attorney</a></div>
<section class="panel">
<?php if (!$rows): ?>
  <p class="empty">No attorneys yet. Add each lawyer with their real name, bar admissions and photo.</p>
<?php else: ?>
  <table class="tbl">
    <thead><tr><th></th><th>Name</th><th>Title</th><th>Order</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td style="width:56px"><?php if ($r['photo']): ?><img class="thumb" src="<?= e(base_url($r['photo'])) ?>" alt=""><?php else: ?><span class="thumb thumb-ph"><?= e(mb_substr($r['name'], 0, 1)) ?></span><?php endif; ?></td>
        <td><a href="<?= e(admin_url('attorney-edit.php?id=' . $r['id'])) ?>"><strong><?= e($r['name']) ?></strong></a><br><small class="muted">/<?= e($r['slug']) ?></small></td>
        <td><?= e($r['title']) ?></td>
        <td class="num"><?= (int) $r['sort_order'] ?></td>
        <td><?= $r['published'] ? '<span class="badge badge-closed">Published</span>' : '<span class="badge badge-spam">Draft</span>' ?></td>
        <td class="actions">
          <a class="btn btn-sm" href="<?= e(admin_url('attorney-edit.php?id=' . $r['id'])) ?>">Edit</a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-sm"><?= $r['published'] ? 'Unpublish' : 'Publish' ?></button></form>
          <form method="post" data-confirm="Remove <?= e($r['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-danger">Delete</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</section>
<?php admin_foot();
