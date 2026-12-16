<?php
/**
 * KaajBondhu - Find Worker Marketplace (find-worker.php)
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
];

$pinError = '';
if ($filters['pin_code'] !== '' && !kb_valid_pin($filters['pin_code'])) {
    $pinError = 'Invalid 6-digit PIN code ignored.';
    $filters['pin_code'] = '';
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
?>

<section class="page-banner">
  <div class="container">
    <div class="page-head">
      <div>
        <span class="eyebrow">Local Worker Directory</span>
        <h1>Find Local Skilled Workers</h1>
        <p class="hint page-subtitle">Filter by category, village/town/PIN, expected daily wage, and confirmed date or time availability.</p>
      </div>
      <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">
        <?= kb_icon('sparkles', 'ico ico-xs') ?>
        <span>Not sure who to call? Ask AI</span>
      </a>
    </div>
  </div>
</section>

<section class="section section-compact-top">
  <div class="container">
    <?php if ($pinError): ?>
      <div class="alert alert-error" role="alert">
        <span class="alert-ico" aria-hidden="true"><?= kb_icon('alert', 'ico') ?></span>
        <div class="alert-body"><?= kb_e($pinError) ?></div>
      </div>
    <?php endif; ?>

    <div class="market-layout">
      <!-- Left Sticky Filter Rail (desktop) / Top Panel (mobile) -->
      <aside class="filter-rail" aria-label="Worker search filters">
        <form id="workerSearchForm" class="filters" method="get" action="<?= kb_e(kb_url('find-worker.php')) ?>"
              data-api="<?= kb_e(kb_url('api/search-workers.php')) ?>"
              data-details-url="<?= kb_e(kb_url('worker-details.php')) ?>">
          <div class="filters-head">
            <h2><?= kb_icon('filter', 'ico ico-sm') ?><span>Filter Workers</span></h2>
            <a class="filters-reset" href="<?= kb_e(kb_url('find-worker.php')) ?>">Reset</a>
          </div>

          <div class="filter-stack">
            <div class="field">
              <label for="f_q">Work or Skill</label>
              <input type="text" id="f_q" name="q" value="<?= kb_e($filters['q']) ?>" placeholder="e.g. tap repair, wiring, tiles">
            </div>

            <div class="field">
              <label for="f_cat">Service Category</label>
              <select id="f_cat" name="category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= kb_e($cat['slug']) ?>" <?= $filters['category'] === $cat['slug'] ? 'selected' : '' ?>>
                    <?= kb_e($cat['category_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="field">
              <label for="f_loc">Location / Block</label>
              <input type="text" id="f_loc" name="location" value="<?= kb_e($filters['location']) ?>" placeholder="e.g. Debra, Balichak">
            </div>

            <div class="field">
              <label for="f_pin">PIN Code</label>
              <input type="text" id="f_pin" name="pin_code" value="<?= kb_e($filters['pin_code']) ?>" maxlength="6" inputmode="numeric" placeholder="6-digit PIN" aria-describedby="f_pin_hint">
              <span id="f_pin_hint" class="hint">6-digit Indian PIN code</span>
            </div>

            <label class="checkbox-label filter-toggle" for="f_avail">
              <input type="checkbox" id="f_avail" name="available_only" value="1" <?= $filters['available_only'] === '1' ? 'checked' : '' ?>>
              <span>Confirmed available only</span>
            </label>
          </div>

          <details class="more-filters"<?= $hasAdvancedFilters ? ' open' : '' ?>>
            <summary class="more-filters-summary">More filters (Date, Wage, Village…)</summary>
            <div class="filter-stack more-filters-body">
              <div class="field">
                <label for="f_date">Available Date</label>
                <input type="date" id="f_date" name="date" min="<?= kb_e(kb_today()) ?>" value="<?= kb_e($filters['date']) ?>">
              </div>
              <div class="field">
                <label for="f_time">Available Time</label>
                <input type="time" id="f_time" name="time" value="<?= kb_e($filters['time']) ?>">
              </div>
              <div class="field-pair">
                <div class="field">
                  <label for="f_minw">Min Wage (₹)</label>
                  <input type="number" id="f_minw" name="min_wage" min="0" step="50" value="<?= kb_e($filters['min_wage']) ?>" placeholder="300">
                </div>
                <div class="field">
                  <label for="f_maxw">Max Wage (₹)</label>
                  <input type="number" id="f_maxw" name="max_wage" min="0" step="50" value="<?= kb_e($filters['max_wage']) ?>" placeholder="1000">
                </div>
              </div>
              <div class="field">
                <label for="f_exp">Min Experience (Years)</label>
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
            <button type="submit" class="btn btn-primary btn-block">
              <?= kb_icon('search', 'ico ico-xs') ?>
              <span>Apply Filters</span>
            </button>
          </div>
        </form>
      </aside>

      <!-- Results Column -->
      <div class="market-results">
        <div class="results-toolbar">
          <p id="workerCountBanner" class="results-count" role="status" aria-live="polite">
            <?= (int)$result['total'] ?> worker(s) matched your criteria
            <?php if ($filters['date'] !== '' || $filters['available_only'] === '1'): ?>
              for <?= kb_e(kb_format_date($result['target_date'])) ?>
            <?php endif; ?>
          </p>
          <span class="hint results-hint">Live database records only</span>
        </div>

        <div id="workerResults" aria-live="polite">
          <?php if (!empty($result['workers'])): ?>
            <div class="results-grid">
              <?php foreach ($result['workers'] as $worker): ?>
                <?php require __DIR__ . '/includes/worker-card.php'; ?>
              <?php endforeach; ?>
            </div>
            <?= kb_pagination_html($result, $basePaginationUrl) ?>
          <?php else: ?>
            <div class="empty-state">
              <div class="empty-ico" aria-hidden="true"><?= kb_icon('search', 'ico ico-xl') ?></div>
              <h3>No Workers Found</h3>
              <p class="hint empty-state-copy">
                No database records matched your current filters. Workers appear as confirmed available only when they have submitted an availability update for that date.
              </p>
              <div class="btn-group btn-group-center">
                <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('find-worker.php')) ?>">Clear All Filters</a>
                <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('become-worker.php')) ?>">Register as a Worker</a>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
