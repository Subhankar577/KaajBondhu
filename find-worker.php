<?php
/**
 * KaajBondhu - Find Worker Marketplace (find-worker.php)
 * Mobile-first UX: compact sticky search bar, 1-tap horizontal quick chips,
 * active filter chips above results, and native <dialog> slide-up bottom sheet on phones.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
$pageTitle = __('find.page_title');
$pageJs = 'assets/js/worker-search.js';
require_once __DIR__ . '/includes/header.php';

$categories = kb_get_categories(true);

$filters = [
    'q' => kb_clean((string)($_GET['q'] ?? ''), 120),
    'category' => kb_clean((string)($_GET['category'] ?? ''), 80),
    'location' => kb_clean((string)($_GET['location'] ?? ''), 120),
    'village' => kb_clean((string)($_GET['village'] ?? ''), 120),
    'town' => kb_clean((string)($_GET['town'] ?? ''), 120),
    'district' => kb_clean((string)($_GET['district'] ?? ''), 120),
    'pin_code' => kb_clean((string)($_GET['pin_code'] ?? ''), 10),
    'date' => kb_clean((string)($_GET['date'] ?? ''), 10),
    'time' => kb_clean((string)($_GET['time'] ?? ''), 5),
    'min_wage' => isset($_GET['min_wage']) && is_numeric($_GET['min_wage']) ? (string)$_GET['min_wage'] : '',
    'max_wage' => isset($_GET['max_wage']) && is_numeric($_GET['max_wage']) ? (string)$_GET['max_wage'] : '',
    'min_experience' => isset($_GET['min_experience']) && is_numeric($_GET['min_experience']) ? (string)$_GET['min_experience'] : '',
    'available_only' => !empty($_GET['available_only']) ? '1' : '',
    // Phase 4.1: sort allowlist (URL-shareable; unknown values fall back to relevance inside kb_search_workers).
    'sort' => in_array(($_GET['sort'] ?? ''), ['relevance', 'wage_asc', 'wage_desc', 'experience_desc', 'availability_soon'], true)
        ? (string)$_GET['sort'] : 'relevance',
];
$sort = $filters['sort'];

// If a user typed a 6-digit Indian PIN into the quick search input, route it cleanly to pin_code.
if ($filters['pin_code'] === '' && preg_match('/^[1-9][0-9]{5}$/', $filters['q'])) {
    $filters['pin_code'] = $filters['q'];
    $filters['q'] = '';
}

$pinError = '';
if ($filters['pin_code'] !== '' && !kb_valid_pin($filters['pin_code'])) {
    $pinError = __('find.pin_error');
    $filters['pin_code'] = '';
}

$catLabelMap = [];
foreach ($categories as $c) {
    $catLabelMap[(string)$c['slug']] = (string)$c['category_name'];
}

$activeFilterKeys = ['category', 'location', 'village', 'town', 'district', 'pin_code', 'date', 'time', 'min_wage', 'max_wage', 'min_experience', 'available_only'];
$activeFilterCount = 0;
foreach ($activeFilterKeys as $k) {
    if ($filters[$k] !== '') $activeFilterCount++;
}

$hasAdvancedFilters = (
    $filters['village'] !== '' ||
    $filters['town'] !== '' ||
    $filters['district'] !== '' ||
    $filters['min_experience'] !== '' ||
    $filters['date'] !== '' ||
    $filters['time'] !== '' ||
    $filters['min_wage'] !== '' ||
    $filters['max_wage'] !== ''
);

$page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$result = kb_search_workers($filters, $page, KB_ITEMS_PER_PAGE);

$currentUser = kb_current_user();
if ($currentUser) {
    kb_record_search_history((int)$currentUser['id'], $filters);
}

$queryWithoutPage = $_GET;
unset($queryWithoutPage['page']);
$basePaginationUrl = kb_url('find-worker.php') . (!empty($queryWithoutPage) ? '?' . http_build_query($queryWithoutPage) : '');

$makeFilterUrl = static function (array $overrides) use ($filters): string {
    $next = array_merge($filters, $overrides);
    $clean = [];
    foreach ($next as $k => $v) {
        if ($v !== '') $clean[$k] = $v;
    }
    return kb_url('find-worker.php') . (!empty($clean) ? '?' . http_build_query($clean) : '');
};

$activeChipDefs = [
    'category' => [__('fchip.category'), kb_cat_label($filters['category'], $catLabelMap[$filters['category']] ?? $filters['category'])],
    'available_only' => [__('fchip.status'), __('fchip.available_today')],
    'location' => [__('fchip.area'), $filters['location']],
    'pin_code' => [__('fchip.pin'), $filters['pin_code']],
    'date' => [__('fchip.date'), $filters['date'] !== '' ? kb_format_date($filters['date']) : ''],
    'time' => [__('fchip.time'), $filters['time']],
    'min_wage' => [__('fchip.min_wage'), $filters['min_wage'] !== '' ? '₹' . $filters['min_wage'] : ''],
    'max_wage' => [__('fchip.max_wage'), $filters['max_wage'] !== '' ? '₹' . $filters['max_wage'] : ''],
    'min_experience' => [__('fchip.min_exp'), $filters['min_experience'] !== '' ? $filters['min_experience'] . ' ' . __('fchip.yrs') : ''],
    'village' => [__('fchip.village'), $filters['village']],
    'town' => [__('fchip.town'), $filters['town']],
    'district' => [__('fchip.district'), $filters['district']],
];
?>

<!-- COMPACT DIRECTORY HEADER -->
<section class="dir-head">
  <div class="container dir-head-row">
    <div>
      <h1><?= kb_e(__('find.title')) ?></h1>
      <p class="dir-sub"><?= kb_e(__('find.sub')) ?></p>
    </div>
    <a class="inline-ai-link dir-ai-link" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">
      <?= kb_icon('sparkles', 'ico ico-xs') ?>
      <span><?= kb_e(__('find.ask_ai_pre')) ?> <strong><?= kb_e(__('find.ask_ai_strong')) ?></strong></span>
    </a>
  </div>
</section>

<!-- STICKY MOBILE SEARCH + FILTERS BAR + 1-TAP QUICK CHIPS -->
<div class="sticky-filter-bar" id="stickyFilterBar">
  <div class="container">
    <div class="mobile-search-row">
      <div class="mobile-search-input">
        <?= kb_icon('search', 'ico ico-sm') ?>
        <input type="search" id="quickSearchInput" value="<?= kb_e($filters['q'] !== '' ? $filters['q'] : $filters['location']) ?>"
               placeholder="<?= kb_e(__('find.quick_ph')) ?>" aria-label="<?= kb_e(__('find.quick_aria')) ?>">
      </div>
      <button type="button" class="filter-trigger-btn" id="openFilterSheetBtn" aria-haspopup="dialog" aria-controls="filterSheet">
        <?= kb_icon('filter', 'ico ico-xs') ?>
        <span><?= kb_e(__('find.filters')) ?></span>
        <span class="filter-badge<?= $activeFilterCount > 0 ? '' : ' is-empty' ?>" id="filterCountBadge"><?= $activeFilterCount ?></span>
      </button>
    </div>

    <div class="quick-chips" role="group" aria-label="<?= kb_e(__('find.quick_chips_aria')) ?>">
      <a class="quick-chip<?= $filters['available_only'] === '1' ? ' is-active' : '' ?>"
         data-quick-avail="1"
         <?= $filters['available_only'] === '1' ? 'aria-current="true"' : '' ?>
         href="<?= kb_e($makeFilterUrl(['available_only' => $filters['available_only'] === '1' ? '' : '1'])) ?>">
        <span class="chip-dot" aria-hidden="true"></span>
        <span><?= kb_e(__('fchip.available_today')) ?></span>
      </a>
      <a class="quick-chip<?= $filters['category'] === '' ? ' is-active' : '' ?>"
         data-quick-cat=""
         href="<?= kb_e($makeFilterUrl(['category' => ''])) ?>"><?= kb_e(__('find.all_trades')) ?></a>
      <?php foreach ($categories as $cat):
          $slug = (string)$cat['slug'];
          $isAct = $filters['category'] === $slug;
      ?>
        <a class="quick-chip<?= $isAct ? ' is-active' : '' ?>"
           data-quick-cat="<?= kb_e($slug) ?>"
           href="<?= kb_e($makeFilterUrl(['category' => $isAct ? '' : $slug])) ?>"><?= kb_e(kb_cat_label($slug, (string)$cat['category_name'])) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<section class="section section-dir">
  <div class="container">
    <?php if ($pinError): ?>
      <div class="alert alert-error" role="alert">
        <span class="alert-ico" aria-hidden="true"><?= kb_icon('alert', 'ico') ?></span>
        <div class="alert-body"><?= kb_e($pinError) ?></div>
      </div>
    <?php endif; ?>

    <div class="market-layout">
      <!-- Desktop Sticky Filter Rail (form teleports into <dialog id="filterSheet"> on mobile) -->
      <aside class="filter-rail" id="filterRailHost" aria-label="<?= kb_e(__('find.filters_aria', ['n' => $activeFilterCount])) ?>">
        <form id="workerSearchForm" class="filters" method="get" action="<?= kb_e(kb_url('find-worker.php')) ?>"
              data-api="<?= kb_e(kb_url('api/search-workers.php')) ?>"
              data-details-url="<?= kb_e(kb_url('worker-details.php')) ?>"
              data-cats="<?= kb_e(json_encode($catLabelMap, JSON_UNESCAPED_UNICODE)) ?>">
          <div class="filters-head">
            <h2><?= kb_e(__('find.filters')) ?></h2>
            <a class="filters-reset" id="filterResetLink" href="<?= kb_e(kb_url('find-worker.php')) ?>"><?= kb_e(__('find.clear_all')) ?></a>
          </div>

          <div class="filter-stack">
            <div class="field">
              <label for="f_q"><?= kb_e(__('find.label_q')) ?></label>
              <input type="text" id="f_q" name="q" value="<?= kb_e($filters['q']) ?>" placeholder="<?= kb_e(__('find.ph_q')) ?>">
            </div>

            <div class="field">
              <label for="f_cat"><?= kb_e(__('find.label_cat')) ?></label>
              <select id="f_cat" name="category">
                <option value=""><?= kb_e(__('find.all_trades')) ?></option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= kb_e($cat['slug']) ?>" <?= $filters['category'] === $cat['slug'] ? 'selected' : '' ?>>
                    <?= kb_e(kb_cat_label((string)$cat['slug'], (string)$cat['category_name'])) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="field">
              <label for="f_loc"><?= kb_e(__('find.label_loc')) ?></label>
              <input type="text" id="f_loc" name="location" value="<?= kb_e($filters['location']) ?>" placeholder="<?= kb_e(__('find.ph_loc')) ?>">
            </div>

            <div class="field">
              <label for="f_pin"><?= kb_e(__('find.label_pin')) ?></label>
              <input type="text" id="f_pin" name="pin_code" value="<?= kb_e($filters['pin_code']) ?>" maxlength="6" inputmode="numeric" placeholder="<?= kb_e(__('find.ph_pin')) ?>" aria-describedby="f_pin_hint">
              <span id="f_pin_hint" class="hint"><?= kb_e(__('find.pin_hint')) ?></span>
            </div>

            <label class="checkbox-label filter-toggle" for="f_avail">
              <input type="checkbox" id="f_avail" name="available_only" value="1" <?= $filters['available_only'] === '1' ? 'checked' : '' ?>>
              <span><?= kb_e(__('find.avail_today_check')) ?></span>
            </label>
          </div>

          <details class="more-filters"<?= $hasAdvancedFilters ? ' open' : '' ?>>
            <summary class="more-filters-summary"><?= kb_e(__('find.more_summary')) ?></summary>
            <div class="filter-stack more-filters-body">
              <div class="field">
                <label for="f_date"><?= kb_e(__('find.label_date')) ?></label>
                <input type="date" id="f_date" name="date" min="<?= kb_e(kb_today()) ?>" value="<?= kb_e($filters['date']) ?>">
              </div>
              <div class="field">
                <label for="f_time"><?= kb_e(__('find.label_time')) ?></label>
                <input type="time" id="f_time" name="time" value="<?= kb_e($filters['time']) ?>">
              </div>
              <div class="field-pair">
                <div class="field">
                  <label for="f_minw"><?= kb_e(__('find.label_minw')) ?></label>
                  <input type="number" id="f_minw" name="min_wage" min="0" step="50" value="<?= kb_e($filters['min_wage']) ?>" placeholder="300">
                </div>
                <div class="field">
                  <label for="f_maxw"><?= kb_e(__('find.label_maxw')) ?></label>
                  <input type="number" id="f_maxw" name="max_wage" min="0" step="50" value="<?= kb_e($filters['max_wage']) ?>" placeholder="1000">
                </div>
              </div>
              <div class="field">
                <label for="f_exp"><?= kb_e(__('find.label_exp')) ?></label>
                <input type="number" id="f_exp" name="min_experience" min="0" max="60" value="<?= kb_e($filters['min_experience']) ?>" placeholder="0">
              </div>
              <div class="field">
                <label for="f_village"><?= kb_e(__('fchip.village')) ?></label>
                <input type="text" id="f_village" name="village" value="<?= kb_e($filters['village']) ?>" placeholder="<?= kb_e(__('find.ph_village')) ?>">
              </div>
              <div class="field">
                <label for="f_town"><?= kb_e(__('fchip.town')) ?></label>
                <input type="text" id="f_town" name="town" value="<?= kb_e($filters['town']) ?>" placeholder="<?= kb_e(__('find.ph_town')) ?>">
              </div>
              <div class="field">
                <label for="f_district"><?= kb_e(__('fchip.district')) ?></label>
                <input type="text" id="f_district" name="district" value="<?= kb_e($filters['district']) ?>" placeholder="<?= kb_e(__('find.ph_district')) ?>">
              </div>
            </div>
          </details>

          <div class="filters-footer">
            <div class="field">
              <label for="f_sort"><?= kb_e(__('find.sort_by')) ?></label>
              <select id="f_sort" name="sort">
                <option value="relevance" <?= $sort === 'relevance' ? 'selected' : '' ?>><?= kb_e(__('sort.relevance')) ?></option>
                <option value="wage_asc" <?= $sort === 'wage_asc' ? 'selected' : '' ?>><?= kb_e(__('sort.wage_asc')) ?></option>
                <option value="wage_desc" <?= $sort === 'wage_desc' ? 'selected' : '' ?>><?= kb_e(__('sort.wage_desc')) ?></option>
                <option value="experience_desc" <?= $sort === 'experience_desc' ? 'selected' : '' ?>><?= kb_e(__('sort.experience_desc')) ?></option>
                <option value="availability_soon" <?= $sort === 'availability_soon' ? 'selected' : '' ?>><?= kb_e(__('sort.availability_soon')) ?></option>
              </select>
            </div>
            <button type="submit" class="btn btn-primary btn-block" id="applyFiltersBtn">
              <span><?= kb_e(kb_show_workers((int)$result['total'])) ?></span>
            </button>
          </div>
        </form>
      </aside>

      <!-- Results Column -->
      <div class="market-results">
        <!-- Active Filter Chips (always visible above results, never hidden in drawer) -->
        <div class="active-chips<?= $activeFilterCount > 0 ? '' : ' is-hidden' ?>" id="activeChips" aria-label="<?= kb_e(__('find.active_filters')) ?>">
          <?php foreach ($activeFilterKeys as $fk):
              if ($filters[$fk] === '') continue;
              [$label, $val] = $activeChipDefs[$fk];
          ?>
            <a class="active-chip" data-remove-filter="<?= kb_e($fk) ?>" href="<?= kb_e($makeFilterUrl([$fk => ''])) ?>"
               aria-label="<?= kb_e(__('find.remove_filter', ['label' => $label, 'value' => $val])) ?>">
              <span class="active-chip-text"><?= kb_e($label) ?>: <strong><?= kb_e($val) ?></strong></span>
              <?= kb_icon('x', 'ico ico-xs') ?>
            </a>
          <?php endforeach; ?>
          <?php if ($activeFilterCount > 0): ?>
            <a class="active-chip-clear" data-clear-all="1" href="<?= kb_e(kb_url('find-worker.php')) ?>"><?= kb_e(__('find.clear_all')) ?></a>
          <?php endif; ?>
        </div>

        <div class="results-toolbar">
          <p id="workerCountBanner" class="results-count" role="status" aria-live="polite">
            <?= kb_e(kb_found_workers((int)$result['total'])) ?>
            <?php if ($filters['date'] !== '' || $filters['available_only'] === '1'): ?>
              &middot; <?= kb_e(kb_format_date($result['target_date'])) ?>
            <?php endif; ?>
          </p>
          <!-- Phase 4.2: consent-first proximity — one-shot coordinate, never in the URL, never stored -->
          <div class="geo-controls" id="geoControls">
            <label class="sr-only" for="geoRadius"><?= kb_e(__('find.radius_label')) ?></label>
            <select id="geoRadius" aria-label="<?= kb_e(__('find.radius_aria')) ?>">
              <option value="5"><?= kb_e(__('find.radius5')) ?></option>
              <option value="10" selected><?= kb_e(__('find.radius10')) ?></option>
              <option value="25"><?= kb_e(__('find.radius25')) ?></option>
            </select>
            <button type="button" class="btn btn-outline btn-sm" id="nearMeBtn"><?= kb_e(__('find.near_me')) ?></button>
            <button type="button" class="btn btn-ghost btn-sm" id="clearGeoBtn" hidden><?= kb_e(__('find.manual_search')) ?></button>
          </div>
        </div>
        <p id="sortNote" class="hint results-note" role="status" <?= $sort === 'relevance' ? 'hidden' : '' ?>>
          <?= $sort !== 'relevance' ? kb_e(__('search.sorted_by', ['label' => __('sortlbl.' . $sort)])) : '' ?>
        </p>
        <p id="geoNote" class="hint results-note" role="status" aria-live="polite" hidden></p>

        <div id="workerResults" aria-live="polite">
          <?php if (!empty($result['workers'])): ?>
            <div class="results-grid">
              <?php foreach ($result['workers'] as $worker): ?>
                <?php require __DIR__ . '/includes/worker-card.php'; ?>
              <?php endforeach; ?>
            </div>
            <?= kb_pagination_html($result, $basePaginationUrl) ?>
          <?php else: ?>
            <div class="empty-inline">
              <h3><?= kb_e(__('find.zero_title')) ?></h3>
              <p class="hint"><?= kb_e(__('find.zero_body')) ?></p>
              <?php if ($activeFilterCount > 0 || $filters['q'] !== ''): ?>
                <div class="zero-hints">
                  <p class="hint"><?= kb_e(__('find.zero_hint')) ?></p>
                  <ul>
                    <?php foreach (array_merge(['q'], $activeFilterKeys) as $zk):
                        if ($filters[$zk] === '') continue;
                        if (isset($activeChipDefs[$zk])) {
                            [$zLabel, $zVal] = $activeChipDefs[$zk];
                        } else {
                            $zLabel = __('find.keyword');
                            $zVal = $filters[$zk];
                        }
                    ?>
                      <li><a href="<?= kb_e($makeFilterUrl([$zk => ''])) ?>"><?= kb_e(__('find.remove')) ?> <strong><?= kb_e($zLabel) ?>: <?= kb_e($zVal) ?></strong></a></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              <?php endif; ?>
              <div class="btn-group">
                <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('find-worker.php')) ?>"><?= kb_e(__('find.clear_all_filters')) ?></a>
                <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('become-worker.php')) ?>"><?= kb_e(__('auth.register_worker')) ?></a>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Native HTML5 Slide-Up Bottom Sheet for Mobile Filters (focus trap + Escape built in) -->
<dialog id="filterSheet" class="filter-sheet" aria-labelledby="filterSheetTitle">
  <div class="filter-sheet-header">
    <h2 id="filterSheetTitle"><?= kb_e(__('find.filters')) ?></h2>
    <div class="filter-sheet-head-actions">
      <button type="button" class="filter-sheet-clear" id="sheetClearBtn"><?= kb_e(__('find.clear_all')) ?></button>
      <button type="button" class="filter-sheet-close" id="closeFilterSheetBtn" aria-label="<?= kb_e(__('find.close_filters')) ?>">
        <?= kb_icon('x', 'ico ico-sm') ?>
      </button>
    </div>
  </div>
  <div class="filter-sheet-body" id="filterSheetBody"></div>
  <div class="filter-sheet-footer">
    <button type="button" class="btn btn-primary btn-block" id="sheetApplyBtn">
      <?= kb_e(kb_show_workers((int)$result['total'])) ?>
    </button>
  </div>
</dialog>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
