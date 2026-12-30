<?php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/legal-parts.php';
$site = 'legal';
$active = 'offices';
$pageTitle = 'Offices & Locations';
$pageDesc = 'QFT Legal office in the United States. In-person and secure video consultations.';
require __DIR__ . '/../includes/header.php';
?>

<section class="hero page-hero legal-band">
  <div class="container">
    <div class="crumbs"><a href="<?= e(base_url('legal/index.php')) ?>">Home</a> / Offices</div>
    <span class="eyebrow">Locations</span>
    <h1>Our United States office</h1>
    <p class="lead">Meet our attorneys in person by appointment, or by secure video call.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="grid grid-1">
      <?php foreach ($OFFICES as $o) { echo office_card($o); } ?>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container">
    <div class="grid grid-3">
      <div class="card reveal"><div class="icon-box"><?= icon('users') ?></div><h3>In-person meetings</h3><p>Meetings at our U.S. office by appointment, including signings and notarisation.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('globe') ?></div><h3>Video consultations</h3><p>Secure video calls for family members wherever they live.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('clock') ?></div><h3>Flexible appointments</h3><p>Morning and evening appointments are available by arrangement.</p></div>
    </div>
  </div>
</section>

<?= legal_cta() ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
