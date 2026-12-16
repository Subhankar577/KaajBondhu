<?php
/**
 * KaajBondhu - Reusable Worker Card (includes/worker-card.php)
 * Expects $worker array from kb_search_workers() or similar query.
 */
declare(strict_types=1);

$wId = (int)$worker['id'];
$wName = (string)($worker['user_name'] ?? 'Local Worker');
$wSlug = (string)($worker['category_slug'] ?? 'other');
$wCat = (string)($worker['category_name'] ?? 'Local Service');
if ($wSlug === 'other' && !empty($worker['other_category'])) {
    $wCat .= ' (' . $worker['other_category'] . ')';
}
$wLoc = kb_location_label($worker);
$wPin = (string)($worker['pin_code'] ?? '');
$wExp = (int)($worker['experience'] ?? 0);
$wWage = $worker['avail_wage'] ?? $worker['daily_wage'] ?? null;
$wHasPhoto = !empty($worker['profile_photo']);
$wPhoto = kb_worker_photo_url($worker['profile_photo'] ?? null);
$wDemo = kb_is_demo_worker($worker);
$wVer = (string)($worker['verification_status'] ?? 'pending');
$wAvail = (string)($worker['avail_status'] ?? '');
$wAvailDate = (string)($worker['avail_date'] ?? kb_today());
$wStart = $worker['start_time'] ?? null;
$wEnd = $worker['end_time'] ?? null;
$wUpdated = $worker['avail_updated_at'] ?? $worker['updated_at'] ?? null;
$wTheme = kb_cat_theme_class($wSlug);

$availClass = 'avail-muted';
$availText = 'Not Confirmed';
if ($wAvail === 'available') {
    $availClass = 'avail-ok';
    $availText = 'Available';
} elseif ($wAvail === 'partial') {
    $availClass = 'avail-warn';
    $availText = 'Partially Available';
} elseif ($wAvail === 'not_available') {
    $availClass = 'avail-off';
    $availText = 'Not Available';
}
?>
<article class="worker-card">
  <div class="worker-card-top">
    <?php if ($wHasPhoto): ?>
      <img src="<?= kb_e($wPhoto) ?>" width="58" height="58" alt="Profile photo of <?= kb_e($wName) ?>" loading="lazy" class="worker-photo">
    <?php else: ?>
      <div class="worker-initials <?= kb_e($wTheme) ?>" aria-hidden="true"><?= kb_e(kb_initials($wName)) ?></div>
    <?php endif; ?>

    <div class="worker-head">
      <h3><a href="<?= kb_e(kb_url('worker-details.php?id=' . $wId)) ?>"><?= kb_e($wName) ?></a></h3>
      <p class="worker-cat">
        <?= kb_icon(kb_cat_icon_name($wSlug), 'ico ico-xs') ?>
        <span><?= kb_e($wCat) ?></span>
      </p>
    </div>
  </div>

  <div class="worker-meta-row">
    <span class="avail-pill <?= kb_e($availClass) ?>">
      <span class="avail-dot" aria-hidden="true"></span>
      <span><?= kb_e($availText) ?></span>
    </span>
    <?php if ($wDemo): ?>
      <span class="badge badge-demo">Demo Profile</span>
    <?php elseif ($wVer === 'verified'): ?>
      <span class="badge badge-verified"><?= kb_icon('check', 'ico ico-xs') ?> Verified</span>
    <?php elseif ($wVer === 'pending'): ?>
      <span class="badge badge-pending">Pending</span>
    <?php endif; ?>
  </div>

  <?php if ($wDemo): ?>
    <p class="demo-label">Fictional Demo Profile &ndash; Not a Real Service Provider</p>
  <?php endif; ?>

  <p class="worker-loc">
    <?= kb_icon('pin', 'ico ico-xs') ?>
    <span><?= kb_e($wLoc) ?><?= $wPin !== '' ? ' &middot; PIN ' . kb_e($wPin) : '' ?></span>
  </p>

  <dl class="worker-stats">
    <div class="worker-stat">
      <dt>Expected Wage</dt>
      <dd class="worker-wage"><?= kb_e(kb_format_wage($wWage)) ?></dd>
    </div>
    <div class="worker-stat">
      <dt>Experience</dt>
      <dd><?= $wExp ?> <?= $wExp === 1 ? 'yr' : 'yrs' ?></dd>
    </div>
    <div class="worker-stat">
      <dt>Date</dt>
      <dd><?= kb_e(kb_format_date($wAvailDate)) ?></dd>
    </div>
    <?php if ($wStart && $wEnd && $wAvail !== 'not_available'): ?>
      <div class="worker-stat">
        <dt>Hours</dt>
        <dd><?= kb_e(substr((string)$wStart, 0, 5) . '–' . substr((string)$wEnd, 0, 5)) ?></dd>
      </div>
    <?php endif; ?>
  </dl>

  <?php if ($wUpdated): ?>
    <p class="worker-updated"><?= kb_icon('clock', 'ico ico-xs') ?> Updated <?= kb_e(kb_format_datetime($wUpdated)) ?></p>
  <?php endif; ?>

  <div class="card-actions">
    <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('worker-details.php?id=' . $wId)) ?>">View Profile</a>
    <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker-details.php?id=' . $wId . '#contact')) ?>">Contact Worker</a>
  </div>
</article>
