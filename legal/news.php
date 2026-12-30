<?php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/legal-parts.php';
$site = 'legal';
$active = 'news';
$pageTitle = 'Legal News & Insights';
$pageDesc = 'Articles from QFT Legal on family trusts, cross-border U.S.–Nigeria planning, trustees and digital assets.';

$cats = array_values(array_unique(array_column($NEWS, 'cat')));
$cat  = (string) ($_GET['cat'] ?? '');
$list = $cat !== '' && in_array($cat, $cats, true)
    ? array_values(array_filter($NEWS, static fn($n) => $n['cat'] === $cat))
    : $NEWS;
usort($list, static fn($a, $b) => strcmp($b['date'], $a['date']));

require __DIR__ . '/../includes/header.php';
?>

<section class="hero page-hero legal-band">
  <div class="container">
    <div class="crumbs"><a href="<?= e(base_url('legal/index.php')) ?>">Home</a> / Legal News</div>
    <span class="eyebrow">From Our Desk</span>
    <h1>Legal news &amp; insights</h1>
    <p class="lead">Practical guidance on family trusts, cross-border planning and digital assets from our attorneys.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="tabs" style="margin-bottom:2.5rem">
      <a class="tab<?= $cat === '' ? ' is-active' : '' ?>" href="<?= e(base_url('legal/news.php')) ?>">All</a>
      <?php foreach ($cats as $c): ?>
        <a class="tab<?= $c === $cat ? ' is-active' : '' ?>" href="<?= e(base_url('legal/news.php?cat=' . urlencode($c))) ?>"><?= e($c) ?></a>
      <?php endforeach; ?>
    </div>
    <div class="grid grid-3">
      <?php foreach ($list as $n) { echo news_card($n); } ?>
    </div>
  </div>
</section>

<?= legal_cta('Have a question about your own situation?', 'Articles are general information. For advice on your family\'s trust, request a free consultation.') ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
