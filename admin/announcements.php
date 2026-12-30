<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare('DELETE FROM announcements WHERE id = ?')->execute([$id]);
        flash('Announcement deleted.');
        redirect('announcements.php');
    }
    $kind = post('kind') === 'meeting' ? 'meeting' : 'announcement';
    $title = post('title');
    $body = trim(str_replace("\r\n", "\n", (string) ($_POST['body'] ?? '')));
    $vis = post('visibility') === 'trustees' ? 'trustees' : 'all';
    $pinned = !empty($_POST['pinned']) ? 1 : 0;
    $published = !empty($_POST['published']) ? 1 : 0;
    $loc = mb_substr(post('location'), 0, 200);
    $meetingAt = null;
    if ($kind === 'meeting') {
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', post('meeting_at'));
        if (!$dt) {
            flash('Choose the meeting date and time.', 'err');
            redirect('announcements.php' . ($id ? '?id=' . $id : '?new=1'));
        }
        $meetingAt = $dt->format('Y-m-d H:i:00');
    }
    if ($title === '' || $body === '') {
        flash('Title and message are required.', 'err');
        redirect('announcements.php' . ($id ? '?id=' . $id : '?new=1'));
    }
    $vals = [$kind, mb_substr($title, 0, 200), $body, $meetingAt, $loc, $vis, $pinned, $published];
    if ($id) {
        $pdo->prepare('UPDATE announcements SET kind=?, title=?, body=?, meeting_at=?, location=?, visibility=?, pinned=?, published=? WHERE id=?')->execute([...$vals, $id]);
    } else {
        $pdo->prepare('INSERT INTO announcements (kind, title, body, meeting_at, location, visibility, pinned, published, author) VALUES (?,?,?,?,?,?,?,?,?)')->execute([...$vals, $u['name']]);
    }
    $msg = 'Announcement saved.';
    if ($published && !empty($_POST['notify'])) {
        try {
            $n = notify_announcement(mb_substr($title, 0, 200), $kind, $vis, $meetingAt);
            $msg .= $n ? " $n member" . ($n === 1 ? ' was' : 's were') . ' notified by email.' : ' No active members to notify yet.';
        } catch (Throwable $e) {
            $msg .= ' The email notice could not be sent.';
        }
    }
    flash($msg);
    redirect('announcements.php');
}

$rows = $pdo->query('SELECT * FROM announcements ORDER BY pinned DESC, created_at DESC')->fetchAll();
$edit = null;
if (!empty($_GET['id'])) {
    foreach ($rows as $r) if ((int) $r['id'] === (int) $_GET['id']) $edit = $r;
} elseif (isset($_GET['new']) || !$rows) {
    $edit = ['id' => 0, 'kind' => 'announcement', 'title' => '', 'body' => '', 'meeting_at' => null, 'location' => '', 'visibility' => 'all', 'pinned' => 0, 'published' => 1];
}

admin_head('Announcements', 'announcements', $u);
?>
<p class="muted">Posts appear in the Family Portal. Use <strong>Meeting</strong> for family meeting notices; afterwards, edit it to add the minutes.</p>
<div class="cols">
  <section class="panel">
    <div class="panel-head"><h2>Posts</h2><a class="btn btn-sm" href="?new=1">+ New post</a></div>
    <?php if (!$rows): ?><p class="empty">Nothing posted yet.</p><?php else: ?>
    <table class="tbl"><tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><a href="?id=<?= (int) $r['id'] ?>"><strong><?= e($r['title']) ?></strong></a><br>
            <small class="muted"><?= $r['kind'] === 'meeting' ? 'Meeting · ' . e(date('M j, Y g:ia', strtotime((string) $r['meeting_at']))) : 'Announcement · ' . e(date('M j, Y', strtotime($r['created_at']))) ?><?= $r['visibility'] === 'trustees' ? ' · Trustees only' : '' ?></small></td>
          <td><?= $r['pinned'] ? '<span class="badge badge-new">Pinned</span> ' : '' ?><?= $r['published'] ? '<span class="badge badge-closed">Live</span>' : '<span class="badge badge-spam">Draft</span>' ?></td>
          <td class="actions">
            <a class="btn btn-sm" href="?id=<?= (int) $r['id'] ?>">Edit</a>
            <form method="post" data-confirm="Delete this post?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-danger">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
  </section>

  <section class="panel">
    <?php if (!$edit): ?><p class="empty">Choose a post to edit, or create a new one.</p><?php else: ?>
    <div class="panel-head"><h2><?= $edit['id'] ? 'Edit post' : 'New post' ?></h2></div>
    <form method="post" class="form">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
      <label>Type
        <select name="kind" onchange="document.getElementById('mt').style.display=this.value==='meeting'?'grid':'none'">
          <option value="announcement"<?= $edit['kind'] === 'announcement' ? ' selected' : '' ?>>Announcement</option>
          <option value="meeting"<?= $edit['kind'] === 'meeting' ? ' selected' : '' ?>>Family meeting</option>
        </select>
      </label>
      <div class="grid2" id="mt" style="display:<?= $edit['kind'] === 'meeting' ? 'grid' : 'none' ?>">
        <label>Date &amp; time<input type="datetime-local" name="meeting_at" value="<?= $edit['meeting_at'] ? e(date('Y-m-d\TH:i', strtotime($edit['meeting_at']))) : '' ?>"></label>
        <label>Location / video link<input name="location" maxlength="200" value="<?= e($edit['location']) ?>"></label>
      </div>
      <label>Title<input name="title" required maxlength="200" value="<?= e($edit['title']) ?>"></label>
      <label>Message <small>(blank line between paragraphs)</small><textarea name="body" rows="10"><?= e($edit['body']) ?></textarea></label>
      <label>Visible to
        <select name="visibility"><option value="all"<?= $edit['visibility'] === 'all' ? ' selected' : '' ?>>All family members</option><option value="trustees"<?= $edit['visibility'] === 'trustees' ? ' selected' : '' ?>>Trustees &amp; protector only</option></select>
      </label>
      <label class="checkline"><input type="checkbox" name="pinned" value="1"<?= $edit['pinned'] ? ' checked' : '' ?>> Pin to top</label>
      <label class="checkline"><input type="checkbox" name="published" value="1"<?= $edit['published'] ? ' checked' : '' ?>> Published</label>
      <?php if (mail_settings()['mode'] !== 'off'): ?>
      <label class="checkline"><input type="checkbox" name="notify" value="1"<?= empty($edit['id']) ? ' checked' : '' ?>> Email the members who can see it <small class="muted">(title and link only)</small></label>
      <?php endif; ?>
      <button class="btn btn-primary" type="submit">Save post</button>
    </form>
    <?php endif; ?>
  </section>
</div>
<?php admin_foot();
