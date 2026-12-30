<?php
require __DIR__ . '/includes/config.php';
$site = 'trust';
$active = 'beneficiaries';
$pageTitle = 'Considering Beneficiaries';
$pageDesc = 'A guide to choosing and planning for beneficiaries of a family trust: who benefits, when, how distributions work, and how to protect minors, special-needs and overseas family members.';
require __DIR__ . '/includes/header.php';
?>

<section class="hero page-hero">
  <div class="container">
    <div class="crumbs"><a href="<?= e(base_url('index.php')) ?>">Home</a> / Considering Beneficiaries</div>
    <span class="eyebrow">Considering Beneficiaries</span>
    <h1>The trust exists for the family. <em class="accent" style="font-style:italic">Plan for every member of it.</em></h1>
    <p class="lead">Choosing beneficiaries is the most personal part of a family trust. These are the questions we work through with every settlor, so the trust provides for each person fairly, wisely and for as long as it is meant to.</p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="<?= e(base_url('portal/login')) ?>">Sign In to Family Portal <?= icon('arrow') ?></a>
    </div>
  </div>
</section>

<!-- WHO -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">1 · Who can benefit</span>
      <h2>Naming individuals, or describing a class</h2>
      <p>Beneficiaries can be named individually, or described as a class, such as “the settlor's descendants”. A class can include people who have not yet been born.</p>
    </div>
    <div class="grid grid-3">
      <div class="card reveal"><div class="icon-box"><?= icon('heart') ?></div><h3>Spouse or partner</h3><p>Often given lifetime income or support, with the capital preserved for the children after them.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('users') ?></div><h3>Children</h3><p>Usually the primary beneficiaries. Decide whether they share equally or according to need.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('tree') ?></div><h3>Grandchildren &amp; future generations</h3><p>Define them as a class, so children born later are included automatically and need no amendment.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('user') ?></div><h3>Dependants &amp; extended family</h3><p>Parents, siblings or relatives the settlor supports. They can be given limited or discretionary benefits.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('globe') ?></div><h3>Charities &amp; community</h3><p>A charitable share, or a fallback beneficiary if the family line ends, so the trust always has a purpose.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('alert') ?></div><h3>Who is excluded</h3><p>Be explicit. For example, whether ex-spouses, step-children or in-laws are included or excluded.</p></div>
    </div>
  </div>
</section>

<!-- WHEN / HOW -->
<section class="section">
  <div class="container split split-top">
    <div class="prose reveal">
      <span class="eyebrow">2 · When and how they benefit</span>
      <h2>Distribution standards</h2>
      <p>The trust deed tells the trustees <strong>what</strong> they may pay out and <strong>when</strong>. Clear standards prevent disputes and protect beneficiaries from receiving too much, too soon.</p>
      <h3>Mandatory vs. discretionary</h3>
      <p><strong>Mandatory</strong> provisions require set payments, such as all net income each year. <strong>Discretionary</strong> provisions let the trustees decide according to need. That gives flexibility, and it often gives stronger protection from a beneficiary's creditors.</p>
      <h3>The “HEMS” standard</h3>
      <p>Many family trusts let trustees distribute for a beneficiary's <strong>health, education, maintenance and support</strong>. This widely used standard is clear, workable and fits most family needs.</p>
      <h3>Incentive provisions</h3>
      <p>Some families tie distributions to milestones, such as completing a degree, buying a first home, starting a business or matching earned income, to encourage independence rather than dependence.</p>
    </div>
    <div class="reveal">
      <div class="card" style="padding:2rem">
        <span class="eyebrow">Example · Staged capital access</span>
        <h3 style="font-family:var(--serif);font-size:1.6rem">Releasing capital by age</h3>
        <p>A common pattern for children and grandchildren. The trustees keep discretion for HEMS needs at every stage.</p>
        <div class="table-wrap" style="margin-top:1.2rem;border:0;background:none">
          <table style="min-width:0">
            <thead><tr><th>Age</th><th>Access</th></tr></thead>
            <tbody>
              <tr><td class="num"><strong>Under 18</strong></td><td>Held fully in trust. Education, health and care paid directly by the trustees.</td></tr>
              <tr><td class="num"><strong>25</strong></td><td>Up to ⅓ of the beneficiary's share may be released.</td></tr>
              <tr><td class="num"><strong>30</strong></td><td>Up to ½ of the remainder may be released.</td></tr>
              <tr><td class="num"><strong>35</strong></td><td>Balance may be released, or kept in trust for protection.</td></tr>
            </tbody>
          </table>
        </div>
        <p class="price-note">Illustrative only. Many families keep shares in trust for life, for maximum protection.</p>
      </div>
    </div>
  </div>
</section>

<!-- PROTECTION -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">3 · Protecting beneficiaries</span>
      <h2>Special circumstances to plan for</h2>
    </div>
    <div class="grid grid-2">
      <div class="card reveal"><div class="icon-box"><?= icon('user') ?></div><h3>Minor beneficiaries</h3><p>Children cannot hold assets directly. The trust holds their share, pays for their needs and names guardians or advisers. This avoids a court-supervised guardianship of property.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('heart') ?></div><h3>Beneficiaries with special needs</h3><p>A carefully drafted supplemental-needs provision can provide for a disabled family member without disqualifying them from public benefits.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('shield') ?></div><h3>Spendthrift protection</h3><p>A spendthrift clause prevents beneficiaries from assigning their interest, and helps shield it from their creditors, divorce claims or poor decisions.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('users') ?></div><h3>Blended families</h3><p>Provide for a current spouse during their lifetime, while guaranteeing that children from an earlier relationship ultimately receive their share.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('globe') ?></div><h3>Beneficiaries across states</h3><p>A beneficiary living in another state may face different tax and reporting rules. Distributions are planned with each beneficiary's residence and circumstances in mind.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('key') ?></div><h3>Digital asset inheritance</h3><p>Crypto cannot be inherited if the keys are lost. Our <a class="accent" href="<?= e(base_url('digital-assets/custody.php')) ?>">custody protocol</a> means beneficiaries can receive digital assets without any single person holding the keys.</p></div>
    </div>
  </div>
</section>

<!-- GOVERNANCE -->
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">4 · Guiding the trustees</span>
      <h2>Beyond the deed</h2>
    </div>
    <div class="grid grid-4">
      <div class="card reveal"><div class="card-num">01</div><h3>Letter of wishes</h3><p>A private, non-binding letter that explains the settlor's values and intentions, and guides trustees in their discretionary decisions.</p></div>
      <div class="card reveal"><div class="card-num">02</div><h3>Family meetings</h3><p>Regular meetings where beneficiaries learn how the trust works and the family discusses its goals.</p></div>
      <div class="card reveal"><div class="card-num">03</div><h3>Next-gen education</h3><p>Financial literacy, investment basics and governance training, so heirs become capable stewards.</p></div>
      <div class="card reveal"><div class="card-num">04</div><h3>Successor trustees</h3><p>Name successor trustees and the protector's powers, so the trust carries on smoothly when people change.</p></div>
    </div>
  </div>
</section>

<!-- CHECKLIST -->
<section class="section section-alt">
  <div class="container split split-top">
    <div class="reveal">
      <span class="eyebrow">Settlor Checklist</span>
      <h2>Questions to answer before drafting</h2>
      <p class="muted">Bring your thoughts on these to your first meeting. There are no wrong answers, and many families decide these together.</p>
    </div>
    <ul class="ticks reveal">
      <li><span>Who are the beneficiaries now, and should future descendants be included automatically?</span></li>
      <li><span>Should children share equally, or should trustees divide by need?</span></li>
      <li><span>At what ages or milestones, if any, should capital be released?</span></li>
      <li><span>What should the trust pay for: education, homes, businesses, weddings, healthcare?</span></li>
      <li><span>Does any beneficiary have special needs, debts, an unstable marriage, or live abroad?</span></li>
      <li><span>How should the family business and property be kept together, or divided?</span></li>
      <li><span>Who should be trustee, protector and successor, and who should not?</span></li>
      <li><span>What happens if a beneficiary dies before receiving their share?</span></li>
      <li><span>Who receives the trust if the family line ends?</span></li>
      <li><span>How should digital assets be accessed and passed on?</span></li>
    </ul>
  </div>
</section>

<!-- FAQ -->
<section class="section">
  <div class="container narrow">
    <div class="section-head center reveal">
      <span class="eyebrow">Questions</span>
      <h2>Beneficiary FAQs</h2>
    </div>
    <div class="faq reveal">
      <details><summary>Can beneficiaries be added or removed later?</summary><p>It depends on the deed. A revocable trust can be amended by the settlor. An irrevocable trust can still allow flexibility, for example by defining beneficiaries as a class, or giving a protector a limited power to add or exclude beneficiaries.</p></details>
      <details><summary>Can a beneficiary also be a trustee?</summary><p>Yes, but it should be balanced. Many families appoint a family member alongside an independent or professional co-trustee, so decisions stay objective and protection is not weakened.</p></details>
      <details><summary>Do beneficiaries have a right to see trust information?</summary><p>Beneficiaries generally have rights to information about the trust and its accounts. How much they receive, and from what age, can be shaped by the deed and the governing law.</p></details>
      <details><summary>What if a beneficiary is going through a divorce or has debts?</summary><p>Discretionary distributions and a spendthrift clause help keep the trust's assets from passing to a creditor or an ex-spouse. The trustees can also pay expenses directly instead of distributing cash.</p></details>
      <details><summary>How are beneficiaries in different states treated?</summary><p>Tax and reporting duties can depend on each beneficiary's residence and circumstances. Our trustees and Legal Counsel coordinate distributions with applicable state and federal rules in mind.</p></details>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0">
  <div class="container">
    <div class="cta-band reveal">
      <div><h2>Plan for every member of your family</h2><p>Talk through your beneficiaries confidentially with a trustee and our trust counsel.</p></div>
      <a class="btn btn-primary" href="<?= e(base_url('contact.php?channel=whatsapp')) ?>">Speak With a Trustee <?= icon('arrow') ?></a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
