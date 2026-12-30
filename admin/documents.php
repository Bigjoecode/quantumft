<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = $_POST['action'] ?? 'upload';
    if ($action === 'delete') {
        $st = $pdo->prepare('SELECT file_name FROM documents WHERE id = ?');
        $st->execute([(int) ($_POST['id'] ?? 0)]);
        if (($fn = $st->fetchColumn()) && ($path = document_path((string) $fn))) {
            @unlink($path);
        }
        $pdo->prepare('DELETE FROM documents WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
        flash('Document deleted.');
        redirect('documents.php');
    }
    $title = post('title');
    $cat = post('category') ?: 'General';
    $desc = mb_substr(post('description'), 0, 500);
    $vis = in_array(post('visibility'), ['all', 'trustees', 'selected'], true) ? post('visibility') : 'all';
    $selected = array_map('intval', (array) ($_POST['members'] ?? []));
    if ($title === '') {
        flash('Give the document a title.', 'err');
        redirect('documents.php');
    }
    if ($vis === 'selected' && !$selected) {
        flash('Choose at least one member to share with, or change who can see it.', 'err');
        redirect('documents.php');
    }
    try {
        [$stored, $orig, $mime, $size] = store_document_upload('file');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'err');
        redirect('documents.php');
    }
    $pdo->prepare('INSERT INTO documents (title, category, description, file_name, original_name, mime, size, visibility, uploaded_by) VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute([mb_substr($title, 0, 200), mb_substr($cat, 0, 80), $desc, $stored, $orig, $mime, $size, $vis, $u['id']]);
    $docId = (int) $pdo->lastInsertId();
    if ($vis === 'selected') {
        $st = $pdo->prepare('INSERT IGNORE INTO document_members (document_id, member_id) SELECT ?, id FROM members WHERE id = ?');
        foreach ($selected as $mid) {
            $st->execute([$docId, $mid]);
        }
    }
    flash('Document uploaded and shared.');
    redirect('documents.php');
}

$docs = $pdo->query("SELECT d.*, (SELECT GROUP_CONCAT(m.name ORDER BY m.name SEPARATOR ', ') FROM document_members dm JOIN members m ON m.id = dm.member_id WHERE dm.document_id = d.id) AS shared_with FROM documents d ORDER BY d.created_at DESC")->fetchAll();
$members = $pdo->query('SELECT id, name, role FROM members WHERE active = 1 ORDER BY name')->fetchAll();
$cats = array_unique(array_merge(['Trust Deed', 'Letters of Wishes', 'Statements & Reports', 'Meeting Minutes', 'Tax', 'General'], array_column($docs, 'category')));

admin_head('Family Documents', 'documents', $u);
?>
<p class="muted">Documents are stored privately (never at a public web address) and can only be opened by signed-in members allowed to see them.</p>
<div class="cols">
  <section class="panel">
    <?php if (!$docs): ?><p class="empty">No documents yet.</p><?php else: ?>
    <table class="tbl">
      <thead><tr><th>Document</th><th>Visible to</th><th>Added</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($docs as $d): ?>
        <tr>
          <td><strong><?= e($d['title']) ?></strong><br><small class="muted"><?= e($d['category']) ?> · <?= e($d['original_name']) ?> · <?= e(fmt_size((int) $d['size'])) ?></small></td>
          <td><small><?= $d['visibility'] === 'all' ? 'All members' : ($d['visibility'] === 'trustees' ? 'Trustees &amp; protector' : e($d['shared_with'] ?: '—')) ?></small></td>
          <td class="nowrap"><small><?= e(date('M j, Y', strtotime($d['created_at']))) ?></small></td>
          <td class="actions">
            <a class="btn btn-sm" href="<?= e(admin_url('document.php?id=' . $d['id'])) ?>" target="_blank" rel="noopener">Open</a>
            <form method="post" data-confirm="Delete this document?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </section>

  <section class="panel">
    <div class="panel-head"><h2>Upload a document</h2></div>
    <form method="post" enctype="multipart/form-data" class="form">
      <?= csrf_field() ?>
      <label>File <small>(PDF, Word, Excel, JPG, PNG or text · up to 20 MB)</small><input type="file" name="file" required></label>
      <label>Title<input name="title" required maxlength="200"></label>
      <label>Category<input name="category" list="doccats" value="General" maxlength="80"><datalist id="doccats"><?php foreach ($cats as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist></label>
      <label>Short description <small>(optional)</small><textarea name="description" rows="2" maxlength="500"></textarea></label>
      <label>Who can see it?
        <select name="visibility" onchange="document.getElementById('pick').style.display=this.value==='selected'?'flex':'none'">
          <option value="all">All family members</option>
          <option value="trustees">Trustees &amp; protector only</option>
          <option value="selected">Only selected members</option>
        </select>
      </label>
      <fieldset id="pick" style="display:none"><legend>Share with</legend>
        <?php if (!$members): ?><span class="muted">Add family members first.</span><?php endif; ?>
        <?php foreach ($members as $mb): ?><label class="checkline"><input type="checkbox" name="members[]" value="<?= (int) $mb['id'] ?>"> <?= e($mb['name']) ?> <small>(<?= e(PORTAL_ROLES[$mb['role']]) ?>)</small></label><?php endforeach; ?>
      </fieldset>
      <button class="btn btn-primary" type="submit">Upload</button>
    </form>
  </section>
</div>
<?php admin_foot();
