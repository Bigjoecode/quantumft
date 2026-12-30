<?php
require_once __DIR__ . '/_boot.php';
require_once __DIR__ . '/../digital-assets/_payments.php';
$u = require_login();
require_admin($u);
if (!digital_payments_ready()) { http_response_code(503); exit('Deposit request is unavailable.'); }
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$st = db()->prepare('SELECT r.*, a.name AS account_name, a.email AS account_email FROM digital_deposit_requests r LEFT JOIN digital_asset_accounts a ON a.id = r.account_id WHERE r.id = ?');
$st->execute([$id]);
$request = $st->fetch();
if (!$request) { http_response_code(404); exit('Deposit request not found.'); }
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $decision = post('decision');
    $note = post('review_note');
    $verifiedAmount = post('verified_amount_usd');
    if (!in_array($decision, ['approved', 'rejected'], true)) $errors[] = 'Choose approve or reject.';
    if (mb_strlen($note) > 500) $errors[] = 'Review note must be 500 characters or fewer.';
    if ($decision === 'approved' && (!preg_match('/^\d{1,9}(?:\.\d{1,2})?$/', $verifiedAmount) || (float) $verifiedAmount < 1 || (float) $verifiedAmount > 1000000)) $errors[] = 'Enter the verified credit amount between $1.00 and $1,000,000.00.';
    if ($decision === 'rejected' && $note === '') $errors[] = 'Add a brief reason before rejecting the request.';
    if (!$errors && digital_deposit_review($id, (int) $u['id'], $decision, $note, $verifiedAmount)) {
        flash($decision === 'approved' ? 'Deposit approved and credited to the account ledger.' : 'Deposit request rejected.');
        redirect('deposit-request.php?id=' . $id);
    }
    if (!$errors) $errors[] = 'This request was already reviewed or could not be updated.';
    $request['review_note'] = $note;
}
admin_head('Deposit Request ' . $request['request_no'], 'deposit-requests', $u);
?>
<p><a href="<?= e(admin_url('deposit-requests.php')) ?>">← All deposit requests</a></p>
<?php foreach ($errors as $error): ?><div class="flash flash-err"><?= e($error) ?></div><?php endforeach; ?>
<div class="cols">
  <section class="panel">
    <div class="panel-head"><h2><?= e($request['request_no']) ?></h2><span class="badge badge-<?= e($request['status']) ?>"><?= e(match ($request['status']) { 'approved' => 'Approved', 'rejected' => 'Rejected', default => 'Pending review' }) ?></span></div>
    <div class="profile-details">
      <div><small>Account holder</small><strong><?= e($request['account_name'] ?: 'Account unavailable') ?></strong></div>
      <div><small>Email</small><strong><?= e($request['account_email'] ?: '—') ?></strong></div>
      <div><small>Amount requested</small><strong><?= e(fmt_money($request['amount_usd'], 'USD')) ?></strong></div>
      <?php if ($request['credited_amount_usd'] !== null): ?><div><small>Amount credited</small><strong><?= e(fmt_money($request['credited_amount_usd'], 'USD')) ?></strong></div><?php endif; ?>
      <div><small>Submitted</small><strong><?= e(date('M j, Y g:i A', strtotime($request['created_at']))) ?></strong></div>
      <div><small>Payment method</small><strong><?= e($request['method_name']) ?> (<?= e($request['asset_symbol']) ?>)</strong></div>
      <div><small>Network</small><strong><?= e($request['network']) ?></strong></div>
      <div><small>Receiving address at submission</small><code class="secret"><?= e($request['receiving_address']) ?></code></div>
      <div><small>Transaction ID</small><strong><?= e($request['transaction_hash'] ?: 'Not provided') ?></strong></div>
      <div><small>Payment proof</small><a href="<?= e(admin_url('deposit-proof.php?id=' . (int) $request['id'])) ?>" target="_blank" rel="noopener">Open uploaded proof</a></div>
    </div>
    <?php if ($request['review_note'] !== ''): ?><p><strong>Review note:</strong> <?= e($request['review_note']) ?></p><?php endif; ?>
    <?php if ($request['status'] === 'pending_review'): ?>
      <form method="post" class="form" style="margin-top:1.5rem">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $id ?>">
        <label>Verified amount to credit (USD)<input type="number" name="verified_amount_usd" min="1.00" max="1000000.00" step="0.01" required value="<?= e((string) $request['amount_usd']) ?>"></label>
        <label>Review note<textarea name="review_note" rows="3" maxlength="500"><?= e($request['review_note']) ?></textarea></label>
        <div class="quick"><button class="btn btn-primary" type="submit" name="decision" value="approved" data-confirm="Confirm the payment proof and credit this USD amount to the account ledger?">Approve and credit</button>
          <button class="btn" type="submit" name="decision" value="rejected" data-confirm="Reject this deposit request?">Reject request</button></div>
      </form>
    <?php endif; ?>
  </section>
</div>
<?php admin_foot(); ?>
