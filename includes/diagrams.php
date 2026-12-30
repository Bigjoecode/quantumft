<?php
/** Structure diagrams reused on several pages. */

function diagram_structure(string $j): string
{
    $d = $j === 'ng'
        ? [
            'title' => 'Nigerian Private Family Trust',
            'sub'   => 'Central trust deed and governance framework',
            'cells' => [
                ['building',  'Property Holding Company', 'Holds eligible land and buildings'],
                ['wallet',    'Digital Asset Structure',  'Wallets, crypto custody and investment controls'],
                ['chart',     'Investment Portfolio',     'Shares and other financial investments'],
                ['briefcase', 'Business Interests',       'Eligible company shares and ventures'],
            ],
        ]
        : [
            'title' => 'U.S. Family Trust',
            'sub'   => 'Central estate and wealth planning structure',
            'cells' => [
                ['home',      'Real Estate LLCs', 'Property ownership and management'],
                ['wallet',    'Digital Assets',   'XRP, XLM, BTC and USDT'],
                ['chart',     'Investments',      'Shares, bonds and portfolios'],
                ['briefcase', 'Business Holdings','Business interests and companies'],
            ],
        ];

    ob_start(); ?>
    <div class="diagram">
      <div class="dg-node is-root">
        <?= icon('bank', 'ic ic-lg') ?>
        <h3><?= e($d['title']) ?></h3>
        <p><?= e($d['sub']) ?></p>
      </div>
      <div class="dg-arrow"><?= icon('down') ?></div>
      <div class="dg-grid">
        <?php foreach ($d['cells'] as [$ic, $h, $p]): ?>
          <div class="dg-cell"><?= icon($ic) ?><h4><?= e($h) ?></h4><p><?= e($p) ?></p></div>
        <?php endforeach; ?>
      </div>
      <div class="dg-arrow"><?= icon('down') ?></div>
      <div class="dg-node is-benef">
        <?= icon('tree', 'ic ic-lg') ?>
        <h3>Family Beneficiaries</h3>
        <p>Present and future generations</p>
      </div>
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
