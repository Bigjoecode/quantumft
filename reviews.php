<?php
require __DIR__ . '/includes/config.php';
require __DIR__ . '/includes/reviews.php';
$reviews = public_trust_reviews();
$site = 'trust';
$active = 'reviews';
$pageTitle = 'Trust Reviews';
$pageDesc = 'Reviews and reflections shared with permission by members of the Quantum Family Trust community.';
require __DIR__ . '/includes/header.php';
?>
<section class="hero page-hero">
  <div class="container">
    <div class="crumbs"><a href="<?= e(base_url('index.php')) ?>">Home</a> / Trust Reviews</div>
    <span class="eyebrow">Trust Reviews</span>
    <h1>Words from our community</h1>
    <p class="lead">Reviews are shared here only with permission from their authors.</p>
  </div>
</section>
<section class="section section-alt">
  <div class="container">
    <?php if ($reviews): ?>
      <div class="grid grid-3">
        <?php foreach ($reviews as $review): ?>
          <article class="card review-card">
            <p class="review-stars" aria-label="<?= (int) $review['rating'] ?> out of 5 stars"><?= str_repeat('★', (int) $review['rating']) ?><span><?= str_repeat('☆', 5 - (int) $review['rating']) ?></span></p>
            <blockquote class="quote"><?= nl2br(e($review['body'])) ?></blockquote>
            <p><strong><?= e($review['author_name']) ?></strong><?php if ($review['attribution'] !== ''): ?><br><span class="muted"><?= e($review['attribution']) ?></span><?php endif; ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="card"><h2>Reviews will appear here</h2><p class="muted">There are no published reviews yet.</p></div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
