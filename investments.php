<?php
require __DIR__ . '/includes/config.php';
$site = 'trust';
$active = 'structure';
$pageTitle = 'Investments';
$pageDesc = 'How investment accounts and portfolios can fit within a U.S. family trust plan.';
require __DIR__ . '/includes/header.php';
?>
<section class="hero page-hero">
  <div class="container">
    <div class="crumbs"><a href="<?= e(base_url('index.php')) ?>">Home</a> / <a href="<?= e(base_url('structure.php')) ?>">Trust Structure</a> / Investments</div>
    <span class="eyebrow">ASSET OWNERSHIP</span>
    <h1>Investments</h1>
    <p class="lead">Shares, bonds, and portfolios held within a coordinated family plan.</p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="<?= e(base_url('portal/login')) ?>">Sign In to Family Portal <?= icon('arrow') ?></a>
    </div>
  </div>
</section>
<section class="section section-alt">
  <div class="container narrow prose">
    <h2>Investment ownership and oversight</h2>
    <p>A trust plan can document how investment accounts fit into the family’s ownership structure, who has authority to act, and how records are maintained over time.</p>
    <h2>Keep the plan clear</h2>
    <ul class="ticks">
      <li><span><strong>Account coordination:</strong> align account ownership and beneficiary designations with the intended plan.</span></li>
      <li><span><strong>Defined authority:</strong> record trustee and adviser responsibilities, approval steps, and reporting practices.</span></li>
      <li><span><strong>Continuity:</strong> keep statements and instructions organized to support future administration.</span></li>
    </ul>
    <p><a class="btn btn-primary" href="<?= e(base_url('structure.php')) ?>">Return to the trust structure</a></p>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
