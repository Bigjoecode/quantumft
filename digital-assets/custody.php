<?php
require __DIR__ . '/../includes/config.php';
$site = 'crypto';
$active = 'custody';
$pageTitle = 'Custody & Security';
$pageDesc = 'How the family trust\'s digital assets are secured: cold storage, multi-signature approval, whitelisting, audits and an inheritance key-succession protocol.';
require __DIR__ . '/../includes/header.php';
?>

<section class="hero page-hero">
  <div class="container">
    <div class="crumbs"><a href="<?= e(base_url('digital-assets/index.php')) ?>">Digital Assets</a> / Custody &amp; Security</div>
    <span class="eyebrow">Custody &amp; Security</span>
    <h1>No single key. <em class="accent" style="font-style:italic">No single point of failure.</em></h1>
    <p class="lead">Family crypto is most often lost in two ways: one person holds the keys and something happens to them, or one compromised device empties the wallet. Our custody model is designed to prevent both.</p>
  </div>
</section>

<!-- Architecture diagram -->
<section class="section section-alt">
  <div class="container split split-top">
    <div class="reveal">
      <span class="eyebrow">Custody Architecture</span>
      <h2>Layered by purpose</h2>
      <p class="muted" style="font-size:1.05rem">Holdings are split into tiers. Most of the value never touches the internet, and only a small operating float is kept online for rebalancing and distributions.</p>
      <ul class="ticks" style="margin-top:1.4rem">
        <li><span><strong>Deep cold storage:</strong> the long-term reserve, held offline in geographically separated locations</span></li>
        <li><span><strong>Qualified custodian:</strong> regulated, insured institutional custody for the main balances</span></li>
        <li><span><strong>Operating wallet:</strong> a small, capped float for approved transactions only</span></li>
      </ul>
    </div>
    <div class="diagram reveal">
      <div class="dg-node is-root">
        <?= icon('bank', 'ic ic-lg') ?>
        <h3>Family Trust</h3>
        <p>Legal owner of all digital assets</p>
      </div>
      <div class="dg-arrow"><?= icon('down') ?><span class="pill">3-of-5 approval quorum</span></div>
      <div class="dg-grid" style="grid-template-columns:repeat(3,1fr)">
        <div class="dg-cell"><?= icon('server') ?><h4>Cold Storage</h4><p>Long-term reserve, offline</p></div>
        <div class="dg-cell"><?= icon('shield') ?><h4>Qualified Custodian</h4><p>Insured institutional custody</p></div>
        <div class="dg-cell"><?= icon('wallet') ?><h4>Operating Wallet</h4><p>Capped float, whitelisted</p></div>
      </div>
      <div class="dg-arrow"><?= icon('down') ?></div>
      <div class="dg-node is-benef">
        <?= icon('tree', 'ic ic-lg') ?>
        <h3>Trust Distributions</h3>
        <p>Paid to beneficiaries as the deed directs</p>
      </div>
    </div>
  </div>
</section>

<!-- Controls -->
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Controls</span>
      <h2>Safeguards on every transaction</h2>
    </div>
    <div class="grid grid-3">
      <div class="card reveal"><div class="icon-box"><?= icon('users') ?></div><h3>Multi-signature approval</h3><p>Transfers need a quorum, for example 3 of 5 keyholders spread across trustees, the protector and the custodian.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('check') ?></div><h3>Address whitelisting</h3><p>Funds can move only to pre-approved addresses. Adding an address has its own approval and a waiting period.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('clock') ?></div><h3>Limits &amp; time-locks</h3><p>Daily and per-transaction limits. Large transfers carry a cooling-off delay before they execute.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('search') ?></div><h3>Reconciliation &amp; audit</h3><p>Monthly on-chain reconciliation against custodian statements, and an annual independent review.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('lock') ?></div><h3>Key hygiene</h3><p>Hardware security modules, no seed phrases on connected devices, and separated backup locations.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('doc') ?></div><h3>Compliance</h3><p>KYC/AML on counterparties, tax-lot records for every transaction, and reporting in both jurisdictions.</p></div>
    </div>
  </div>
</section>

<!-- Inheritance -->
<section class="section section-alt">
  <div class="container split split-top">
    <div class="prose reveal">
      <span class="eyebrow">Inheritance Protocol</span>
      <h2>Making sure crypto reaches the next generation</h2>
      <p>Because the <strong>trust</strong> owns the assets, not an individual, the death of a family member does not lock the wallets. The trustees keep control, and succession happens on paper, without handing keys over.</p>
      <p>The trust deed and a sealed <strong>Digital Asset Succession Memorandum</strong> record who holds each approval key, how a keyholder is replaced, and how keys are rotated when a trustee changes. Neither document contains the secrets themselves.</p>
    </div>
    <div class="reveal">
      <div class="steps four" style="grid-template-columns:1fr 1fr">
        <div class="step"><h3>Event</h3><p>A trustee or keyholder dies, becomes incapacitated or resigns.</p></div>
        <div class="step"><h3>Verify</h3><p>The remaining keyholders and the protector confirm the event under the deed.</p></div>
        <div class="step"><h3>Rotate</h3><p>The quorum adds the successor's key and removes the old one. Funds never move to an individual.</p></div>
        <div class="step"><h3>Distribute</h3><p>Beneficiaries receive value according to the deed, in kind or converted.</p></div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="cta-band reveal">
      <div><h2>Review your family's crypto security</h2><p>We will assess how your digital assets are held today and what it would take to bring them under trust custody.</p></div>
      <a class="btn btn-primary" href="<?= e(base_url('contact.php?dept=crypto')) ?>">Request a Briefing <?= icon('arrow') ?></a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
