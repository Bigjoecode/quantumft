<?php
require __DIR__ . '/includes/config.php';
$site = 'trust';
$active = 'structure';
$pageTitle = 'Business Holdings';
$pageDesc = 'How business interests and companies can fit beneath a U.S. family trust.';
require __DIR__ . '/includes/header.php';
?>
<section class="hero page-hero">
  <div class="container">
    <div class="crumbs"><a href="<?= e(base_url('index.php')) ?>">Home</a> / <a href="<?= e(base_url('structure.php')) ?>">Trust Structure</a> / Business Holdings</div>
    <span class="eyebrow">ASSET OWNERSHIP</span>
    <h1>Business Holdings</h1>
    <p class="lead">Business interests and companies organized beneath the family trust.</p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="<?= e(base_url('portal/login')) ?>">Sign In to Family Portal <?= icon('arrow') ?></a>
    </div>
  </div>
</section>
<section class="section section-alt">
  <div class="container narrow prose">
    <h2>Connect business ownership to the family plan</h2>
    <p>Ownership interests can be reviewed alongside company governing documents, management authority, and succession plans so the family’s records tell a consistent story.</p>
    <h2>Coordinate the important details</h2>
    <ul class="ticks">
      <li><span><strong>Ownership records:</strong> maintain current records of company interests and the entities that hold them.</span></li>
      <li><span><strong>Governance:</strong> coordinate trust terms with operating agreements, shareholder documents, and decision rights.</span></li>
      <li><span><strong>Transition planning:</strong> set out how business interests should be administered if ownership or leadership changes.</span></li>
    </ul>
    <p><a class="btn btn-primary" href="<?= e(base_url('structure.php')) ?>">Return to the trust structure</a></p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
