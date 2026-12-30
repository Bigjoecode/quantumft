<?php
require_once __DIR__ . '/_payments.php';
if (!digital_payments_ready()) { http_response_code(503); exit('The account workspace is temporarily unavailable. Please try again later.'); }
$account = asset_account_require();
$actionScreens = [
    'deposit-now' => ['title' => 'Fund account', 'description' => 'Choose an active payment method, enter the amount requested in USD, and submit payment proof for administrator review.', 'kind' => 'deposit'],
    'withdraw-now' => ['title' => 'Withdraw Money', 'description' => 'Choose a withdrawal method and submit a simulated withdrawal for this demo account.', 'kind' => 'withdrawal', 'methods' => ['Bank Withdrawal · USD' => 'USD', 'USDT · TRC20' => 'USDT', 'Bitcoin · BTC' => 'BTC', 'Ethereum · ETH' => 'ETH']],
    'transfer-now' => ['title' => 'Transfer Money Within QFS Blockledger', 'description' => 'Enter sample details to create a simulated transfer record. No funds will be sent.', 'kind' => 'transfer'],
    'fdr-plans' => ['title' => 'Fixed Deposit Receipt Plans', 'description' => 'Select a demo plan and amount to see how an application appears in account history. No return or contract is created.', 'kind' => 'fdr', 'plans' => 3],
    'dps-plans' => ['title' => 'Deposit Pension Scheme Plans', 'description' => 'Select a demo plan and amount to see how an application appears in account history. No return or contract is created.', 'kind' => 'dps', 'plans' => 3],
];
$screen = $actionScreens[$dashboardAction] ?? null;
if (!$screen) { http_response_code(404); exit('Account page not found.'); }
$demoEnabled = $dashboardAction !== 'deposit-now' && !empty($account['demo_mode']) && asset_demo_ready();
$paymentMethods = $dashboardAction === 'deposit-now' ? digital_payment_methods() : [];
$formError = '';
$flash = $_SESSION['asset_demo_notice'] ?? null;
unset($_SESSION['asset_demo_notice']);
if ($dashboardAction === 'deposit-now') {
    $flash = $_SESSION['digital_deposit_notice'] ?? null;
    unset($_SESSION['digital_deposit_notice']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($dashboardAction === 'deposit-now') {
        if (!csrf_valid()) {
            $formError = 'Your session expired. Refresh the page and try again.';
        } else {
            try {
                $requestNo = digital_deposit_submit(
                    $account,
                    (int) ($_POST['payment_method_id'] ?? 0),
                    (string) ($_POST['amount_usd'] ?? ''),
                    trim((string) ($_POST['transaction_hash'] ?? '')),
                    $_FILES['proof'] ?? []
                );
                $_SESSION['digital_deposit_notice'] = $requestNo;
                header('Location: ' . asset_account_url('deposit.php'));
                exit;
            } catch (RuntimeException $e) {
                $formError = $e->getMessage();
            }
        }
    } elseif (!$demoEnabled) {
        http_response_code(403);
        $formError = 'Demo actions are only available on a demo account.';
    } elseif (!csrf_valid()) {
        $formError = 'Your session expired. Refresh the page and try again.';
    } else {
        $amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_FLOAT);
        $wallet = strtoupper(trim((string) ($_POST['wallet'] ?? 'USD')));
        $details = trim((string) ($_POST['method'] ?? $_POST['plan'] ?? ''));
        if ($dashboardAction === 'withdraw-now') {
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
    <div class="asset-screen-grid<?= $dashboardAction === 'deposit-now' ? ' asset-deposit-live-grid' : '' ?>">
      <section class="asset-screen-card">
        <div class="asset-screen-title"><span class="asset-screen-icon"><?= icon('coins') ?></span><div><span class="asset-overline">ACCOUNT WORKSPACE</span><h2><?= e($screen['title']) ?></h2></div><span class="asset-screen-status"><?= $dashboardAction === 'deposit-now' ? ($paymentMethods ? 'LIVE REQUEST' : 'No methods available') : ($demoEnabled ? 'DEMO MODE' : 'Unavailable') ?></span></div>
        <?php if ($demoEnabled && $dashboardAction !== 'deposit-now'): ?><div class="asset-demo-banner"><?= icon('shield') ?><span>Simulation only. No real money, crypto, or investment contract is created.</span></div><?php endif; ?>
        <?php if ($flash && $dashboardAction === 'deposit-now'): ?><div class="asset-demo-result"><strong>Deposit request submitted</strong><span><?= e((string) $flash) ?> · Pending administrator review.</span><a href="<?= e(asset_account_url('deposit.php')) ?>">View request <?= icon('arrow') ?></a></div><?php elseif ($flash): ?><div class="asset-demo-result"><strong>Sample transaction recorded</strong><span><?= e((string) $flash) ?> · No funds moved.</span><a href="<?= e(asset_account_url('transactions.php')) ?>">View history <?= icon('arrow') ?></a></div><?php endif; ?>
        <?php if ($formError): ?><div class="asset-demo-error" role="alert"><?= e($formError) ?></div><?php endif; ?>
        <p class="asset-screen-description"><?= e($screen['description']) ?></p>
        <?php if ($dashboardAction === 'deposit-now'): ?>
          <?php if ($paymentMethods): ?>
          <form class="asset-deposit-live-form" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <label>Payment method<select name="payment_method_id" data-deposit-method required><?php foreach ($paymentMethods as $index => $method): ?><option value="<?= (int) $method['id'] ?>" data-name="<?= e($method['name']) ?>" data-symbol="<?= e($method['asset_symbol']) ?>" data-network="<?= e($method['network']) ?>" data-address="<?= e($method['address']) ?>" data-instructions="<?= e($method['instructions']) ?>"<?= $index === 0 ? ' selected' : '' ?>><?= e($method['name'] . ' · ' . $method['asset_symbol']) ?></option><?php endforeach; ?></select></label>
            <label>Amount in USD<input name="amount_usd" data-deposit-amount type="number" min="1.00" max="1000000.00" step="0.01" inputmode="decimal" required placeholder="100.00"></label>
            <label>Transaction ID <span class="asset-deposit-optional">Optional</span><input name="transaction_hash" maxlength="190" placeholder="Paste the blockchain transaction ID"></label>
            <label>Proof of payment<input name="proof" type="file" required accept="image/png,image/jpeg,image/webp,application/pdf"><small>Upload a PNG, JPG, WebP, or PDF up to 1 MB.</small></label>
            <button class="asset-action-primary" type="submit"<?= !$paymentMethods ? ' disabled' : '' ?>><?= icon('arrow') ?>Submit deposit request</button>
          </form>
          <?php else: ?><div class="asset-screen-notice"><span><?= icon('lock') ?></span><div><strong>No active payment methods</strong><p>An administrator must configure a receiving method before deposits can be submitted.</p></div></div><?php endif; ?>
          <a class="asset-action-secondary asset-screen-cta" href="<?= e(asset_account_url('deposit.php')) ?>"><?= icon('list-check') ?>View deposit requests</a>
        <?php elseif ($demoEnabled): ?>
          <form class="asset-demo-form" method="post">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <?php if ($dashboardAction === 'withdraw-now'): ?>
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
        <?php if ($dashboardAction !== 'deposit-now'): ?><a class="asset-action-secondary asset-screen-cta" href="<?= e(asset_account_url(match ($dashboardAction) { 'withdraw-now' => 'withdraw.php', 'transfer-now' => 'transfer.php', 'fdr-plans' => 'fdr.php', 'dps-plans' => 'dps.php' })) ?>"><?= icon('arrow') ?>Back to <?= e(match ($dashboardAction) { 'withdraw-now' => 'Withdrawal History', 'transfer-now' => 'Transfer History', 'fdr-plans' => 'FDR List', 'dps-plans' => 'DPS List' }) ?></a><?php endif; ?>
      </section>
      <?php if ($dashboardAction === 'deposit-now'): ?>
        <aside class="asset-deposit-details" data-deposit-details>
          <span class="asset-overline">PAYMENT METHOD</span><h2 data-detail-name><?= e($paymentMethods[0]['name'] ?? 'No payment method') ?></h2>
          <div class="asset-deposit-amount-grid"><div><small>Amount requested</small><strong data-detail-usd>$0.00</strong></div><div><small>Estimated amount</small><strong data-detail-estimate>—</strong></div></div>
          <div class="asset-deposit-network"><span>Network</span><strong data-detail-network><?= e($paymentMethods[0]['network'] ?? 'Not configured') ?></strong></div>
          <div class="asset-deposit-qr">Payment QR code not configured.</div>
          <label class="asset-deposit-address-label">Receiving wallet address<code data-detail-address><?= e($paymentMethods[0]['address'] ?? 'No receiving address configured') ?></code></label>
          <button class="asset-deposit-copy" type="button" data-copy-wallet="<?= e($paymentMethods[0]['address'] ?? '') ?>"<?= empty($paymentMethods) ? ' disabled' : '' ?>><span>Copy address</span></button>
          <p class="asset-deposit-instructions" data-detail-instructions><?= e($paymentMethods[0]['instructions'] ?? '') ?></p>
          <div class="asset-deposit-review"><span>Request details</span><strong>Request status: Pending review</strong><small>Funds are credited only after administrator verification.</small></div>
        </aside>
      <?php else: ?>
        <aside class="asset-screen-aside"><span class="asset-overline">ACCOUNT HOLDER</span><div class="asset-aside-person"><span class="asset-avatar"><?= e($dashboardInitials ?: 'Q') ?></span><strong><?= e($account['name']) ?></strong></div><div class="asset-aside-divider"></div><span class="asset-overline">ACCOUNT STATUS</span><strong class="asset-aside-status"><?= $demoEnabled ? 'Demo account' : 'Profile active' ?></strong><p>Demo activity is recorded separately and never changes a balance.</p><a href="<?= e(asset_account_url('dashboard.php')) ?>">Return to dashboard <?= icon('arrow') ?></a></aside>
      <?php endif; ?>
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
    var methodSelect = document.querySelector('[data-deposit-method]');
    var amountInput = document.querySelector('[data-deposit-amount]');
    var details = document.querySelector('[data-deposit-details]');
    var prices = {};
    function updateDepositPreview() {
      if (!methodSelect || !details) return;
      var option = methodSelect.options[methodSelect.selectedIndex];
      var address = option.dataset.address || '';
      details.querySelector('[data-detail-name]').textContent = option.dataset.name + ' · ' + option.dataset.symbol;
      details.querySelector('[data-detail-network]').textContent = option.dataset.network;
      details.querySelector('[data-detail-address]').textContent = address || 'No receiving address configured';
      details.querySelector('[data-detail-instructions]').textContent = option.dataset.instructions || 'Confirm the selected network before sending.';
      details.querySelector('[data-copy-wallet]').dataset.copyWallet = address;
      var usd = Number(amountInput && amountInput.value || 0);
      details.querySelector('[data-detail-usd]').textContent = '$' + usd.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
      var symbol = option.dataset.symbol;
      var coinId = { BTC: 'bitcoin', ETH: 'ethereum', XRP: 'ripple', XLM: 'stellar', USDT: 'tether', SOL: 'solana' }[symbol];
      var price = prices[coinId];
      details.querySelector('[data-detail-estimate]').textContent = price > 0 && usd > 0 ? (usd / price).toLocaleString('en-US', { maximumFractionDigits: 8 }) + ' ' + symbol : '—';
    }
    if (methodSelect) methodSelect.addEventListener('change', updateDepositPreview);
    if (amountInput) amountInput.addEventListener('input', updateDepositPreview);
    updateDepositPreview();
    if (methodSelect && window.fetch) {
      fetch('https://api.coingecko.com/api/v3/simple/price?ids=bitcoin,ethereum,ripple,stellar,tether,solana&vs_currencies=usd')
        .then(function (response) { return response.ok ? response.json() : Promise.reject(); })
        .then(function (data) { prices = Object.keys(data).reduce(function (out, id) { out[id] = Number(data[id].usd); return out; }, {}); updateDepositPreview(); })
        .catch(function () {});
    }
    </script>
    <?php endif; ?>
<?php require __DIR__ . '/_dashboard-foot.php'; ?>
