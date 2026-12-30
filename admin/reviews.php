<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
require_admin($u);
$pdo = db();

$review = [
    'author_name' => '', 'attribution' => '', 'body' => '',
    'rating' => 5, 'sort_order' => 0, 'published' => 0,
];
$id = (int) ($_GET['edit'] ?? $_POST['id'] ?? 0);
if ($id) {
    $st = $pdo->prepare('SELECT * FROM trust_reviews WHERE id = ?');
    $st->execute([$id]);
    $review = $st->fetch() ?: null;
    if (!$review) {
        flash('Review not found.', 'err');
        redirect('reviews.php');
    }
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = post('action');
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM trust_reviews WHERE id = ?')->execute([$id]);
        flash('Review deleted.');
        redirect('reviews.php');
    }
    if ($action === 'toggle') {
        $pdo->prepare('UPDATE trust_reviews SET published = 1 - published WHERE id = ?')->execute([$id]);
        flash('Review visibility updated.');
        redirect('reviews.php');
    }
    if ($action === 'save') {
        $review = [
            'author_name' => mb_substr(post('author_name'), 0, 120),
            'attribution' => mb_substr(post('attribution'), 0, 160),
            'body' => trim(str_replace("\r\n", "\n", (string) ($_POST['body'] ?? ''))),
            'rating' => (int) post('rating'),
            'sort_order' => (int) post('sort_order'),
            'published' => !empty($_POST['published']) ? 1 : 0,
        ];
        if ($review['author_name'] === '') $errors[] = 'Enter the name or approved display name to show.';
        if (mb_strlen($review['body']) < 10 || mb_strlen($review['body']) > 2000) $errors[] = 'Review text must be 10 to 2,000 characters.';
        if ($review['rating'] < 1 || $review['rating'] > 5) $errors[] = 'Choose a rating from 1 to 5.';
        if (!$errors) {
            if ($id) {
                $pdo->prepare('UPDATE trust_reviews SET author_name=?, attribution=?, body=?, rating=?, sort_order=?, published=? WHERE id=?')
                    ->execute([$review['author_name'], $review['attribution'], $review['body'], $review['rating'], $review['sort_order'], $review['published'], $id]);
            } else {
                $pdo->prepare('INSERT INTO trust_reviews (author_name, attribution, body, rating, sort_order, published) VALUES (?,?,?,?,?,?)')
                    ->execute([$review['author_name'], $review['attribution'], $review['body'], $review['rating'], $review['sort_order'], $review['published']]);
                $id = (int) $pdo->lastInsertId();
            }
            flash('Review saved.');
            redirect('reviews.php?edit=' . $id);
        }
    }
}

$rows = $pdo->query('SELECT id, author_name, attribution, body, rating, published, sort_order, created_at FROM trust_reviews ORDER BY published DESC, sort_order ASC, created_at DESC, id DESC')->fetchAll();
admin_head('Trust Reviews', 'reviews', $u);
?>
<div class="toolbar"><p class="muted">Add reviews you have permission to publish. New reviews stay private until Published is checked.</p><a class="btn" href="<?= e(base_url('reviews.php')) ?>" target="_blank" rel="noopener">View public reviews</a></div>
<?php foreach ($errors as $error): ?><div class="flash flash-err"><?= e($error) ?></div><?php endforeach; ?>
<div class="cols">
  <section class="panel">
    <div class="panel-head"><h2>Reviews</h2><span class="muted"><?= count($rows) ?> total</span></div>
    <?php if (!$rows): ?><p class="empty">No reviews yet. Add an approved review using the form.</p><?php else: ?>
      <table class="tbl"><thead><tr><th>Review</th><th>Rating</th><th>Status</th><th></th></tr></thead><tbody>
      <?php foreach ($rows as $row): ?>
        <tr>
          <td><strong><?= e($row['author_name']) ?></strong><?= $row['attribution'] !== '' ? '<br><small class="muted">' . e($row['attribution']) . '</small>' : '' ?><br><small><?= e(mb_strimwidth($row['body'], 0, 140, '…')) ?></small></td>
          <td><?= (int) $row['rating'] ?>/5</td>
          <td><?= $row['published'] ? '<span class="badge badge-closed">Published</span>' : '<span class="badge badge-spam">Draft</span>' ?></td>
          <td class="actions"><a class="btn btn-sm" href="?edit=<?= (int) $row['id'] ?>">Edit</a>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><input type="hidden" name="action" value="toggle"><button class="btn btn-sm"><?= $row['published'] ? 'Unpublish' : 'Publish' ?></button></form>
            <form method="post" data-confirm="Delete this review?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-danger">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody></table>
    <?php endif; ?>
  </section>
  <section class="panel">
    <div class="panel-head"><h2><?= $id ? 'Edit review' : 'Add a review' ?></h2><?php if ($id): ?><a href="reviews.php">Cancel</a><?php endif; ?></div>
    <form method="post" class="form">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="save">
      <label>Display name *<input name="author_name" required maxlength="120" value="<?= e($review['author_name']) ?>"></label>
      <label>Attribution <small>(optional, for example “Family trustee”)</small><input name="attribution" maxlength="160" value="<?= e($review['attribution']) ?>"></label>
      <label>Review *<textarea name="body" rows="6" required maxlength="2000"><?= e($review['body']) ?></textarea></label>
      <div class="form-row"><label>Rating<select name="rating"><?php for ($rating = 5; $rating >= 1; $rating--): ?><option value="<?= $rating ?>"<?= (int) $review['rating'] === $rating ? ' selected' : '' ?>><?= $rating ?> / 5</option><?php endfor; ?></select></label><label>Sort order<input type="number" name="sort_order" value="<?= (int) $review['sort_order'] ?>"></label></div>
      <label class="checkline"><input type="checkbox" name="published" value="1"<?= $review['published'] ? ' checked' : '' ?>> Publish this review publicly</label>
      <button class="btn btn-primary" type="submit">Save review</button>
    </form>
  </section>
</div>
<?php admin_foot();
