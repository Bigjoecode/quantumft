</main>

<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <a class="logo" href="<?= e(base_url('index.php')) ?>">
          <span class="logo-mark"><?= icon('bank') ?></span>
          <span class="logo-text"><strong>Quantum Family Trust</strong><small>Est. for generations</small></span>
        </a>
        <p>A private family trust that holds and protects property, investments, business interests and digital assets for present and future generations of the family.</p>
        <ul class="footer-contact">
          <li><?= icon('mail', 'ic ic-sm') ?><a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a></li>
          <li><?= icon('phone', 'ic ic-sm') ?><a href="<?= e(support_whatsapp_url('Hello, I need support from Quantum Family Trust.')) ?>" target="_blank" rel="noopener noreferrer"><?= e(SUPPORT_WHATSAPP_DISPLAY) ?> · WhatsApp</a></li>
          <li><?= icon('pin', 'ic ic-sm') ?><span><?= e(OFFICE_US) ?></span></li>
        </ul>
      </div>

      <div>
        <h4 class="ft-trust">Family Trust</h4>
        <a href="<?= e(base_url('about.php')) ?>">About the Trust</a>
        <a href="<?= e(base_url('structure.php')) ?>">Trust Structure</a>
        <a href="<?= e(base_url('beneficiaries.php')) ?>">Considering Beneficiaries</a>
        <a href="<?= e(base_url('contact.php?channel=whatsapp')) ?>">Speak With a Trustee on WhatsApp</a>
        <a href="<?= e(base_url('portal/login.php')) ?>">Family Portal sign-in</a>
        <a href="<?= e(base_url('privacy.php')) ?>">Privacy Policy</a>
      </div>
      <div>
        <h4 class="ft-legal">Legal Counsel</h4>
        <a href="<?= e(base_url('legal/attorneys.php')) ?>">Our Attorneys</a>
        <a href="<?= e(base_url('legal/practice-areas.php')) ?>">Practice Areas</a>
        <a href="<?= e(base_url('legal/news.php')) ?>">Legal News</a>
        <a href="<?= e(base_url('legal/offices.php')) ?>">Offices</a>
        <a href="<?= e(base_url('legal/consultation.php')) ?>">Free Consultation</a>
      </div>
      <div>
        <h4 class="ft-crypto">Crypto Custody</h4>
        <a href="<?= e(base_url('digital-assets/index.php')) ?>">Overview</a>
        <a href="<?= e(base_url('digital-assets/index.php#policy')) ?>">Investment Policy</a>
        <a href="<?= e(base_url('digital-assets/custody.php')) ?>">Custody &amp; Security</a>
        <a href="<?= e(base_url('contact.php?dept=crypto')) ?>">Request a Briefing</a>
      </div>
      <div>
        <h4>Digital Assets</h4>
        <a href="<?= e(base_url('digital/index.html')) ?>">QFS Blockledger</a>
        <a href="<?= e(base_url('digital/about.html')) ?>">About</a>
        <a href="<?= e(base_url('digital/branches.html')) ?>">Branches</a>
        <a href="<?= e(base_url('digital/faq.html')) ?>">FAQ</a>
        <a href="<?= e(base_url('digital/user/login.html')) ?>">Sign in</a>
      </div>
    </div>

    <div class="footer-wordmark" aria-hidden="true"><?= ($site ?? "trust") === "legal" ? "qft legal" : (($site ?? "trust") === "crypto" ? "qft digital" : "quantum trust") ?></div>

    <div class="footer-legal">
      <p class="footer-copy">&copy; <?= date('Y') ?> Quantum Family Trust. All rights reserved. · <a href="<?= e(base_url('privacy.php')) ?>">Privacy Policy</a></p>
    </div>
  </div>
</footer>

<a class="qft-whatsapp-chat" href="<?= e(support_whatsapp_url('Hello, I need support from Quantum Family Trust.')) ?>" target="_blank" rel="noopener noreferrer" aria-label="Chat with support on WhatsApp">
  <span class="qft-whatsapp-chat__icon" aria-hidden="true">&#9993;</span>
  <span class="qft-whatsapp-chat__copy"><strong>WhatsApp support</strong><small><?= e(SUPPORT_WHATSAPP_DISPLAY) ?></small></span>
</a>

<script src="<?= e(base_url('assets/js/main.js')) ?>"></script>
</body>
</html>
