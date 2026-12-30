<?php
/** Family Portal bootstrap: member auth + layout. */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/inquiry.php';
require_once __DIR__ . '/../includes/portal-common.php';

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

const PORTAL_IDLE_SECONDS = 1800;
const PORTAL_MAX_FAILS    = 8;

function portal_url(string $p = ''): string
{
    return base_url('portal/' . ltrim($p, '/'));
}

function portal_redirect(string $p): never
{
    header('Location: ' . portal_url($p));
    exit;
}

function pflash(string $msg, string $type = 'ok'): void
{
    $_SESSION['pflash'][] = [$type, $msg];
}

function current_member(): ?array
{
    static $m = false;
    if ($m !== false) {
        return $m;
    }
    $m = null;
    if (!empty($_SESSION['member_id']) && db_ready()) {
        ensure_schema();
        $st = db()->prepare('SELECT id, name, email, relationship, role FROM members WHERE id = ? AND active = 1 AND password_hash IS NOT NULL');
        $st->execute([$_SESSION['member_id']]);
        $m = $st->fetch() ?: null;
    }
    return $m;
}

function require_member(): array
{
    if (!db_ready()) {
        http_response_code(503);
        exit('The family portal is not available yet.');
    }
    ensure_schema();
    $seen = $_SESSION['member_seen'] ?? 0;
    if (!empty($_SESSION['member_id']) && $seen && time() - $seen > PORTAL_IDLE_SECONDS) {
        unset($_SESSION['member_id'], $_SESSION['member_seen']);
        pflash('You were signed out after 30 minutes of inactivity.', 'err');
    }
    $m = current_member();
    if (!$m) {
        portal_redirect('login.php');
    }
    $_SESSION['member_seen'] = time();
    return $m;
}

function portal_csrf_or_fail(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
        pflash('Your session token expired. Please try again.', 'err');
        portal_redirect('index.php');
    }
}

function portal_head(string $title, string $active = '', ?array $m = null): void
{
    $nav = [
        'home'     => ['Overview', 'index.php'],
        'docs'     => ['Documents', 'documents.php'],
        'news'     => ['Announcements', 'announcements.php'],
        'requests' => ['Requests', 'requests.php'],
        'account'  => ['Account', 'account.php'],
    ];
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · Family Portal</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
<link rel="stylesheet" href="<?= e(base_url('assets/css/portal.css')) ?>">
</head>
<body class="site-trust portal<?= $m ? '' : ' portal-auth' ?>">
<?php if ($m): ?>
<header class="header" style="margin-top:12px">
  <div class="container header-inner">
    <a class="logo" href="<?= e(portal_url('index.php')) ?>">
      <span class="logo-mark"><?= icon('tree') ?></span>
      <span class="logo-text"><strong>Family Portal</strong><small>Quantum Family Trust</small></span>
    </a>
    <button class="nav-toggle" aria-label="Open menu" aria-expanded="false"><?= icon('menu', 'ic ic-open') ?><?= icon('x', 'ic ic-close') ?></button>
    <nav class="nav" aria-label="Portal">
      <?php foreach ($nav as $k => [$label, $href]): ?>
        <a href="<?= e(portal_url($href)) ?>"<?= $k === $active ? ' class="is-active" aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <form method="post" action="<?= e(portal_url('logout.php')) ?>" style="margin:0"><?= '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">' ?><button class="btn btn-ghost btn-sm" type="submit">Sign out</button></form>
    </nav>
  </div>
</header>
<?php endif; ?>
<main class="portal-main container">
  <?php foreach ($_SESSION['pflash'] ?? [] as [$t, $msg]): ?>
    <div class="alert alert-<?= $t === 'err' ? 'err' : 'ok' ?>"><?= e($msg) ?></div>
  <?php endforeach; unset($_SESSION['pflash']); ?>
<?php
}

function portal_foot(): void
{
    ?>
</main>
<footer class="portal-foot container">
  <p>Private and confidential. For members of the Quantum Family Trust only. Distributions are made at the trustees' discretion under the trust deed.</p>
  <p><a href="<?= e(base_url('index.php')) ?>">← Family Trust website</a> · <a href="<?= e(base_url('privacy.php')) ?>">Privacy Policy</a></p>
</footer>
<script src="<?= e(base_url('assets/js/main.js')) ?>"></script>
</body>
</html>
<?php
}
