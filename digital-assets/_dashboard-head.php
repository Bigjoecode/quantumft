<?php
$dashboardDisplayName = !empty($account['demo_mode']) ? 'Zachariah john' : $account['name'];
$dashboardInitials = '';
foreach (array_slice(preg_split('/\s+/', trim($dashboardDisplayName)) ?: [], 0, 2) as $part) {
    $dashboardInitials .= strtoupper(substr($part, 0, 1));
}
$dashboardNav = [
    'dashboard' => ['Dashboard', 'dashboard.php', 'gauge'],
    'deposit' => ['Deposit', 'deposit.php', 'deposit'],
    'wallets' => ['Wallets', 'wallets.php', 'wallet'],
    'withdraw' => ['Withdraw', 'withdraw.php', 'cash'],
    'transfer' => ['Transfer', 'transfer.php', 'transfer'],
    'fdr' => ['FDR', 'fdr.php', 'trend'],
    'dps' => ['DPS', 'dps.php', 'piggy'],
    'transactions' => ['Transactions', 'transactions.php', 'list-check'],
    'statement' => ['Statement', 'statement.php', 'doc'],
    'referral' => ['Referral', 'referral.php', 'users'],
    'support' => ['Support', 'support.php', 'mail'],
    'level' => ['Account Level', 'account-level.php', 'shield'],
    'settings' => ['Settings', 'settings.php', 'user-cog'],
];
asset_account_head($dashboardTitle, $dashboardActive, 'asset-dashboard-page');
?>
<div class="asset-dashboard">
  <aside class="asset-sidebar" aria-label="Digital assets account navigation">
    <a class="asset-brand" href="<?= e(base_url('digital-assets/index.php')) ?>">
      <img src="<?= e(base_url('digital/assets/images/logoIcon/logo.png')) ?>" alt="QFS Blockledger">
    </a>
    <nav class="asset-side-nav" aria-label="Account pages">
      <?php foreach ($dashboardNav as $key => [$label, $path, $icon]): ?>
        <a href="<?= e(asset_account_url($path)) ?>"<?= $dashboardActive === $key ? ' class="is-active" aria-current="page"' : '' ?>><?= icon($icon) ?><span><?= e($label) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <div class="asset-sidebar-bottom">
      <form method="post" action="<?= e(asset_account_url('logout.php')) ?>">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <button type="submit"><?= icon('logout') ?><span>Log Out</span></button>
      </form>
    </div>
  </aside>
  <div class="asset-dashboard-main">
    <header class="asset-dashboard-topbar">
      <div class="asset-top-tools"><button class="asset-currency-select" type="button" aria-label="Display size 50 by 50"><span>50x50</span><?= icon('down-chevron') ?></button><a class="asset-top-launch" href="<?= e(base_url('digital-assets/index.php')) ?>" aria-label="Open Blockledger home"><?= icon('launch') ?></a></div>
      <div class="asset-top-profile"><span class="asset-avatar asset-reference-avatar" aria-hidden="true"></span><span><strong><?= e($dashboardDisplayName) ?></strong><small>Account Holder</small></span></div>
    </header>

