<?php
require_once __DIR__ . '/_boot.php';
require_once __DIR__ . '/../digital-assets/_payments.php';
$u = require_login();
require_admin($u);
if (!digital_payments_ready()) { http_response_code(503); exit('Deposit requests are unavailable.'); }
$statuses = ['pending_review' => 'Pending review', 'approved' => 'Approved', 'rejected' => 'Rejected'];
$status = (string) ($_GET['status'] ?? 'pending_review');
if (!isset($statuses[$status]) && $status !== 'all') $status = 'pending_review';
$where = $status === 'all' ? '' : ' WHERE r.status = ?';
$sql = 'SELECT r.id, r.request_no, r.method_name, r.asset_symbol, r.network, r.amount_usd, r.status, r.created_at, a.name, a.email FROM digital_deposit_requests r LEFT JOIN digital_asset_accounts a ON a.id = r.account_id' . $where . ' ORDER BY r.id DESC LIMIT 250';
$st = db()->prepare($sql);
$st->execute($status === 'all' ? [] : [$status]);
$requests = $st->fetchAll() ?: [];
$pendingCount = (int) db()->query("SELECT COUNT(*) FROM digital_deposit_requests WHERE status = 'pending_review'")->fetchColumn();
admin_head('Digital Deposit Requests', 'deposit-requests', $u);
?>
<p class="lede">Review user-submitted payment evidence. Approving a request credits its requested USD amount to the account ledger; verify the transfer and destination first.</p>
<div class="filters"><div class="seg">
  <?php foreach ($statuses as $key => $label): ?><a href="?status=<?= e($key) ?>" class="<?= $status === $key ? 'on' : '' ?>"><?= e($label) ?><?= $key === 'pending_review' ? ' (' . $pendingCount . ')' : '' ?></a><?php endforeach; ?>
  <a href="?status=all" class="<?= $status === 'all' ? 'on' : '' ?>">All</a>
</div></div>
<section class="panel">
  <?php if (!$requests): ?><p class="empty">No deposit requests in this view.</p><?php else: ?>
  <table class="tbl"><thead><tr><th>Received</th><th>Request</th><th>Account holder</th><th>Method</th><th>Amount requested</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($requests as $request): ?><tr class="row-link" onclick="location.href='<?= e(admin_url('deposit-request.php?id=' . (int) $request['id'])) ?>'">
    <td class="nowrap"><?= e(date('M j, Y g:ia', strtotime($request['created_at']))) ?></td>
    <td><a href="<?= e(admin_url('deposit-request.php?id=' . (int) $request['id'])) ?>"><strong><?= e($request['request_no']) ?></strong></a></td>
    <td><?= e($request['name'] ?: 'Account unavailable') ?><br><small class="muted"><?= e($request['email'] ?: '') ?></small></td>
    <td><?= e($request['method_name']) ?> · <?= e($request['asset_symbol']) ?><br><small class="muted"><?= e($request['network']) ?></small></td>
    <td class="num"><?= e(fmt_money($request['amount_usd'], 'USD')) ?></td><td><span class="badge badge-<?= e($request['status']) ?>"><?= e($statuses[$request['status']] ?? 'Unknown') ?></span></td>
  </tr><?php endforeach; ?>
  </tbody></table><?php endif; ?>
</section>
<?php admin_foot(); ?>
