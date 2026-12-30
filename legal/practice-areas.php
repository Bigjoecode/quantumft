<?php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/legal-parts.php';
$site = 'legal';
$active = 'practice';
$pageTitle = 'Practice Areas';
$pageDesc = 'QFT Legal practice areas: family trust formation, estate planning, LLC structuring, cross-border U.S.–Nigeria planning, trust administration and digital asset law.';
require __DIR__ . '/../includes/header.php';
?>

<section class="hero page-hero legal-band">
  <div class="container">
    <div class="crumbs"><a href="<?= e(base_url('legal/index.php')) ?>">Home</a> / Practice Areas</div>
    <span class="eyebrow">Practice Areas</span>
    <h1>Counsel for every layer <em style="font-style:italic">of the family trust</em></h1>
    <p class="lead">From the trust deed at the top to the property LLCs and crypto custody beneath it, our practice covers each part of the family structure.</p>
    <div class="hero-actions" style="margin-top:2rem">
      <?php foreach ($PRACTICE_AREAS as $id => [, $title]): ?>
        <a class="pill" style="background:rgba(255,255,255,.06);color:#e9edf5;border-color:rgba(255,255,255,.18)" href="#<?= e($id) ?>"><?= e($title) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php $i = 0; foreach ($PRACTICE_AREAS as $id => [$ic, $title, $intro, $items]): ?>
<section class="section<?= $i % 2 === 1 ? ' section-alt' : '' ?>" id="<?= e($id) ?>" style="scroll-margin-top:90px">
  <div class="container split split-top">
    <div class="reveal">
      <div class="card-num"><?= sprintf('%02d', $i + 1) ?></div>
      <h2 style="font-size:clamp(1.8rem,3vw,2.5rem)"><?= e($title) ?></h2>
      <p class="muted" style="font-size:1.05rem"><?= e($intro) ?></p>
      <a class="btn btn-ghost btn-sm" style="margin-top:.6rem" href="<?= e(base_url('legal/consultation.php?area=' . $id)) ?>">Discuss this with an attorney <?= icon('arrow') ?></a>
    </div>
    <div class="card reveal">
      <div class="icon-box"><?= icon($ic) ?></div>
      <ul class="ticks">
        <?php foreach ($items as $it): ?><li><span><?= e($it) ?></span></li><?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>
<?php $i++; endforeach; ?>

<?= legal_cta('Not sure where to start?', 'Most families begin with a structure review. We look at what you own, where it is, and how it would pass today. The first consultation is free.') ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
