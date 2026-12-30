<?php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/legal-parts.php';
$site = 'legal';
$active = 'home';
$pageTitle = 'Trust & Estate Attorneys';
$pageDesc = 'QFT Legal: trust and estate attorneys for families in the United States and Nigeria. Family trust formation, LLC structuring, cross-border planning and fiduciary counsel. Free consultation.';
require __DIR__ . '/../includes/header.php';
?>

<!-- HERO -->
<section class="hero legal-band">
  <div class="container hero-grid">
    <div class="reveal">
      <span class="eyebrow">Trust &amp; Estate Attorneys</span>
      <h1>Counsel for families<span class="br"><em>across two nations.</em></span></h1>
      <p class="lead">QFT Legal is the law practice behind the Quantum Family Trust. We draft, structure and defend private family trusts, and the companies, property and digital assets they hold, for families in the United States and Nigeria.</p>
      <div class="hero-actions">
        <a class="btn btn-primary" href="<?= e(base_url('legal/consultation.php')) ?>">Free Consultation <?= icon('arrow') ?></a>
        <a class="btn btn-ghost" href="<?= e(base_url('legal/attorneys.php')) ?>">Meet Our Attorneys</a>
      </div>
      <div class="hero-meta">
        <div><strong>Free</strong><span>First consultation</span></div>
        <div><strong>1 day</strong><span>Typical reply time</span></div>
        <div><strong>2</strong><span>Jurisdictions</span></div>
      </div>
    </div>
    <div class="hero-photo-frame legal-photo-frame reveal">
      <img src="<?= e(base_url('assets/images/legal-team-reference.jpg')) ?>" alt="Two professionals reviewing documents together" fetchpriority="high">
      <div class="hero-photo-caption"><?= icon('scale') ?><span>Trust &amp; estate counsel</span></div>
    </div>
  </div>
</section>

<div class="marquee" aria-label="Areas of law">
  <div class="marquee-track">
    <?php for ($i = 0; $i < 2; $i++): foreach ([
        ['scale', 'Trust & Estate Law'], ['globe', 'U.S. – Nigeria Cross-Border'], ['building', 'LLC & Holding Companies'],
        ['key', 'Digital Asset Law'], ['doc', 'Wills & Powers of Attorney'], ['users', 'Fiduciary Counsel'], ['pin', 'Land Use Act Consents'],
    ] as [$ic, $label]): ?>
      <span class="marquee-item"<?= $i ? ' aria-hidden="true"' : '' ?>><?= icon($ic) ?><?= e($label) ?></span>
    <?php endforeach; endfor; ?>
  </div>
</div>

<!-- A FIRM BUILT ON TRUST -->
<section class="section">
  <div class="container split">
    <div class="prose reveal">
      <span class="eyebrow">A Firm Built on Trust</span>
      <h2>The legal foundation beneath your family trust</h2>
      <p>A family trust is only as strong as the documents behind it. We bring the care of a boutique practice to matters that are often complex: trusts that hold real estate LLCs in the United States, property companies in Lagos, family businesses and cryptocurrency, all for beneficiaries who may live on different continents.</p>
      <p>We work alongside the <a class="accent" href="<?= e(base_url('index.php')) ?>"><strong>Family Trust</strong></a> trustees and the <a class="accent" href="<?= e(base_url('digital-assets/index.php')) ?>"><strong>Digital Asset Office</strong></a>, so the legal structure matches how the assets are actually held and managed.</p>
      <a class="btn btn-ghost" href="<?= e(base_url('legal/practice-areas.php')) ?>">Our Practice Areas <?= icon('arrow') ?></a>
    </div>
    <div class="grid grid-2 reveal">
      <div class="card"><div class="card-num">01</div><h3>Personal attention</h3><p>Your matter is led by an attorney who knows your family, from first meeting to signing.</p></div>
      <div class="card"><div class="card-num">02</div><h3>Two jurisdictions</h3><p>U.S. and Nigerian counsel working from one plan, so no gaps are left between the two systems.</p></div>
      <div class="card"><div class="card-num">03</div><h3>Clear fees</h3><p>Fixed-fee packages for trust formation, with an agreed scope before work begins.</p></div>
      <div class="card"><div class="card-num">04</div><h3>For generations</h3><p>We stay with the trust as the family grows and the law changes.</p></div>
    </div>
  </div>
</section>

<!-- PRACTICE AREAS -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head center reveal">
      <span class="eyebrow">What We Do</span>
      <h2>Comprehensive trust &amp; estate representation</h2>
      <p>Focused counsel for the family trust and everything it holds.</p>
    </div>
    <div class="grid grid-3">
      <?php foreach ($PRACTICE_AREAS as $id => [$ic, $title, $intro]): ?>
        <a class="card card-link reveal" href="<?= e(base_url('legal/practice-areas.php#' . $id)) ?>">
          <div class="icon-box"><?= icon($ic) ?></div>
          <h3><?= e($title) ?></h3>
          <p><?= e($intro) ?></p>
          <span class="more">Learn more <?= icon('arrow') ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- PROCESS -->
<section class="section" id="process">
  <div class="container">
    <div class="section-head center reveal">
      <span class="eyebrow">Our Process</span>
      <h2>How an engagement works</h2>
    </div>
    <div class="steps reveal">
      <div class="step"><h3>Free consultation</h3><p>A confidential conversation about your family, your assets and your goals.</p></div>
      <div class="step"><h3>Analysis</h3><p>We review titles, wills, company documents and tax residency in each country.</p></div>
      <div class="step"><h3>Design &amp; drafting</h3><p>We prepare the trust deed, entity documents, wills and the letter of wishes for your review.</p></div>
      <div class="step"><h3>Execution &amp; funding</h3><p>Signing, filings and transfers of property, shares and accounts into the trust.</p></div>
      <div class="step"><h3>Ongoing counsel</h3><p>Annual reviews, law-change updates and trustee guidance.</p></div>
    </div>
  </div>
</section>

<!-- ATTORNEYS -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal" style="display:flex;justify-content:space-between;align-items:end;gap:2rem;max-width:none;flex-wrap:wrap">
      <div style="max-width:640px">
        <span class="eyebrow">Our Attorneys</span>
        <h2>Counsel who stand beside your family</h2>
        <p>U.S. trust and estate attorneys, Nigerian legal practitioners, and tax and digital-asset specialists.</p>
      </div>
      <a class="btn btn-ghost" href="<?= e(base_url('legal/attorneys.php')) ?>">All Attorneys <?= icon('arrow') ?></a>
    </div>
    <?= attorneys_grid(4) ?>
  </div>
</section>

<!-- NEWS -->
<section class="section">
  <div class="container">
    <div class="section-head reveal" style="display:flex;justify-content:space-between;align-items:end;gap:2rem;max-width:none;flex-wrap:wrap">
      <div style="max-width:640px">
        <span class="eyebrow">From Our Desk</span>
        <h2>Legal news &amp; insights</h2>
      </div>
      <a class="btn btn-ghost" href="<?= e(base_url('legal/news.php')) ?>">All Articles <?= icon('arrow') ?></a>
    </div>
    <div class="grid grid-3">
      <?php foreach (array_slice($NEWS, 0, 3) as $n) { echo news_card($n); } ?>
    </div>
  </div>
</section>

<!-- OFFICES -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head center reveal">
      <span class="eyebrow">Where to Find Us</span>
      <h2>Offices in the United States &amp; Nigeria</h2>
      <p>Meet in person, or by secure video call from anywhere.</p>
    </div>
    <div class="grid grid-2">
      <?php foreach ($OFFICES as $o) { echo office_card($o); } ?>
    </div>
  </div>
</section>

<!-- FAQ -->
<section class="section">
  <div class="container narrow">
    <div class="section-head center reveal">
      <span class="eyebrow">Questions</span>
      <h2>Frequently asked questions</h2>
    </div>
    <div class="faq reveal">
      <details><summary>Is the first consultation really free?</summary><p>Yes. The first consultation is free and confidential. We use it to understand your situation and explain your options. Fees are agreed in writing before any work begins.</p></details>
      <details><summary>Do I need a trust in both the U.S. and Nigeria?</summary><p>Not always. Some families use one trust that holds entities in both countries. Others need a separate Nigerian trust because of how land and local companies are held. We advise after reviewing your assets.</p></details>
      <details><summary>Does a trust replace my will?</summary><p>No. A “pour-over” will moves any assets left outside the trust into it, and it can appoint guardians for minor children.</p></details>
      <details><summary>How long does it take to set up a family trust?</summary><p>Drafting typically takes a few weeks. Funding the trust, especially transferring property or obtaining Governor's consent in Nigeria, can take longer. We give you a timeline at the start.</p></details>
      <details><summary>Can the trust hold cryptocurrency?</summary><p>Yes. The deed should expressly authorise digital assets and set custody standards. We draft this with the Digital Asset Office.</p></details>
    </div>
  </div>
</section>

<?= legal_cta() ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
