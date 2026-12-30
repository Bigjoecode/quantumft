<?php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/legal-parts.php';
require __DIR__ . '/../includes/inquiry.php';

$jurisdictions = ['United States', 'Multiple U.S. states', 'Other'];
$contactPrefs  = ['Email', 'Phone call', 'Video call', 'In-person meeting'];

$old = [
    'first_name' => '', 'last_name' => '', 'email' => '', 'phone' => '',
    'area' => (string) ($_GET['area'] ?? ''), 'jurisdiction' => '', 'pref' => 'Email', 'message' => '',
];
$errors = [];
$sent   = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) {
        $old[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    if (!csrf_valid())                                         $errors[] = 'Your session expired. Please submit the form again.';
    if (!empty($_POST['website']))                             $errors[] = 'Submission rejected.';
    if ($old['first_name'] === '' || mb_strlen($old['first_name']) > 60) $errors[] = 'Please enter your first name.';
    if ($old['last_name'] === '' || mb_strlen($old['last_name']) > 60)   $errors[] = 'Please enter your last name.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL))     $errors[] = 'Please enter a valid email address.';
    if (mb_strlen($old['phone']) > 40)                         $errors[] = 'Phone number is too long.';
    if (!isset($PRACTICE_AREAS[$old['area']]) && $old['area'] !== 'other') $errors[] = 'Please choose how we can help.';
    if (!in_array($old['jurisdiction'], $jurisdictions, true)) $errors[] = 'Please choose where your assets or family are located.';
    if (!in_array($old['pref'], $contactPrefs, true))          $errors[] = 'Please choose how you would like to be contacted.';
    if (mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 4000) $errors[] = 'Please describe your situation (10–4000 characters).';
    if (empty($_POST['consent']))                              $errors[] = 'Please confirm you have read the notice.';

    if (!$errors) {
        $topic = ($PRACTICE_AREAS[$old['area']][1] ?? 'Other') . ' · prefers ' . $old['pref'];
        if (save_inquiry([
            'department' => 'Legal – Free Consultation',
            'name'       => $old['first_name'] . ' ' . $old['last_name'],
            'email'      => $old['email'],
            'phone'      => $old['phone'],
            'country'    => $old['jurisdiction'],
            'topic'      => $topic,
            'message'    => $old['message'],
        ])) {
            $sent = true;
            csrf_rotate();
            $old = array_map(static fn() => '', $old);
            $old['pref'] = 'Email';
        } else {
            $errors[] = 'We could not save your request right now. Please email us directly.';
        }
    }
}

$site = 'legal';
$active = 'consult';
$pageTitle = 'Free Consultation';
$pageDesc = 'Request a free, confidential consultation with a QFT Legal trust and estate attorney.';
require __DIR__ . '/../includes/header.php';
?>

<section class="hero page-hero legal-band">
  <div class="container">
    <div class="crumbs"><a href="<?= e(base_url('legal/index.php')) ?>">Home</a> / Free Consultation</div>
    <span class="eyebrow">Free, Confidential Consultation</span>
    <h1>Let's talk about <em style="font-style:italic">your family's plan</em></h1>
    <p class="lead">Tell us a little about your situation. An attorney will review it and contact you, usually within one business day.</p>
  </div>
</section>

<section class="section">
  <div class="container split split-top">
    <div class="card" style="padding:clamp(1.5rem,4vw,2.5rem)">
      <?php if ($sent): ?>
        <div class="alert alert-ok"><strong>Thank you. Your request has been received.</strong> An attorney will review it and contact you, usually within one business day.</div>
      <?php endif; ?>
      <?php if ($errors): ?>
        <div class="alert alert-err"><strong>Please check the form:</strong><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>

      <form class="form" method="post" action="<?= e(base_url('legal/consultation.php')) ?>" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

        <div class="form-row">
          <div class="field"><label for="first_name">First name</label><input id="first_name" name="first_name" required maxlength="60" autocomplete="given-name" value="<?= e($old['first_name']) ?>"></div>
          <div class="field"><label for="last_name">Last name</label><input id="last_name" name="last_name" required maxlength="60" autocomplete="family-name" value="<?= e($old['last_name']) ?>"></div>
        </div>
        <div class="form-row">
          <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" required autocomplete="email" value="<?= e($old['email']) ?>"></div>
          <div class="field"><label for="phone">Phone <span>(optional)</span></label><input id="phone" name="phone" maxlength="40" autocomplete="tel" value="<?= e($old['phone']) ?>"></div>
        </div>
        <div class="field">
          <label for="area">How can we help?</label>
          <select id="area" name="area" required>
            <option value="">Select a practice area…</option>
            <?php foreach ($PRACTICE_AREAS as $id => [, $title]): ?>
              <option value="<?= e($id) ?>"<?= $old['area'] === $id ? ' selected' : '' ?>><?= e($title) ?></option>
            <?php endforeach; ?>
            <option value="other"<?= $old['area'] === 'other' ? ' selected' : '' ?>>Something else / not sure</option>
          </select>
        </div>
        <div class="form-row">
          <div class="field">
            <label for="jurisdiction">Where are your family or assets?</label>
            <select id="jurisdiction" name="jurisdiction" required>
              <option value="">Select…</option>
              <?php foreach ($jurisdictions as $j): ?><option<?= $old['jurisdiction'] === $j ? ' selected' : '' ?>><?= e($j) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="pref">Preferred contact</label>
            <select id="pref" name="pref">
              <?php foreach ($contactPrefs as $p): ?><option<?= $old['pref'] === $p ? ' selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="field"><label for="message">Tell us about your situation</label><textarea id="message" name="message" required maxlength="4000" placeholder="For example: the assets involved (property, companies, investments, digital assets), where they are, and what you'd like the trust to achieve for your family."><?= e($old['message']) ?></textarea></div>
        <label class="check"><input type="checkbox" name="consent" value="1"> <span>I understand that submitting this form does not create an attorney–client relationship, and that I should not send confidential information until an engagement is confirmed. I have read the <a href="<?= e(base_url('privacy.php')) ?>" target="_blank">Privacy Policy</a>.</span></label>
        <div><button class="btn btn-primary" type="submit">Request Free Consultation <?= icon('arrow') ?></button></div>
      </form>
    </div>

    <div>
      <h2 style="font-size:2rem">What happens next</h2>
      <div class="steps four" style="grid-template-columns:1fr;margin-top:1rem">
        <div class="step" style="padding:1.2rem 0 1.2rem"><h3>We review your request</h3><p>An attorney reads your note and checks for conflicts of interest.</p></div>
        <div class="step" style="padding:1.2rem 0 1.2rem"><h3>We contact you</h3><p>Usually within one business day, by your preferred method.</p></div>
        <div class="step" style="padding:1.2rem 0 1.2rem"><h3>Free consultation</h3><p>A confidential conversation about your options. No obligation.</p></div>
      </div>
      <div class="card" style="margin-top:1.5rem">
        <h3>Prefer to call or email?</h3>
        <ul class="ticks">
          <li><span><strong>WhatsApp support:</strong> <a class="accent" href="<?= e(support_whatsapp_url('Hello, I would like to discuss a legal consultation.')) ?>" target="_blank" rel="noopener noreferrer"><?= e(SUPPORT_WHATSAPP_DISPLAY) ?></a></span></li>
          <li><span><strong>Email:</strong> <a class="accent" href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a></span></li>
          <li><span><strong>Office:</strong> <a class="accent" href="<?= e(base_url('legal/offices.php')) ?>">United States</a></span></li>
        </ul>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
