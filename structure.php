<?php
require __DIR__ . '/includes/config.php';
require __DIR__ . '/includes/diagrams.php';
$site = 'trust';
$active = 'structure';
$pageTitle = 'Trust Structure';
$pageDesc = 'How the Quantum Family Trust holds real estate, investments, business interests and digital assets in the United States and Nigeria.';
require __DIR__ . '/includes/header.php';
?>

<section class="hero page-hero">
  <div class="container">
    <div class="crumbs"><a href="<?= e(base_url('index.php')) ?>">Home</a> / Trust Structure</div>
    <span class="eyebrow">Proposed Wealth Structure</span>
    <h1>How the family trust is structured</h1>
    <p class="lead">One family trust sits at the top. Each class of asset sits beneath it, in the entity best suited to its country and its risk. Every benefit flows to the family beneficiaries.</p>
  </div>
</section>

<!-- Side by side jurisdictions -->
<section class="section section-alt">
  <div class="container">
    <div class="grid grid-2">
      <div class="reveal">
        <span class="eyebrow">United States</span>
        <h2 style="font-size:2rem">U.S. Family Trust</h2>
        <p class="muted">A U.S. trust under a chosen state's law. It holds membership interests in real estate LLCs, investment accounts, business holdings and digital assets.</p>
        <?= diagram_structure('us') ?>
      </div>
      <div class="reveal">
        <span class="eyebrow">Nigeria</span>
        <h2 style="font-size:2rem">Nigerian Private Family Trust</h2>
        <p class="muted">A Nigerian trust deed and governance framework. It holds a property holding company, a portfolio, business interests and a digital asset structure.</p>
        <?= diagram_structure('ng') ?>
      </div>
    </div>
  </div>
</section>

<!-- Holding LLC -->
<section class="section">
  <div class="container split split-top">
    <div class="prose reveal">
      <span class="eyebrow">Real Estate Holding Structure</span>
      <h2>Keeping each property's risk in its own box</h2>
      <p>Instead of the trust owning every property directly, it owns the <strong>membership interest</strong> in a <strong>Real Estate Holding LLC</strong>, run by an appointed manager. That holding LLC can own a separate subsidiary LLC for each property or property type.</p>
      <p>If a claim arises against one property, such as a tenant dispute, it is generally limited to that property's LLC. The rest of the family's real estate is not exposed.</p>
      <ul class="ticks">
        <li><span><strong>Liability separation</strong> between properties</span></li>
        <li><span><strong>Simple succession:</strong> the trust owns the LLC, so there is no deed transfer when a family member dies</span></li>
        <li><span><strong>Professional management</strong> through the appointed manager and the operating agreement</span></li>
        <li><span><strong>Clean books</strong> for each property, for accounting and lending</span></li>
      </ul>
      <p><strong>In Nigeria</strong>, the equivalent is a property holding company incorporated with the Corporate Affairs Commission. Its shares are held by the trustees. Transfers of interests in land generally need the State Governor's consent under the Land Use Act, which our <a class="accent" href="<?= e(base_url('legal/practice-areas.php')) ?>">legal team</a> manages.</p>
    </div>
    <div class="reveal"><?= diagram_holding() ?></div>
  </div>
</section>

<!-- Asset classes -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Asset Classes</span>
      <h2>What the trust holds, and how</h2>
    </div>
    <div class="table-wrap reveal">
      <table>
        <thead><tr><th>Asset class</th><th>United States</th><th>Nigeria</th><th>Key controls</th></tr></thead>
        <tbody>
          <tr><td><strong>Real estate</strong></td><td>Holding LLC with subsidiary property LLCs</td><td>Property holding company (CAC-registered)</td><td>Appointed manager, operating agreement, insurance, title records</td></tr>
          <tr><td><strong>Digital assets</strong></td><td>Trust-owned custody accounts for XRP, XLM, BTC, USDT</td><td>Digital asset structure with wallets and custody</td><td>Multi-signature approval, cold storage, investment policy limits</td></tr>
          <tr><td><strong>Investments</strong></td><td>Brokerage accounts for shares, bonds and portfolios</td><td>Share and financial investment portfolio</td><td>Written investment policy, diversification, annual review</td></tr>
          <tr><td><strong>Business interests</strong></td><td>Shares and membership interests in family companies</td><td>Eligible company shares and ventures</td><td>Shareholder agreements, board seats, dividend policy</td></tr>
        </tbody>
      </table>
    </div>
    <div class="callout reveal" style="margin-top:1.5rem">
      <?= icon('alert') ?>
      <p>This is an illustrative structure, not a recommendation for any particular family. The right entities, governing law and tax treatment depend on residency, citizenship, the location of the assets and the family's goals. <a class="accent" href="<?= e(base_url('legal/consultation.php')) ?>">Speak with counsel</a> before you act.</p>
    </div>
  </div>
</section>

<!-- Trust types -->
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Choosing the Trust</span>
      <h2>Common forms of family trust</h2>
    </div>
    <div class="grid grid-3">
      <div class="card reveal"><div class="icon-box"><?= icon('refresh') ?></div><h3>Revocable living trust</h3><p>The settlor keeps control and can change it during their lifetime. It avoids probate, but generally offers limited creditor protection and limited estate-tax benefit.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('lock') ?></div><h3>Irrevocable trust</h3><p>Assets leave the settlor's estate. This gives stronger protection and possible estate-tax advantages, but the settlor gives up direct control.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('tree') ?></div><h3>Dynasty / multi-generation trust</h3><p>Designed to last for several generations where state law allows, so wealth stays in trust for descendants.</p></div>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0">
  <div class="container">
    <div class="cta-band reveal">
      <div><h2>Design your family's structure</h2><p>Our trustees and counsel will map your assets in both countries and propose a structure that fits.</p></div>
      <a class="btn btn-primary" href="<?= e(base_url('contact.php')) ?>">Start the Conversation <?= icon('arrow') ?></a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
