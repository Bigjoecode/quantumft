<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();
$isAdmin = $u['role'] === 'admin';

$fields = [
    'contact_email' => ['Main contact email', 'email', 'Shown in the footer and contact pages.'],
    'contact_phone' => ['Main phone number', 'text', ''],
    'office_us'     => ['U.S. office label', 'text', 'Short label used in the footer, e.g. "New York Office".'],
    'office_ng'     => ['Nigeria office label', 'text', 'e.g. "Lagos, Nigeria Office".'],
];
$mailModes = [
    'log'  => 'Save to a file (testing) – emails are written to data/mail-outbox, nothing is sent',
    'smtp' => 'Send through an SMTP server (recommended when live)',
    'mail' => 'Use the server\'s built-in mail() function',
    'off'  => 'Off – send no emails',
];
$values = load_settings();
$save = static function (array $pairs) use ($pdo): void {
    $st = $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)');
    foreach ($pairs as $k => $v) {
        $st->execute([$k, mb_substr((string) $v, 0, 255)]);
    }
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $form = $_POST['form'] ?? 'contact';
    $errors = [];

    if ($form === 'contact') {
        foreach ($fields as $k => [$label, $type]) {
            $v = post($k);
            if ($v === '') $errors[] = "$label is required.";
            if ($type === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $errors[] = "$label is not a valid email.";
            $values[$k] = $v;
        }
        if (!$errors) {
            $save(array_intersect_key($values, $fields));
            flash('Settings saved.');
            redirect('settings.php');
        }
    } elseif ($form === 'email' && $isAdmin) {
        $mode = array_key_exists(post('mail_mode'), $mailModes) ? post('mail_mode') : 'log';
        $port = (int) post('smtp_port');
        $secure = in_array(post('smtp_secure'), ['tls', 'ssl', 'none'], true) ? post('smtp_secure') : 'tls';
        $host = preg_replace('/[^A-Za-z0-9.\-]/', '', post('smtp_host'));
        $from = post('mail_from');
        $notify = implode(', ', array_filter(preg_split('/[\s,;]+/', post('notify_to')) ?: [], 'strlen'));
        foreach (preg_split('/,\s*/', $notify) as $a) {
            if ($a !== '' && !filter_var($a, FILTER_VALIDATE_EMAIL)) $errors[] = "\"$a\" is not a valid email address.";
        }
        if ($from !== '' && !filter_var($from, FILTER_VALIDATE_EMAIL)) $errors[] = 'The "From" address is not a valid email.';
        if ($mode === 'smtp' && ($host === '' || $port < 1 || $port > 65535)) $errors[] = 'SMTP needs a server name and a port (usually 587 or 465).';
        $pairs = [
            'mail_mode' => $mode, 'smtp_host' => $host, 'smtp_port' => $port ?: 587, 'smtp_secure' => $secure,
            'smtp_user' => post('smtp_user'), 'mail_from' => $from, 'mail_from_name' => post('mail_from_name'), 'notify_to' => $notify,
        ];
        if (($_POST['smtp_pass'] ?? '') !== '') {
            $pairs['smtp_pass'] = (string) $_POST['smtp_pass'];
        } elseif (!empty($_POST['clear_pass'])) {
            $pairs['smtp_pass'] = '';
        }
        if (!$errors) {
            $save($pairs);
            flash('Email settings saved.');
            redirect('settings.php#email');
        }
        $values = array_merge($values, $pairs);
    } elseif ($form === 'security' && $isAdmin) {
        $save(['require_2fa' => empty($_POST['require_2fa']) ? '0' : '1']);
        flash(empty($_POST['require_2fa']) ? 'Two-factor sign-in is now optional.' : 'Two-factor sign-in is now required. Staff without it will be asked to set it up the next time they open the admin.');
        redirect('settings.php#security');
    } elseif ($form === 'test' && $isAdmin) {
        $to = post('test_to');
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid address for the test email.';
        } else {
            [$text, $html] = email_body('Test email', ['This is a test from the ' . SITE_NAME . ' admin panel. If you can read it, email is set up correctly.'], ['Sent by' => $u['name'], 'Time' => date('M j, Y g:ia T')]);
            $mode = mail_settings()['mode'];
            if (send_mail($to, 'Test email from ' . SITE_NAME, $text, $html)) {
                flash($mode === 'log' ? 'Test email saved to data/mail-outbox (file mode – nothing was actually sent).' : ($mode === 'off' ? 'Email is turned off, so nothing was sent.' : "Test email sent to $to."));
            } else {
                $err = $pdo->query("SELECT error FROM mail_log ORDER BY id DESC LIMIT 1")->fetchColumn();
                flash('The test email failed: ' . ($err ?: 'unknown error'), 'err');
            }
            redirect('settings.php#email');
        }
    }
    foreach ($errors as $er) flash($er, 'err');
}

$mail = mail_settings();
$log = $isAdmin ? $pdo->query('SELECT * FROM mail_log ORDER BY id DESC LIMIT 15')->fetchAll() : [];

admin_head('Settings', 'settings', $u);
?>
<section class="panel" style="max-width:760px">
  <div class="panel-head"><h2>Contact details</h2></div>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="form" value="contact">
    <?php foreach ($fields as $k => [$label, $type, $help]): ?>
      <label><?= e($label) ?><?php if ($help): ?> <small><?= e($help) ?></small><?php endif; ?>
        <input name="<?= e($k) ?>" type="<?= e($type) ?>" required value="<?= e($values[$k] ?? '') ?>">
      </label>
    <?php endforeach; ?>
    <button class="btn btn-primary" type="submit">Save settings</button>
  </form>
</section>

<?php if ($isAdmin): ?>
<section class="panel" id="security" style="max-width:760px">
  <div class="panel-head"><h2>Sign-in security</h2></div>
  <?php $no2fa = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE active = 1 AND totp_enabled = 0')->fetchColumn(); ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="form" value="security">
    <label class="checkline"><input type="checkbox" name="require_2fa" value="1"<?= ($values['require_2fa'] ?? '1') === '1' ? ' checked' : '' ?>> Require two-factor sign-in for all staff</label>
    <p class="muted" style="margin:0;font-size:.88rem">Staff without it are sent to My Account to set it up before they can use the admin. <?= $no2fa ? $no2fa . ' active staff account' . ($no2fa === 1 ? ' does' : 's do') . ' not have it yet.' : 'All active staff have it on.' ?></p>
    <button class="btn btn-primary" type="submit">Save</button>
  </form>
</section>

<section class="panel" id="email" style="max-width:760px">
  <div class="panel-head"><h2>Email notifications</h2><span class="muted">Mode: <?= e(ucfirst($mail['mode'])) ?></span></div>
  <p class="muted" style="margin-top:0;font-size:.88rem">Emails go out when: a website inquiry arrives (to staff) · a family member sends a distribution request (to staff) · trustees update a request (to the member) · you email an invitation or reset link · you post an announcement and tick "email the members". Emails never include request details or responses – those stay behind the portal sign-in.</p>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="form" value="email">
    <label>Sending method
      <select name="mail_mode"><?php foreach ($mailModes as $k => $label): ?><option value="<?= e($k) ?>"<?= $mail['mode'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
    </label>
    <label>Notify these staff addresses <small>Separate several with commas.</small>
      <input name="notify_to" value="<?= e($values['notify_to'] ?? $mail['notify_to']) ?>" placeholder="trustees@yourdomain.com">
    </label>
    <div class="grid-2">
      <label>"From" address <small>Use an address on your own domain.</small><input name="mail_from" type="email" value="<?= e($values['mail_from'] ?? '') ?>" placeholder="<?= e(CONTACT_EMAIL) ?>"></label>
      <label>"From" name<input name="mail_from_name" value="<?= e($values['mail_from_name'] ?? '') ?>" placeholder="<?= e(SITE_NAME) ?>"></label>
    </div>
    <fieldset style="border:1px solid var(--line);border-radius:12px;padding:1rem 1rem .4rem;margin:0">
      <legend class="muted" style="padding:0 .4rem;font-size:.85rem">SMTP server <small>(only for "Send through an SMTP server")</small></legend>
      <div class="grid-2">
        <label>Server<input name="smtp_host" value="<?= e($mail['host']) ?>" placeholder="smtp.yourhost.com"></label>
        <label>Port<input name="smtp_port" type="number" min="1" max="65535" value="<?= (int) $mail['port'] ?>"></label>
        <label>Encryption
          <select name="smtp_secure">
            <option value="tls"<?= $mail['secure'] === 'tls' ? ' selected' : '' ?>>STARTTLS (port 587)</option>
            <option value="ssl"<?= $mail['secure'] === 'ssl' ? ' selected' : '' ?>>SSL/TLS (port 465)</option>
            <option value="none"<?= $mail['secure'] === 'none' ? ' selected' : '' ?>>None (not recommended)</option>
          </select>
        </label>
        <label>Username<input name="smtp_user" value="<?= e($mail['user']) ?>" autocomplete="off"></label>
      </div>
      <label>Password <small><?= $mail['pass'] !== '' ? 'A password is saved. Leave blank to keep it.' : 'Not set.' ?></small>
        <input name="smtp_pass" type="password" autocomplete="new-password" value="">
      </label>
      <?php if ($mail['pass'] !== ''): ?><label class="checkline"><input type="checkbox" name="clear_pass" value="1"> Remove the saved password</label><?php endif; ?>
    </fieldset>
    <button class="btn btn-primary" type="submit">Save email settings</button>
  </form>

  <form method="post" class="form" style="margin-top:1.4rem;padding-top:1.2rem;border-top:1px solid var(--line)">
    <?= csrf_field() ?>
    <input type="hidden" name="form" value="test">
    <label>Send a test email to
      <div style="display:flex;gap:.5rem"><input name="test_to" type="email" required value="<?= e($u['email']) ?>"><button class="btn" type="submit">Send test</button></div>
    </label>
  </form>
</section>

<section class="panel" style="max-width:760px">
  <div class="panel-head"><h2>Recent emails</h2><span class="muted">Last 15</span></div>
  <?php if (!$log): ?><p class="empty">No emails yet.</p><?php else: ?>
  <table class="tbl">
    <thead><tr><th>When</th><th>To</th><th>Subject</th><th>Result</th></tr></thead>
    <tbody>
    <?php foreach ($log as $l):
        $cls = ['sent' => 'badge-closed', 'saved' => 'badge-contacted', 'failed' => 'badge-spam', 'skipped' => 'badge-new'][$l['status']] ?? ''; ?>
      <tr>
        <td><small><?= e(date('M j, g:ia', strtotime($l['created_at']))) ?></small></td>
        <td><small><?= e($l['recipient']) ?></small></td>
        <td><?= e($l['subject']) ?></td>
        <td><span class="badge <?= $cls ?>"><?= e(ucfirst($l['status'])) ?></span><?php if ($l['status'] === 'failed' && $l['error']): ?><br><small class="muted"><?= e(mb_strimwidth($l['error'], 0, 140, '…')) ?></small><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
<?php endif; ?>
<?php admin_foot();
