<?php
require __DIR__ . '/includes/config.php';
$site = 'trust';
$active = '';
$pageTitle = 'Privacy Policy';
$pageDesc = 'How ' . SITE_NAME . ' collects, uses, stores and protects personal information, in the United States and Nigeria.';
$updated = 'December 25, 2026';

$sections = [
    'who'       => 'Who we are',
    'collect'   => 'What we collect',
    'use'       => 'How we use it',
    'basis'     => 'Legal bases',
    'cookies'   => 'Cookies',
    'third'     => 'Third-party services',
    'share'     => 'Who we share it with',
    'transfers' => 'U.S.–Nigeria transfers',
    'retention' => 'How long we keep it',
    'security'  => 'Security',
    'rights'    => 'Your rights',
    'children'  => 'Children and minors',
    'changes'   => 'Changes to this policy',
    'contact'   => 'Contact us',
];
require __DIR__ . '/includes/header.php';
?>

<section class="hero page-hero">
  <div class="container">
    <div class="crumbs"><a href="<?= e(base_url('index.php')) ?>">Home</a> / Privacy Policy</div>
    <span class="eyebrow">Privacy</span>
    <h1>Privacy <em class="accent" style="font-style:italic">Policy</em></h1>
    <p class="lead">How <?= e(SITE_NAME) ?> collects, uses and protects personal information on this website, the Legal Counsel and Digital Assets pages, and the private Family Portal.</p>
    <p class="muted" style="margin-top:1rem;font-size:.9rem">Last updated: <?= e($updated) ?></p>
  </div>
</section>

<section class="section">
  <div class="container privacy-layout">
    <nav class="privacy-toc" aria-label="On this page">
      <span class="eyebrow">On this page</span>
      <?php foreach ($sections as $id => $label): ?><a href="#<?= e($id) ?>"><?= e($label) ?></a><?php endforeach; ?>
    </nav>

    <div class="prose privacy-body">
      <h2 id="who">Who we are</h2>
      <p>This website is operated by the trustees of <?= e(SITE_NAME) ?> ("the Trust", "we", "us"), a private family trust with offices in the United States and Nigeria. The trustees decide how personal information collected through this website is used and are responsible for it. In Nigeria, the trustees act as the "data controller" under the Nigeria Data Protection Act 2023 (NDPA).</p>

      <h2 id="collect">What we collect</h2>
      <h3>When you contact us or request a consultation or briefing</h3>
      <p>Your name, email address and phone number; the country or state where you or your assets are; the topic you choose; whatever you write in your message; how you prefer to be contacted; and the IP address the form was sent from (kept to help prevent abuse).</p>
      <h3>Family Portal members</h3>
      <p>For family members invited by the trustees: name, email address, relationship to the Trust, portal role, a securely hashed password (we never see or store the password itself), and the date of the last sign-in. If you send a distribution request, we keep its purpose, amount, currency, date needed, your explanation and the trustees' response. Trust documents and announcements shared in the portal are stored and shown only to the members permitted to see them.</p>
      <h3>Staff accounts and security records</h3>
      <p>For trustees and staff who use the administration area: name, email address, role and a hashed password. For all sign-in pages we record the email address entered and IP address of failed attempts, to stop password-guessing.</p>
      <h3>Email records</h3>
      <p>When the site sends an email (for example to confirm an invitation or to tell a member their request was updated), we keep a short record of the recipient, subject, date and whether it was delivered.</p>
      <p>We do not use this website to collect payment card details, bank logins, crypto wallet keys or seed phrases. <strong>Never send private keys, seed phrases or passwords through any form on this site.</strong></p>

      <h2 id="use">How we use it</h2>
      <ul>
        <li>To reply to your inquiry, arrange a consultation or briefing, and keep a record of the conversation.</li>
        <li>To run the Family Portal: to verify that you are a member, show you the documents and notices you are permitted to see, and process and answer distribution requests.</li>
        <li>To send service emails, such as invitations, password links, request updates and family meeting notices. We do not send marketing emails.</li>
        <li>To keep the site and accounts secure, investigate misuse and meet our legal, tax and fiduciary record-keeping obligations.</li>
      </ul>
      <p>We do not sell personal information, and we do not use it for advertising or profiling.</p>

      <h2 id="basis">Legal bases</h2>
      <p>Where the NDPA or a similar law applies, we rely on: <strong>your consent</strong>, which you give when you tick the notice box on a form and can withdraw at any time; <strong>taking steps you request before an engagement</strong>, such as a consultation; <strong>our legal obligations</strong>, including trust administration, tax and anti-money-laundering rules; and <strong>our legitimate interests</strong> in administering the Trust for its beneficiaries and keeping this site secure, balanced against your rights.</p>

      <h2 id="cookies">Cookies</h2>
      <p>We use one strictly necessary cookie, <code>qft_session</code>. It keeps forms secure against forged submissions and keeps you signed in to the Family Portal or administration area. It is deleted when you close your browser or sign out, and it signs you out after 30 minutes of inactivity. We do not use analytics, advertising or tracking cookies, so we do not show a cookie banner.</p>

      <h2 id="third">Third-party services</h2>
      <p>Some pages load content from other companies. When they do, your browser connects to those companies directly, and they will see your IP address and browser details under their own privacy policies:</p>
      <ul>
        <li><strong>Google Fonts</strong> and <strong>Fontshare</strong> (Indian Type Foundry) supply the typefaces used on every page.</li>
        <li><strong>CoinGecko</strong> supplies the indicative crypto prices on the Digital Assets pages.</li>
        <li><strong>Google Maps</strong> shows office maps on the Offices page, where an office address is listed.</li>
      </ul>
      <p>Emails from this site are delivered through the email service provider the trustees choose, which processes the email address and message content in order to deliver them.</p>

      <h2 id="share">Who we share it with</h2>
      <p>Only people who need it to help you: the trustees; the Trust's legal counsel and professional advisers (accountants, auditors, custodians) under a duty of confidentiality; our website hosting and email providers, who process data only on our instructions; and courts, regulators or law-enforcement bodies where the law requires it. Within the Family Portal, a member's requests are visible only to that member and the trustees. Other members cannot see them.</p>

      <h2 id="transfers">U.S.–Nigeria transfers</h2>
      <p>Because the Trust operates in both countries, information you give us may be stored on servers in the United States and accessed by trustees and advisers in Nigeria, or the other way round. When personal data of people in Nigeria is transferred abroad, we do so in line with the NDPA, for example where it is necessary to provide the service you asked for, with your consent, or with appropriate contractual safeguards.</p>

      <h2 id="retention">How long we keep it</h2>
      <ul>
        <li><strong>Inquiries</strong> that do not lead to an engagement: up to 2 years, then deleted.</li>
        <li><strong>Family Portal records</strong>, including requests, responses and documents: for as long as the Trust exists, plus any period required by trust, tax or estate law, because they form part of the Trust's administration records.</li>
        <li><strong>Security and email logs:</strong> up to 12 months.</li>
        <li><strong>Deactivated portal accounts:</strong> sign-in details are removed on request. Trust records connected to them are kept as above.</li>
      </ul>

      <h2 id="security">Security</h2>
      <p>Passwords are stored only as secure hashes. Sign-in is limited after repeated failed attempts, and sessions end after inactivity. Portal documents are kept outside the public website and are only released after a permission check. Access to the administration area is limited to named trustees and staff. No system is perfectly secure. If we discover a breach that is likely to put your rights at risk, we will notify you and the relevant authority, including the Nigeria Data Protection Commission where required, as the law requires.</p>

      <h2 id="rights">Your rights</h2>
      <p>Depending on where you live, you may have the right to: be told what we hold about you and get a copy; have it corrected; have it deleted, or its use restricted, where we no longer need it; object to our use of it; withdraw consent; receive it in a portable format; and complain to a regulator. In Nigeria that regulator is the <strong>Nigeria Data Protection Commission</strong>. In the United States, residents of some states, such as California, have similar rights under state law.</p>
      <p>To use any of these rights, contact us using the details below. We will reply within 30 days, and we may need to confirm your identity first. There is no charge.</p>

      <h2 id="children">Children and minors</h2>
      <p>This website is not intended for anyone under 18, and we do not knowingly collect information from children through the public forms. Where a beneficiary is a minor, information about them is handled by the trustees as part of the Trust's records, and any Family Portal access is arranged with a parent or guardian.</p>

      <h2 id="changes">Changes to this policy</h2>
      <p>We may update this policy when our practices or the law change. The date at the top shows when it was last revised. Where a change is significant, we will tell Family Portal members by email or with a notice in the portal.</p>

      <h2 id="contact">Contact us</h2>
      <p>For privacy questions or requests, email <a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a> with "Privacy" in the subject line, or call <?= e(CONTACT_PHONE) ?>. You can also write to the trustees at our <?= e(OFFICE_US) ?> or <?= e(OFFICE_NG) ?>.</p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
