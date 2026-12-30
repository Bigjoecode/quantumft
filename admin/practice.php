<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();

$icons = ['bank', 'doc', 'building', 'globe', 'users', 'key', 'scale', 'shield', 'home', 'briefcase', 'chart', 'wallet', 'heart', 'tree', 'lock', 'pen'];
$editId = (int) ($_GET['id'] ?? 0);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? 'save';
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM practice_areas WHERE id = ?')->execute([$id]);
        flash('Practice area deleted.');
        redirect('practice.php');
    }
    $title = post('title');
    $intro = post('intro');
    $items = trim((string) ($_POST['items'] ?? ''));
    $icon  = in_array(post('icon'), $icons, true) ? post('icon') : 'doc';
    $order = (int) ($_POST['sort_order'] ?? 0);
    if ($title === '') $errors[] = 'Title is required.';
    if ($intro === '') $errors[] = 'Introduction is required.';
    if (!$errors) {
        if ($id) {
            $pdo->prepare('UPDATE practice_areas SET title=?, intro=?, items=?, icon=?, sort_order=? WHERE id=?')->execute([$title, $intro, $items, $icon, $order, $id]);
        } else {
            $pdo->prepare('INSERT INTO practice_areas (slug, title, intro, items, icon, sort_order) VALUES (?,?,?,?,?,?)')
                ->execute([unique_slug('practice_areas', $title), $title, $intro, $items, $icon, $order]);
        }
        flash('Practice area saved.');
        redirect('practice.php');
    }
    $editId = $id ?: -1;
}

$rows = $pdo->query('SELECT * FROM practice_areas ORDER BY sort_order, id')->fetchAll();
$edit = null;
foreach ($rows as $r) {
    if ((int) $r['id'] === $editId) $edit = $r;
}
if ($editId === -1 || isset($_GET['new'])) {
    $edit = ['id' => 0, 'title' => post('title'), 'intro' => post('intro'), 'items' => (string) ($_POST['items'] ?? ''), 'icon' => 'doc', 'sort_order' => count($rows)];
}

admin_head('Practice Areas', 'practice', $u);
foreach ($errors as $er): ?><div class="flash flash-err"><?= e($er) ?></div><?php endforeach; ?>

<div class="cols">
  <section class="panel">
    <div class="panel-head"><h2>Practice areas</h2><a class="btn btn-sm" href="?new=1">+ Add</a></div>
    <table class="tbl">
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td style="width:36px"><?= icon($r['icon'], 'ic') ?></td>
          <td><a href="?id=<?= (int) $r['id'] ?>"><strong><?= e($r['title']) ?></strong></a><br><small class="muted"><?= count(text_lines($r['items'])) ?> services · order <?= (int) $r['sort_order'] ?></small></td>
          <td class="actions">
            <a class="btn btn-sm" href="?id=<?= (int) $r['id'] ?>">Edit</a>
            <form method="post" data-confirm="Delete this practice area?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-danger">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <section class="panel">
    <?php if (!$edit): ?>
      <p class="empty">Choose a practice area to edit, or add a new one.</p>
    <?php else: ?>
      <div class="panel-head"><h2><?= $edit['id'] ? 'Edit practice area' : 'New practice area' ?></h2></div>
      <form method="post" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
        <label>Title *<input name="title" required maxlength="160" value="<?= e($edit['title']) ?>"></label>
        <label>Introduction *<textarea name="intro" rows="4"><?= e($edit['intro']) ?></textarea></label>
        <label>Services <small>(one per line)</small><textarea name="items" rows="8"><?= e($edit['items']) ?></textarea></label>
        <div class="grid2">
          <label>Icon<select name="icon"><?php foreach ($icons as $i): ?><option<?= $edit['icon'] === $i ? ' selected' : '' ?>><?= e($i) ?></option><?php endforeach; ?></select></label>
          <label>Order<input type="number" name="sort_order" value="<?= (int) $edit['sort_order'] ?>"></label>
        </div>
        <button class="btn btn-primary" type="submit">Save</button>
      </form>
    <?php endif; ?>
  </section>
</div>
<?php admin_foot();
