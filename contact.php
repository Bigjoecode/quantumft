<?php
require __DIR__ . '/includes/config.php';
require __DIR__ . '/includes/inquiry.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && (string) ($_GET['channel'] ?? '') === 'whatsapp') {
    header('Location: ' . support_whatsapp_url('Hello, I would like to speak with a trustee.'), true, 302);
    exit;
}

$depts = [
    'trust'  => ['Family Trust',   'Speak With a Trustee',  'Talk confidentially with a trustee about forming a family trust, adding assets or planning for beneficiaries.'],
    'crypto' => ['Digital Assets', 'Request a Briefing',    'Request a briefing on custody, investment policy and inheritance planning for your digital assets.'],
];
$dept = (string) ($_POST['dept'] ?? $_GET['dept'] ?? 'trust');
if ($dept === 'legal') { // legal inquiries have their own consultation page
    header('Location: ' . base_url('legal/consultation.php'), true, 302);
    exit;
}
if (!isset($depts[$dept])) {
    $dept = 'trust';
}

$errors = [];
$sent   = false;
$old    = ['name' => '', 'email' => '', 'phone' => '', 'country' => '', 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) {
        $old[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please submit the form again.';
    }
    if (!empty($_POST['website'])) { // honeypot
        $errors[] = 'Submission rejected.';
    }
    if ($old['name'] === '' || mb_strlen($old['name']) > 120)          $errors[] = 'Please enter your name.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL))           $errors[] = 'Please enter a valid email address.';
    if (mb_strlen($old['phone']) > 40)                               $errors[] = 'Phone number is too long.';
    if (!in_array($old['country'], ['United States', 'Other'], true)) $errors[] = 'Please choose your country.';
    if (mb_strlen($old['message']) < 10 || mb_strlen($old['message']) > 4000) $errors[] = 'Please write a short message (10–4000 characters).';
    if (empty($_POST['consent']))                                    $errors[] = 'Please confirm you have read the notice.';

    if (!$errors) {
        if (save_inquiry(['department' => $depts[$dept][0]] + $old)) {
            $sent = true;
            csrf_rotate();
            $old = array_map(static fn() => '', $old);
        } else {
            $errors[] = 'We could not save your message right now. Please email us directly.';
        }
    }
}

$site = $dept;
$active = 'contact';
$pageTitle = $depts[$dept][1];
$pageDesc = $depts[$dept][2];
require __DIR__ . '/includes/header.php';
?>

<section class="hero page-hero">
  <div class="container">
    <span class="eyebrow"><?= e($depts[$dept][0]) ?></span>
    <h1><?= e($depts[$dept][1]) ?></h1>
    <p class="lead"><?= e($depts[$dept][2]) ?></p>
  </div>
</section>

<section class="section section-alt" style="padding-top:4rem">
  <div class="container split split-top">
    <div class="card reveal is-in" style="padding:clamp(1.5rem,4vw,2.5rem)">
      <?php if ($sent): ?>
        <div class="alert alert-ok"><strong>Thank you.</strong> Your message has been received in confidence. A member of our <?= e($depts[$dept][0]) ?> team will reply within two business days.</div>
      <?php endif; ?>
      <?php if ($errors): ?>
        <div class="alert alert-err"><strong>Please check the form:</strong><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
      <?php endif; ?>

      <form class="form" method="post" action="<?= e(base_url('contact.php')) ?>" novalidate>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

        <div class="field">
          <label for="dept">I'd like to speak with</label>
          <select id="dept" name="dept">
            <?php foreach ($depts as $k => $d): ?>
              <option value="<?= e($k) ?>"<?= $k === $dept ? ' selected' : '' ?>><?= e($d[0]) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <div class="field"><label for="name">Full name</label><input id="name" name="name" required maxlength="120" autocomplete="name" value="<?= e($old['name']) ?>"></div>
          <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" required autocomplete="email" value="<?= e($old['email']) ?>"></div>
        </div>
        <div class="form-row">
          <div class="field"><label for="phone">Phone <span>(optional)</span></label><input id="phone" name="phone" maxlength="40" autocomplete="tel" value="<?= e($old['phone']) ?>"></div>
          <div class="field">
            <label for="country">Country of residence</label>
            <select id="country" name="country" required>
              <option value="">Select…</option>
              <?php foreach (['United States', 'Other'] as $c): ?>
                <option<?= $old['country'] === $c ? ' selected' : '' ?>><?= e($c) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="field"><label for="message">How can we help?</label><textarea id="message" name="message" required maxlength="4000" placeholder="Tell us briefly about your family, the assets involved and what you hope to achieve. Please don't include account numbers, passwords or wallet keys."><?= e($old['message']) ?></textarea></div>
        <label class="check"><input type="checkbox" name="consent" value="1"> <span>I understand that sending this form does not create a fiduciary or advisory relationship, and that I should not send confidential account details, private keys or seed phrases. I have read the <a href="<?= e(base_url('privacy.php')) ?>" target="_blank">Privacy Policy</a>.</span></label>
        <div><button class="btn btn-primary" type="submit">Send Message <?= icon('arrow') ?></button></div>
      </form>
    </div>

    <div class="reveal is-in">
      <h2 style="font-size:2rem">Other ways to reach us</h2>
      <ul class="ticks" style="margin:1.2rem 0 2rem">
        <li><span><strong>Email:</strong> <a class="accent" href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= e(CONTACT_EMAIL) ?></a></span></li>
        <li><span><strong>WhatsApp support:</strong> <a class="accent" href="<?= e(support_whatsapp_url('Hello, I would like to speak with a trustee.')) ?>" target="_blank" rel="noopener noreferrer"><?= e(SUPPORT_WHATSAPP_DISPLAY) ?></a></span></li>
        <li><span><strong>Office:</strong> <?= e(OFFICE_US) ?></span></li>
      </ul>
      <div class="callout">
        <?= icon('lock') ?>
        <p><strong>Security notice:</strong> We will never ask for your seed phrase or private keys, by email, phone or any other way. Anyone who does is not us.</p>
      </div>
      <div class="grid" style="margin-top:1.5rem">
        <a class="card card-link portal p-trust" href="<?= e(base_url('beneficiaries.php')) ?>"><div class="portal-tag">Before you meet</div><h3>Considering beneficiaries</h3><p>Read the questions we'll talk through together.</p></a>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
