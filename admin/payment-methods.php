<?php
require_once __DIR__ . '/_boot.php';
require_once __DIR__ . '/../digital-assets/_payments.php';
$u = require_login();
require_admin($u);
if (!digital_payments_ready()) { http_response_code(503); exit('Digital payment settings are unavailable.'); }
$pdo = db();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$method = ['id' => 0, 'name' => '', 'asset_symbol' => '', 'network' => '', 'address' => '', 'instructions' => '', 'active' => 1, 'sort_order' => 100];
$errors = [];
if ($id) {
    $method = digital_payment_method($id, false) ?: $method;
    if (!(int) $method['id']) { flash('Payment method not found.', 'err'); redirect('payment-methods.php'); }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $action = post('action');
    if ($action === 'toggle') {
        $methodId = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE digital_payment_methods SET active = 1 - active WHERE id = ?')->execute([$methodId]);
        flash('Payment method status updated.');
        redirect('payment-methods.php');
    }
    $method['name'] = post('name');
    $method['asset_symbol'] = strtoupper(post('asset_symbol'));
    $method['network'] = post('network');
    $method['address'] = trim((string) ($_POST['address'] ?? ''));
    $method['instructions'] = post('instructions');
    $method['active'] = empty($_POST['active']) ? 0 : 1;
    $method['sort_order'] = max(0, min(9999, (int) ($_POST['sort_order'] ?? 100)));
    if ($method['name'] === '' || mb_strlen($method['name']) > 80) $errors[] = 'Name is required and must be 80 characters or fewer.';
    if (!preg_match('/^[A-Z0-9]{2,16}$/', $method['asset_symbol'])) $errors[] = 'Asset symbol must use 2 to 16 letters or numbers.';
    if ($method['network'] === '' || mb_strlen($method['network']) > 100) $errors[] = 'Network is required and must be 100 characters or fewer.';
    if ($method['address'] === '' || mb_strlen($method['address']) > 255 || preg_match('/[\x00-\x1F\x7F]/', $method['address'])) $errors[] = 'Address is required and must be 255 characters or fewer.';
    if (mb_strlen($method['instructions']) > 500) $errors[] = 'Instructions must be 500 characters or fewer.';
    if (!$errors) {
        try {
            if ($id) {
                $st = $pdo->prepare('UPDATE digital_payment_methods SET name=?, asset_symbol=?, network=?, address=?, instructions=?, active=?, sort_order=? WHERE id=?');
                $st->execute([$method['name'], $method['asset_symbol'], $method['network'], $method['address'], $method['instructions'], $method['active'], $method['sort_order'], $id]);
            } else {
                $st = $pdo->prepare('INSERT INTO digital_payment_methods (name, asset_symbol, network, address, instructions, active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $st->execute([$method['name'], $method['asset_symbol'], $method['network'], $method['address'], $method['instructions'], $method['active'], $method['sort_order']]);
                $id = (int) $pdo->lastInsertId();
            }
            flash('Payment method saved.');
            redirect('payment-methods.php?id=' . $id);
        } catch (PDOException $e) {
            $errors[] = 'The payment method could not be saved. Check that this asset and address are not already listed.';
        }
    }
}
$methods = digital_payment_methods(false);
admin_head('Digital Payment Methods', 'payment-methods', $u);
?>
<p class="lede">Manage the receiving addresses available to Digital Assets account holders. Only active methods appear in the deposit form. Confirm each network and destination before activation.</p>
<?php foreach ($errors as $error): ?><div class="flash flash-err"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="form cols">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $id ?>"><input type="hidden" name="action" value="save">
  <section class="panel">
    <h2><?= $id ? 'Edit payment method' : 'Add payment method' ?></h2>
    <div class="grid2">
      <label>Name<input name="name" required maxlength="80" value="<?= e($method['name']) ?>" placeholder="Bitcoin"></label>
      <label>Asset symbol<input name="asset_symbol" required maxlength="16" value="<?= e($method['asset_symbol']) ?>" placeholder="BTC"></label>
      <label>Network<input name="network" required maxlength="100" value="<?= e($method['network']) ?>" placeholder="Bitcoin network"></label>
      <label>Display order<input name="sort_order" type="number" min="0" max="9999" value="<?= (int) $method['sort_order'] ?>"></label>
    </div>
    <label>Receiving address<input class="mono-area" name="address" required maxlength="255" value="<?= e($method['address']) ?>" autocomplete="off"></label>
    <label>Payment instructions<textarea name="instructions" maxlength="500" rows="3" placeholder="Network, memo, tag, or transfer instructions"><?= e($method['instructions']) ?></textarea></label>
    <label class="checkline"><input type="checkbox" name="active" value="1"<?= (int) $method['active'] ? ' checked' : '' ?>> Available to account holders</label>
    <?php if ($method['asset_symbol'] === 'USDT'): ?><p class="muted">Enable this USDT method only after entering the exact supported network.</p><?php endif; ?>
    <button class="btn btn-primary" type="submit">Save payment method</button>
  </section>
</form>
<section class="panel">
  <div class="panel-head"><h2>Configured methods</h2><a href="<?= e(admin_url('payment-methods.php')) ?>">Add another</a></div>
  <?php if (!$methods): ?><p class="empty">No payment methods are configured.</p><?php else: ?>
  <table class="tbl"><thead><tr><th>Method</th><th>Network</th><th>Receiving address</th><th>Status</th><th>Actions</th></tr></thead><tbody>
  <?php foreach ($methods as $item): ?><tr>
    <td><strong><?= e($item['name']) ?> · <?= e($item['asset_symbol']) ?></strong><br><small class="muted">Order <?= (int) $item['sort_order'] ?></small></td>
    <td><?= e($item['network']) ?></td><td><code class="mono-area"><?= e($item['address']) ?></code></td>
    <td><?= (int) $item['active'] ? status_badge('active') : status_badge('disabled') ?></td>
    <td><a href="<?= e(admin_url('payment-methods.php?id=' . (int) $item['id'])) ?>">Edit</a>
      <form method="post" style="display:inline" data-confirm="Change the availability of this payment method?">
        <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
        <button class="btn btn-small" type="submit"><?= (int) $item['active'] ? 'Disable' : 'Enable' ?></button>
      </form>
    </td>
  </tr><?php endforeach; ?>
  </tbody></table><?php endif; ?>
</section>
<?php admin_foot(); ?>
