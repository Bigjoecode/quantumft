<?php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/legal-parts.php';

$n = find_by($NEWS, 'slug', (string) ($_GET['slug'] ?? ''));
if (!$n) {
    http_response_code(404);
}
$site = 'legal';
$active = 'news';
$pageTitle = $n['title'] ?? 'Article Not Found';
$pageDesc = $n['excerpt'] ?? null;
require __DIR__ . '/../includes/header.php';
?>

<section class="hero page-hero legal-band">
  <div class="container narrow" style="margin-inline:auto">
    <div class="crumbs"><a href="<?= e(base_url('legal/news.php')) ?>">Legal News</a><?= $n ? ' / ' . e($n['cat']) : '' ?></div>
    <?php if ($n): ?>
      <div class="news-meta" style="color:#b8c2d6"><span class="news-cat" style="color:#d6b36f"><?= e($n['cat']) ?></span><span><?= e(fmt_date($n['date'])) ?></span><span>QFT Legal</span></div>
      <h1 style="font-size:clamp(2.1rem,4.5vw,3.3rem)"><?= e($n['title']) ?></h1>
      <p class="lead"><?= e($n['excerpt']) ?></p>
    <?php else: ?>
      <h1>Article not found</h1>
      <div class="hero-actions" style="margin-top:1.5rem"><a class="btn btn-primary" href="<?= e(base_url('legal/news.php')) ?>">All articles</a></div>
    <?php endif; ?>
  </div>
</section>

<?php if ($n): ?>
<section class="section">
  <div class="container">
    <article class="article">
      <?php foreach ($n['body'] as $para):
          if (preg_match('#^<h3>(.*?)</h3>(.*)$#s', $para, $m)): ?>
            <h3><?= e($m[1]) ?></h3><p><?= e($m[2]) ?></p>
          <?php else: ?>
            <p><?= e($para) ?></p>
          <?php endif;
      endforeach; ?>
      <div class="callout" style="margin-top:2.5rem">
        <?= icon('alert') ?>
        <p>This article is general information, not legal advice. Laws change and differ between jurisdictions. Speak with an attorney about your own circumstances.</p>
      </div>
    </article>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal"><span class="eyebrow">Keep Reading</span><h2>More insights</h2></div>
    <div class="grid grid-3">
      <?php foreach (array_slice(array_values(array_filter($NEWS, static fn($x) => $x['slug'] !== $n['slug'])), 0, 3) as $x) { echo news_card($x); } ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?= legal_cta() ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
