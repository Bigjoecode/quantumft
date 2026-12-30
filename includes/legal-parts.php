<?php
/** Reusable blocks for the Legal Counsel site. */
require_once __DIR__ . '/legal-data.php';

function attorney_photo(array $a): string
{
    if (!empty($a['photo'])) {
        return '<div class="attorney-photo"><img src="' . e(base_url($a['photo'])) . '" alt="' . e($a['name']) . '" loading="lazy"></div>';
    }
    return '<div class="attorney-photo" aria-hidden="true">' . e(initials($a['name'])) . '</div>';
}

/** Grid of real attorneys, or "profile pending" role cards while none are set. */
function attorneys_grid(?int $limit = null): string
{
    global $ATTORNEYS, $ATTORNEY_ROLES, $PRACTICE_AREAS;
    ob_start();
    echo '<div class="grid grid-4">';
    if ($ATTORNEYS) {
        foreach (array_slice($ATTORNEYS, 0, $limit ?? count($ATTORNEYS)) as $a) {
            $areas = array_map(static fn($k) => $PRACTICE_AREAS[$k][1] ?? $k, $a['practice'] ?? []);
            ?>
            <a class="card card-link attorney-card reveal" href="<?= e(base_url('legal/attorney.php?id=' . urlencode($a['slug']))) ?>">
              <?= attorney_photo($a) ?>
              <div class="attorney-body">
                <div class="role-title"><?= e($a['title']) ?></div>
                <h3><?= e($a['name']) ?></h3>
                <?php if ($areas): ?><p><?= e(implode(' · ', $areas)) ?></p><?php endif; ?>
                <span class="more">View profile <?= icon('arrow') ?></span>
              </div>
            </a>
            <?php
        }
    } else {
        foreach (array_slice($ATTORNEY_ROLES, 0, $limit ?? count($ATTORNEY_ROLES)) as [$role, $desc]) {
            ?>
            <div class="card attorney-card reveal">
              <div class="attorney-photo" aria-hidden="true"><?= icon('user') ?></div>
              <div class="attorney-body">
                <div class="role-title"><?= e($role) ?></div>
                <p><?= e($desc) ?></p>
                <span class="pending">Profile pending</span>
              </div>
            </div>
            <?php
        }
    }
    echo '</div>';
    return (string) ob_get_clean();
}

function news_card(array $n): string
{
    ob_start(); ?>
    <a class="card card-link news-card reveal" href="<?= e(base_url('legal/article.php?slug=' . urlencode($n['slug']))) ?>">
      <div class="news-meta"><span class="news-cat"><?= e($n['cat']) ?></span><span><?= e(fmt_date($n['date'])) ?></span></div>
      <h3><?= e($n['title']) ?></h3>
      <p><?= e($n['excerpt']) ?></p>
      <span class="more">Read article <?= icon('arrow') ?></span>
    </a>
    <?php return (string) ob_get_clean();
}

function office_card(array $o): string
{
    $hasAddr = trim($o['address']) !== '';
    ob_start(); ?>
    <div class="card office-card reveal">
      <div class="office-map">
        <?php if ($hasAddr): ?>
          <iframe title="Map: <?= e($o['name']) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
            src="https://www.google.com/maps?q=<?= e(urlencode($o['address'])) ?>&amp;output=embed"></iframe>
        <?php else: ?>
          <div><?= icon('pin') ?>Map will appear once the office address is added</div>
        <?php endif; ?>
      </div>
      <div class="office-body">
        <h3><?= e($o['name']) ?></h3>
        <p class="muted"><?= e($o['serves']) ?></p>
        <ul>
          <li><?= icon('pin') ?><span><?= $hasAddr ? e($o['address']) : 'Address to be confirmed' ?></span></li>
          <li><?= icon('phone') ?><span><?= e($o['phone']) ?></span></li>
          <li><?= icon('mail') ?><a href="mailto:<?= e($o['email']) ?>"><?= e($o['email']) ?></a></li>
          <li><?= icon('clock') ?><span><?= e(implode(' · ', $o['hours'])) ?></span></li>
        </ul>
      </div>
    </div>
    <?php return (string) ob_get_clean();
}

function legal_cta(string $title = 'Free, confidential consultation', string $text = 'Tell us about your family and your assets. An attorney will review your situation and explain your options, at no cost.'): string
{
    ob_start(); ?>
    <section class="section">
      <div class="container">
        <div class="cta-band reveal">
          <div><h2><?= e($title) ?></h2><p><?= e($text) ?></p></div>
          <a class="btn btn-primary" href="<?= e(base_url('legal/consultation.php')) ?>">Request Free Consultation <?= icon('arrow') ?></a>
        </div>
        <p class="price-note" style="margin-top:1.2rem">Attorney advertising. Prior results do not guarantee a similar outcome. Contacting us does not create an attorney–client relationship.</p>
      </div>
    </section>
    <?php return (string) ob_get_clean();
}
