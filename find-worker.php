<?php
/**
 * KaajBondhu - Find Worker Marketplace (find-worker.php)
 * Mobile-first UX: compact sticky search bar, 1-tap horizontal quick chips,
 * active filter chips above results, and native <dialog> slide-up bottom sheet on phones.
 */
declare(strict_types=1);

$pageTitle = 'Find Local Workers';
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
    $pinError = 'Invalid 6-digit PIN code ignored.';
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
    'category' => ['Category', $catLabelMap[$filters['category']] ?? $filters['category']],
    'available_only' => ['Status', 'Available today'],
    'location' => ['Area', $filters['location']],
    'pin_code' => ['PIN', $filters['pin_code']],
    'date' => ['Date', $filters['date'] !== '' ? kb_format_date($filters['date']) : ''],
    'time' => ['Time', $filters['time']],
    'min_wage' => ['Min wage', $filters['min_wage'] !== '' ? '₹' . $filters['min_wage'] : ''],
    'max_wage' => ['Max wage', $filters['max_wage'] !== '' ? '₹' . $filters['max_wage'] : ''],
    'min_experience' => ['Min exp', $filters['min_experience'] !== '' ? $filters['min_experience'] . ' yrs' : ''],
    'village' => ['Village', $filters['village']],
    'town' => ['Town', $filters['town']],
    'district' => ['District', $filters['district']],
];
?>

<!-- COMPACT DIRECTORY HEADER -->
<section class="dir-head">
  <div class="container dir-head-row">
    <div>
      <h1>Find local workers</h1>
      <p class="dir-sub">Browse by trade, village, PIN code, daily wage, and date-wise availability.</p>
    </div>
    <a class="inline-ai-link dir-ai-link" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">
      <?= kb_icon('sparkles', 'ico ico-xs') ?>
      <span>Not sure who to call? <strong>Ask AI</strong></span>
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
               placeholder="Skill, area or PIN" aria-label="Search workers by skill, name, area or PIN">
      </div>
      <button type="button" class="filter-trigger-btn" id="openFilterSheetBtn" aria-haspopup="dialog" aria-controls="filterSheet">
        <?= kb_icon('filter', 'ico ico-xs') ?>
        <span>Filters</span>
        <span class="filter-badge<?= $activeFilterCount > 0 ? '' : ' is-empty' ?>" id="filterCountBadge"><?= $activeFilterCount ?></span>
      </button>
    </div>

    <div class="quick-chips" role="group" aria-label="Quick category and availability filters">
      <a class="quick-chip<?= $filters['available_only'] === '1' ? ' is-active' : '' ?>"
         data-quick-avail="1"
         <?= $filters['available_only'] === '1' ? 'aria-current="true"' : '' ?>
         href="<?= kb_e($makeFilterUrl(['available_only' => $filters['available_only'] === '1' ? '' : '1'])) ?>">
        <span class="chip-dot" aria-hidden="true"></span>
        <span>Available today</span>
      </a>
      <a class="quick-chip<?= $filters['category'] === '' ? ' is-active' : '' ?>"
         data-quick-cat=""
         href="<?= kb_e($makeFilterUrl(['category' => ''])) ?>">All trades</a>
      <?php foreach ($categories as $cat):
          $slug = (string)$cat['slug'];
          $isAct = $filters['category'] === $slug;
      ?>
        <a class="quick-chip<?= $isAct ? ' is-active' : '' ?>"
           data-quick-cat="<?= kb_e($slug) ?>"
           href="<?= kb_e($makeFilterUrl(['category' => $isAct ? '' : $slug])) ?>"><?= kb_e($cat['category_name']) ?></a>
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
      <aside class="filter-rail" id="filterRailHost" aria-label="Worker search filters">
        <form id="workerSearchForm" class="filters" method="get" action="<?= kb_e(kb_url('find-worker.php')) ?>"
              data-api="<?= kb_e(kb_url('api/search-workers.php')) ?>"
              data-details-url="<?= kb_e(kb_url('worker-details.php')) ?>"
              data-cats="<?= kb_e(json_encode($catLabelMap, JSON_UNESCAPED_UNICODE)) ?>">
          <div class="filters-head">
            <h2>Filters</h2>
            <a class="filters-reset" id="filterResetLink" href="<?= kb_e(kb_url('find-worker.php')) ?>">Clear all</a>
          </div>

          <div class="filter-stack">
            <div class="field">
              <label for="f_q">Skill, name, or work</label>
              <input type="text" id="f_q" name="q" value="<?= kb_e($filters['q']) ?>" placeholder="e.g. tap repair, wiring, tiles">
            </div>

            <div class="field">
              <label for="f_cat">Trade category</label>
              <select id="f_cat" name="category">
                <option value="">All trades</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= kb_e($cat['slug']) ?>" <?= $filters['category'] === $cat['slug'] ? 'selected' : '' ?>>
                    <?= kb_e($cat['category_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="field">
              <label for="f_loc">Area or block</label>
              <input type="text" id="f_loc" name="location" value="<?= kb_e($filters['location']) ?>" placeholder="e.g. Debra, Balichak">
            </div>

            <div class="field">
              <label for="f_pin">PIN code</label>
              <input type="text" id="f_pin" name="pin_code" value="<?= kb_e($filters['pin_code']) ?>" maxlength="6" inputmode="numeric" placeholder="6-digit PIN" aria-describedby="f_pin_hint">
              <span id="f_pin_hint" class="hint">6-digit Indian PIN code</span>
            </div>

            <label class="checkbox-label filter-toggle" for="f_avail">
              <input type="checkbox" id="f_avail" name="available_only" value="1" <?= $filters['available_only'] === '1' ? 'checked' : '' ?>>
              <span>Confirmed available today</span>
            </label>
          </div>

          <details class="more-filters"<?= $hasAdvancedFilters ? ' open' : '' ?>>
            <summary class="more-filters-summary">Date, wage &amp; locality</summary>
            <div class="filter-stack more-filters-body">
              <div class="field">
                <label for="f_date">Available date</label>
                <input type="date" id="f_date" name="date" min="<?= kb_e(kb_today()) ?>" value="<?= kb_e($filters['date']) ?>">
              </div>
              <div class="field">
                <label for="f_time">Preferred time</label>
                <input type="time" id="f_time" name="time" value="<?= kb_e($filters['time']) ?>">
              </div>
              <div class="field-pair">
                <div class="field">
                  <label for="f_minw">Min wage (₹)</label>
                  <input type="number" id="f_minw" name="min_wage" min="0" step="50" value="<?= kb_e($filters['min_wage']) ?>" placeholder="300">
                </div>
                <div class="field">
                  <label for="f_maxw">Max wage (₹)</label>
                  <input type="number" id="f_maxw" name="max_wage" min="0" step="50" value="<?= kb_e($filters['max_wage']) ?>" placeholder="1000">
                </div>
              </div>
              <div class="field">
                <label for="f_exp">Min experience (years)</label>
                <input type="number" id="f_exp" name="min_experience" min="0" max="60" value="<?= kb_e($filters['min_experience']) ?>" placeholder="0">
              </div>
              <div class="field">
                <label for="f_village">Village</label>
                <input type="text" id="f_village" name="village" value="<?= kb_e($filters['village']) ?>" placeholder="Village name">
              </div>
              <div class="field">
                <label for="f_town">Town</label>
                <input type="text" id="f_town" name="town" value="<?= kb_e($filters['town']) ?>" placeholder="Town name">
              </div>
              <div class="field">
                <label for="f_district">District</label>
                <input type="text" id="f_district" name="district" value="<?= kb_e($filters['district']) ?>" placeholder="e.g. Paschim Medinipur">
              </div>
            </div>
          </details>

          <div class="filters-footer">
            <div class="field">
              <label for="f_sort">Sort by</label>
              <select id="f_sort" name="sort">
                <option value="relevance" <?= $sort === 'relevance' ? 'selected' : '' ?>>Best match</option>
                <option value="wage_asc" <?= $sort === 'wage_asc' ? 'selected' : '' ?>>Wage: low to high</option>
                <option value="wage_desc" <?= $sort === 'wage_desc' ? 'selected' : '' ?>>Wage: high to low</option>
                <option value="experience_desc" <?= $sort === 'experience_desc' ? 'selected' : '' ?>>Most experienced</option>
                <option value="availability_soon" <?= $sort === 'availability_soon' ? 'selected' : '' ?>>Available soonest</option>
              </select>
            </div>
            <button type="submit" class="btn btn-primary btn-block" id="applyFiltersBtn">
              <span>Show <?= (int)$result['total'] ?> <?= (int)$result['total'] === 1 ? 'worker' : 'workers' ?></span>
            </button>
          </div>
        </form>
      </aside>

      <!-- Results Column -->
      <div class="market-results">
        <!-- Active Filter Chips (always visible above results, never hidden in drawer) -->
        <div class="active-chips<?= $activeFilterCount > 0 ? '' : ' is-hidden' ?>" id="activeChips" aria-label="Active filters">
          <?php foreach ($activeFilterKeys as $fk):
              if ($filters[$fk] === '') continue;
              [$label, $val] = $activeChipDefs[$fk];
          ?>
            <a class="active-chip" data-remove-filter="<?= kb_e($fk) ?>" href="<?= kb_e($makeFilterUrl([$fk => ''])) ?>"
               aria-label="Remove filter <?= kb_e($label . ': ' . $val) ?>">
              <span class="active-chip-text"><?= kb_e($label) ?>: <strong><?= kb_e($val) ?></strong></span>
              <?= kb_icon('x', 'ico ico-xs') ?>
            </a>
          <?php endforeach; ?>
          <?php if ($activeFilterCount > 0): ?>
            <a class="active-chip-clear" data-clear-all="1" href="<?= kb_e(kb_url('find-worker.php')) ?>">Clear all</a>
          <?php endif; ?>
        </div>

        <div class="results-toolbar">
          <p id="workerCountBanner" class="results-count" role="status" aria-live="polite">
            <?= (int)$result['total'] ?> <?= (int)$result['total'] === 1 ? 'worker' : 'workers' ?> found
            <?php if ($filters['date'] !== '' || $filters['available_only'] === '1'): ?>
              &middot; <?= kb_e(kb_format_date($result['target_date'])) ?>
            <?php endif; ?>
          </p>
          <!-- Phase 4.2: consent-first proximity — one-shot coordinate, never in the URL, never stored -->
          <div class="geo-controls" id="geoControls">
            <label class="sr-only" for="geoRadius">Search radius</label>
            <select id="geoRadius" aria-label="Search radius in kilometres">
              <option value="5">Within 5 km</option>
              <option value="10" selected>Within 10 km</option>
              <option value="25">Within 25 km</option>
            </select>
            <button type="button" class="btn btn-outline btn-sm" id="nearMeBtn">Search near me</button>
            <button type="button" class="btn btn-ghost btn-sm" id="clearGeoBtn" hidden>Use manual search</button>
          </div>
        </div>
        <p id="sortNote" class="hint results-note" role="status" <?= $sort === 'relevance' ? 'hidden' : '' ?>>
          <?= $sort !== 'relevance' ? 'Sorted by ' . kb_e((string)($result['sort_label'] ?? '')) : '' ?>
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
              <h3>No matching workers</h3>
              <p class="hint">Try removing one filter at a time, checking another date, or searching a broader area or district.</p>
              <?php if ($activeFilterCount > 0 || $filters['q'] !== ''): ?>
                <div class="zero-hints">
                  <p class="hint">Remove one filter and keep the rest:</p>
                  <ul>
                    <?php foreach (array_merge(['q'], $activeFilterKeys) as $zk):
                        if ($filters[$zk] === '') continue;
                        if (isset($activeChipDefs[$zk])) {
                            [$zLabel, $zVal] = $activeChipDefs[$zk];
                        } else {
                            $zLabel = 'Keyword';
                            $zVal = $filters[$zk];
                        }
                    ?>
                      <li><a href="<?= kb_e($makeFilterUrl([$zk => ''])) ?>">Remove <strong><?= kb_e($zLabel) ?>: <?= kb_e($zVal) ?></strong></a></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              <?php endif; ?>
              <div class="btn-group">
                <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('find-worker.php')) ?>">Clear all filters</a>
                <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('become-worker.php')) ?>">Register as a worker</a>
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
    <h2 id="filterSheetTitle">Filters</h2>
    <div class="filter-sheet-head-actions">
      <button type="button" class="filter-sheet-clear" id="sheetClearBtn">Clear all</button>
      <button type="button" class="filter-sheet-close" id="closeFilterSheetBtn" aria-label="Close filters">
        <?= kb_icon('x', 'ico ico-sm') ?>
      </button>
    </div>
  </div>
  <div class="filter-sheet-body" id="filterSheetBody"></div>
  <div class="filter-sheet-footer">
    <button type="button" class="btn btn-primary btn-block" id="sheetApplyBtn">
      Show <?= (int)$result['total'] ?> <?= (int)$result['total'] === 1 ? 'worker' : 'workers' ?>
    </button>
  </div>
</dialog>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
