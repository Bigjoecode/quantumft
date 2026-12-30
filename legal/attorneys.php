<?php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/legal-parts.php';
$site = 'legal';
$active = 'attorneys';
$pageTitle = 'Our Attorneys';
$pageDesc = 'Meet the trust and estate attorneys of QFT Legal, serving families in the United States and Nigeria.';
require __DIR__ . '/../includes/header.php';
?>

<section class="hero page-hero legal-band">
  <div class="container">
    <div class="crumbs"><a href="<?= e(base_url('legal/index.php')) ?>">Home</a> / Attorneys</div>
    <span class="eyebrow">Our Attorneys</span>
    <h1>Meet the attorneys <em style="font-style:italic">behind your family's plan</em></h1>
    <p class="lead">A coordinated team of U.S. and Nigerian counsel, each focused on part of the family trust: the deed, the entities, the tax filings and the digital assets.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <?= attorneys_grid() ?>
    <?php if (!$ATTORNEYS): ?>
      <div class="callout reveal" style="margin-top:2rem">
        <?= icon('users') ?>
        <p>Attorney profiles are being prepared. In the meantime, <a class="accent" href="<?= e(base_url('legal/consultation.php')) ?>"><strong>request a free consultation</strong></a> and you'll be matched with the right attorney for your matter.</p>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="section-head center reveal">
      <span class="eyebrow">How We Work</span>
      <h2>One team, one plan</h2>
    </div>
    <div class="grid grid-3">
      <div class="card reveal"><div class="icon-box"><?= icon('user') ?></div><h3>A lead attorney</h3><p>Every family has one responsible attorney, who coordinates every specialist on the matter.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('globe') ?></div><h3>Both jurisdictions</h3><p>U.S. and Nigerian counsel review the plan together, so it works in both legal systems.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('lock') ?></div><h3>Confidential</h3><p>Family matters are handled under strict confidentiality and professional privilege.</p></div>
    </div>
  </div>
</section>

<?= legal_cta() ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
