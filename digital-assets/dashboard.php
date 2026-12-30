<?php
require_once __DIR__ . '/_account.php';
if (!asset_accounts_ready()) { http_response_code(503); exit('The dashboard is temporarily unavailable. Please try again later.'); }
$account = asset_account_require();
$demoEnabled = !empty($account['demo_mode']) && asset_demo_ready();
$latestCredits = $demoEnabled ? asset_demo_transactions((int) $account['id'], 'deposit', 4) : [];
$latestDebits = $demoEnabled ? asset_demo_transactions((int) $account['id'], 'withdrawal', 4) : [];
$dashboardTitle = 'Dashboard';
$dashboardActive = 'dashboard';
$dashboardHolder = $demoEnabled ? 'USER111' : strtoupper((string) ($account['username'] ?? 'USER' . $account['id']));
$dashboardAccount = $demoEnabled ? 'QFS262845126135' : 'QFS' . str_pad((string) $account['id'], 12, '0', STR_PAD_LEFT);
$referralLink = 'https://www.qfsblockledger.com?reference=user111';
require __DIR__ . '/_dashboard-head.php';
?>
    <section class="asset-summary-grid" aria-label="Account overview">
      <article class="asset-balance-card">
        <span class="asset-overline">TOTAL PORTFOLIO VALUE</span>
        <strong class="asset-balance-value">$0.00</strong>
        <div class="asset-balance-subline"><span>$ &nbsp;USD</span><span><i></i> LIVE</span></div>
        <div class="asset-account-meta">
          <div><span>ACCOUNT</span><strong><?= e($dashboardAccount) ?></strong></div>
          <div><span>HOLDER</span><strong><?= e($dashboardHolder) ?></strong></div>
        </div>
        <div class="asset-card-actions">
          <a class="asset-action-primary" href="<?= e(asset_account_url('deposit-now.php')) ?>"><?= icon('plus') ?>Deposit</a>
          <a class="asset-action-secondary" href="<?= e(asset_account_url('withdraw-now.php')) ?>"><?= icon('up') ?>Withdraw</a>
        </div>
      </article>
      <div class="asset-stat-grid">
        <article class="asset-stat-card stat-green"><span class="asset-stat-icon"><?= icon('wallet') ?></span><strong>$0.00</strong><span>PENDING DEPOSITS</span></article>
        <article class="asset-stat-card stat-red"><span class="asset-stat-icon"><?= icon('bill') ?></span><strong>$0.00</strong><span>PENDING WITHDRAWALS</span></article>
        <article class="asset-stat-card stat-cyan"><span class="asset-stat-icon"><?= icon('transfer') ?></span><strong>0</strong><span>TODAY'S TRANSACTIONS</span></article>
        <article class="asset-stat-card stat-purple"><span class="asset-stat-icon"><?= icon('trend') ?></span><strong>0</strong><span>RUNNING FDR</span></article>
        <article class="asset-stat-card stat-blue"><span class="asset-stat-icon"><?= icon('piggy') ?></span><strong>0</strong><span>RUNNING DPS</span></article>
      </div>
    </section>
    <section class="asset-panel asset-quick-panel">
      <div class="asset-panel-heading"><span class="asset-panel-mark"><?= icon('lightning') ?></span><h2>Quick Actions</h2></div>
      <div class="asset-quick-actions">
        <a href="<?= e(asset_account_url('transfer.php')) ?>"><?= icon('send') ?><span>TRANSFER</span></a>
        <a href="<?= e(asset_account_url('deposit-now.php')) ?>"><?= icon('circle-plus') ?><span>DEPOSIT</span></a>
        <a href="<?= e(asset_account_url('withdraw-now.php')) ?>"><?= icon('circle-up') ?><span>WITHDRAW</span></a>
        <a href="<?= e(asset_account_url('fdr-plans.php')) ?>"><?= icon('bars') ?><span>FDR PLANS</span></a>
        <a href="<?= e(asset_account_url('dps-plans.php')) ?>"><?= icon('piggy') ?><span>DPS PLANS</span></a>
        <a href="<?= e(asset_account_url('transactions.php')) ?>"><?= icon('list-check') ?><span>HISTORY</span></a>
        <a href="<?= e(asset_account_url('settings.php')) ?>"><?= icon('user-cog') ?><span>SETTINGS</span></a>
      </div>
    </section>
    <section class="asset-panel asset-referral-panel">
      <div class="asset-panel-heading"><span class="asset-panel-mark"><?= icon('tree') ?></span><h2>Referral Program</h2></div>
      <div class="asset-referral-body">
        <div><span class="asset-overline">YOUR REFERRAL LINK</span><p class="asset-referral-link"><?= e($referralLink) ?></p></div>
        <button class="asset-copy-button" type="button" data-copy-referral="<?= e($referralLink) ?>"><?= icon('copy') ?><span>Copy</span></button>
      </div>
    </section>
    <section class="asset-activity-grid asset-dashboard-activity">
      <?php foreach ([['Latest Credits', 'down-circle', $latestCredits], ['Latest Debits', 'up-circle', $latestDebits]] as [$activityTitle, $activityIcon, $activityRows]): ?>
        <section class="asset-panel asset-mini-activity">
          <div class="asset-panel-heading"><span class="asset-panel-mark"><?= icon($activityIcon) ?></span><h2><?= e($activityTitle) ?></h2><a href="<?= e(asset_account_url('transactions.php')) ?>">View All <?= icon('arrow') ?></a></div>
          <div class="asset-ledger-head"><span>TRX</span><span>DATE</span><span>AMOUNT</span></div>
          <?php if ($activityRows): ?><div class="asset-ledger-rows"><?php foreach ($activityRows as $activity): ?><div class="asset-ledger-row"><span><strong><?= e($activity['reference']) ?></strong><small>SIMULATED</small></span><span><?= e(date('M j, Y g:i A', strtotime($activity['created_at']))) ?></span><b><?= e(number_format((float) $activity['amount'], 2) . ' ' . $activity['wallet']) ?></b></div><?php endforeach; ?></div><?php else: ?><div class="asset-activity-empty"><strong>No transactions yet</strong></div><?php endif; ?>
        </section>
      <?php endforeach; ?>
    </section>
    <script>
    document.querySelectorAll('[data-copy-referral]').forEach(function (button) {
      button.addEventListener('click', function () {
        navigator.clipboard.writeText(button.dataset.copyReferral).then(function () {
          button.querySelector('span').textContent = 'Copied';
          window.setTimeout(function () { button.querySelector('span').textContent = 'Copy'; }, 1400);
        });
      });
    });
    </script>
<?php require __DIR__ . '/_dashboard-foot.php'; ?>
