<?php
require __DIR__ . '/includes/config.php';
$site = 'trust';
$active = 'about';
$pageTitle = 'About the Trust';
$pageDesc = 'About Quantum Family Trust: our purpose, our values and how we protect family wealth across generations in the United States and Nigeria.';
require __DIR__ . '/includes/header.php';
?>

<section class="hero page-hero">
  <div class="container">
    <div class="crumbs"><a href="<?= e(base_url('index.php')) ?>">Home</a> / About</div>
    <span class="eyebrow">About Us</span>
    <h1>A family trust, built to <em class="accent" style="font-style:italic">outlast us all</em></h1>
    <p class="lead">Quantum Family Trust was created for one purpose: to keep the family's wealth together, protected and working for the family, from this generation to the ones not yet born.</p>
  </div>
</section>

<section class="section section-alt">
  <div class="container split split-top">
    <div class="prose reveal">
      <span class="eyebrow">Our Purpose</span>
      <h2>Why this trust exists</h2>
      <p>Families build wealth over a lifetime and can lose it within a generation. It happens through probate delays, disputes between heirs, creditor claims, poor planning or simply not knowing what was owned and where. <strong>A private family trust changes that.</strong></p>
      <p>Assets placed in the trust are held by trustees under a written deed. They are not owned outright by any one family member, so they do not stall at death, they are kept apart from personal liabilities, and they are managed by rules the family agreed on in advance.</p>
      <p>Because the family's life and assets span <strong>the United States and Nigeria</strong>, the trust is designed to work in both. U.S. real estate is held through LLCs, Nigerian property through a holding company, and investments, business interests and digital assets are each held in their own suitable structure.</p>
    </div>
    <div class="reveal">
      <div class="card" style="padding:2.2rem">
        <span class="eyebrow">Our Mission</span>
        <p class="quote" style="margin-top:0">To preserve, grow and responsibly pass on the family's wealth, while caring for every beneficiary's wellbeing, education and independence.</p>
        <ul class="ticks">
          <li><span><strong>Preserve:</strong> protect capital from loss, dispute and disorder.</span></li>
          <li><span><strong>Grow:</strong> invest prudently across property, markets, business and digital assets.</span></li>
          <li><span><strong>Provide:</strong> support beneficiaries fairly and with purpose.</span></li>
          <li><span><strong>Prepare:</strong> educate the next generation to be good stewards.</span></li>
        </ul>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head center reveal">
      <span class="eyebrow">Our Values</span>
      <h2>Principles we hold the trust to</h2>
    </div>
    <div class="grid grid-3">
      <div class="card reveal"><div class="icon-box"><?= icon('shield') ?></div><h3>Fiduciary loyalty</h3><p>Trustees act only for the beneficiaries, never for themselves, and they disclose and avoid conflicts of interest.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('eye') ?></div><h3>Discretion</h3><p>Family affairs stay private. Information is shared only with those who need it, under confidentiality.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('scale') ?></div><h3>Fairness</h3><p>Every beneficiary is treated even-handedly under the deed, with income and capital balanced between generations.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('compass') ?></div><h3>Prudence</h3><p>Investment decisions follow a written policy, with diversification and documented reasoning.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('doc') ?></div><h3>Transparency</h3><p>Accurate records, regular statements and annual reports to the beneficiaries entitled to them.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('grad') ?></div><h3>Stewardship</h3><p>We prepare the next generation through financial education and a voice in family meetings.</p></div>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="container split">
    <div class="reveal">
      <span class="eyebrow">Our Approach</span>
      <h2>Trust, legal and digital, under one roof</h2>
      <p class="muted" style="font-size:1.06rem">Most families have to coordinate a trustee, a lawyer in each country, an accountant and a crypto custodian, often with nobody seeing the whole picture. Our group brings these together.</p>
    </div>
    <div class="grid reveal">
      <a class="card card-link portal p-trust" href="<?= e(base_url('structure.php')) ?>"><div class="portal-tag">Family Trust</div><h3>Trustee &amp; governance</h3><p>Holds title, administers distributions, keeps records and runs family governance.</p></a>
      <a class="card card-link portal p-legal" href="<?= e(base_url('legal/index.php')) ?>"><div class="portal-tag">Legal Counsel</div><h3>Structure &amp; protection</h3><p>Drafts the deed and entities, transfers title and advises on U.S. and Nigerian law.</p></a>
      <a class="card card-link portal p-crypto" href="<?= e(base_url('digital-assets/index.php')) ?>"><div class="portal-tag">Digital Asset Office</div><h3>Custody &amp; investment</h3><p>Secures and manages BTC, XRP, XLM and USDT under the trust's investment policy.</p></a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Who We Serve</span>
      <h2>Families planning beyond one lifetime</h2>
    </div>
    <div class="grid grid-4">
      <div class="card reveal"><h3>Business-owning families</h3><p>Founders who want the company to outlive them without fragmenting ownership.</p></div>
      <div class="card reveal"><h3>Property families</h3><p>Families with residential, commercial or land holdings in one or both countries.</p></div>
      <div class="card reveal"><h3>Diaspora families</h3><p>Nigerian families in the U.S., and U.S. families with Nigerian roots and assets.</p></div>
      <div class="card reveal"><h3>Digital-asset holders</h3><p>Families whose wealth includes crypto that must be secured and inherited safely.</p></div>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0">
  <div class="container">
    <div class="cta-band reveal">
      <div><h2>Meet with a trustee</h2><p>A confidential first conversation about your family, your assets and your goals.</p></div>
      <a class="btn btn-primary" href="<?= e(base_url('contact.php')) ?>">Speak With a Trustee <?= icon('arrow') ?></a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
