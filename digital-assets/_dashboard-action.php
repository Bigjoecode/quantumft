<?php
require_once __DIR__ . '/_account.php';
if (!asset_accounts_ready()) { http_response_code(503); exit('The account workspace is temporarily unavailable. Please try again later.'); }
$account = asset_account_require();
$actionScreens = [
    'deposit-now' => ['title' => 'Deposit Money', 'description' => 'Review the supported crypto deposit addresses below. The form records simulated activity for the demo account only.', 'kind' => 'deposit', 'methods' => ['Bank Transfer · USD' => 'USD', 'Bitcoin · BTC' => 'BTC', 'Stellar · XLM' => 'XLM', 'XRP · XRP Ledger' => 'XRP', 'Ethereum · ETH' => 'ETH', 'Solana · SOL' => 'SOL', 'Tether · USDT (confirm network)' => 'USDT']],
    'withdraw-now' => ['title' => 'Withdraw Money', 'description' => 'Choose a withdrawal method and submit a simulated withdrawal for this demo account.', 'kind' => 'withdrawal', 'methods' => ['Bank Withdrawal · USD' => 'USD', 'USDT · TRC20' => 'USDT', 'Bitcoin · BTC' => 'BTC', 'Ethereum · ETH' => 'ETH']],
    'transfer-now' => ['title' => 'Transfer Money Within QFS Blockledger', 'description' => 'Enter sample details to create a simulated transfer record. No funds will be sent.', 'kind' => 'transfer'],
    'fdr-plans' => ['title' => 'Fixed Deposit Receipt Plans', 'description' => 'Select a demo plan and amount to see how an application appears in account history. No return or contract is created.', 'kind' => 'fdr', 'plans' => 3],
    'dps-plans' => ['title' => 'Deposit Pension Scheme Plans', 'description' => 'Select a demo plan and amount to see how an application appears in account history. No return or contract is created.', 'kind' => 'dps', 'plans' => 3],
];
$screen = $actionScreens[$dashboardAction] ?? null;
if (!$screen) { http_response_code(404); exit('Account page not found.'); }
$demoEnabled = !empty($account['demo_mode']) && asset_demo_ready();
$formError = '';
$flash = $_SESSION['asset_demo_notice'] ?? null;
unset($_SESSION['asset_demo_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$demoEnabled) {
        http_response_code(403);
        $formError = 'Demo actions are only available on a demo account.';
    } elseif (!csrf_valid()) {
        $formError = 'Your session expired. Refresh the page and try again.';
    } else {
        $amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_FLOAT);
        $wallet = strtoupper(trim((string) ($_POST['wallet'] ?? 'USD')));
        $details = trim((string) ($_POST['method'] ?? $_POST['plan'] ?? ''));
        if ($dashboardAction === 'deposit-now' || $dashboardAction === 'withdraw-now') {
            $details = 'Demo ' . $screen['kind'] . ' via ' . $wallet;
        }
        if ($dashboardAction === 'transfer-now') {
            $recipient = trim((string) ($_POST['recipient'] ?? ''));
            $accountNumber = trim((string) ($_POST['account_number'] ?? ''));
            $bank = trim((string) ($_POST['bank'] ?? ''));
            if (mb_strlen($recipient) > 100 || mb_strlen($accountNumber) > 60 || mb_strlen($bank) > 100) {
                $formError = 'One or more sample fields are too long.';
            } else {
                $details = 'Demo transfer' . ($recipient !== '' ? ' to ' . $recipient : '') . ($bank !== '' ? ' · ' . $bank : '');
            }
        }
        if (!$formError && ($amount === false || $amount <= 0 || $amount > 1000000)) {
            $formError = 'Enter a sample amount between 0.01 and 1,000,000.';
        }
        if (!$formError && $dashboardAction !== 'transfer-now' && $dashboardAction !== 'fdr-plans' && $dashboardAction !== 'dps-plans') {
            $allowed = array_values($screen['methods']);
            if (!in_array($wallet, $allowed, true)) $formError = 'Choose one of the listed demo methods.';
        }
        if (!$formError) {
            try {
                $reference = asset_demo_transaction_create($account, $screen['kind'], $wallet, (float) $amount, $details);
                if (!$reference) {
                    $formError = 'The demo action could not be recorded. Please try again.';
                } else {
                    $_SESSION['asset_demo_notice'] = $reference;
                    $publicPath = $dashboardAction . '.php';
                    header('Location: ' . asset_account_url($publicPath));
                    exit;
                }
            } catch (Throwable $e) {
                $formError = 'The demo action could not be recorded. Please try again.';
            }
        }
    }
}

$dashboardTitle = $screen['title'];
$dashboardActive = match ($dashboardAction) {
    'deposit-now' => 'deposit', 'withdraw-now' => 'withdraw', 'transfer-now' => 'transfer',
    'fdr-plans' => 'fdr', 'dps-plans' => 'dps', default => 'dashboard',
};
require __DIR__ . '/_dashboard-head.php';
?>
    <div class="asset-screen-grid">
      <section class="asset-screen-card">
        <div class="asset-screen-title"><span class="asset-screen-icon"><?= icon('coins') ?></span><div><span class="asset-overline">ACCOUNT WORKSPACE</span><h2><?= e($screen['title']) ?></h2></div><span class="asset-screen-status"><?= $demoEnabled ? 'DEMO MODE' : 'Unavailable' ?></span></div>
        <?php if ($demoEnabled): ?><div class="asset-demo-banner"><?= icon('shield') ?><span>Simulation only. No real money, crypto, or investment contract is created.</span></div><?php endif; ?>
        <?php if ($flash): ?><div class="asset-demo-result"><strong>Sample transaction recorded</strong><span><?= e((string) $flash) ?> · No funds moved.</span><a href="<?= e(asset_account_url('transactions.php')) ?>">View history <?= icon('arrow') ?></a></div><?php endif; ?>
        <?php if ($formError): ?><div class="asset-demo-error" role="alert"><?= e($formError) ?></div><?php endif; ?>
        <p class="asset-screen-description"><?= e($screen['description']) ?></p>
        <?php if ($dashboardAction === 'deposit-now'): ?>
          <section class="asset-deposit-addresses" aria-labelledby="deposit-address-heading">
            <div class="asset-deposit-address-heading"><div><span class="asset-overline">CRYPTO PAYMENT METHODS</span><h3 id="deposit-address-heading">Deposit addresses</h3></div><span class="asset-screen-status">Copy before sending</span></div>
            <p class="asset-deposit-address-note">Send only the listed asset to its matching address. Confirm the network before sending USDT. Transfers are irreversible, and this portal does not monitor or automatically credit deposits.</p>
            <div class="asset-deposit-address-grid">
              <?php foreach ([
                  ['BTC', 'Bitcoin network', 'bc1qar3fqkpw0afjqz5tnlz5nwput9jea3kflae86k'],
                  ['XLM', 'Stellar network', 'GD3ZY6SWLR73BBMPIPND4LXGP3LZAE36IJ25T5DLWXZ4RE2BPLL5JBR3'],
                  ['XRP', 'XRP Ledger', 'rst93op3mzBZL1DXnH9d6QubHgMJR61Bje'],
                  ['USDT', 'Network must be confirmed', 'TGfNLUCQVUj7h3x7dsmKRp5BKDeCYf74HC'],
                  ['ETH', 'Ethereum network', '0x920fF6FCe2ED4d9f39c2A4d98316659c265f1F56'],
                  ['SOL', 'Solana network', '9hn3q9fdKcwj2UqLR2VCKPZkZFLrTJSBUES6Cq7tcHWL'],
              ] as [$currency, $network, $address]): ?>
                <article class="asset-deposit-address-card">
                  <div class="asset-deposit-address-top"><strong><?= e($currency) ?></strong><span><?= e($network) ?></span></div>
                  <code><?= e($address) ?></code>
                  <button type="button" data-copy-wallet="<?= e($address) ?>"><span>Copy address</span></button>
                </article>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>
        <?php if ($demoEnabled): ?>
          <form class="asset-demo-form" method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <?php if ($dashboardAction === 'deposit-now' || $dashboardAction === 'withdraw-now'): ?>
              <label>Method<select name="wallet" required><?php foreach ($screen['methods'] as $method => $currency): ?><option value="<?= e($currency) ?>"><?= e($method) ?></option><?php endforeach; ?></select></label>
            <?php elseif ($dashboardAction === 'transfer-now'): ?>
              <label>Wallet<select name="wallet"><option>USD</option><option>EUR</option><option>GBP</option></select></label>
              <label>Recipient name<input name="recipient" maxlength="100" placeholder="Sample recipient"></label>
              <label>Account number<input name="account_number" maxlength="60" placeholder="Demo account number"></label>
              <label>Bank<input name="bank" maxlength="100" placeholder="Sample bank"></label>
            <?php else: ?>
              <label>Plan<select name="plan"><option value="Demo Plan A">Demo Plan A</option><option value="Demo Plan B">Demo Plan B</option><option value="Demo Plan C">Demo Plan C</option></select></label>
              <input type="hidden" name="wallet" value="USD">
            <?php endif; ?>
            <label>Amount<input name="amount" type="number" min="0.01" max="1000000" step="0.01" inputmode="decimal" required placeholder="0.00"></label>
            <button class="asset-action-primary" type="submit"><?= icon('arrow') ?>Record demo <?= e($screen['kind']) ?></button>
          </form>
        <?php else: ?>
          <div class="asset-screen-notice"><span><?= icon('lock') ?></span><div><strong>Service not connected</strong><p>Only the demo account can create simulated account activity.</p></div></div>
        <?php endif; ?>
        <a class="asset-action-secondary asset-screen-cta" href="<?= e(asset_account_url(match ($dashboardAction) { 'deposit-now' => 'deposit.php', 'withdraw-now' => 'withdraw.php', 'transfer-now' => 'transfer.php', 'fdr-plans' => 'fdr.php', 'dps-plans' => 'dps.php' })) ?>"><?= icon('arrow') ?>Back to <?= e(match ($dashboardAction) { 'deposit-now' => 'Deposit History', 'withdraw-now' => 'Withdrawal History', 'transfer-now' => 'Transfer History', 'fdr-plans' => 'FDR List', 'dps-plans' => 'DPS List' }) ?></a>
      </section>
      <aside class="asset-screen-aside"><span class="asset-overline">ACCOUNT HOLDER</span><div class="asset-aside-person"><span class="asset-avatar"><?= e($dashboardInitials ?: 'Q') ?></span><strong><?= e($account['name']) ?></strong></div><div class="asset-aside-divider"></div><span class="asset-overline">ACCOUNT STATUS</span><strong class="asset-aside-status"><?= $demoEnabled ? 'Demo account' : 'Profile active' ?></strong><p>Demo activity is recorded separately and never changes a balance.</p><a href="<?= e(asset_account_url('dashboard.php')) ?>">Return to dashboard <?= icon('arrow') ?></a></aside>
    </div>
    <?php if ($dashboardAction === 'deposit-now'): ?>
    <script>
    document.querySelectorAll('[data-copy-wallet]').forEach(function (button) {
      button.addEventListener('click', function () {
        var address = button.dataset.copyWallet;
        var copy = navigator.clipboard && window.isSecureContext
          ? navigator.clipboard.writeText(address)
          : Promise.reject();
        copy.catch(function () {
          var field = document.createElement('textarea');
          field.value = address;
          field.setAttribute('readonly', '');
          field.style.position = 'fixed';
          field.style.opacity = '0';
          document.body.appendChild(field);
          field.select();
          document.execCommand('copy');
          field.remove();
        }).finally(function () {
          var label = button.querySelector('span');
          label.textContent = 'Copied';
          window.setTimeout(function () { label.textContent = 'Copy address'; }, 1500);
        });
      });
    });
    </script>
    <?php endif; ?>
<?php require __DIR__ . '/_dashboard-foot.php'; ?>
