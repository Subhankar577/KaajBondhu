<?php
/**
 * KaajBondhu - Homepage (index.php)
 * Marketing + discovery homepage per owner redesign brief (2026-12-16):
 * hero with location search, trust strip, categories, worker promo,
 * how-it-works, live worker preview, why section.
 */
declare(strict_types=1);

$pageTitle = 'Local Skilled Workers & Repair Guidance';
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
      <h1 class="hero-title">
        Everyday Problems?<br>
        Find the Right <span class="hero-accent">Solution</span> and the Right <span class="hero-accent">Person</span>.
      </h1>
      <p class="hero-lead">Get helpful AI guidance and connect with skilled local workers near you.</p>

      <form class="hero-search" action="<?= kb_e(kb_url('find-worker.php')) ?>" method="get" role="search" aria-label="Search workers by location">
        <label class="sr-only" for="heroLocation">Search by village, town or PIN code</label>
        <span class="hero-search-ico" aria-hidden="true"><?= kb_icon('pin', 'ico ico-sm') ?></span>
        <input type="text" id="heroLocation" name="location" autocomplete="off"
               placeholder="Search by village, town or PIN code...">
        <button type="submit" class="btn btn-primary hero-search-btn">
          <?= kb_icon('search', 'ico ico-sm') ?>
          <span class="sr-only">Search</span>
        </button>
      </form>

      <div class="hero-ctas">
        <a class="btn btn-primary btn-lg" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">
          <?= kb_icon('sparkles', 'ico ico-sm') ?>
          <span>Ask AI for a Solution</span>
        </a>
        <a class="btn btn-outline btn-lg" href="<?= kb_e(kb_url('find-worker.php')) ?>">
          <?= kb_icon('users', 'ico ico-sm') ?>
          <span>Find a Worker</span>
        </a>
      </div>
    </div>

    <div class="hero-media">
      <img src="<?= kb_e(kb_url('assets/images/hero-worker.jpg')) ?>"
           width="670" height="670"
           fetchpriority="high" loading="eager" decoding="async"
           alt="Friendly local Indian tradesperson ready for household repairs">
    </div>
  </div>

  <!-- D. TRUST INDICATORS -->
  <div class="container">
    <ul class="trust-strip">
      <li class="trust-item">
        <span class="trust-ico" aria-hidden="true"><?= kb_icon('shield', 'ico') ?></span>
        <span class="trust-label">Safe AI Guidance</span>
      </li>
      <li class="trust-item">
        <span class="trust-ico" aria-hidden="true"><?= kb_icon('calendar', 'ico') ?></span>
        <span class="trust-label">Date-wise Availability</span>
      </li>
      <li class="trust-item">
        <span class="trust-ico" aria-hidden="true"><?= kb_icon('lock', 'ico') ?></span>
        <span class="trust-label">Your Privacy First</span>
      </li>
    </ul>
  </div>
</section>

<!-- ============ E. SERVICE CATEGORIES ============ -->
<section class="section section-cats">
  <div class="container">
    <div class="section-title">
      <h2>Service Categories</h2>
      <p>Find the right worker for any task</p>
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
          <span class="cat-card-name"><?= kb_e($cat['category_name']) ?></span>
          <?php if ($desc !== ''): ?>
            <span class="cat-card-desc"><?= kb_e($desc) ?></span>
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
           alt="Local skilled worker ready to register">
      <div class="worker-promo-copy">
        <h2>Are You a Local <span class="promo-accent">Skilled Worker</span>?</h2>
        <p>Register now and grow your work opportunities in your area.</p>
      </div>
      <a class="btn btn-accent btn-lg worker-promo-cta" href="<?= kb_e(kb_url('become-worker.php')) ?>">
        <span>Register as a Worker</span>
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
      <h2>How It Works</h2>
      <span class="how-rule" aria-hidden="true"></span>
    </div>
    <ol class="how-steps">
      <li class="how-step">
        <span class="how-step-top">
          <span class="how-num" aria-hidden="true">1</span>
          <span class="how-ico" aria-hidden="true"><?= kb_icon('message', 'ico') ?></span>
        </span>
        <h3>Describe Your Problem</h3>
        <p>Tell us what&rsquo;s broken in simple words &mdash; a leaking tap, a dead fan, a damaged door.</p>
      </li>
      <li class="how-step">
        <span class="how-step-top">
          <span class="how-num" aria-hidden="true">2</span>
          <span class="how-ico" aria-hidden="true"><?= kb_icon('sparkles', 'ico') ?></span>
        </span>
        <h3>Get AI Guidance or Search for a Worker</h3>
        <p>Receive safe first steps from the AI Assistant, or browse workers by trade and village.</p>
      </li>
      <li class="how-step">
        <span class="how-step-top">
          <span class="how-num" aria-hidden="true">3</span>
          <span class="how-ico" aria-hidden="true"><?= kb_icon('check-circle', 'ico') ?></span>
        </span>
        <h3>Connect With the Right Professional</h3>
        <p>Check real date-wise availability and contact the worker directly &mdash; zero middlemen.</p>
      </li>
    </ol>
  </div>
</section>

<!-- ============ G. WORKER DISCOVERY PREVIEW (REAL DATABASE RECORDS) ============ -->
<section class="section section-workers">
  <div class="container">
    <div class="section-bar">
      <div>
        <h2>Available today</h2>
        <p class="section-sub"><?= kb_e(kb_format_date(kb_today())) ?> &middot; Confirmed date-wise availability from registered workers</p>
      </div>
      <a class="text-link" href="<?= kb_e(kb_url('find-worker.php?available_only=1')) ?>">See all <?= kb_icon('arrow-right', 'ico ico-xs') ?></a>
    </div>

    <?php if (!empty($availableToday['workers'])): ?>
      <div class="results-grid home-workers-grid">
        <?php foreach ($availableToday['workers'] as $worker): ?>
          <?php require __DIR__ . '/includes/worker-card.php'; ?>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-inline">
        <h3>No confirmed availability yet today</h3>
        <p class="hint">Workers appear here once they publish their availability date. Browse all registered profiles instead.</p>
        <div class="btn-group">
          <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('find-worker.php')) ?>">Browse all workers</a>
          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('become-worker.php')) ?>">Register as a worker</a>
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
           alt="Morning street in rural West Bengal">
    </div>
    <div class="why-copy">
      <div class="eyebrow">Why KaajBondhu?</div>
      <h2>Built for local blocks and small towns</h2>
      <p class="why-lead">Starting in <?= kb_e($pilotLocation) ?> (<?= kb_e($pilotDistrict) ?>), KaajBondhu replaces scattered word-of-mouth with honest, direct access.</p>
      <ul class="fact-list">
        <li>
          <strong>Local worker discovery</strong>
          <span>Search by trade, village, town or 6-digit PIN to find people nearby.</span>
        </li>
        <li>
          <strong>AI-powered initial guidance</strong>
          <span>Get safe, general first steps before you decide who to call.</span>
        </li>
        <li>
          <strong>Date-wise availability</strong>
          <span>See the actual days and working hours each worker is free.</span>
        </li>
        <li>
          <strong>Contact privacy</strong>
          <span>Phone numbers appear only when a worker chooses to share them.</span>
        </li>
        <li>
          <strong>Support for rural employment</strong>
          <span>Direct work opportunities for skilled people in local blocks.</span>
        </li>
        <li>
          <strong>Easy access through mobile</strong>
          <span>Works on low data and older phones &mdash; zero ads, zero trackers.</span>
        </li>
      </ul>
      <a class="text-link" href="<?= kb_e(kb_url('about.php')) ?>">Read about our pilot <?= kb_icon('arrow-right', 'ico ico-xs') ?></a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
