<?php
/** Admin page chrome. */

function admin_head(string $title, string $active = '', ?array $u = null): void
{
    $nav = [
        'dashboard' => ['Dashboard', 'index.php', 'layers'],
        'inquiries' => ['Inquiries', 'inquiries.php', 'mail'],
        'attorneys' => ['Attorneys', 'attorneys.php', 'users'],
        'news'      => ['Legal News', 'news.php', 'doc'],
        'practice'  => ['Practice Areas', 'practice.php', 'scale'],
        'offices'   => ['Offices', 'offices.php', 'pin'],
        'settings'  => ['Settings', 'settings.php', 'compass'],
        '-portal'   => 'Family Portal',
        'requests'  => ['Requests', 'requests.php', 'heart'],
        'beneficiaries' => ['Beneficiaries', 'beneficiaries.php', 'tree'],
        'members'   => ['Family Members', 'members.php', 'tree'],
        'documents' => ['Documents', 'documents.php', 'lock'],
        'announcements' => ['Announcements', 'announcements.php', 'clock'],
    ];
    if ($u && $u['role'] === 'admin') {
        $nav['-digital-assets'] = 'Digital Assets';
        $nav['payment-methods'] = ['Payment Methods', 'payment-methods.php', 'wallet'];
        $nav['deposit-requests'] = ['Deposit Requests', 'deposit-requests.php', 'coins'];
        $nav['reviews'] = ['Trust Reviews', 'reviews.php', 'heart'];
        $nav['-staff'] = 'Administration';
        $nav['users'] = ['Staff Users', 'users.php', 'shield'];
    }
    $newCount = $u ? new_inquiry_count() : 0;
    $reqCount = $u ? open_request_count() : 0;
    ?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · QFT Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(base_url('assets/css/admin.css')) ?>">
</head>
<body class="<?= $u ? 'has-side' : 'is-auth' ?>">
<?php if ($u): ?>
<aside class="side">
  <a class="side-brand" href="<?= e(admin_url('index.php')) ?>"><span class="mark">Q</span><span><strong>QFT Admin</strong><small>Staff console</small></span></a>
  <nav>
    <?php foreach ($nav as $k => $item):
        if (is_string($item)): ?><div class="side-label"><?= e($item) ?></div><?php continue; endif;
        [$label, $href, $ic] = $item; ?>
      <a href="<?= e(admin_url($href)) ?>" class="<?= $k === $active ? 'is-active' : '' ?>">
        <?= icon($ic, 'ic') ?><span><?= e($label) ?></span>
        <?php if ($k === 'inquiries' && $newCount): ?><em class="count"><?= $newCount ?></em><?php endif; ?>
        <?php if ($k === 'requests' && $reqCount): ?><em class="count"><?= $reqCount ?></em><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <a href="<?= e(base_url('index.php')) ?>" target="_blank" rel="noopener"><?= icon('eye', 'ic') ?><span>View website</span></a>
    <a href="<?= e(admin_url('account.php')) ?>" class="<?= $active === 'account' ? 'is-active' : '' ?>"><?= icon('user', 'ic') ?><span><?= e($u['name']) ?></span></a>
    <form method="post" action="<?= e(admin_url('logout.php')) ?>"><?= csrf_field() ?><button type="submit"><?= icon('arrow', 'ic') ?><span>Sign out</span></button></form>
  </div>
</aside>
<?php endif; ?>
<main class="main">
  <?php if ($u): ?><header class="topbar"><h1><?= e($title) ?></h1><button class="side-toggle" type="button" aria-label="Menu" onclick="document.body.classList.toggle('side-open')"><?= icon('menu', 'ic') ?></button></header><?php endif; ?>
  <?php foreach (take_flash() as [$t, $m]): ?><div class="flash flash-<?= e($t) ?>"><?= e($m) ?></div><?php endforeach; ?>
<?php
}

function admin_foot(): void
{
    ?>
</main>
<script>
document.querySelectorAll('[data-confirm]').forEach(function (el) {
  var eventName = el.matches('form') ? 'submit' : 'click';
  el.addEventListener(eventName, function (ev) { if (!confirm(el.dataset.confirm)) ev.preventDefault(); });
});
</script>
</body>
</html>
<?php
}
