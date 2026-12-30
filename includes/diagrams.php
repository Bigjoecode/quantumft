<?php
/** Structure diagrams reused on several pages. */

function diagram_structure(string $j): string
{
    $d = [
        'title' => 'U.S. Family Trust',
        'sub'   => 'Central estate and wealth planning structure',
        'cells' => [
            ['home',      'Real Estate LLCs', 'Property ownership and management', 'real-estate.php'],
            ['wallet',    'Digital Assets',   'XRP, XLM, BTC and USDT', 'digital-assets/index.php'],
            ['chart',     'Investments',      'Shares, bonds and portfolios', 'investments.php'],
            ['briefcase', 'Business Holdings','Business interests and companies', 'business-holdings.php'],
        ],
    ];

    ob_start(); ?>
    <div class="diagram">
      <a class="dg-node is-root" href="<?= e(base_url('structure.php')) ?>" aria-label="Explore the U.S. Family Trust structure">
        <?= icon('bank', 'ic ic-lg') ?>
        <h3><?= e($d['title']) ?></h3>
        <p><?= e($d['sub']) ?></p>
      </a>
      <div class="dg-arrow"><?= icon('down') ?></div>
      <div class="dg-grid">
        <?php foreach ($d['cells'] as [$ic, $h, $p, $href]): ?>
          <a class="dg-cell" href="<?= e(base_url($href)) ?>" aria-label="Explore <?= e($h) ?>">
            <?= icon($ic) ?><h4><?= e($h) ?></h4><p><?= e($p) ?></p>
          </a>
        <?php endforeach; ?>
      </div>
      <div class="dg-arrow"><?= icon('down') ?></div>
      <a class="dg-node is-benef" href="<?= e(base_url('beneficiaries.php')) ?>" aria-label="Explore family beneficiaries">
        <?= icon('tree', 'ic ic-lg') ?>
        <h3>Family Beneficiaries</h3>
        <p>Present and future generations</p>
      </a>
    </div>
    <?php return (string) ob_get_clean();
}

function diagram_holding(): string
{
    ob_start(); ?>
    <div class="diagram">
      <div class="dg-node is-root">
        <?= icon('bank', 'ic ic-lg') ?>
        <h3>U.S. Private Family Trust</h3>
        <p>Settlor · Trustees · Beneficiaries</p>
      </div>
      <div class="dg-arrow"><?= icon('down') ?><span class="pill">Owns LLC membership interest</span></div>
      <div class="dg-node is-hold">
        <?= icon('building', 'ic ic-lg') ?>
        <h3>Real Estate Holding LLC</h3>
        <p style="margin:.5rem 0"><span class="pill pill-green">Property holding entity</span></p>
        <p>Managed by an appointed manager</p>
      </div>
      <div class="dg-arrow"><?= icon('down') ?></div>
      <div class="dg-grid">
        <?php foreach ([['Property LLC 1', 'Residential property'], ['Property LLC 2', 'Commercial property'], ['Property LLC 3', 'Rental apartments'], ['Property LLC 4', 'Development land']] as [$h, $p]): ?>
          <div class="dg-node is-leaf dg-leaf"><h4><?= e($h) ?></h4><p class="muted"><?= e($p) ?></p></div>
        <?php endforeach; ?>
      </div>
      <p class="dg-note">The trust owns the membership interests in the holding LLC. The holding LLC may own the subsidiary LLCs, which each hold individual properties. That keeps the liability of one property apart from the others. This is one possible structure, not a requirement.</p>
    </div>
    <?php return (string) ob_get_clean();
}
