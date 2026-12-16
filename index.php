<?php
/**
 * KaajBondhu - Homepage (index.php)
 * Utility-first local worker marketplace layout: search + categories + live workers above the fold.
 */
declare(strict_types=1);

$pageTitle = 'Local Skilled Workers & Repair Guidance';
require_once __DIR__ . '/includes/header.php';

$categories = kb_get_categories(true);
$pilotLocation = kb_setting('pilot_location', 'Debra');
$pilotDistrict = kb_setting('pilot_district', KB_PILOT_DISTRICT);
$pilotState = kb_setting('pilot_state', KB_PILOT_STATE);

$availableToday = kb_search_workers(['available_only' => '1', 'date' => kb_today()], 1, 6);
?>

<!-- COMPACT UTILITY SEARCH HERO -->
<section class="home-hero">
  <div class="container home-hero-grid">
    <div class="home-hero-main">
      <h1>Skilled local workers in <?= kb_e($pilotLocation) ?>.</h1>
      <p class="home-lead">Check who&rsquo;s actually available today, see expected daily wages, and contact workers directly &mdash; zero middlemen.</p>

      <form class="unified-search" action="<?= kb_e(kb_url('find-worker.php')) ?>" method="get" role="search" aria-label="Find local workers">
        <div class="unified-field unified-field-q">
          <label class="sr-only" for="homeQ">Work or skill</label>
          <?= kb_icon('search', 'ico ico-sm') ?>
          <input type="text" id="homeQ" name="q" placeholder="Plumber, wiring, Debra&hellip;">
        </div>
        <div class="unified-divider" aria-hidden="true"></div>
        <div class="unified-field unified-field-loc">
          <label class="sr-only" for="homeLocation">Area or 6-digit PIN</label>
          <?= kb_icon('pin', 'ico ico-sm') ?>
          <input type="text" id="homeLocation" name="location" placeholder="Area or PIN (e.g. 721126)">
        </div>
        <button type="submit" class="btn btn-primary unified-submit">Search</button>
      </form>

      <div class="home-sub-row">
        <a class="inline-ai-link" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">
          <?= kb_icon('sparkles', 'ico ico-xs') ?>
          <span>Not sure what&rsquo;s wrong? <strong>Get safe AI steps</strong></span>
          <?= kb_icon('arrow-right', 'ico ico-xs') ?>
        </a>
        <span class="home-region-note">Pilot: <?= kb_e($pilotDistrict) ?>, <?= kb_e($pilotState) ?></span>
      </div>
    </div>

    <div class="home-hero-media">
      <img src="<?= kb_e(kb_url('assets/images/hero-worker.jpg')) ?>"
           width="670" height="670"
           fetchpriority="high"
           loading="eager"
           decoding="async"
           alt="Local skilled tradesperson ready for household repairs">
    </div>
  </div>
</section>

<!-- COMPACT SERVICE CATEGORY GRID (VISIBLE ABOVE THE FOLD ON PHONES) -->
<section class="section section-cats">
  <div class="container">
    <div class="section-bar">
      <h2>Browse by trade</h2>
      <a class="text-link" href="<?= kb_e(kb_url('find-worker.php')) ?>">View all <?= kb_icon('arrow-right', 'ico ico-xs') ?></a>
    </div>
    <div class="cat-grid">
      <?php foreach ($categories as $cat):
          $slug = (string)($cat['slug'] ?? 'other');
          $iconName = kb_cat_icon_name($slug);
      ?>
        <a class="cat-tile" href="<?= kb_e(kb_url('find-worker.php?category=' . urlencode($slug))) ?>">
          <span class="cat-tile-ico" aria-hidden="true"><?= kb_icon($iconName, 'ico ico-md') ?></span>
          <span class="cat-tile-label"><?= kb_e($cat['category_name']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- AVAILABLE TODAY (REAL DATABASE RECORDS) -->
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

<!-- NUMBERED HOW IT WORKS (NO CARD SOUP) -->
<section class="section section-subtle section-hairline">
  <div class="container">
    <div class="section-bar">
      <h2>How it works</h2>
    </div>
    <ol class="timeline-strip">
      <li class="timeline-step">
        <span class="timeline-num" aria-hidden="true">01</span>
        <h3>Search or describe</h3>
        <p>Filter by trade, village, or 6-digit PIN &mdash; or tell the AI Assistant about a leak, switch fault, or repair.</p>
      </li>
      <li class="timeline-step">
        <span class="timeline-num" aria-hidden="true">02</span>
        <h3>Check real availability</h3>
        <p>Compare daily wage estimates, experience, and date-by-date working hours updated by each worker.</p>
      </li>
      <li class="timeline-step">
        <span class="timeline-num" aria-hidden="true">03</span>
        <h3>Contact directly</h3>
        <p>Call, WhatsApp, or send a privacy-safe contact request depending on the worker&rsquo;s chosen setting.</p>
      </li>
    </ol>
  </div>
</section>

<!-- ASYMMETRIC LOCAL TRUST SPLIT -->
<section class="section">
  <div class="container why-split">
    <div class="why-media">
      <img src="<?= kb_e(kb_url('assets/images/about-village.jpg')) ?>"
           width="730" height="670"
           loading="lazy"
           decoding="async"
           alt="Morning street in rural West Bengal">
    </div>
    <div class="why-copy">
      <h2>Built for local blocks and small towns</h2>
      <p class="why-lead">Starting in <?= kb_e($pilotLocation) ?> (<?= kb_e($pilotDistrict) ?>), KaajBondhu replaces scattered word-of-mouth with honest, direct access.</p>
      <ul class="fact-list">
        <li>
          <strong>No commission or middlemen</strong>
          <span>Agree on work and daily wages directly with the worker.</span>
        </li>
        <li>
          <strong>Worker-controlled privacy</strong>
          <span>Phone numbers appear only when a worker sets them to public.</span>
        </li>
        <li>
          <strong>No fake ratings or metrics</strong>
          <span>Demo listings are labelled clearly; verification stays Pending until reviewed.</span>
        </li>
        <li>
          <strong>Works on low data &amp; older phones</strong>
          <span>Zero ads, zero trackers, zero heavy scripts or external font downloads.</span>
        </li>
      </ul>
      <a class="text-link" href="<?= kb_e(kb_url('about.php')) ?>">Read about our pilot <?= kb_icon('arrow-right', 'ico ico-xs') ?></a>
    </div>
  </div>
</section>

<!-- WORKER CTA STRIP -->
<section class="section section-tight-top">
  <div class="container">
    <div class="cta-strip">
      <div class="cta-strip-copy">
        <h2>Skilled tradesperson or daily-wage worker?</h2>
        <p>Create a free profile, set your daily wage, choose your contact privacy, and mark days you&rsquo;re free.</p>
      </div>
      <a class="btn btn-white btn-lg" href="<?= kb_e(kb_url('become-worker.php')) ?>">
        <span>Register as a worker</span>
        <?= kb_icon('arrow-right', 'ico ico-sm') ?>
      </a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
