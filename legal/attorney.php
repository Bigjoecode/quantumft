<?php
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/legal-parts.php';

$a = find_by($ATTORNEYS, 'slug', (string) ($_GET['id'] ?? ''));
if (!$a) {
    http_response_code(404);
}

$site = 'legal';
$active = 'attorneys';
$pageTitle = $a ? $a['name'] . ' – ' . $a['title'] : 'Attorney Not Found';
$pageDesc = $a ? ($a['name'] . ', ' . $a['title'] . ' at QFT Legal.') : null;
require __DIR__ . '/../includes/header.php';
?>

<?php if (!$a): ?>
<section class="hero page-hero legal-band">
  <div class="container">
    <div class="crumbs"><a href="<?= e(base_url('legal/attorneys.php')) ?>">Attorneys</a> / Not found</div>
    <h1>Profile not found</h1>
    <p class="lead">This attorney profile isn't available.</p>
    <div class="hero-actions" style="margin-top:1.5rem"><a class="btn btn-primary" href="<?= e(base_url('legal/attorneys.php')) ?>">View all attorneys</a></div>
  </div>
</section>
<?php else:
    $areas = array_map(static fn($k) => $PRACTICE_AREAS[$k][1] ?? $k, $a['practice'] ?? []);
    $office = $OFFICES[$a['office'] ?? ''] ?? null;
?>
<section class="hero page-hero legal-band">
  <div class="container">
    <div class="crumbs"><a href="<?= e(base_url('legal/attorneys.php')) ?>">Attorneys</a> / <?= e($a['name']) ?></div>
    <span class="eyebrow"><?= e($a['title']) ?></span>
    <h1><?= e($a['name']) ?></h1>
  </div>
</section>

<section class="section">
  <div class="container profile">
    <aside class="profile-side">
      <?= attorney_photo($a) ?>
      <div class="profile-facts">
        <?php if (!empty($a['email'])): ?><a class="btn btn-primary" style="width:100%" href="mailto:<?= e($a['email']) ?>"><?= icon('mail') ?> Email <?= e(explode(' ', $a['name'])[0]) ?></a><?php endif; ?>
        <?php if (!empty($a['phone'])): ?><h4>Phone</h4><ul><li><?= e($a['phone']) ?></li></ul><?php endif; ?>
        <?php if ($office): ?><h4>Office</h4><ul><li><a class="accent" href="<?= e(base_url('legal/offices.php')) ?>"><?= e($office['name']) ?></a></li></ul><?php endif; ?>
        <?php if (!empty($a['languages'])): ?><h4>Languages</h4><ul><li><?= e(implode(', ', $a['languages'])) ?></li></ul><?php endif; ?>
      </div>
    </aside>
    <div class="article" style="margin:0">
      <?php foreach ($a['bio'] ?? [] as $para): ?><p><?= e($para) ?></p><?php endforeach; ?>
      <div class="grid grid-2" style="margin-top:2rem">
        <?php if ($areas): ?><div class="card"><h3>Practice areas</h3><ul class="ticks"><?php foreach ($areas as $x): ?><li><span><?= e($x) ?></span></li><?php endforeach; ?></ul></div><?php endif; ?>
        <?php if (!empty($a['admissions'])): ?><div class="card"><h3>Bar admissions</h3><ul class="ticks"><?php foreach ($a['admissions'] as $x): ?><li><span><?= e($x) ?></span></li><?php endforeach; ?></ul></div><?php endif; ?>
        <?php if (!empty($a['education'])): ?><div class="card"><h3>Education</h3><ul class="ticks"><?php foreach ($a['education'] as $x): ?><li><span><?= e($x) ?></span></li><?php endforeach; ?></ul></div><?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<?= legal_cta() ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
