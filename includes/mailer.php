<?php
/**
 * Minimal mailer (no dependencies).
 * Modes (Admin → Settings → Email):
 *   log  – save each email as a .eml file in data/mail-outbox (default; for local testing)
 *   smtp – send through an SMTP server (TLS/SSL + AUTH LOGIN)
 *   mail – PHP's built-in mail()
 *   off  – don't send
 * Sending never throws: failures are logged and the page carries on.
 */

const MAIL_OUTBOX = __DIR__ . '/../data/mail-outbox';

function mail_settings(): array
{
    static $s = null;
    if ($s === null) {
        $all = load_settings();
        $s = [
            'mode'      => in_array($all['mail_mode'] ?? '', ['log', 'smtp', 'mail', 'off'], true) ? $all['mail_mode'] : 'log',
            'host'      => $all['smtp_host'] ?? '',
            'port'      => (int) (($all['smtp_port'] ?? '') ?: 587),
            'secure'    => in_array($all['smtp_secure'] ?? '', ['tls', 'ssl', 'none'], true) ? $all['smtp_secure'] : 'tls',
            'user'      => $all['smtp_user'] ?? '',
            'pass'      => $all['smtp_pass'] ?? '',
            'from'      => ($all['mail_from'] ?? '') ?: CONTACT_EMAIL,
            'from_name' => ($all['mail_from_name'] ?? '') ?: SITE_NAME,
            'notify_to' => ($all['notify_to'] ?? '') ?: CONTACT_EMAIL,
        ];
    }
    return $s;
}

/** Staff addresses that receive notifications. */
function staff_recipients(): array
{
    $list = preg_split('/[\s,;]+/', mail_settings()['notify_to']) ?: [];
    return array_values(array_unique(array_filter($list, static fn($a) => filter_var($a, FILTER_VALIDATE_EMAIL))));
}

function mail_log(string $to, string $subject, string $mode, string $status, string $error = ''): void
{
    if (!db_ready()) {
        return;
    }
    try {
        db()->prepare('INSERT INTO mail_log (recipient, subject, mode, status, error) VALUES (?,?,?,?,?)')
            ->execute([mb_substr($to, 0, 500), mb_substr($subject, 0, 255), $mode, $status, mb_substr($error, 0, 500)]);
    } catch (PDOException $e) {
        // ignore
    }
}

function mime_header(string $s): string
{
    return preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
}

function clean_header(string $s): string
{
    return trim(str_replace(["\r", "\n"], ' ', $s));
}

/**
 * Send one email. $to may be a single address or a list (sent individually so recipients don't see each other).
 * Returns true if every message was sent/saved.
 */
function send_mail(string|array $to, string $subject, string $text, ?string $html = null, ?string $replyTo = null): bool
{
    $ok = true;
    foreach ((array) $to as $addr) {
        $ok = send_one_mail((string) $addr, $subject, $text, $html, $replyTo) && $ok;
    }
    return $ok;
}

function send_one_mail(string $to, string $subject, string $text, ?string $html, ?string $replyTo): bool
{
    $cfg = mail_settings();
    $subject = clean_header($subject);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        mail_log($to, $subject, $cfg['mode'], 'failed', 'Invalid recipient address');
        return false;
    }
    if ($cfg['mode'] === 'off') {
        mail_log($to, $subject, 'off', 'skipped', 'Email sending is turned off');
        return true;
    }

    $from = filter_var($cfg['from'], FILTER_VALIDATE_EMAIL) ? $cfg['from'] : CONTACT_EMAIL;
    $domain = substr(strrchr($from, '@') ?: '@localhost', 1);
    $boundary = 'qft_' . bin2hex(random_bytes(8));
    $headers = [
        'Date: ' . date('r'),
        'From: ' . mime_header(clean_header($cfg['from_name'])) . ' <' . $from . '>',
        'To: <' . $to . '>',
        'Subject: ' . mime_header($subject),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
        'MIME-Version: 1.0',
        'Auto-Submitted: auto-generated',
    ];
    if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers[] = 'Reply-To: <' . $replyTo . '>';
    }
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    if ($html) {
        $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
        $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
              . chunk_split(base64_encode($text))
              . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
              . chunk_split(base64_encode($html))
              . "--$boundary--\r\n";
    } else {
        $headers[] = 'Content-Type: text/plain; charset=UTF-8';
        $headers[] = 'Content-Transfer-Encoding: base64';
        $body = chunk_split(base64_encode($text));
    }

    try {
        switch ($cfg['mode']) {
            case 'log':
                if (!is_dir(MAIL_OUTBOX) && !mkdir(MAIL_OUTBOX, 0750, true)) {
                    throw new RuntimeException('Cannot create data/mail-outbox');
                }
                $file = MAIL_OUTBOX . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.eml';
                file_put_contents($file, implode("\r\n", $headers) . "\r\n\r\n" . $body);
                mail_log($to, $subject, 'log', 'saved', basename($file));
                return true;

            case 'mail':
                $hdr = array_filter($headers, static fn($h) => !preg_match('/^(To|Subject):/', $h));
                if (!mail($to, mime_header($subject), $body, implode("\r\n", $hdr), '-f' . $from)) {
                    throw new RuntimeException('mail() returned false');
                }
                mail_log($to, $subject, 'mail', 'sent');
                return true;

            case 'smtp':
                smtp_send($cfg, $from, $to, implode("\r\n", $headers) . "\r\n\r\n" . $body);
                mail_log($to, $subject, 'smtp', 'sent');
                return true;
        }
    } catch (Throwable $e) {
        mail_log($to, $subject, $cfg['mode'], 'failed', $e->getMessage());
        return false;
    }
    return false;
}

function smtp_send(array $cfg, string $from, string $to, string $message): void
{
    if ($cfg['host'] === '') {
        throw new RuntimeException('SMTP host is not set');
    }
    $remote = ($cfg['secure'] === 'ssl' ? 'ssl://' : 'tcp://') . $cfg['host'] . ':' . ($cfg['port'] ?: 587);
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        throw new RuntimeException("Could not connect to {$cfg['host']}: $errstr ($errno)");
    }
    stream_set_timeout($fp, 15);

    $read = static function () use ($fp): array {
        $data = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return [(int) substr($data, 0, 3), trim($data)];
    };
    $cmd = static function (string $c, array $expect, ?string $label = null) use ($fp, $read): string {
        fwrite($fp, $c . "\r\n");
        [$code, $resp] = $read();
        if (!in_array($code, $expect, true)) {
            $shown = $label ?? (strlen($c) > 80 ? substr($c, 0, 20) . "…" : $c);
            throw new RuntimeException("SMTP error after \"$shown\": $resp");
        }
        return $resp;
    };

    try {
        [$code, $resp] = $read();
        if ($code !== 220) {
            throw new RuntimeException("SMTP greeting failed: $resp");
        }
        $ehloHost = preg_replace('/[^A-Za-z0-9.\-]/', '', $_SERVER['SERVER_NAME'] ?? 'localhost') ?: 'localhost';
        $ehlo = $cmd("EHLO $ehloHost", [250]);
        if ($cfg['secure'] === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('Could not start TLS encryption');
            }
            $ehlo = $cmd("EHLO $ehloHost", [250]);
        }
        if ($cfg['user'] !== '') {
            $cmd('AUTH LOGIN', [334]);
            $cmd(base64_encode($cfg['user']), [334], 'username');
            $cmd(base64_encode($cfg['pass']), [235], 'password');
        }
        $cmd("MAIL FROM:<$from>", [250]);
        $cmd("RCPT TO:<$to>", [250, 251]);
        $cmd('DATA', [354]);
        $data = preg_replace('/^\./m', '..', str_replace(["\r\n", "\r", "\n"], ["\n", "\n", "\r\n"], $message));
        $cmd($data . "\r\n.", [250], 'message body');
        $cmd('QUIT', [221]);
    } finally {
        fclose($fp);
    }
}

/* --------------------------------------------------------------------------
   Email templates
   -------------------------------------------------------------------------- */

function absolute_url(string $path): string
{
    if (SITE_URL !== '') {
        return rtrim(SITE_URL, '/') . base_url($path);
    }
    // Local/dev fallback. When live, set SITE_URL so a forged Host header can't change email links.
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = preg_replace('/[^A-Za-z0-9.:\-\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
    return $scheme . '://' . $host . base_url($path);
}

/**
 * Build a branded email. $rows = [label => value] details table. Returns [text, html].
 */
function email_body(string $heading, array $paras, array $rows = [], ?array $button = null, string $footer = ''): array
{
    $text = $heading . "\n\n" . implode("\n\n", $paras);
    if ($rows) {
        $text .= "\n";
        foreach ($rows as $k => $v) {
            $text .= "\n$k: $v";
        }
    }
    if ($button) {
        $text .= "\n\n{$button[0]}: {$button[1]}";
    }
    $footer = $footer ?: 'This is an automated message from ' . SITE_NAME . '.';
    $text .= "\n\n--\n" . $footer;

    $h = static fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    $html = '<!DOCTYPE html><html><body style="margin:0;background:#f4f2ee;padding:32px 12px;font-family:Arial,Helvetica,sans-serif;color:#1c1c1f">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center">'
        . '<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e7e2d8">'
        . '<tr><td style="background:#0b0b0c;padding:20px 28px;color:#f0c98a;font-size:15px;font-weight:bold;letter-spacing:.3px">' . $h(SITE_NAME) . '</td></tr>'
        . '<tr><td style="padding:28px">'
        . '<h1 style="margin:0 0 14px;font-size:21px;line-height:1.3;color:#0b0b0c">' . $h($heading) . '</h1>';
    foreach ($paras as $p) {
        $html .= '<p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#3f3f46">' . nl2br($h($p)) . '</p>';
    }
    if ($rows) {
        $html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:8px 0 18px;border-collapse:collapse">';
        foreach ($rows as $k => $v) {
            $html .= '<tr><td style="padding:8px 0;border-top:1px solid #eee;font-size:13px;color:#71717a;width:38%;vertical-align:top">' . $h($k) . '</td>'
                   . '<td style="padding:8px 0;border-top:1px solid #eee;font-size:14px;color:#18181b">' . nl2br($h($v)) . '</td></tr>';
        }
        $html .= '</table>';
    }
    if ($button) {
        $html .= '<p style="margin:22px 0 6px"><a href="' . $h($button[1]) . '" style="display:inline-block;background:#0b0b0c;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:12px 22px;border-radius:999px">' . $h($button[0]) . '</a></p>';
    }
    $html .= '</td></tr><tr><td style="padding:16px 28px 22px;font-size:12px;line-height:1.5;color:#a1a1aa;border-top:1px solid #f0ede6">' . $h($footer) . '</td></tr>'
        . '</table></td></tr></table></body></html>';
    return [$text, $html];
}

/* --------------------------------------------------------------------------
   Notifications
   -------------------------------------------------------------------------- */

/** Staff: a new contact / consultation inquiry arrived. */
function notify_new_inquiry(array $r): void
{
    $to = staff_recipients();
    if (!$to) {
        return;
    }
    [$text, $html] = email_body(
        'New inquiry: ' . ($r['department'] ?? 'Website'),
        ['A new inquiry was submitted on the website.'],
        array_filter([
            'From'     => trim(($r['name'] ?? '') . ' <' . ($r['email'] ?? '') . '>'),
            'Phone'    => $r['phone'] ?? '',
            'Location' => $r['country'] ?? '',
            'Topic'    => $r['topic'] ?? '',
            'Message'  => mb_strimwidth((string) ($r['message'] ?? ''), 0, 1500, '…'),
        ], static fn($v) => $v !== '' && $v !== ' <>'),
        ['Open the inquiry inbox', absolute_url('admin/inquiries.php')],
        'You receive this because your address is listed under Admin → Settings → Email → Notify.'
    );
    send_mail($to, 'New inquiry: ' . ($r['department'] ?? 'Website') . ' – ' . ($r['name'] ?? ''), $text, $html, $r['email'] ?? null);
}

/** Staff: a family member submitted a distribution request. Keeps details out of email; staff read them in the admin. */
function notify_new_request(array $member, int $requestId, string $purposeLabel, string $amountLabel): void
{
    $to = staff_recipients();
    if (!$to) {
        return;
    }
    [$text, $html] = email_body(
        'New distribution request',
        [$member['name'] . ' has sent a distribution request through the Family Portal.'],
        ['Member' => $member['name'] . ($member['relationship'] ? ' (' . $member['relationship'] . ')' : ''), 'Purpose' => $purposeLabel, 'Amount' => $amountLabel, 'Reference' => '#' . $requestId],
        ['Review the request', absolute_url('admin/request.php?id=' . $requestId)],
        'For privacy, the full request is only shown after signing in to the admin.'
    );
    send_mail($to, 'Family Portal: new request #' . $requestId . ' from ' . $member['name'], $text, $html);
}

/** Member: trustees changed the status of their request (response text stays in the portal). */
function notify_request_update(string $email, string $name, int $requestId, string $statusLabel): bool
{
    if (mail_settings()['mode'] === 'off') {
        return false;
    }
    [$text, $html] = email_body(
        'Your request has been updated',
        ['Hello ' . explode(' ', $name)[0] . ',', 'The trustees have updated your distribution request #' . $requestId . '. Its status is now: ' . $statusLabel . '.', 'Sign in to the Family Portal to read the trustees\' response.'],
        [],
        ['Sign in to the Family Portal', absolute_url('portal/requests.php')],
        'Private and confidential. For members of ' . SITE_NAME . ' only.'
    );
    return send_mail($email, 'Your request #' . $requestId . ' – ' . $statusLabel, $text, $html);
}

/** Member: invitation / password-reset link. */
function notify_invite(string $email, string $name, string $link, bool $reset): bool
{
    if (mail_settings()['mode'] === 'off') {
        return false;
    }
    [$text, $html] = email_body(
        $reset ? 'Set a new Family Portal password' : 'You are invited to the Family Portal',
        [
            'Hello ' . explode(' ', $name)[0] . ',',
            $reset
                ? 'A trustee has sent you a link to set a new password for the ' . SITE_NAME . ' Family Portal.'
                : 'The trustees of the ' . SITE_NAME . ' have invited you to the Family Portal, a private space for trust documents, family news, meetings and distribution requests.',
            'The link works once and expires in ' . INVITE_DAYS . ' days. If you were not expecting this email, you can ignore it.',
        ],
        [],
        [$reset ? 'Set my password' : 'Create my account', $link],
        'Private and confidential. Never share this link.'
    );
    return send_mail($email, $reset ? 'Your Family Portal password link' : 'Your invitation to the Family Portal', $text, $html);
}

/** Members: a new announcement / meeting was posted. Returns number of emails attempted. */
function notify_announcement(string $title, string $kind, string $visibility, ?string $meetingAt): int
{
    $sql = "SELECT name, email FROM members WHERE active = 1 AND password_hash IS NOT NULL"
         . ($visibility === 'trustees' ? " AND role IN ('trustee','protector')" : '');
    $members = db()->query($sql)->fetchAll();
    $rows = $kind === 'meeting' && $meetingAt ? ['When' => date('l, F j, Y \a\t g:ia', strtotime($meetingAt))] : [];
    foreach ($members as $mb) {
        [$text, $html] = email_body(
            $kind === 'meeting' ? 'Family meeting: ' . $title : 'New from the trustees: ' . $title,
            ['Hello ' . explode(' ', $mb['name'])[0] . ',', 'There is a new ' . ($kind === 'meeting' ? 'family meeting notice' : 'announcement') . ' in the Family Portal.'],
            $rows,
            ['Read it in the Family Portal', absolute_url('portal/announcements.php')],
            'Private and confidential. For members of ' . SITE_NAME . ' only.'
        );
        send_mail($mb['email'], ($kind === 'meeting' ? 'Family meeting: ' : 'Family Portal: ') . $title, $text, $html);
    }
    return count($members);
}
