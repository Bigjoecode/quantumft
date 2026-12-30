<?php
require __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/_account.php';
$site = 'crypto';
$active = 'home';
$pageTitle = 'Digital Asset Office';
$pageDesc = 'QFT Digital Assets: secure custody and disciplined, policy-driven investment of the family trust\'s BTC, XRP, XLM and USDT holdings.';
require __DIR__ . '/../includes/header.php';

$assets = [
    ['btc',  'bitcoin',  'Bitcoin',  'BTC',  'Long-term reserve',
     'The trust\'s core digital holding. It has a fixed supply and the deepest liquidity, and it is held for the long term in cold storage.', 40, 60],
    ['xrp',  'ripple',   'XRP',      'XRP',  'Settlement & payments',
     'Fast, low-cost settlement that can support payments and transfers across supported networks.', 10, 20],
    ['xlm',  'stellar',  'Stellar',  'XLM',  'Cross-border rails',
     'A network built for remittances and asset transfer. It is a smaller, satellite position alongside XRP.', 5, 10],
    ['usdt', 'tether',   'Tether',   'USDT', 'Dollar liquidity',
     'A U.S.-dollar stablecoin that holds liquidity for distributions and rebalancing, without leaving the blockchain.', 10, 25],
];
?>

<section class="hero">
  <div class="container hero-grid">
    <div class="reveal">
      <span class="eyebrow">Digital Asset Office</span>
      <h1>Family crypto.<span class="br"><em>Vault-grade discipline.</em></span></h1>
      <p class="lead">We secure, manage and plan the inheritance of the family trust's digital assets: Bitcoin, XRP, Stellar and USDT. Everything runs under a written investment policy, with institutional custody and multi-approval controls, so no single person can move the family's crypto.</p>
      <div class="hero-actions">
        <a class="btn btn-primary" href="<?= e(base_url('digital/user/login')) ?>">Sign In to Digital Assets <?= icon('arrow') ?></a>
        <a class="btn btn-ghost" href="<?= e(base_url('contact.php?dept=crypto')) ?>">Request a Briefing <?= icon('arrow') ?></a>
        <a class="btn btn-ghost" href="<?= e(base_url('digital-assets/custody.php')) ?>">Custody &amp; Security</a>
      </div>
      <div class="hero-meta">
        <div><strong>4</strong><span>Approved assets</span></div>
        <div><strong>3-of-5</strong><span>Multi-approval quorum</span></div>
        <div><strong>0×</strong><span>Leverage permitted</span></div>
      </div>
    </div>
    <div class="reveal" aria-hidden="true">
      <div class="vault">
        <div class="ring r1"></div>
        <div class="ring r2"></div>
        <div class="ring r3"></div>
        <div class="orbit">
          <div class="coin b-btc">BTC</div>
          <div class="coin b-xrp">XRP</div>
          <div class="coin b-xlm">XLM</div>
          <div class="coin b-usdt">USDT</div>
        </div>
        <div class="vault-core"><?= icon('lock') ?><small>3-OF-5</small></div>
      </div>
    </div>
  </div>
</section>

<!-- Live ticker -->
<div class="marquee" aria-label="Reference prices">
  <div class="marquee-track">
    <?php for ($i = 0; $i < 3; $i++): foreach ($assets as [$cls, $cg, $name, $tk]): ?>
      <span class="tick"<?= $i ? ' aria-hidden="true"' : '' ?> data-price="<?= e($cg) ?>"><span class="asset-badge b-<?= e($cls) ?>"><?= e($tk) ?></span><b><?= e($name) ?></b><strong>—</strong><span>24h</span></span>
    <?php endforeach; endfor; ?>
  </div>
</div>

<!-- Operating rules bento -->
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Operating Rules</span>
      <h2>No single key.<span class="br"><em>No single point of failure.</em></span></h2>
    </div>
    <div class="bento">
      <div class="card card-feature span-3 reveal">
        <div class="visual"><?= icon('server') ?></div>
        <h3>Cold storage first</h3>
        <p>Most holdings are kept offline in separate locations. Only a small, capped float is ever online.</p>
      </div>
      <div class="card card-feature span-3 reveal">
        <div class="visual"><?= icon('users') ?></div>
        <h3>Multi-approval quorum</h3>
        <p>Every transfer needs independent sign-off from several keyholders, such as 3 of 5 across trustees, the protector and the custodian.</p>
      </div>
      <div class="card card-feature span-2 reveal">
        <div class="big-stat grad-text">0×</div>
        <h3>Leverage</h3>
        <p>No margin, no borrowing against trust assets.</p>
      </div>
      <div class="card card-feature span-2 reveal">
        <div class="visual"><?= icon('doc') ?></div>
        <h3>Written policy</h3>
        <p>Approved assets, allocation bands and rebalancing rules.</p>
      </div>
      <div class="card card-feature span-2 reveal">
        <div class="visual"><?= icon('tree') ?></div>
        <h3>Built for inheritance</h3>
        <p>A key-succession protocol tied to the trust deed.</p>
      </div>
    </div>
  </div>
</section>

<!-- Assets -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Approved Assets</span>
      <h2>What the trust holds, and why</h2>
      <p>Each asset has a defined role in the portfolio. Assets outside this list need trustee and protector approval.</p>
    </div>
    <div class="grid grid-2">
      <?php foreach ($assets as [$cls, $cg, $name, $tk, $role, $desc]): ?>
        <div class="card asset-card reveal">
          <div class="asset-top">
            <div class="asset-badge b-<?= e($cls) ?>"><?= e($tk) ?></div>
            <div><h3><?= e($name) ?></h3><small><?= e($tk) ?></small></div>
            <div class="asset-price" data-price="<?= e($cg) ?>"><strong>—</strong><span>live price</span></div>
          </div>
          <div class="asset-role"><?= e($role) ?></div>
          <p><?= e($desc) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="price-note" data-price-stamp>Reference prices load from a public market feed when available. They are shown for information only.</p>
  </div>
</section>

<!-- Policy -->
<section class="section" id="policy" style="scroll-margin-top:90px">
  <div class="container split split-top">
    <div class="reveal">
      <span class="eyebrow">Investment Policy</span>
      <h2>Allocation bands, not guesswork</h2>
      <p class="muted" style="font-size:1.05rem">The trustees adopt a written Digital Asset Investment Policy Statement. It sets target ranges for each asset and the total share of trust wealth allowed in digital assets. When markets move a holding outside its band, the portfolio is rebalanced.</p>
      <ul class="ticks" style="margin-top:1.4rem">
        <li><span><strong>Overall cap:</strong> digital assets limited to a set share of total trust wealth</span></li>
        <li><span><strong>Rebalancing:</strong> quarterly, or when a band is breached</span></li>
        <li><span><strong>No leverage,</strong> no margin and no derivatives without protector approval</span></li>
        <li><span><strong>No lending or staking</strong> of trust assets unless approved in writing</span></li>
        <li><span><strong>Stablecoin issuer risk</strong> reviewed regularly. USDT exposure stays inside its band</span></li>
      </ul>
    </div>
    <div class="card reveal" style="padding:2rem">
      <h3 style="font-family:var(--serif);font-size:1.6rem">Illustrative target bands</h3>
      <p class="muted" style="font-size:.9rem">Share of the digital-asset portfolio (0–100%)</p>
      <?php foreach ($assets as [$cls, , $name, $tk, , , $lo, $hi]): ?>
        <div style="margin-top:1.3rem">
          <div style="display:flex;justify-content:space-between;font-size:.92rem;margin-bottom:.45rem">
            <strong><?= e($tk) ?> <span class="muted" style="font-weight:400">· <?= e($name) ?></span></strong>
            <span class="num muted"><?= (int) $lo ?>–<?= (int) $hi ?>%</span>
          </div>
          <div class="band" role="img" aria-label="<?= e("$tk target band $lo to $hi percent") ?>"><span style="left:<?= (int) $lo ?>%;width:<?= (int) ($hi - $lo) ?>%"></span></div>
        </div>
      <?php endforeach; ?>
      <p class="price-note">Illustrative only. The actual bands are set by the trustees in the trust's investment policy.</p>
    </div>
  </div>
</section>

<!-- How it fits -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head center reveal">
      <span class="eyebrow">Within the Family Trust</span>
      <h2>How digital assets fit the structure</h2>
    </div>
    <div class="steps four reveal">
      <div class="step"><h3>Trust owns the assets</h3><p>Custody accounts and wallets are held in the name of the trust or its trustees. No individual owns them personally.</p></div>
      <div class="step"><h3>Trustees approve</h3><p>Transactions follow the policy and need a multi-approval quorum of trustees and the custodian.</p></div>
      <div class="step"><h3>Office executes</h3><p>The Digital Asset Office trades, rebalances and reconciles, with every action logged.</p></div>
      <div class="step"><h3>Beneficiaries benefit</h3><p>Value reaches beneficiaries through trust distributions, usually converted to fiat or USDT as the deed directs.</p></div>
    </div>
  </div>
</section>

<!-- Risks -->
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Risk Disclosure</span>
      <h2>Understanding the risks</h2>
    </div>
    <div class="grid grid-3">
      <div class="card reveal"><div class="icon-box"><?= icon('chart') ?></div><h3>Volatility</h3><p>Digital asset prices can rise or fall sharply in short periods, including total loss of value.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('scale') ?></div><h3>Regulation</h3><p>U.S. federal and state rules can affect access, custody or tax treatment and may change over time.</p></div>
      <div class="card reveal"><div class="icon-box"><?= icon('coins') ?></div><h3>Stablecoin &amp; counterparty</h3><p>Stablecoins depend on their issuer's reserves. Custodians and exchanges carry operational risk.</p></div>
    </div>
    <div class="callout callout-warn reveal" style="margin-top:1.5rem">
      <?= icon('alert') ?>
      <p>Nothing on this site is an offer, a solicitation or investment advice. We do not promise returns. Digital assets are held only as permitted by the trust deed and the trustees' investment policy.</p>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0">
  <div class="container">
    <div class="cta-band reveal">
      <div><h2>Bring your digital assets into the trust</h2><p>Request a confidential briefing on custody, policy and inheritance for your family's crypto.</p></div>
      <a class="btn btn-primary" href="<?= e(base_url('contact.php?dept=crypto')) ?>">Request a Briefing <?= icon('arrow') ?></a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
