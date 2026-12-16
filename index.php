<?php
/**
 * KaajBondhu - Homepage (index.php)
 */
declare(strict_types=1);

$pageTitle = 'Everyday Problems? Find the Right Solution and the Right Person';
require_once __DIR__ . '/includes/header.php';

$categories = kb_get_categories(true);
$pilotLocation = kb_setting('pilot_location', 'Debra');
$pilotDistrict = kb_setting('pilot_district', KB_PILOT_DISTRICT);
$pilotState = kb_setting('pilot_state', KB_PILOT_STATE);

// Fetch genuine available workers today from MySQL (no hardcoded worker records!)
$availableToday = kb_search_workers(['available_only' => '1', 'date' => kb_today()], 1, 6);
?>

<!-- HERO -->
<section class="hero">
  <div class="container hero-grid">
    <div class="hero-copy">
      <p class="hero-kicker">
        <?= kb_icon('pin', 'ico ico-xs') ?>
        <span>PILOT REGION: <?= kb_e(strtoupper($pilotLocation . ', ' . $pilotDistrict . ', ' . $pilotState)) ?></span>
      </p>
      <h1>Everyday Problems? Find the <span class="hero-accent">Right Solution</span> and the Right Person.</h1>
      <p class="lead">Describe your household repair for safe AI guidance, or connect directly with skilled local workers near you—with real date-by-date availability.</p>

      <div class="hero-actions">
        <a class="btn btn-accent btn-lg" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">
          <?= kb_icon('sparkles', 'ico ico-sm') ?>
          <span>Ask AI for a Solution</span>
        </a>
        <a class="btn btn-hero-secondary btn-lg" href="<?= kb_e(kb_url('find-worker.php')) ?>">
          <?= kb_icon('search', 'ico ico-sm') ?>
          <span>Find a Worker</span>
        </a>
      </div>

      <form class="hero-search" action="<?= kb_e(kb_url('find-worker.php')) ?>" method="get" role="search" aria-label="Quick worker search by location">
        <label class="sr-only" for="heroLocation">Village, Town, District or PIN Code</label>
        <input type="text" id="heroLocation" name="location" placeholder="Village, town or PIN (e.g. <?= kb_e($pilotLocation) ?>)">
        <button type="submit" class="btn btn-primary">
          <?= kb_icon('search', 'ico ico-xs') ?>
          <span>Search Nearby</span>
        </button>
      </form>

      <ul class="hero-trust" aria-label="Platform highlights">
        <li><?= kb_icon('shield', 'ico ico-xs') ?><span>Safe initial AI guidance</span></li>
        <li><?= kb_icon('calendar', 'ico ico-xs') ?><span>Daily worker availability</span></li>
        <li><?= kb_icon('lock', 'ico ico-xs') ?><span>Privacy-first contact</span></li>
      </ul>
    </div>

    <div class="hero-visual">
      <div class="hero-art-frame">
        <img src="<?= kb_e(kb_url('assets/images/hero-worker.jpg')) ?>"
             width="670" height="670"
             fetchpriority="high"
             loading="eager"
             decoding="async"
             alt="Friendly local skilled tradespeople in warm rural Bengal daylight ready to help households"
             class="hero-art-img">
      </div>
      <div class="hero-art-caption">
        <div class="hero-art-badge"><?= kb_icon('check-circle', 'ico ico-sm') ?></div>
        <div>
          <strong><?= kb_e(KB_APP_TAGLINE) ?></strong>
          <p>Real database profiles &middot; Zero middlemen &middot; Direct privacy-safe contact</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- POPULAR CATEGORIES -->
<section class="section">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">Explore Local Skills</span>
      <h2>Popular Service Categories</h2>
      <p>Select a category to browse skilled workers and daily-wage earners available near your village or town.</p>
    </div>
    <div class="grid cat-grid">
      <?php foreach ($categories as $cat):
          $slug = (string)($cat['slug'] ?? 'other');
          $iconName = kb_cat_icon_name($slug);
          $themeCls = kb_cat_theme_class($slug);
      ?>
        <a class="cat-card" href="<?= kb_e(kb_url('find-worker.php?category=' . urlencode($slug))) ?>">
          <div class="cat-icon <?= kb_e($themeCls) ?>" aria-hidden="true">
            <?= kb_icon($iconName, 'ico ico-lg') ?>
          </div>
          <h3><?= kb_e($cat['category_name']) ?></h3>
          <?php if (!empty($cat['description'])): ?>
            <p class="hint cat-desc"><?= kb_e($cat['description']) ?></p>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="section section-surface">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">Simple Three-Step Flow</span>
      <h2>How KaajBondhu Works</h2>
      <p>Two connected paths—get safe guidance first, or jump straight to discovering skilled workers near you.</p>
    </div>
    <div class="steps">
      <div class="step">
        <div class="step-icon" aria-hidden="true"><?= kb_icon('message', 'ico ico-lg') ?></div>
        <h3>Describe Your Problem</h3>
        <p class="hint">Tell our AI Assistant what went wrong—such as a leaking tap, faulty switch, or broken door—or attach a clear photograph.</p>
      </div>
      <div class="step">
        <div class="step-icon" aria-hidden="true"><?= kb_icon('compass', 'ico ico-lg') ?></div>
        <h3>Get Guidance or Search Workers</h3>
        <p class="hint">Read safe initial precautions and identify the right category, or search directly by village, PIN code, wage, and date.</p>
      </div>
      <div class="step">
        <div class="step-icon" aria-hidden="true"><?= kb_icon('users', 'ico ico-lg') ?></div>
        <h3>Connect Directly &amp; Safely</h3>
        <p class="hint">Review genuine profiles, expected daily wages, and confirmed availability—then contact according to each worker's privacy settings.</p>
      </div>
    </div>
  </div>
</section>

<!-- AVAILABLE WORKERS TODAY -->
<section class="section">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">Live From Database</span>
      <h2>Workers Available Today (<?= kb_e(kb_format_date(kb_today())) ?>)</h2>
      <p>Showing genuine registered profiles with confirmed availability updated for today.</p>
    </div>

    <?php if (!empty($availableToday['workers'])): ?>
      <div class="grid grid-3">
        <?php foreach ($availableToday['workers'] as $worker): ?>
          <?php require __DIR__ . '/includes/worker-card.php'; ?>
        <?php endforeach; ?>
      </div>
      <div class="section-actions">
        <a class="btn btn-outline" href="<?= kb_e(kb_url('find-worker.php?available_only=1')) ?>">
          <span>View All Available Workers</span>
          <?= kb_icon('arrow-right', 'ico ico-xs') ?>
        </a>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <div class="empty-ico" aria-hidden="true"><?= kb_icon('calendar', 'ico ico-xl') ?></div>
        <h3>No Confirmed Available Workers Yet Today</h3>
        <p class="hint empty-state-copy">
          Workers appear here only when they have registered on KaajBondhu and explicitly updated their availability for today. Browse all registered profiles or invite local skilled workers to join.
        </p>
        <div class="btn-group btn-group-center">
          <a class="btn btn-primary" href="<?= kb_e(kb_url('find-worker.php')) ?>">Browse All Registered Workers</a>
          <a class="btn btn-outline" href="<?= kb_e(kb_url('become-worker.php')) ?>">Register as a Worker</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- BECOME A WORKER BANNER -->
<section class="section section-tight-top">
  <div class="container">
    <div class="cta-banner">
      <div class="cta-banner-copy">
        <span class="cta-eyebrow">For Local Tradespeople &amp; Daily-Wage Earners</span>
        <h2>Are You a Skilled or Daily-Wage Worker?</h2>
        <p>Create your free KaajBondhu profile, set your expected daily wage, control your contact privacy, and publish your availability date by date so nearby households can reach you directly.</p>
      </div>
      <div class="cta-banner-actions">
        <a class="btn btn-accent btn-lg" href="<?= kb_e(kb_url('become-worker.php')) ?>">
          <span>Register as a Worker</span>
          <?= kb_icon('arrow-right', 'ico ico-sm') ?>
        </a>
      </div>
    </div>
  </div>
</section>

<!-- WHY KAAJBONDHU -->
<section class="section section-surface">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">Built for Communities</span>
      <h2>Why KaajBondhu</h2>
      <p>Designed thoughtfully for rural blocks, villages, and small towns across India.</p>
    </div>
    <div class="why-grid">
      <div class="why-card">
        <div class="why-ico" aria-hidden="true"><?= kb_icon('pin', 'ico') ?></div>
        <h3>Easy Local Discovery</h3>
        <p class="hint">Search by village, post office, block, town, district, or 6-digit PIN code without middlemen.</p>
      </div>
      <div class="why-card">
        <div class="why-ico" aria-hidden="true"><?= kb_icon('sparkles', 'ico') ?></div>
        <h3>AI Initial Guidance</h3>
        <p class="hint">Understand common household problems and essential safety steps before deciding on repairs.</p>
      </div>
      <div class="why-card">
        <div class="why-ico" aria-hidden="true"><?= kb_icon('calendar', 'ico') ?></div>
        <h3>Daily Availability</h3>
        <p class="hint">Workers publish date-specific schedules and hours so residents avoid wasted phone calls.</p>
      </div>
      <div class="why-card">
        <div class="why-ico" aria-hidden="true"><?= kb_icon('lock', 'ico') ?></div>
        <h3>Privacy-First Contact</h3>
        <p class="hint">Workers choose between direct Call/WhatsApp, Contact Requests only, or temporarily hidden details.</p>
      </div>
      <div class="why-card">
        <div class="why-ico" aria-hidden="true"><?= kb_icon('sprout', 'ico') ?></div>
        <h3>Rural Employment Support</h3>
        <p class="hint">Helps independent tradespeople, agricultural helpers, and daily-wage earners showcase skills digitally.</p>
      </div>
      <div class="why-card">
        <div class="why-ico" aria-hidden="true"><?= kb_icon('shield', 'ico') ?></div>
        <h3>Transparent &amp; Honest</h3>
        <p class="hint">Clear verification badges, profile reporting, and strict separation between AI guidance and real DB data.</p>
      </div>
    </div>
  </div>
</section>

<!-- MISSION / LOCAL IMPACT -->
<section class="section">
  <div class="container">
    <div class="callout-green">
      <div class="callout-media">
        <img src="<?= kb_e(kb_url('assets/images/about-village.jpg')) ?>"
             width="730" height="670"
             loading="lazy"
             decoding="async"
             alt="Calm rural Indian village community street lined with greenery in morning sunlight">
      </div>
      <div class="callout-body">
        <span class="eyebrow">Our Local Pilot</span>
        <h2>Building Digital Access for Local Livelihoods</h2>
        <p>In many villages and small towns, skilled workers rely solely on word-of-mouth within a few streets while households struggle to find reliable help during urgent repairs. Starting in <?= kb_e($pilotLocation) ?> (<?= kb_e($pilotDistrict) ?>, <?= kb_e($pilotState) ?>), KaajBondhu brings practical AI safety guidance and dignified digital visibility to local workers everywhere.</p>
        <a class="btn btn-primary" href="<?= kb_e(kb_url('about.php')) ?>">
          <span>Learn More About Our Mission</span>
          <?= kb_icon('arrow-right', 'ico ico-xs') ?>
        </a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
