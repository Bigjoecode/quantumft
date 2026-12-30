<?php
require_once __DIR__ . '/_account.php';
if (!asset_accounts_ready()) { http_response_code(503); exit('The account workspace is temporarily unavailable. Please try again later.'); }
$account = asset_account_require();
$dashboardScreens = [
    'deposit' => ['title' => 'Deposit History', 'icon' => 'coins', 'status' => 'No records', 'description' => 'Review deposit requests and their current status. No deposit records are connected to this demo account.', 'note' => 'Contact the Digital Asset Office to discuss the authorized funding and custody process.', 'columns' => ['TRX No.', 'Wallet', 'Amount', 'Charge', 'After Charge', 'Initiated At', 'Method', 'Status'], 'action' => ['Start Deposit', 'deposit-now.php']],
    'wallets' => ['title' => 'Wallets', 'icon' => 'wallet', 'status' => 'Policy list only', 'description' => 'The investment policy lists approved asset types. This page does not contain wallet addresses, private keys, balances, or personal holdings.', 'note' => 'Wallet access and key control are coordinated separately by the trustees and custodian.'],
    'withdraw' => ['title' => 'Withdrawal History', 'icon' => 'arrow', 'status' => 'No records', 'description' => 'Review withdrawal requests and their current status. No withdrawal records are connected to this demo account.', 'note' => 'For trust distributions, contact the trustees through the Digital Asset Office.', 'columns' => ['TRX No.', 'Amount', 'Charge', 'After Charge', 'Initiated At', 'Method', 'Status', 'Action'], 'action' => ['Request Withdrawal', 'withdraw-now.php']],
    'transfer' => ['title' => 'Transfer History', 'icon' => 'layers', 'status' => 'No records', 'description' => 'Review transfer activity. Transfers are not connected to this demo account.', 'note' => 'Trust asset movements require the trustees’ approved process and custodian controls.', 'columns' => ['TRX No.', 'Wallet', 'Time', 'Recipient', 'Account No.', 'Bank', 'Amount', 'Charge'], 'action' => ['New Transfer', 'transfer-now.php']],
    'fdr' => ['title' => 'My FDR List', 'icon' => 'chart', 'status' => 'No plans', 'description' => 'Review Fixed Deposit Receipt plans associated with your account. No plans are connected to this demo account.', 'note' => 'Plan applications and financial terms are not enabled in this portal.', 'columns' => ['FDR No.', 'Rate', 'Amount', 'Installment', 'Next Installment', 'Lock In Period', 'Status', 'Opened At'], 'action' => ['View FDR Plans', 'fdr-plans.php']],
    'dps' => ['title' => 'My DPS List', 'icon' => 'coins', 'status' => 'No plans', 'description' => 'Review Deposit Pension Scheme plans associated with your account. No plans are connected to this demo account.', 'note' => 'Plan applications and financial terms are not enabled in this portal.', 'columns' => ['DPS No.', 'Rate', 'Per Installment', 'Total', 'Given', 'Next Installment', 'DPS Amount', 'Maturity Amount'], 'action' => ['View DPS Plans', 'dps-plans.php']],
    'transactions' => ['title' => 'Transactions', 'icon' => 'doc', 'status' => 'No activity', 'description' => 'There are no transaction records available for this account.', 'note' => 'Trust custody activity is recorded through the trustees and custodian, outside this portal.', 'columns' => ['TRX No.', 'Wallet', 'Time', 'Amount', 'Post Balance', 'Details']],
    'statement' => ['title' => 'Statement', 'icon' => 'doc', 'status' => 'Demo history', 'description' => 'Filter the simulated activity recorded for this demo account.', 'note' => 'These records are examples only and do not represent real account activity.'],
    'referral' => ['title' => 'Referral', 'icon' => 'users', 'status' => 'Not enabled', 'description' => 'Referral links and referral tracking are not enabled for this account.', 'note' => 'Contact the office if you have a question about referrals.'],
    'support' => ['title' => 'Support', 'icon' => 'mail', 'status' => 'Office contact', 'description' => 'Reach the Digital Asset Office for help with your account or questions about trust custody.', 'note' => 'Do not send passwords, recovery phrases, or private keys by email.'],
    'level' => ['title' => 'Account Level', 'icon' => 'shield', 'status' => 'No tier assigned', 'description' => 'This account has no membership or service tier assigned.', 'note' => 'Your portal profile is active. This status does not represent custody approval or investment eligibility.'],
    'settings' => ['title' => 'Settings', 'icon' => 'user', 'status' => 'Profile', 'description' => 'Review the contact details currently saved to your account.', 'note' => 'To update your name or email address, contact the office so your account can be verified.'],
];
$screen = $dashboardScreens[$dashboardScreen] ?? null;
if (!$screen) { http_response_code(404); exit('Account page not found.'); }
$demoEnabled = !empty($account['demo_mode']) && asset_demo_ready();
$demoNotice = $_SESSION['asset_demo_notice'] ?? null;
unset($_SESSION['asset_demo_notice']);
$demoKinds = ['deposit' => 'deposit', 'withdraw' => 'withdrawal', 'transfer' => 'transfer', 'fdr' => 'fdr', 'dps' => 'dps'];
$rows = [];
if ($demoEnabled && isset($demoKinds[$dashboardScreen])) {
    $rows = asset_demo_transactions((int) $account['id'], $demoKinds[$dashboardScreen]);
} elseif ($demoEnabled && in_array($dashboardScreen, ['transactions', 'statement'], true)) {
    $rows = asset_demo_transactions((int) $account['id']);
}
if ($demoEnabled && in_array($dashboardScreen, ['transactions', 'statement'], true) && !empty($_GET['type'])) {
    $filterType = (string) $_GET['type'];
    $rows = array_values(array_filter($rows, static fn(array $row): bool => $row['kind'] === $filterType));
}
if ($demoEnabled && !empty($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['date'])) {
    $filterDate = (string) $_GET['date'];
    $rows = array_values(array_filter($rows, static fn(array $row): bool => substr($row['created_at'], 0, 10) === $filterDate));
}
if ($demoEnabled && $dashboardScreen === 'transactions' && !empty($_GET['remark'])) {
    $remark = mb_strtolower(trim((string) $_GET['remark']));
    $rows = array_values(array_filter($rows, static fn(array $row): bool => str_contains(mb_strtolower($row['details'] . ' ' . $row['reference']), $remark)));
}
if ($demoEnabled && $dashboardScreen === 'statement') {
    foreach (['from' => 'start', 'to' => 'end'] as $key => $direction) {
        $value = (string) ($_GET[$key] ?? '');
        if ($value !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            $rows = array_values(array_filter($rows, static fn(array $row): bool => $direction === 'start' ? substr($row['created_at'], 0, 10) >= $value : substr($row['created_at'], 0, 10) <= $value));
        }
    }
    foreach (['min' => 'min', 'max' => 'max'] as $key => $bound) {
        if (isset($_GET[$key]) && is_numeric($_GET[$key])) {
            $value = (float) $_GET[$key];
            $rows = array_values(array_filter($rows, static fn(array $row): bool => $bound === 'min' ? (float) $row['amount'] >= $value : (float) $row['amount'] <= $value));
        }
    }
}
if ($demoEnabled && $dashboardScreen === 'transactions') {
    $screen['status'] = count($rows) . (count($rows) === 1 ? ' demo entry' : ' demo entries');
    $screen['description'] = $rows
        ? 'Review the simulated transactions recorded for this demo account. These entries do not represent real funds or balances.'
        : 'No simulated transactions match the selected filters.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $dashboardScreen === 'wallets') {
    if (!$demoEnabled) {
        http_response_code(403);
        $walletError = 'Wallet setup is only available on the demo account.';
    } elseif (!csrf_valid()) {
        $walletError = 'Your session expired. Refresh the page and try again.';
    } elseif (asset_demo_wallet_create((int) $account['id'], strtoupper((string) ($_POST['currency'] ?? '')))) {
        $_SESSION['asset_demo_notice'] = 'Demo wallet created. No balance or address was assigned.';
        header('Location: ' . asset_account_url('wallets.php'));
        exit;
    } else {
        $walletError = 'That demo wallet already exists or could not be created.';
    }
}
$walletRows = $demoEnabled ? asset_demo_wallets((int) $account['id']) : [];
$dashboardTitle = $screen['title'];
$dashboardActive = $dashboardScreen;
require __DIR__ . '/_dashboard-head.php';
?>
    <div class="asset-screen-grid">
      <section class="asset-screen-card">
        <div class="asset-screen-title">
          <span class="asset-screen-icon"><?= icon($screen['icon']) ?></span>
          <div><span class="asset-overline">ACCOUNT WORKSPACE</span><h2><?= e($screen['title']) ?></h2></div>
          <span class="asset-screen-status"><?= e($screen['status']) ?></span>
        </div>
        <?php if ($demoEnabled): ?><div class="asset-demo-banner"><?= icon('shield') ?><span>DEMO MODE · Sample records only; no real funds or balances.</span></div><?php endif; ?>
        <?php if (!empty($demoNotice)): ?><div class="asset-demo-result"><strong>Demo activity recorded</strong><span><?= e((string) $demoNotice) ?></span><a href="<?= e(asset_account_url('transactions.php')) ?>">View history <?= icon('arrow') ?></a></div><?php endif; ?>
        <?php if (!empty($walletError)): ?><div class="asset-demo-error" role="alert"><?= e($walletError) ?></div><?php endif; ?>
        <p class="asset-screen-description"><?= e($screen['description']) ?></p>

        <?php if ($dashboardScreen === 'wallets'): ?>
          <div class="asset-policy-list">
            <?php foreach ([['USD', 'US Dollar'], ['EUR', 'Euro'], ['GBP', 'British Pound'], ['NGN', 'Nigerian Naira']] as [$ticker, $name]): ?>
              <?php $hasWallet = in_array($ticker, array_column($walletRows, 'currency'), true); ?>
              <div class="asset-policy-row"><span class="asset-token"><?= e($ticker) ?></span><span><strong><?= e($name) ?></strong><small><?= $hasWallet ? 'Demo wallet · no balance assigned' : 'Wallet balance not connected' ?></small></span><span class="asset-policy-label"><?= $hasWallet ? 'DEMO WALLET' : 'NOT CONNECTED' ?></span></div>
            <?php endforeach; ?>
          </div>
          <?php if ($demoEnabled): ?><form class="asset-wallet-create" method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Currency<select name="currency"><option>USD</option><option>EUR</option><option>GBP</option><option>NGN</option></select></label><button class="asset-action-primary" type="submit"><?= icon('coins') ?>New Wallet</button></form><?php else: ?><button class="asset-action-secondary asset-disabled-action" type="button" disabled><?= icon('coins') ?>New Wallet</button><?php endif; ?>
        <?php elseif (isset($screen['columns'])): ?>
          <?php if ($dashboardScreen === 'transactions' && $demoEnabled): ?><form class="asset-filter-bar" method="get"><label>Date<input type="date" name="date" value="<?= e((string) ($_GET['date'] ?? '')) ?>"></label><label>Type<select name="type"><option value="">All</option><?php foreach (['deposit','withdrawal','transfer','fdr','dps'] as $kind): ?><option value="<?= e($kind) ?>"<?= (($_GET['type'] ?? '') === $kind) ? ' selected' : '' ?>><?= e(ucfirst($kind)) ?></option><?php endforeach; ?></select></label><label>Remark<input type="text" name="remark" value="<?= e((string) ($_GET['remark'] ?? '')) ?>" placeholder="Search remark"></label><button type="submit">Filter</button></form><?php endif; ?>
          <div class="asset-empty-table"><div class="asset-table-head" style="grid-template-columns:repeat(<?= count($screen['columns']) ?>,minmax(100px,1fr))"><?php foreach ($screen['columns'] as $column): ?><span><?= e($column) ?></span><?php endforeach; ?></div>
            <?php if ($rows): ?><div class="asset-table-rows"><?php foreach ($rows as $row): ?>
              <?php if ($dashboardScreen === 'deposit'): $cells = [$row['reference'], $row['wallet'], number_format((float) $row['amount'], 2) . ' ' . $row['wallet'], '—', '—', date('M j, Y g:i A', strtotime($row['created_at'])), $row['details'] ?: 'Demo', 'SIMULATED'];
              elseif ($dashboardScreen === 'withdraw'): $cells = [$row['reference'], number_format((float) $row['amount'], 2) . ' ' . $row['wallet'], '—', '—', date('M j, Y g:i A', strtotime($row['created_at'])), $row['wallet'], 'SIMULATED', '—'];
              elseif ($dashboardScreen === 'transfer'): $cells = [$row['reference'], $row['wallet'], date('M j, Y g:i A', strtotime($row['created_at'])), $row['details'] ?: 'Demo recipient', '—', 'Demo', number_format((float) $row['amount'], 2) . ' ' . $row['wallet'], '—'];
              elseif ($dashboardScreen === 'fdr'): $cells = [$row['reference'], 'Demo', number_format((float) $row['amount'], 2) . ' USD', '—', '—', '—', 'SIMULATED', date('M j, Y', strtotime($row['created_at']))];
              elseif ($dashboardScreen === 'dps'): $cells = [$row['reference'], 'Demo', number_format((float) $row['amount'], 2) . ' USD', '—', '—', '—', number_format((float) $row['amount'], 2) . ' USD', 'SIMULATED'];
              else: $cells = [$row['reference'], $row['wallet'], date('M j, Y g:i A', strtotime($row['created_at'])), number_format((float) $row['amount'], 2) . ' ' . $row['wallet'], 'Not connected', strtoupper($row['kind']) . ' · DEMO']; endif; ?>
              <div class="asset-table-row" style="grid-template-columns:repeat(<?= count($screen['columns']) ?>,minmax(100px,1fr))"><?php foreach ($cells as $cell): ?><span><?= e((string) $cell) ?></span><?php endforeach; ?></div>
            <?php endforeach; ?></div><?php else: ?><div class="asset-table-empty">No <?= $demoEnabled ? 'sample ' : '' ?>records available</div><?php endif; ?>
          </div>
        <?php elseif ($dashboardScreen === 'statement'): ?>
          <?php if ($demoEnabled): ?><form class="asset-filter-bar" method="get"><label>From Date<input type="date" name="from" value="<?= e((string) ($_GET['from'] ?? '')) ?>"></label><label>To Date<input type="date" name="to" value="<?= e((string) ($_GET['to'] ?? '')) ?>"></label><label>Type<select name="type"><option value="">All</option><?php foreach (['deposit','withdrawal','transfer','fdr','dps'] as $kind): ?><option value="<?= e($kind) ?>"<?= (($_GET['type'] ?? '') === $kind) ? ' selected' : '' ?>><?= e(ucfirst($kind)) ?></option><?php endforeach; ?></select></label><label>From Amount<input type="number" min="0" step="0.01" name="min" value="<?= e((string) ($_GET['min'] ?? '')) ?>"></label><label>To Amount<input type="number" min="0" step="0.01" name="max" value="<?= e((string) ($_GET['max'] ?? '')) ?>"></label><button type="submit">Filter</button></form><?php endif; ?>
          <div class="asset-empty-table"><div class="asset-table-head" style="grid-template-columns:repeat(4,minmax(100px,1fr))"><span>Date</span><span>Type</span><span>Remark</span><span>Amount</span></div><?php if ($rows): ?><div class="asset-table-rows"><?php foreach ($rows as $row): ?><div class="asset-table-row" style="grid-template-columns:repeat(4,minmax(100px,1fr))"><span><?= e(date('M j, Y g:i A', strtotime($row['created_at']))) ?></span><span><?= e(strtoupper($row['kind'])) ?> · DEMO</span><span><?= e($row['details'] ?: 'Sample activity') ?></span><span><?= e(number_format((float) $row['amount'], 2) . ' ' . $row['wallet']) ?></span></div><?php endforeach; ?></div><?php else: ?><div class="asset-table-empty">No sample statement records</div><?php endif; ?></div>
        <?php elseif ($dashboardScreen === 'settings' || $dashboardScreen === 'level'): ?>
          <div class="asset-profile-details">
            <div><span>NAME</span><strong><?= e($account['name']) ?></strong></div>
            <div><span>EMAIL</span><strong><?= e($account['email']) ?></strong></div>
            <div><span>ACCOUNT STATUS</span><strong>Active</strong></div>
            <div><span>MEMBER SINCE</span><strong><?= e(date('F j, Y', strtotime($account['created_at']))) ?></strong></div>
          </div>
        <?php elseif ($dashboardScreen === 'support'): ?>
          <div class="asset-support-options">
            <a href="mailto:<?= e(CONTACT_EMAIL) ?>"><?= icon('mail') ?><span><small>EMAIL</small><strong><?= e(CONTACT_EMAIL) ?></strong></span></a>
            <a href="<?= e(base_url('contact.php?dept=crypto')) ?>"><?= icon('arrow') ?><span><small>CONTACT FORM</small><strong>Send an inquiry</strong></span></a>
          </div>
        <?php else: ?>
          <div class="asset-screen-notice"><span><?= icon('lock') ?></span><div><strong>Service not connected</strong><p><?= e($screen['note']) ?></p></div></div>
        <?php endif; ?>

        <?php if (!empty($screen['action'])): ?>
          <a class="asset-action-primary asset-screen-cta" href="<?= e(asset_account_url($screen['action'][1])) ?>"><?= icon('arrow') ?><?= e($screen['action'][0]) ?></a>
        <?php endif; ?>
      </section>

      <aside class="asset-screen-aside">
        <span class="asset-overline">ACCOUNT HOLDER</span>
        <div class="asset-aside-person"><span class="asset-avatar"><?= e($dashboardInitials ?: 'Q') ?></span><strong><?= e($account['name']) ?></strong></div>
        <div class="asset-aside-divider"></div>
        <span class="asset-overline">PORTAL STATUS</span>
        <strong class="asset-aside-status">Profile active</strong>
        <p>Your account profile is active. Custody balances and transaction services are separate from this portal.</p>
        <a href="<?= e(asset_account_url('dashboard.php')) ?>">Return to dashboard <?= icon('arrow') ?></a>
      </aside>
    </div>
<?php require __DIR__ . '/_dashboard-foot.php'; ?>
