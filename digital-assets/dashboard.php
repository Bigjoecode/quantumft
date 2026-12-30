<?php
require_once __DIR__ . '/_payments.php';
if (!digital_payments_ready()) { http_response_code(503); exit('The dashboard is temporarily unavailable. Please try again later.'); }
$account = asset_account_require();
$latestCredits = digital_account_ledger_for_account((int) $account['id'], 4);
$latestDebits = [];
$portfolioValue = digital_deposit_balance_usd((int) $account['id']);
$pendingDeposits = digital_deposit_pending_usd((int) $account['id']);
$todayTransactions = digital_account_ledger_today_count((int) $account['id']);
$dashboardTitle = 'Dashboard';
$dashboardActive = 'dashboard';
$dashboardHolder = strtoupper((string) ($account['username'] ?? 'USER' . $account['id']));
$dashboardAccount = 'QFS' . str_pad((string) $account['id'], 12, '0', STR_PAD_LEFT);
$referralLink = 'https://www.qfsblockledger.com?reference=user111';
require __DIR__ . '/_dashboard-head.php';
?>
    <section class="asset-summary-grid" aria-label="Account overview">
      <article class="asset-balance-card">
        <span class="asset-overline">TOTAL PORTFOLIO VALUE</span>
        <strong class="asset-balance-value">$<?= e(number_format($portfolioValue, 2)) ?></strong>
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
        <article class="asset-stat-card stat-green"><span class="asset-stat-icon"><?= icon('wallet') ?></span><strong>$<?= e(number_format($pendingDeposits, 2)) ?></strong><span>PENDING DEPOSITS</span></article>
        <article class="asset-stat-card stat-red"><span class="asset-stat-icon"><?= icon('bill') ?></span><strong>$0.00</strong><span>PENDING WITHDRAWALS</span></article>
        <article class="asset-stat-card stat-cyan"><span class="asset-stat-icon"><?= icon('transfer') ?></span><strong><?= (int) $todayTransactions ?></strong><span>TODAY'S TRANSACTIONS</span></article>
        <article class="asset-stat-card stat-purple"><span class="asset-stat-icon"><?= icon('trend') ?></span><strong>0</strong><span>RUNNING FDR</span></article>
        <article class="asset-stat-card stat-blue"><span class="asset-stat-icon"><?= icon('piggy') ?></span><strong>0</strong><span>RUNNING DPS</span></article>
      </div>
    </section>
    <section class="asset-panel asset-market-panel" data-market-chart>
      <div class="asset-panel-heading">
        <span class="asset-panel-mark"><?= icon('trend') ?></span>
        <h2>Live Crypto Charts</h2>
        <span class="asset-market-live"><i></i><span data-market-status>Loading market data</span></span>
      </div>
      <div class="asset-market-body">
        <div class="asset-market-toolbar">
          <div class="asset-market-coins" role="group" aria-label="Choose cryptocurrency">
            <button type="button" data-market-coin="bitcoin" data-symbol="BTC" aria-pressed="true">BTC</button>
            <button type="button" data-market-coin="ripple" data-symbol="XRP" aria-pressed="false">XRP</button>
            <button type="button" data-market-coin="stellar" data-symbol="XLM" aria-pressed="false">XLM</button>
            <button type="button" data-market-coin="tether" data-symbol="USDT" aria-pressed="false">USDT</button>
          </div>
          <div class="asset-market-price-block" aria-live="polite">
            <strong data-market-price>—</strong>
            <span data-market-change>—</span>
          </div>
          <div class="asset-market-ranges" role="group" aria-label="Chart time range">
            <button type="button" data-market-days="1" aria-pressed="true">24H</button>
            <button type="button" data-market-days="7" aria-pressed="false">7D</button>
            <button type="button" data-market-days="30" aria-pressed="false">30D</button>
          </div>
        </div>
        <div class="asset-market-chart-wrap">
          <canvas data-market-canvas role="img" aria-label="Bitcoin price chart for the last 24 hours"></canvas>
          <p class="asset-market-empty" data-market-empty hidden>Market chart is temporarily unavailable. Try another asset or time range.</p>
        </div>
        <div class="asset-market-foot"><span>Reference market data by CoinGecko</span><span data-market-updated>Chart refreshes automatically</span></div>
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
          <?php if ($activityRows): ?><div class="asset-ledger-rows"><?php foreach ($activityRows as $activity): ?><div class="asset-ledger-row"><span><strong><?= e($activity['reference']) ?></strong><small><?= e($activity['details']) ?></small></span><span><?= e(date('M j, Y g:i A', strtotime($activity['created_at']))) ?></span><b><?= e('$' . number_format((float) $activity['amount_usd'], 2) . ' USD') ?></b></div><?php endforeach; ?></div><?php else: ?><div class="asset-activity-empty"><strong><?= $activityTitle === 'Latest Debits' ? 'No debits yet' : 'No verified deposits yet' ?></strong></div><?php endif; ?>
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

    (function () {
      var chart = document.querySelector('[data-market-chart]');
      if (!chart || !window.fetch) return;
      var canvas = chart.querySelector('[data-market-canvas]');
      var context = canvas.getContext('2d');
      var status = chart.querySelector('[data-market-status]');
      var priceNode = chart.querySelector('[data-market-price]');
      var changeNode = chart.querySelector('[data-market-change]');
      var emptyNode = chart.querySelector('[data-market-empty]');
      var updatedNode = chart.querySelector('[data-market-updated]');
      var coin = 'bitcoin';
      var symbol = 'BTC';
      var days = '1';
      var points = [];
      var requestId = 0;
      var ids = { bitcoin: 'BTC', ripple: 'XRP', stellar: 'XLM', tether: 'USDT' };

      function drawChart() {
        var width = Math.max(280, canvas.clientWidth || 640);
        var height = canvas.clientHeight || 230;
        var ratio = window.devicePixelRatio || 1;
        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        context.clearRect(0, 0, width, height);
        if (points.length < 2) return;

        var values = points.map(function (point) { return Number(point[1]); }).filter(Number.isFinite);
        if (values.length < 2) return;
        var min = Math.min.apply(null, values);
        var max = Math.max.apply(null, values);
        var pad = { top: 18, right: 8, bottom: 14, left: 8 };
        var span = max - min || Math.max(max * 0.005, 0.000001);
        var innerWidth = width - pad.left - pad.right;
        var innerHeight = height - pad.top - pad.bottom;
        context.lineWidth = 1;
        context.strokeStyle = 'rgba(141,165,192,.13)';
        [0, 0.5, 1].forEach(function (fraction) {
          var y = pad.top + innerHeight * fraction;
          context.beginPath(); context.moveTo(pad.left, y); context.lineTo(width - pad.right, y); context.stroke();
        });
        var coords = values.map(function (value, index) {
          return { x: pad.left + innerWidth * index / (values.length - 1), y: pad.top + innerHeight * (1 - (value - min) / span) };
        });
        var gradient = context.createLinearGradient(0, pad.top, 0, height);
        gradient.addColorStop(0, 'rgba(0,217,255,.22)');
        gradient.addColorStop(1, 'rgba(0,217,255,0)');
        context.beginPath();
        context.moveTo(coords[0].x, height - pad.bottom);
        coords.forEach(function (point) { context.lineTo(point.x, point.y); });
        context.lineTo(coords[coords.length - 1].x, height - pad.bottom);
        context.closePath(); context.fillStyle = gradient; context.fill();
        context.beginPath();
        coords.forEach(function (point, index) { if (index === 0) context.moveTo(point.x, point.y); else context.lineTo(point.x, point.y); });
        context.strokeStyle = '#00d9ff'; context.lineWidth = 2.5; context.lineJoin = 'round'; context.lineCap = 'round'; context.stroke();
        var last = coords[coords.length - 1];
        context.beginPath(); context.arc(last.x, last.y, 4, 0, Math.PI * 2); context.fillStyle = '#00d9ff'; context.fill();
      }

      function loadChart() {
        var currentRequest = ++requestId;
        status.textContent = 'Loading ' + symbol + '…';
        emptyNode.hidden = true;
        var url = 'https://api.coingecko.com/api/v3/coins/' + encodeURIComponent(coin) + '/market_chart?vs_currency=usd&days=' + encodeURIComponent(days);
        fetch(url, { cache: 'no-store' }).then(function (response) {
          if (!response.ok) throw new Error('Market data unavailable');
          return response.json();
        }).then(function (data) {
          if (currentRequest !== requestId || !Array.isArray(data.prices) || data.prices.length < 2) return;
          points = data.prices;
          var first = Number(points[0][1]);
          var last = Number(points[points.length - 1][1]);
          var change = first ? ((last - first) / first) * 100 : 0;
          var digits = last >= 100 ? 2 : (last >= 1 ? 4 : 6);
          priceNode.textContent = '$' + last.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: digits });
          changeNode.textContent = (change >= 0 ? '+' : '') + change.toFixed(2) + '% over ' + (days === '1' ? '24H' : days + 'D');
          changeNode.classList.toggle('is-down', change < 0);
          status.textContent = symbol + ' · LIVE';
          updatedNode.textContent = 'Updated ' + new Date().toLocaleTimeString();
          canvas.setAttribute('aria-label', symbol + ' price chart for the last ' + (days === '1' ? '24 hours' : days + ' days'));
          drawChart();
        }).catch(function () {
          if (currentRequest !== requestId) return;
          points = [];
          status.textContent = 'Market data unavailable';
          emptyNode.hidden = false;
          priceNode.textContent = '—';
          changeNode.textContent = '—';
          drawChart();
        });
      }

      chart.querySelectorAll('[data-market-coin]').forEach(function (button) {
        button.addEventListener('click', function () {
          coin = button.dataset.marketCoin;
          symbol = ids[coin] || 'BTC';
          chart.querySelectorAll('[data-market-coin]').forEach(function (item) { item.setAttribute('aria-pressed', item === button ? 'true' : 'false'); });
          loadChart();
        });
      });
      chart.querySelectorAll('[data-market-days]').forEach(function (button) {
        button.addEventListener('click', function () {
          days = button.dataset.marketDays;
          chart.querySelectorAll('[data-market-days]').forEach(function (item) { item.setAttribute('aria-pressed', item === button ? 'true' : 'false'); });
          loadChart();
        });
      });
      window.addEventListener('resize', drawChart);
      loadChart();
      window.setInterval(loadChart, 300000);
    })();
    </script>
<?php require __DIR__ . '/_dashboard-foot.php'; ?>
