<?php
/**
 * KaajBondhu - Homepage (index.php)
 * Marketing + discovery homepage per owner redesign brief (2026-12-16):
 * hero with location search, trust strip, categories, worker promo,
 * how-it-works, live worker preview, why section.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
$pageTitle = __('home.page_title');
$pageCss = 'assets/css/home.css';
require_once __DIR__ . '/includes/header.php';

$categories = kb_get_categories(true);
$pilotLocation = kb_setting('pilot_location', 'Debra');
$pilotDistrict = kb_setting('pilot_district', KB_PILOT_DISTRICT);
$pilotState = kb_setting('pilot_state', KB_PILOT_STATE);

$availableToday = kb_search_workers(['available_only' => '1', 'date' => kb_today()], 1, 6);
?>

<!-- ============ C. HERO ============ -->
<section class="hero">
  <div class="container hero-grid">
    <div class="hero-copy">
      <h1 class="hero-title"><?= __('home.hero_title') ?></h1>
      <p class="hero-lead"><?= kb_e(__('home.hero_lead')) ?></p>

      <form class="hero-search" action="<?= kb_e(kb_url('find-worker.php')) ?>" method="get" role="search" aria-label="<?= kb_e(__('home.search_aria')) ?>">
        <label class="sr-only" for="heroLocation"><?= kb_e(__('home.search_label')) ?></label>
        <span class="hero-search-ico" aria-hidden="true"><?= kb_icon('pin', 'ico ico-sm') ?></span>
        <input type="text" id="heroLocation" name="location" autocomplete="off"
               placeholder="<?= kb_e(__('home.search_ph')) ?>">
        <button type="submit" class="btn btn-primary hero-search-btn">
          <?= kb_icon('search', 'ico ico-sm') ?>
          <span class="sr-only"><?= kb_e(__('common.search')) ?></span>
        </button>
      </form>

      <div class="hero-ctas">
        <a class="btn btn-primary btn-lg" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">
          <?= kb_icon('sparkles', 'ico ico-sm') ?>
          <span><?= kb_e(__('home.cta_ai')) ?></span>
        </a>
        <a class="btn btn-outline btn-lg" href="<?= kb_e(kb_url('find-worker.php')) ?>">
          <?= kb_icon('users', 'ico ico-sm') ?>
          <span><?= kb_e(__('home.cta_find')) ?></span>
        </a>
      </div>
    </div>

    <div class="hero-media">
      <img src="<?= kb_e(kb_url('assets/images/hero-worker.jpg')) ?>"
           width="670" height="670"
           fetchpriority="high" loading="eager" decoding="async"
           alt="<?= kb_e(__('home.hero_alt')) ?>">
    </div>
  </div>

  <!-- D. TRUST INDICATORS -->
  <div class="container">
    <ul class="trust-strip">
      <li class="trust-item">
        <span class="trust-ico" aria-hidden="true"><?= kb_icon('shield', 'ico') ?></span>
        <span class="trust-label"><?= kb_e(__('home.trust1')) ?></span>
      </li>
      <li class="trust-item">
        <span class="trust-ico" aria-hidden="true"><?= kb_icon('calendar', 'ico') ?></span>
        <span class="trust-label"><?= kb_e(__('home.trust2')) ?></span>
      </li>
      <li class="trust-item">
        <span class="trust-ico" aria-hidden="true"><?= kb_icon('lock', 'ico') ?></span>
        <span class="trust-label"><?= kb_e(__('home.trust3')) ?></span>
      </li>
    </ul>
  </div>
</section>

<!-- ============ E. SERVICE CATEGORIES ============ -->
<section class="section section-cats">
  <div class="container">
    <div class="section-title">
      <h2><?= kb_e(__('home.cats_title')) ?></h2>
      <p><?= kb_e(__('home.cats_sub')) ?></p>
    </div>
    <div class="cat-grid-v3">
      <?php foreach ($categories as $cat):
          $slug = (string)($cat['slug'] ?? 'other');
          $iconName = kb_cat_icon_name($slug);
          $themeClass = kb_cat_theme_class($slug);
          $desc = trim((string)($cat['description'] ?? ''));
      ?>
        <a class="cat-card" href="<?= kb_e(kb_url('find-worker.php?category=' . urlencode($slug))) ?>">
          <span class="cat-card-ico <?= kb_e($themeClass) ?>" aria-hidden="true"><?= kb_icon($iconName, 'ico ico-md') ?></span>
          <span class="cat-card-name"><?= kb_e(kb_cat_label($slug, (string)$cat['category_name'])) ?></span>
          <?php if ($desc !== ''): ?>
            <span class="cat-card-desc"><?= kb_e(kb_cat_desc($slug, $desc)) ?></span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ H. BECOME A WORKER PROMO ============ -->
<section class="section section-tight-top">
  <div class="container">
    <div class="worker-promo">
      <img class="worker-promo-img" src="<?= kb_e(kb_url('assets/images/worker-onboard.jpg')) ?>"
           width="220" height="220" loading="lazy" decoding="async"
           alt="<?= kb_e(__('home.promo_alt')) ?>">
      <div class="worker-promo-copy">
        <h2><?= __('home.promo_title') ?></h2>
        <p><?= kb_e(__('home.promo_body')) ?></p>
      </div>
      <a class="btn btn-accent btn-lg worker-promo-cta" href="<?= kb_e(kb_url('become-worker.php')) ?>">
        <span><?= kb_e(__('auth.register_worker')) ?></span>
        <?= kb_icon('arrow-right', 'ico ico-sm') ?>
      </a>
    </div>
  </div>
</section>

<!-- ============ F. HOW IT WORKS ============ -->
<section class="section section-how">
  <div class="container">
    <div class="how-head">
      <span class="how-rule" aria-hidden="true"></span>
      <h2><?= kb_e(__('home.how_title')) ?></h2>
      <span class="how-rule" aria-hidden="true"></span>
    </div>
    <ol class="how-steps">
      <li class="how-step">
        <span class="how-step-top">
          <span class="how-num" aria-hidden="true">1</span>
          <span class="how-ico" aria-hidden="true"><?= kb_icon('message', 'ico') ?></span>
        </span>
        <h3><?= kb_e(__('home.how1_title')) ?></h3>
        <p><?= kb_e(__('home.how1_body')) ?></p>
      </li>
      <li class="how-step">
        <span class="how-step-top">
          <span class="how-num" aria-hidden="true">2</span>
          <span class="how-ico" aria-hidden="true"><?= kb_icon('sparkles', 'ico') ?></span>
        </span>
        <h3><?= kb_e(__('home.how2_title')) ?></h3>
        <p><?= kb_e(__('home.how2_body')) ?></p>
      </li>
      <li class="how-step">
        <span class="how-step-top">
          <span class="how-num" aria-hidden="true">3</span>
          <span class="how-ico" aria-hidden="true"><?= kb_icon('check-circle', 'ico') ?></span>
        </span>
        <h3><?= kb_e(__('home.how3_title')) ?></h3>
        <p><?= kb_e(__('home.how3_body')) ?></p>
      </li>
    </ol>
  </div>
</section>

<!-- ============ G. WORKER DISCOVERY PREVIEW (REAL DATABASE RECORDS) ============ -->
<section class="section section-workers">
  <div class="container">
    <div class="section-bar">
      <div>
        <h2><?= kb_e(__('home.available_today')) ?></h2>
        <p class="section-sub"><?= kb_e(kb_format_date(kb_today())) ?> <?= kb_e(__('home.available_sub')) ?></p>
      </div>
      <a class="text-link" href="<?= kb_e(kb_url('find-worker.php?available_only=1')) ?>"><?= kb_e(__('home.see_all')) ?> <?= kb_icon('arrow-right', 'ico ico-xs') ?></a>
    </div>

    <?php if (!empty($availableToday['workers'])): ?>
      <div class="results-grid home-workers-grid">
        <?php foreach ($availableToday['workers'] as $worker): ?>
          <?php require __DIR__ . '/includes/worker-card.php'; ?>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-inline">
        <h3><?= kb_e(__('home.empty_title')) ?></h3>
        <p class="hint"><?= kb_e(__('home.empty_body')) ?></p>
        <div class="btn-group">
          <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('find-worker.php')) ?>"><?= kb_e(__('home.browse_all')) ?></a>
          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('become-worker.php')) ?>"><?= kb_e(__('auth.register_worker')) ?></a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ============ I. WHY KAAJBONDHU ============ -->
<section class="section section-alt">
  <div class="container why-split">
    <div class="why-media">
      <img src="<?= kb_e(kb_url('assets/images/about-village.jpg')) ?>"
           width="730" height="670"
           loading="lazy" decoding="async"
           alt="<?= kb_e(__('home.why_alt')) ?>">
    </div>
    <div class="why-copy">
      <div class="eyebrow"><?= kb_e(__('home.why_eyebrow')) ?></div>
      <h2><?= kb_e(__('home.why_title')) ?></h2>
      <p class="why-lead"><?= kb_e(__('home.why_lead', ['loc' => $pilotLocation, 'district' => $pilotDistrict])) ?></p>
      <ul class="fact-list">
        <li>
          <strong><?= kb_e(__('home.fact1_t')) ?></strong>
          <span><?= kb_e(__('home.fact1_b')) ?></span>
        </li>
        <li>
          <strong><?= kb_e(__('home.fact2_t')) ?></strong>
          <span><?= kb_e(__('home.fact2_b')) ?></span>
        </li>
        <li>
          <strong><?= kb_e(__('home.fact3_t')) ?></strong>
          <span><?= kb_e(__('home.fact3_b')) ?></span>
        </li>
        <li>
          <strong><?= kb_e(__('home.fact4_t')) ?></strong>
          <span><?= kb_e(__('home.fact4_b')) ?></span>
        </li>
        <li>
          <strong><?= kb_e(__('home.fact5_t')) ?></strong>
          <span><?= kb_e(__('home.fact5_b')) ?></span>
        </li>
        <li>
          <strong><?= kb_e(__('home.fact6_t')) ?></strong>
          <span><?= kb_e(__('home.fact6_b')) ?></span>
        </li>
      </ul>
      <a class="text-link" href="<?= kb_e(kb_url('about.php')) ?>"><?= kb_e(__('home.read_about')) ?> <?= kb_icon('arrow-right', 'ico ico-xs') ?></a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
