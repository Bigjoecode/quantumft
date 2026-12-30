<?php
require_once __DIR__ . '/_boot.php';
$m = require_member();
$pdo = db();

$old = ['purpose' => '', 'amount' => '', 'currency' => 'USD', 'needed_by' => '', 'details' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    portal_csrf_or_fail();
    foreach ($old as $k => $_) {
        $old[$k] = trim((string) ($_POST[$k] ?? ''));
    }
    if (!isset(REQUEST_PURPOSES[$old['purpose']])) $errors[] = 'Choose what the request is for.';
    if (!in_array($old['currency'], ['USD', 'NGN'], true)) $old['currency'] = 'USD';
    $amount = null;
    if ($old['amount'] !== '') {
        $clean = str_replace([',', ' '], '', $old['amount']);
        if (!is_numeric($clean) || (float) $clean <= 0 || (float) $clean > 999999999999) {
            $errors[] = 'Enter the amount as a number, or leave it blank.';
        } else {
            $amount = number_format((float) $clean, 2, '.', '');
        }
    }
    $needed = null;
    if ($old['needed_by'] !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $old['needed_by']);
        if (!$d || $d->format('Y-m-d') !== $old['needed_by']) {
            $errors[] = 'Choose a valid date.';
        } else {
            $needed = $old['needed_by'];
        }
    }
    if (mb_strlen($old['details']) < 20 || mb_strlen($old['details']) > 5000) $errors[] = 'Please explain the request (20–5000 characters).';

    if (!$errors) {
        $pdo->prepare('INSERT INTO distribution_requests (member_id, purpose, amount, currency, needed_by, details) VALUES (?,?,?,?,?,?)')
            ->execute([$m['id'], $old['purpose'], $amount, $old['currency'], $needed, $old['details']]);
        try {
            notify_new_request($m, (int) $pdo->lastInsertId(), REQUEST_PURPOSES[$old['purpose']] ?? $old['purpose'], fmt_money($amount === null ? null : (string) $amount, $old['currency']));
        } catch (Throwable $e) {
        }
        csrf_rotate();
        pflash('Your request has been sent to the trustees. You will see their response here.');
        portal_redirect('requests.php');
    }
}

$st = $pdo->prepare('SELECT * FROM distribution_requests WHERE member_id = ? ORDER BY created_at DESC');
$st->execute([$m['id']]);
$reqs = $st->fetchAll();

portal_head('Distribution requests', 'requests', $m);
?>
<div class="p-head"><div><h1>Distribution requests</h1><p>Ask the trustees for support from the trust, for example education, health or housing costs.</p></div></div>

<div class="p-grid">
  <section>
    <?php if (!$reqs): ?><div class="p-panel"><p class="p-empty">You haven't made any requests yet.</p></div><?php endif; ?>
    <?php foreach ($reqs as $r): ?>
      <div class="req" id="req-<?= (int) $r['id'] ?>">
        <div class="req-top">
          <div>
            <h3><?= e(REQUEST_PURPOSES[$r['purpose']] ?? $r['purpose']) ?> · <?= e(fmt_money($r['amount'], $r['currency'])) ?></h3>
            <small>Request #<?= (int) $r['id'] ?> · sent <?= e(date('M j, Y', strtotime($r['created_at']))) ?><?= $r['needed_by'] ? ' · needed by ' . e(date('M j, Y', strtotime($r['needed_by']))) : '' ?></small>
          </div>
          <?= request_badge($r['status']) ?>
        </div>
        <p><?= nl2br(e($r['details'])) ?></p>
        <?php if ($r['response']): ?>
          <div class="response"><b>Trustees' response<?= $r['decided_by'] ? ' · ' . e($r['decided_by']) : '' ?></b><?= nl2br(e($r['response'])) ?></div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </section>

  <section class="p-panel" id="new">
    <div class="p-panel-head"><h2>New request</h2></div>
    <?php if ($errors): ?><div class="alert alert-err"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form method="post" class="form" action="<?= e(portal_url('requests.php#new')) ?>">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="field">
        <label for="purpose">What is it for?</label>
        <select id="purpose" name="purpose" required>
          <option value="">Choose…</option>
          <?php foreach (REQUEST_PURPOSES as $k => $label): ?><option value="<?= e($k) ?>"<?= $old['purpose'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="form-row">
        <div class="field"><label for="amount">Amount <span>(optional)</span></label><input id="amount" name="amount" inputmode="decimal" placeholder="e.g. 4,500" value="<?= e($old['amount']) ?>"></div>
        <div class="field"><label for="currency">Currency</label><select id="currency" name="currency"><option<?= $old['currency'] === 'USD' ? ' selected' : '' ?>>USD</option><option<?= $old['currency'] === 'NGN' ? ' selected' : '' ?>>NGN</option></select></div>
      </div>
      <div class="field"><label for="needed_by">Needed by <span>(optional)</span></label><input id="needed_by" name="needed_by" type="date" value="<?= e($old['needed_by']) ?>"></div>
      <div class="field"><label for="details">Details</label><textarea id="details" name="details" required maxlength="5000" placeholder="What the money is for, who it would be paid to (for example a school or hospital), and any documents you can share."><?= e($old['details']) ?></textarea></div>
      <p class="price-note" style="margin:0">Trustees decide requests at their discretion under the trust deed, often by paying the provider directly. Never send bank passwords or card details here.</p>
      <button class="btn btn-primary" type="submit">Send to trustees <?= icon('arrow') ?></button>
    </form>
  </section>
</div>
<?php portal_foot();
