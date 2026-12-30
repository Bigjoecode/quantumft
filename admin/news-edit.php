<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$n = ['title' => '', 'category' => '', 'excerpt' => '', 'body' => '', 'published_at' => date('Y-m-d'), 'published' => 1, 'slug' => ''];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM news WHERE id = ?');
    $st->execute([$id]);
    $n = $st->fetch() ?: null;
    if (!$n) {
        flash('Article not found.', 'err');
        redirect('news.php');
    }
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    foreach (['title', 'category', 'excerpt', 'published_at'] as $k) {
        $n[$k] = post($k);
    }
    $n['body'] = trim(str_replace("\r\n", "\n", (string) ($_POST['body'] ?? '')));
    $n['published'] = !empty($_POST['published']) ? 1 : 0;

    if ($n['title'] === '' || mb_strlen($n['title']) > 220) $errors[] = 'Title is required.';
    if ($n['category'] === '' || mb_strlen($n['category']) > 80) $errors[] = 'Category is required.';
    if (mb_strlen($n['excerpt']) > 400) $errors[] = 'Summary must be 400 characters or fewer.';
    if ($n['body'] === '') $errors[] = 'Article text is required.';
    $d = DateTime::createFromFormat('Y-m-d', $n['published_at']);
    if (!$d || $d->format('Y-m-d') !== $n['published_at']) $errors[] = 'Choose a valid date.';

    if (!$errors) {
        $slug = $id ? $n['slug'] : unique_slug('news', $n['title']);
        if ($id) {
            $pdo->prepare('UPDATE news SET title=?, category=?, excerpt=?, body=?, published_at=?, published=? WHERE id=?')
                ->execute([$n['title'], $n['category'], $n['excerpt'], $n['body'], $n['published_at'], $n['published'], $id]);
        } else {
            $pdo->prepare('INSERT INTO news (slug, title, category, excerpt, body, published_at, published) VALUES (?,?,?,?,?,?,?)')
                ->execute([$slug, $n['title'], $n['category'], $n['excerpt'], $n['body'], $n['published_at'], $n['published']]);
            $id = (int) $pdo->lastInsertId();
        }
        flash('Article saved.');
        redirect('news-edit.php?id=' . $id);
    }
}

$cats = $pdo->query('SELECT DISTINCT category FROM news ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
admin_head($id ? 'Edit article' : 'Write article', 'news', $u);
?>
<p><a href="<?= e(admin_url('news.php')) ?>">← All articles</a><?php if ($id): ?> · <a href="<?= e(base_url('legal/article.php?slug=' . urlencode($n['slug']))) ?>" target="_blank" rel="noopener">View on website ↗</a><?php endif; ?></p>
<?php foreach ($errors as $er): ?><div class="flash flash-err"><?= e($er) ?></div><?php endforeach; ?>

<form method="post" class="form cols">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $id ?>">
  <section class="panel">
    <label>Title *<input name="title" required maxlength="220" value="<?= e($n['title']) ?>"></label>
    <label>Summary <small>(shown on article cards, up to 400 characters)</small><textarea name="excerpt" rows="3" maxlength="400"><?= e($n['excerpt']) ?></textarea></label>
    <label>Article text *
      <small>Leave a blank line between paragraphs. Start a line with <code>## </code> for a sub-heading.</small>
      <textarea name="body" rows="20" class="mono-area"><?= e($n['body']) ?></textarea>
    </label>
  </section>
  <section class="panel">
    <label>Category *<input name="category" list="cats" required maxlength="80" value="<?= e($n['category']) ?>">
      <datalist id="cats"><?php foreach ($cats as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?></datalist>
    </label>
    <label>Publish date<input type="date" name="published_at" value="<?= e($n['published_at']) ?>"></label>
    <label class="checkline"><input type="checkbox" name="published" value="1"<?= $n['published'] ? ' checked' : '' ?>> Published</label>
    <button class="btn btn-primary" type="submit">Save article</button>
  </section>
</form>
<?php admin_foot();
