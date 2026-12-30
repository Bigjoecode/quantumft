<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();
require_once __DIR__ . '/../includes/legal-data.php'; // for $PRACTICE_AREAS and $OFFICES

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$a = [
    'id' => 0, 'slug' => '', 'name' => '', 'title' => '', 'photo' => '', 'office_key' => '', 'practice' => '',
    'email' => '', 'phone' => '', 'admissions' => '', 'education' => '', 'languages' => '', 'bio' => '',
    'sort_order' => 0, 'published' => 0,
];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM attorneys WHERE id = ?');
    $st->execute([$id]);
    $a = $st->fetch() ?: null;
    if (!$a) {
        flash('Attorney not found.', 'err');
        redirect('attorneys.php');
    }
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    foreach (['name', 'title', 'office_key', 'email', 'phone', 'admissions', 'education', 'languages', 'bio'] as $k) {
        $a[$k] = post($k);
    }
    $a['practice']   = implode(',', array_intersect((array) ($_POST['practice'] ?? []), array_keys($PRACTICE_AREAS)));
    $a['sort_order'] = (int) ($_POST['sort_order'] ?? 0);
    $a['published']  = !empty($_POST['published']) ? 1 : 0;

    if ($a['name'] === '' || mb_strlen($a['name']) > 120) $errors[] = 'Name is required.';
    if ($a['title'] === '' || mb_strlen($a['title']) > 160) $errors[] = 'Title is required (e.g. "Partner, Trusts & Estates").';
    if ($a['email'] !== '' && !filter_var($a['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Email is not valid.';
    if ($a['office_key'] !== '' && !isset($OFFICES[$a['office_key']])) $a['office_key'] = '';
    if ($a['published'] && $a['admissions'] === '') $errors[] = 'Add at least one bar admission before publishing.';

    if (!$errors) {
        try {
            $newPhoto = store_image_upload('photo', 'attorneys', $a['name']);
            if ($newPhoto || !empty($_POST['remove_photo'])) {
                if ($a['photo']) {
                    delete_upload($a['photo']);
                }
                $a['photo'] = $newPhoto ?? '';
            }
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $slug = unique_slug('attorneys', $a['name'], $id ?: null);
        $vals = [$slug, $a['name'], $a['title'], $a['photo'], $a['office_key'], $a['practice'], $a['email'], $a['phone'],
                 $a['admissions'], $a['education'], $a['languages'], $a['bio'], $a['sort_order'], $a['published']];
        if ($id) {
            $pdo->prepare('UPDATE attorneys SET slug=?, name=?, title=?, photo=?, office_key=?, practice=?, email=?, phone=?, admissions=?, education=?, languages=?, bio=?, sort_order=?, published=? WHERE id=?')
                ->execute([...$vals, $id]);
        } else {
            $pdo->prepare('INSERT INTO attorneys (slug, name, title, photo, office_key, practice, email, phone, admissions, education, languages, bio, sort_order, published) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute($vals);
            $id = (int) $pdo->lastInsertId();
        }
        flash('Attorney saved.');
        redirect('attorney-edit.php?id=' . $id);
    }
}

$chosen = array_filter(explode(',', (string) $a['practice']));
admin_head($id ? 'Edit attorney' : 'Add attorney', 'attorneys', $u);
?>
<p><a href="<?= e(admin_url('attorneys.php')) ?>">← All attorneys</a><?php if ($id && $a['published']): ?> · <a href="<?= e(base_url('legal/attorney.php?id=' . urlencode($a['slug']))) ?>" target="_blank" rel="noopener">View public profile ↗</a><?php endif; ?></p>
<?php foreach ($errors as $er): ?><div class="flash flash-err"><?= e($er) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="form cols">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $id ?>">
  <section class="panel">
    <div class="grid2">
      <label>Full name *<input name="name" required maxlength="120" value="<?= e($a['name']) ?>"></label>
      <label>Title *<input name="title" required maxlength="160" placeholder="Partner, Trusts &amp; Estates" value="<?= e($a['title']) ?>"></label>
      <label>Email<input name="email" type="email" value="<?= e($a['email']) ?>" placeholder="name@yourfirmdomain.com"></label>
      <label>Phone<input name="phone" maxlength="40" value="<?= e($a['phone']) ?>"></label>
    </div>
    <label>Bar admissions * <small>(one per line, with registration number and year)</small><textarea name="admissions" rows="3" placeholder="New York State Bar, Reg. No. 0000000, admitted 2010"><?= e($a['admissions']) ?></textarea></label>
    <label>Education <small>(one per line)</small><textarea name="education" rows="3"><?= e($a['education']) ?></textarea></label>
    <label>Biography <small>(leave a blank line between paragraphs)</small><textarea name="bio" rows="9"><?= e($a['bio']) ?></textarea></label>
    <label>Languages <small>(one per line)</small><textarea name="languages" rows="2"><?= e($a['languages']) ?></textarea></label>
  </section>

  <section class="panel">
    <label>Photo <small>(JPG, PNG or WebP, up to 4 MB, portrait works best)</small>
      <?php if ($a['photo']): ?><img class="photo-preview" src="<?= e(base_url($a['photo'])) ?>" alt=""><?php endif; ?>
      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
    </label>
    <?php if ($a['photo']): ?><label class="checkline"><input type="checkbox" name="remove_photo" value="1"> Remove current photo</label><?php endif; ?>
    <label>Office
      <select name="office_key">
        <option value="">—</option>
        <?php foreach ($OFFICES as $k => $o): ?><option value="<?= e($k) ?>"<?= $a['office_key'] === $k ? ' selected' : '' ?>><?= e($o['name']) ?></option><?php endforeach; ?>
      </select>
    </label>
    <fieldset><legend>Practice areas</legend>
      <?php foreach ($PRACTICE_AREAS as $k => $p): ?>
        <label class="checkline"><input type="checkbox" name="practice[]" value="<?= e($k) ?>"<?= in_array($k, $chosen, true) ? ' checked' : '' ?>> <?= e($p[1]) ?></label>
      <?php endforeach; ?>
    </fieldset>
    <label>Display order <small>(lower shows first)</small><input name="sort_order" type="number" value="<?= (int) $a['sort_order'] ?>"></label>
    <label class="checkline"><input type="checkbox" name="published" value="1"<?= $a['published'] ? ' checked' : '' ?>> Published on website</label>
    <button class="btn btn-primary" type="submit">Save attorney</button>
  </section>
</form>
<?php admin_foot();
