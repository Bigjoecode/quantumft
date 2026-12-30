<?php
require __DIR__ . '/includes/config.php';
require __DIR__ . '/includes/diagrams.php';
require __DIR__ . '/includes/reviews.php';
$publishedReviews = public_trust_reviews(3);
$site = 'trust';
$active = 'home';
$pageTitle = 'Private Family Trust for Generations';
require __DIR__ . '/includes/header.php';
?>

<!-- HERO -->
<section class="hero">
  <div class="container hero-grid">
    <div class="reveal">
      <span class="eyebrow">Private Family Trust · United States</span>
      <h1>Wealth built once.<span class="br"><em>Protected for generations.</em></span></h1>
      <p class="lead">Quantum Family Trust is a private family trust. It holds and governs the family's real estate, investments, business interests and digital assets in the United States, so that today's wealth supports the children, grandchildren and generations that follow.</p>
      <div class="hero-actions">
        <a class="btn btn-primary" href="<?= e(base_url('structure.php')) ?>">See the Trust Structure <?= icon('arrow') ?></a>
        <a class="btn btn-ghost" href="<?= e(base_url('beneficiaries.php')) ?>">Considering Beneficiaries</a>
      </div>
      <div class="hero-meta">
        <div><strong>1</strong><span>United States jurisdiction</span></div>
        <div><strong>4</strong><span>Asset classes held in trust</span></div>
        <div><strong>3</strong><span>Integrated offices</span></div>
      </div>
    </div>

    <div class="hero-photo-frame reveal">
      <img src="<?= e(base_url('assets/images/family-trust-reference.jpg')) ?>" alt="A multigenerational family spending time together" fetchpriority="high">
      <div class="hero-photo-caption"><?= icon('tree') ?><span>Built around generations</span></div>
    </div>
  </div>
</section>

<!-- PILLARS MARQUEE -->
<div class="marquee" aria-label="What the trust provides">
  <div class="marquee-track">
    <?php for ($i = 0; $i < 2; $i++): foreach ([
        ['shield', 'Asset protection'], ['tree', 'Generational continuity'], ['eye', 'Private, no public probate'],
        ['scale', 'Written governance'], ['globe', 'U.S. state-law planning'], ['home', 'Real estate LLCs'],
        ['wallet', 'Digital asset custody'], ['users', 'Every beneficiary considered'],
    ] as [$ic, $label]): ?>
      <span class="marquee-item"<?= $i ? ' aria-hidden="true"' : '' ?>><?= icon($ic) ?><?= e($label) ?></span>
    <?php endforeach; endfor; ?>
  </div>
</div>

<!-- BENEFITS BENTO -->
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Why a Family Trust</span>
      <h2>Four protections.<span class="br"><em>One structure.</em></span></h2>
      <p>The trust holds legal title to the family's assets under a written deed. It stays in place when people change, and that changes what happens to the wealth.</p>
    </div>
    <div class="bento">
      <div class="card card-feature span-4 reveal">
        <div class="visual"><?= icon('shield') ?></div>
        <h3>Asset protection</h3>
        <p>Assets are owned by the trustees for the beneficiaries, separate from any one family member's personal estate, debts or disputes.</p>
      </div>
      <div class="card card-feature span-2 reveal">
        <div class="big-stat grad-text">0</div>
        <h3>Probate delays</h3>
        <p>Assets already in trust pass on under the deed, without waiting on a court.</p>
      </div>
      <div class="card card-feature span-2 reveal">
        <div class="visual"><?= icon('eye') ?></div>
        <h3>Privacy</h3>
        <p>Trust affairs stay within the family and its advisers.</p>
      </div>
      <div class="card card-feature span-2 reveal">
        <div class="visual"><?= icon('scale') ?></div>
        <h3>Governance</h3>
        <p>Written rules for decisions, distributions and disputes.</p>
      </div>
      <div class="card card-feature span-2 reveal">
        <div class="visual"><?= icon('tree') ?></div>
        <h3>Continuity</h3>
        <p>Successor trustees and a protector keep the trust running for decades.</p>
      </div>
    </div>
  </div>
</section>

<!-- THREE OFFICES -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head center reveal">
      <span class="eyebrow">One Family · Three Offices</span>
      <h2>Three offices.<span class="br"><em>One family plan.</em></span></h2>
      <p>The family trust sits at the centre. Legal Counsel builds and protects the structure, and the Digital Asset Office keeps the trust's crypto holdings secure.</p>
    </div>
    <div class="grid grid-3">
      <a class="card card-link portal p-trust reveal" href="<?= e(base_url('about.php')) ?>">
        <span class="portal-glow"></span>
        <div class="icon-box"><?= icon('bank') ?></div>
        <div class="portal-tag">Main Office</div>
        <h3>Family Trust</h3>
        <p>The trust deed, the trustees and the governance framework that hold every family asset for the beneficiaries.</p>
        <span class="more">About the Trust <?= icon('arrow') ?></span>
      </a>
      <a class="card card-link portal p-legal reveal" href="<?= e(base_url('legal/index.php')) ?>">
        <span class="portal-glow"></span>
        <div class="icon-box"><?= icon('scale') ?></div>
        <div class="portal-tag">Legal Counsel</div>
        <h3>Trust &amp; Estate Law</h3>
        <p>Drafting the trust, forming the LLCs, transferring title, state-law planning, and ongoing fiduciary counsel.</p>
        <span class="more">Visit Legal Counsel <?= icon('arrow') ?></span>
      </a>
      <a class="card card-link portal p-crypto reveal" href="<?= e(base_url('digital-assets/index.php')) ?>">
        <span class="portal-glow"></span>
        <div class="icon-box"><?= icon('wallet') ?></div>
        <div class="portal-tag">Digital Asset Office</div>
        <h3>Crypto Investment</h3>
        <p>Custody, investment policy and inheritance planning for the trust's BTC, XRP, XLM and USDT holdings.</p>
        <span class="more">Visit Digital Assets <?= icon('arrow') ?></span>
      </a>
      <a class="card card-link portal p-digital reveal" href="<?= e(base_url('digital/index.html')) ?>">
        <span class="portal-glow"></span>
        <div class="icon-box"><?= icon('layers') ?></div>
        <div class="portal-tag">Digital Assets</div>
        <h3>QFS Blockledger</h3>
        <p>Explore the digital banking platform, its services, support information and account access.</p>
        <span class="more">Explore Digital Assets <?= icon('arrow') ?></span>
      </a>
    </div>
  </div>
</section>

<!-- STRUCTURE -->
<section class="section">
  <div class="container">
    <div class="split split-top">
      <div class="reveal">
        <span class="eyebrow">Proposed Wealth Structure</span>
        <h2>One trust at the top.<span class="br"><em>Every asset beneath it.</em></span></h2>
        <p class="muted" style="font-size:1.06rem">The family trust is the owner of record. Property, investments, businesses and digital assets each sit in a structure suited to them, and every benefit flows down to the family beneficiaries.</p>
        <ul class="ticks" style="margin:1.5rem 0 2rem">
          <li><span><strong>Real estate</strong> is held through LLCs, which can keep each property's liability contained.</span></li>
          <li><span><strong>Digital assets</strong> are held in trust-controlled custody with multi-approval controls.</span></li>
          <li><span><strong>Investments and business interests</strong> are registered in the trustees' names, for the trust.</span></li>
        </ul>
        <a class="btn btn-ghost" href="<?= e(base_url('structure.php')) ?>">Explore the full structure <?= icon('arrow') ?></a>
      </div>

      <div class="reveal"><?= diagram_structure('us') ?></div>
    </div>
  </div>
</section>

<!-- ROLES -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">How the Trust is Governed</span>
      <h2>Four roles, clearly defined</h2>
      <p>Each role is written into the trust deed. That keeps decisions accountable, and it means the trust carries on when people change.</p>
    </div>
    <div class="grid grid-4">
      <div class="card reveal"><div class="icon-box"><?= icon('pen') ?></div><h3>Settlor</h3><p>Creates the trust, transfers assets into it and sets out the family's values and intentions in the deed and a letter of wishes.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('users') ?></div><h3>Trustees</h3><p>Hold legal title to the assets and manage them prudently, only for the beneficiaries, under a fiduciary duty.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('shield') ?></div><h3>Protector</h3><p>An independent safeguard who can approve key decisions, and remove or appoint trustees if needed.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('tree') ?></div><h3>Beneficiaries</h3><p>Family members, present and future, who receive income, support and capital under the terms of the trust.</p></div>
    </div>
  </div>
</section>

<!-- BENEFICIARIES TEASER -->
<section class="section">
  <div class="container split">
    <div class="reveal">
      <span class="eyebrow">Considering Beneficiaries</span>
      <h2>Built around the people it serves</h2>
      <p class="muted" style="font-size:1.06rem">A family trust is only as good as how well it fits the family. Before anything is drafted, we work through who benefits, when, and on what terms, including family members who are not yet born.</p>
      <p class="quote">“The goal is not just to pass on wealth, but to pass on the means to use it wisely.”</p>
      <a class="btn btn-primary" href="<?= e(base_url('beneficiaries.php')) ?>">Read the beneficiary guide <?= icon('arrow') ?></a>
    </div>
    <div class="grid grid-2 reveal">
      <div class="card"><div class="icon-box"><?= icon('user') ?></div><h3>Who benefits</h3><p>Spouse, children, grandchildren, unborn descendants, dependants and charities.</p></div>
      <div class="card"><div class="icon-box"><?= icon('clock') ?></div><h3>When they benefit</h3><p>Staged access by age or milestone, rather than one lump sum.</p></div>
      <div class="card"><div class="icon-box"><?= icon('grad') ?></div><h3>What it pays for</h3><p>Health, education, housing, business starts and everyday support.</p></div>
      <div class="card"><div class="icon-box"><?= icon('heart') ?></div><h3>Special situations</h3><p>Minors, special needs, blended families and beneficiaries living abroad.</p></div>
    </div>
  </div>
</section>

<!-- PROCESS -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head center reveal">
      <span class="eyebrow">Establishing the Trust</span>
      <h2>From first conversation to a funded trust</h2>
    </div>
    <div class="steps reveal">
      <div class="step"><h3>Family discovery</h3><p>Map the family, the assets in each country and the long-term goals.</p></div>
      <div class="step"><h3>Structure design</h3><p>Choose the trust type, the holding entities and the governance roles.</p></div>
      <div class="step"><h3>Legal drafting</h3><p>Draft the trust deed, the LLC agreements, the letter of wishes and supporting wills.</p></div>
      <div class="step"><h3>Funding the trust</h3><p>Transfer property titles, shares, accounts and digital assets into the trust.</p></div>
      <div class="step"><h3>Ongoing stewardship</h3><p>Annual reviews, reporting, family meetings and trustee succession.</p></div>
    </div>
  </div>
</section>

<?php if ($publishedReviews): ?>
<section class="section section-alt">
  <div class="container">
    <div class="section-head center reveal"><span class="eyebrow">Trust Reviews</span><h2>Words from our community</h2></div>
    <div class="grid grid-3">
      <?php foreach ($publishedReviews as $review): ?>
        <article class="card review-card reveal">
          <p class="review-stars" aria-label="<?= (int) $review['rating'] ?> out of 5 stars"><?= str_repeat('★', (int) $review['rating']) ?><span><?= str_repeat('☆', 5 - (int) $review['rating']) ?></span></p>
          <blockquote><?= nl2br(e($review['body'])) ?></blockquote>
          <p class="review-author"><strong><?= e($review['author_name']) ?></strong><?php if ($review['attribution'] !== ''): ?><br><span class="muted"><?= e($review['attribution']) ?></span><?php endif; ?></p>
        </article>
      <?php endforeach; ?>
    </div>
    <p class="center" style="margin-top:1.5rem"><a class="btn btn-ghost" href="<?= e(base_url('reviews.php')) ?>">Read all reviews <?= icon('arrow') ?></a></p>
  </div>
</section>
<?php endif; ?>

<!-- CTA -->
<section class="section">
  <div class="container">
    <div class="cta-band reveal">
      <div>
        <h2>Begin your family's<span class="br"><em>trust conversation.</em></span></h2>
        <p>Speak in confidence with a trustee about protecting your family's assets in the United States.</p>
      </div>
      <a class="btn btn-primary" href="<?= e(base_url('contact.php?channel=whatsapp')) ?>">Speak With a Trustee <?= icon('arrow') ?></a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
