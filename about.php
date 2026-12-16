<?php
/**
 * KaajBondhu - About Page (about.php)
 */
declare(strict_types=1);

$pageTitle = 'About KaajBondhu';
require_once __DIR__ . '/includes/header.php';

$pilotLocation = kb_setting('pilot_location', 'Debra');
$pilotDistrict = kb_setting('pilot_district', KB_PILOT_DISTRICT);
$pilotState = kb_setting('pilot_state', KB_PILOT_STATE);
?>

<section class="page-banner">
  <div class="container about-hero-grid">
    <div class="about-hero-copy">
      <span class="eyebrow">Our Story &amp; Pilot Region</span>
      <h1>About KaajBondhu</h1>
      <p class="about-tagline"><?= kb_e(KB_APP_TAGLINE) ?></p>
      <p>
        KaajBondhu is a community-first problem-solving and worker discovery platform built to connect households, shopkeepers, and farmers with nearby skilled tradespeople and daily-wage workers.
      </p>
      <p class="hint">
        Starting with our pilot focus in <strong><?= kb_e($pilotLocation) ?>, <?= kb_e($pilotDistrict) ?>, <?= kb_e($pilotState) ?></strong>, the architecture supports villages, post offices, blocks, towns, districts, and 6-digit PIN codes so communities across West Bengal and India can adopt it seamlessly.
      </p>
      <div class="btn-group btn-group-top">
        <a class="btn btn-primary" href="<?= kb_e(kb_url('find-worker.php')) ?>">Find Local Workers</a>
        <a class="btn btn-outline" href="<?= kb_e(kb_url('become-worker.php')) ?>">Register as a Worker</a>
      </div>
    </div>
    <div class="about-hero-media">
      <img src="<?= kb_e(kb_url('assets/images/about-village.jpg')) ?>"
           width="730" height="670"
           loading="eager"
           decoding="async"
           alt="Peaceful rural Indian village road surrounded by greenery in morning light">
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">Two Connected Pillars</span>
      <h2>Designed for Everyday Needs</h2>
      <p>Helping residents act safely while giving local workers dignified digital visibility.</p>
    </div>

    <div class="grid grid-2">
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('sparkles', 'ico ico-lg') ?></div>
        <h3>1. AI-Powered Problem Guidance</h3>
        <p class="hint">
          Ordinary residents often face sudden problems—a leaking pipe, faulty ceiling fan, cracked plaster, or damaged door—without knowing safe immediate steps or which specialist to call. Our AI Assistant shares clear, cautious initial precautions, flags safety hazards, and links directly to the right worker category.
        </p>
      </div>
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('users', 'ico ico-lg') ?></div>
        <h3>2. Local Worker Discovery &amp; Availability</h3>
        <p class="hint">
          Skilled workers and daily-wage earners frequently miss opportunities simply because nearby households do not know who is free on a given day. On KaajBondhu, workers manage their own expected daily wages, contact privacy preferences, and date-by-date availability schedules.
        </p>
      </div>
    </div>
  </div>
</section>

<section class="section section-surface">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">Platform Principles</span>
      <h2>Our Commitment to Safety, Honesty &amp; Privacy</h2>
      <p>Built on transparent data practices and real community accountability.</p>
    </div>
    <div class="grid grid-3">
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('check-circle', 'ico ico-lg') ?></div>
        <h3>Real Database Truth</h3>
        <p class="hint">Only genuine database worker profiles and worker-submitted availability dates are displayed—never fabricated listings or fake metrics.</p>
      </div>
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('lock', 'ico ico-lg') ?></div>
        <h3>Worker Privacy Controls</h3>
        <p class="hint">Workers choose whether to display Call/WhatsApp publicly, accept Contact Requests only, or temporarily pause new requests.</p>
      </div>
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('shield', 'ico ico-lg') ?></div>
        <h3>Clear Verification Status</h3>
        <p class="hint">Newly registered workers remain marked <em>Pending Verification</em> until reviewed by an administrator, and demo profiles are clearly labelled.</p>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
