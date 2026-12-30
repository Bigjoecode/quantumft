<?php
require __DIR__ . '/includes/config.php';
require __DIR__ . '/includes/diagrams.php';
$site = 'trust';
$active = 'structure';
$pageTitle = 'Real Estate LLCs';
$pageDesc = 'How real estate LLCs can fit beneath a U.S. family trust.';
require __DIR__ . '/includes/header.php';
?>
<section class="hero page-hero">
  <div class="container">
    <div class="crumbs"><a href="<?= e(base_url('index.php')) ?>">Home</a> / <a href="<?= e(base_url('structure.php')) ?>">Trust Structure</a> / Real Estate LLCs</div>
    <span class="eyebrow">ASSET OWNERSHIP</span>
    <h1>Real Estate LLCs</h1>
    <p class="lead">Property ownership and management beneath the family trust.</p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="<?= e(base_url('portal/login')) ?>">Sign In to Family Portal <?= icon('arrow') ?></a>
    </div>
  </div>
</section>
<section class="section section-alt">
  <div class="container narrow prose">
    <h2>Property ownership with a clear structure</h2>
    <p>Real estate may be held through a limited liability company owned by the trust. This can help organize ownership, property operations, and succession planning.</p>
    <?= diagram_holding() ?>
    <h2>What the structure can organize</h2>
    <ul class="ticks">
      <li><span><strong>Property records:</strong> keep title, insurance, operating documents, and accounting organized for each holding.</span></li>
      <li><span><strong>Management authority:</strong> document who manages each property and how key decisions are made.</span></li>
      <li><span><strong>Succession:</strong> coordinate ownership records and transition instructions with the wider family plan.</span></li>
    </ul>
    <p><a class="btn btn-primary" href="<?= e(base_url('structure.php')) ?>">Return to the trust structure</a></p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
