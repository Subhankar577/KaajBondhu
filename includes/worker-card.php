<?php
/**
 * KaajBondhu - Flat Utility Worker Card (includes/worker-card.php)
 * Zero nested boxes: crisp hairline hierarchy inspired by modern service marketplaces.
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
$availText = 'Not confirmed';
if ($wAvail === 'available') {
    $availClass = 'avail-ok';
    $availText = 'Available';
} elseif ($wAvail === 'partial') {
    $availClass = 'avail-warn';
    $availText = 'Partial';
} elseif ($wAvail === 'not_available') {
    $availClass = 'avail-off';
    $availText = 'Unavailable';
}
$wHours = ($wStart && $wEnd && $wAvail !== 'not_available')
    ? substr((string)$wStart, 0, 5) . '–' . substr((string)$wEnd, 0, 5)
    : '';
$wWageRaw = kb_format_wage($wWage);
$wWageMain = preg_replace('/\s*\/\s*day$/i', '', $wWageRaw) ?: $wWageRaw;
$wWageUnit = preg_match('/\/\s*day$/i', $wWageRaw) ? '/day' : '';
?>
<article class="worker-card">
  <div class="worker-card-top">
    <?php if ($wHasPhoto): ?>
      <img src="<?= kb_e($wPhoto) ?>" width="48" height="48" alt="Profile photo of <?= kb_e($wName) ?>" loading="lazy" class="worker-photo">
    <?php else: ?>
      <div class="worker-initials <?= kb_e($wTheme) ?>" aria-hidden="true"><?= kb_e(kb_initials($wName)) ?></div>
    <?php endif; ?>

    <div class="worker-head">
      <h3><a href="<?= kb_e(kb_url('worker-details.php?id=' . $wId)) ?>"><?= kb_e($wName) ?></a></h3>
      <p class="worker-cat">
        <span><?= kb_e($wCat) ?></span>
        <?php if ($wExp > 0): ?>
          <span class="worker-sep" aria-hidden="true">&middot;</span>
          <span><?= $wExp ?> <?= $wExp === 1 ? 'yr exp' : 'yrs exp' ?></span>
        <?php endif; ?>
      </p>
    </div>

    <div class="worker-price" aria-label="Expected daily wage">
      <span class="worker-price-val"><?= kb_e($wWageMain) ?></span>
      <?php if ($wWageUnit !== ''): ?>
        <span class="worker-price-unit"><?= kb_e($wWageUnit) ?></span>
      <?php endif; ?>
    </div>
  </div>

  <div class="worker-status-line">
    <span class="avail-pill <?= kb_e($availClass) ?>">
      <span class="avail-dot" aria-hidden="true"></span>
      <span><?= kb_e($availText) ?></span>
    </span>
    <?php if ($wHours !== ''): ?>
      <span class="worker-time"><?= kb_e($wHours) ?></span>
    <?php elseif ($wAvail !== ''): ?>
      <span class="worker-time"><?= kb_e(kb_format_date($wAvailDate)) ?></span>
    <?php endif; ?>
    <?php if ($wDemo): ?>
      <span class="badge badge-demo">Demo</span>
    <?php elseif ($wVer === 'verified'): ?>
      <span class="badge badge-verified"><?= kb_icon('check', 'ico ico-xs') ?> Verified</span>
    <?php elseif ($wVer === 'pending'): ?>
      <span class="badge badge-pending">Pending</span>
    <?php endif; ?>
  </div>

  <?php
  // Phase 4.3/4.2: fixed-enum "why it ranked" chips + coarse distance (server-computed, never coordinates).
  $wReasons = array_values(array_intersect((array)($worker['reasons'] ?? []), ['Exact category', 'Available on your date', 'Near your PIN', 'Matches wage range', 'Verified']));
  $wDist = (string)($worker['distance_label'] ?? '');
  ?>
  <?php if ($wReasons || $wDist !== ''): ?>
    <div class="reason-chips">
      <?php if ($wDist !== ''): ?>
        <span class="reason-chip reason-dist"><?= kb_e($wDist) ?></span>
      <?php endif; ?>
      <?php foreach ($wReasons as $wR): ?>
        <span class="reason-chip"><?= kb_e($wR) ?></span>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <p class="worker-loc">
    <?= kb_icon('pin', 'ico ico-xs') ?>
    <span><?= kb_e($wLoc) ?><?= $wPin !== '' ? ' &middot; ' . kb_e($wPin) : '' ?></span>
  </p>

  <?php if ($wDemo): ?>
    <p class="demo-inline-note">Fictional demo profile &ndash; not a real service provider</p>
  <?php elseif ($wUpdated): ?>
    <p class="worker-updated">Updated <?= kb_e(kb_format_datetime($wUpdated)) ?></p>
  <?php endif; ?>

  <div class="card-actions">
    <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('worker-details.php?id=' . $wId)) ?>">View profile</a>
    <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker-details.php?id=' . $wId . '#contact')) ?>">Contact</a>
  </div>
</article>
