<?php
require_once __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf();
    $st = $pdo->prepare("UPDATE offices SET name=?, address=?, phone=?, email=?, hours=?, serves=? WHERE id=? AND office_key='us'");
    $bad = false;
    foreach ((array) ($_POST['office'] ?? []) as $id => $o) {
        $o = array_map(static fn($v) => trim((string) $v), (array) $o);
        if (($o['email'] ?? '') !== '' && !filter_var($o['email'], FILTER_VALIDATE_EMAIL)) {
            $bad = true;
            continue;
        }
        if (($o['name'] ?? '') === '') {
            $bad = true;
            continue;
        }
        $st->execute([
            mb_substr($o['name'], 0, 120), mb_substr($o['address'] ?? '', 0, 255), mb_substr($o['phone'] ?? '', 0, 40),
            mb_substr($o['email'] ?? '', 0, 190), $o['hours'] ?? '', mb_substr($o['serves'] ?? '', 0, 255), (int) $id,
        ]);
    }
    flash($bad ? 'Some offices were not saved: each needs a name and a valid email (or leave email blank).' : 'Offices saved.', $bad ? 'err' : 'ok');
    redirect('offices.php');
}

$rows = $pdo->query("SELECT * FROM offices WHERE office_key='us' ORDER BY sort_order, id")->fetchAll();
admin_head('Offices', 'offices', $u);
?>
<p class="muted">Shown on <strong>Legal → Offices</strong> and on the Legal home page. A map appears automatically once a street address is entered. Leave phone or email blank to use the main contact details from Settings.</p>
<form method="post" class="form">
  <?= csrf_field() ?>
  <div class="cols">
  <?php foreach ($rows as $r): $p = 'office[' . (int) $r['id'] . ']'; ?>
    <section class="panel">
      <div class="panel-head"><h2><?= e($r['name']) ?></h2></div>
      <label>Office name *<input name="<?= $p ?>[name]" required value="<?= e($r['name']) ?>"></label>
      <label>Street address<input name="<?= $p ?>[address]" value="<?= e($r['address']) ?>" placeholder="Street, City, State/ZIP or City, Country"></label>
      <div class="grid2">
        <label>Phone<input name="<?= $p ?>[phone]" value="<?= e($r['phone']) ?>"></label>
        <label>Email<input name="<?= $p ?>[email]" type="email" value="<?= e($r['email']) ?>"></label>
      </div>
      <label>Opening hours <small>(one per line)</small><textarea name="<?= $p ?>[hours]" rows="3"><?= e($r['hours']) ?></textarea></label>
      <label>What this office handles<input name="<?= $p ?>[serves]" value="<?= e($r['serves']) ?>"></label>
    </section>
  <?php endforeach; ?>
  </div>
  <button class="btn btn-primary" type="submit">Save offices</button>
</form>
<?php admin_foot();
