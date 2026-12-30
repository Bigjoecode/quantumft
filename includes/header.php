<?php
/**
 * Shared header. Set before including:
 *   $site       'trust' | 'legal' | 'crypto'
 *   $active     key from that site's nav
 *   $pageTitle  page title (optional)
 *   $pageDesc   meta description (optional)
 */
$site   = $site   ?? 'trust';
$active = $active ?? 'home';
$S      = $SITES[$site];
$title  = isset($pageTitle) ? $pageTitle . ' | ' . $S['brand'] : $S['brand'] . ' | ' . $S['tagline'];
$desc   = $pageDesc ?? 'A private family trust structure protecting property, investments, business interests and digital assets for present and future generations.';
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Onest:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link href="https://api.fontshare.com/v2/css?f[]=general-sans@400,500,600,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
<?php if (($bodyClass ?? '') === 'asset-dashboard-page'): ?><link rel="stylesheet" href="<?= e(base_url('assets/css/asset-dashboard.css')) ?>?v=<?= (int) filemtime(__DIR__ . '/../assets/css/asset-dashboard.css') ?>"><?php endif; ?>
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='9' fill='%23060606'/><text x='16' y='22' font-family='Arial' font-weight='700' font-size='17' fill='%23f0c98a' text-anchor='middle'>Q</text></svg>">
</head>
<body class="site-<?= e($site) ?><?= !empty($bodyClass) ? ' ' . e($bodyClass) : '' ?>">

<!-- Group bar: switch between the three public sites -->
<div class="groupbar">
  <div class="container groupbar-inner">
    <span class="groupbar-label">Quantum Family Trust Group</span>
    <nav class="groupbar-links" aria-label="Group sites">
      <?php foreach ($SITES as $key => $g): if ($key === 'crypto') continue; ?>
        <a href="<?= e(base_url($g['home'])) ?>" class="gb-<?= e($key) ?><?= $key === $site ? ' is-current' : '' ?>">
          <?= icon($g['icon'], 'ic ic-sm') ?><span><?= e(['trust' => 'Family Trust', 'legal' => 'Legal', 'digital' => 'Digital Assets'][$key] ?? $g['brand']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
  </div>
</div>

<header class="header" id="top">
  <div class="container header-inner">
    <a class="logo" href="<?= e(base_url($S['home'])) ?>">
      <span class="logo-mark"><?= icon($S['icon']) ?></span>
      <span class="logo-text">
        <strong><?= e($S['brand']) ?></strong>
        <small><?= e($S['tagline']) ?></small>
      </span>
    </a>

    <button class="nav-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="mainnav">
      <?= icon('menu', 'ic ic-open') ?><?= icon('x', 'ic ic-close') ?>
    </button>

    <nav class="nav" id="mainnav" aria-label="Main">
      <?php foreach ($S['nav'] as $key => [$label, $href]): ?>
        <?php if ($site === 'crypto' && $key === 'account'): $label = function_exists('asset_account_current') && asset_account_current() ? 'Dashboard' : 'Sign in'; ?>
        <a href="<?= e(base_url($href)) ?>"<?= $key === $active ? ' class="is-active" aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php if (!function_exists('asset_account_current') || !asset_account_current()): ?><a href="<?= e(base_url('portal/login.php')) ?>">Family Trust Portal</a><?php endif; ?>
        <?php else: ?>
        <a href="<?= e(base_url($href)) ?>"<?= $key === $active ? ' class="is-active" aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
      <a class="btn btn-primary btn-sm" href="<?= e(base_url($S['cta'][1])) ?>"><?= e($S['cta'][0]) ?></a>
    </nav>
  </div>
</header>

<a class="qft-whatsapp-chat" href="<?= e(support_whatsapp_url('Hello, I need support from Quantum Family Trust.')) ?>" target="_blank" rel="noopener noreferrer" aria-label="Chat with support on WhatsApp" style="position:fixed!important;z-index:2147483000!important;right:20px!important;bottom:20px!important;display:flex!important;align-items:center!important;gap:10px!important;padding:10px 16px!important;border:1px solid #20c875!important;border-radius:999px!important;background:#123524!important;color:#fff!important;box-shadow:0 8px 28px #0009!important;text-decoration:none!important;visibility:visible!important;opacity:1!important">
  <span aria-hidden="true" style="display:grid;place-items:center;width:42px;height:42px;border-radius:50%;background:#20c875;color:#052416;font:bold 16px Arial,sans-serif">WA</span>
  <span style="display:grid;gap:2px;font-family:Arial,sans-serif"><strong style="font-size:14px">Chat with us</strong><small style="font-size:11px;color:#b8d8c6">WhatsApp · <?= e(SUPPORT_WHATSAPP_DISPLAY) ?></small></span>
</a>

<main>
