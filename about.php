<?php
/**
 * KaajBondhu - About Page (about.php)
 * Storytelling about page — 10 sections per owner brief. Copy expands only
 * claims already supported by the codebase/docs; no invented history or stats.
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
      <h1>Connecting Local Skills With Everyday Needs.</h1>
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

<!-- 1. About KaajBondhu -->
<section class="section">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">1. About KaajBondhu</span>
      <h2>A Local Marketplace for Everyday Problems</h2>
      <p>Two connected pillars: act safely on household problems, and find the right local person for the job.</p>
    </div>

    <div class="grid grid-2">
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('sparkles', 'ico ico-lg') ?></div>
        <h3>AI-Powered Problem Guidance</h3>
        <p class="hint">
          Ordinary residents often face sudden problems—a leaking pipe, faulty ceiling fan, cracked plaster, or damaged door—without knowing safe immediate steps or which specialist to call. Our AI Assistant shares clear, cautious initial precautions, flags safety hazards, and links directly to the right worker category.
        </p>
      </div>
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('users', 'ico ico-lg') ?></div>
        <h3>Local Worker Discovery &amp; Availability</h3>
        <p class="hint">
          Skilled workers and daily-wage earners frequently miss opportunities simply because nearby households do not know who is free on a given day. On KaajBondhu, workers manage their own expected daily wages, contact privacy preferences, and date-by-date availability schedules.
        </p>
      </div>
    </div>
  </div>
</section>

<!-- 2. Our Mission -->
<section class="section section-surface">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">2. Our Mission</span>
      <h2>Dignified Work, Safer Homes</h2>
      <p>Make skilled local work easier to find, and household problems easier to solve safely.</p>
    </div>
    <div class="grid grid-3">
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('search', 'ico ico-lg') ?></div>
        <h3>Discover</h3>
        <p class="hint">Households search by skill, village, town, block, district or PIN code and see who is genuinely available.</p>
      </div>
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('calendar', 'ico ico-lg') ?></div>
        <h3>Plan</h3>
        <p class="hint">Workers publish real date-wise availability, so contact happens when it can actually lead to work.</p>
      </div>
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('heart', 'ico ico-lg') ?></div>
        <h3>Connect</h3>
        <p class="hint">Privacy-respecting contact options—call, WhatsApp, or contact requests—keep both sides in control.</p>
      </div>
    </div>
  </div>
</section>

<!-- 3. The Problem We Want to Solve -->
<section class="section">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">3. The Problem We Want to Solve</span>
      <h2>Why Neighbourhoods Still Struggle</h2>
      <p>The everyday gaps KaajBondhu is built to close.</p>
    </div>
    <div class="grid grid-2">
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('alert', 'ico ico-lg') ?></div>
        <h3>Uncertain first steps</h3>
        <p class="hint">When a tap leaks or a switch sparks, residents are unsure what is safe to do before help arrives—and unsure which trade to call.</p>
      </div>
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('pin', 'ico ico-lg') ?></div>
        <h3>Invisible local talent</h3>
        <p class="hint">Skilled workers rely on word of mouth. When neighbours do not know their skills, availability, or fair wage, work goes to whoever happens to be closest to the rumour.</p>
      </div>
    </div>
  </div>
</section>

<!-- 4. Our Solutions -->
<section class="section section-surface">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">4. Our Solutions</span>
      <h2>What KaajBondhu Offers</h2>
      <p>Purpose-built tools for residents and workers—no noise, no fake listings.</p>
    </div>
    <div class="grid grid-3">
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('briefcase', 'ico ico-lg') ?></div>
        <h3>Find Workers</h3>
        <p class="hint">Filter by category, location, experience, wage range and confirmed availability—with clear demo labelling where profiles are fictional.</p>
      </div>
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('message', 'ico ico-lg') ?></div>
        <h3>Contact Safely</h3>
        <p class="hint">Workers choose how they appear: public call/WhatsApp, contact requests only, or hidden—so numbers are never exposed without permission.</p>
      </div>
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('shield', 'ico ico-lg') ?></div>
        <h3>Report &amp; Review</h3>
        <p class="hint">Profile reports reach administrators for review, and new worker registrations stay <em>Pending Verification</em> until checked.</p>
      </div>
    </div>
  </div>
</section>

<!-- 5. How AI Helps -->
<section class="section">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">5. How AI Helps</span>
      <h2>Guidance First, Then the Right Professional</h2>
      <p>The AI Assistant prepares you for the conversation with a skilled worker—not instead of one.</p>
    </div>
    <div class="grid grid-2">
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('message', 'ico ico-lg') ?></div>
        <h3>Describe the problem, get next steps</h3>
        <p class="hint">In plain words (English or Bengali), describe the issue. The assistant shares cautious initial precautions, highlights hazards such as electrical, gas, fire or structural risks, and points you toward the relevant worker category.</p>
      </div>
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('info', 'ico ico-lg') ?></div>
        <h3>Honest about its limits</h3>
        <p class="hint">AI guidance is general information and is not a professional inspection or diagnosis. When no AI key is configured, the assistant says so plainly instead of pretending to answer.</p>
      </div>
    </div>
  </div>
</section>

<!-- 6. Supporting Local Workers -->
<section class="section section-surface">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">6. Supporting Local Workers</span>
      <h2>Tools That Work for Skilled Hands</h2>
      <p>Workers stay in control of their own profile, prices and privacy.</p>
    </div>
    <div class="grid grid-3">
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('edit', 'ico ico-lg') ?></div>
        <h3>Your profile, your words</h3>
        <p class="hint">Category, experience, work description, service location and expected daily wage are managed by the worker themselves.</p>
      </div>
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('calendar', 'ico ico-lg') ?></div>
        <h3>Date-wise availability</h3>
        <p class="hint">Mark Available, Partially Available or Not Available for each date, with working hours and notes—so households reach out on the right days.</p>
      </div>
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('user', 'ico ico-lg') ?></div>
        <h3>Fair, transparent visibility</h3>
        <p class="hint">Every profile shows verification status honestly. Fictional competition demo profiles are always labelled as demo—not real service providers.</p>
      </div>
    </div>
  </div>
</section>

<!-- 7. Trust and Privacy -->
<section class="section">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">7. Trust and Privacy</span>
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
    <p class="hint" style="text-align:center;margin-top:18px">
      Read the full details in our <a href="<?= kb_e(kb_url('privacy-policy.php')) ?>">Privacy Policy</a> and <a href="<?= kb_e(kb_url('terms.php')) ?>">Terms &amp; Conditions</a>.
    </p>
  </div>
</section>

<!-- 8. Pilot Region -->
<section class="section section-surface">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">8. Pilot Region</span>
      <h2>Starting From <?= kb_e($pilotLocation) ?>, <?= kb_e($pilotDistrict) ?></h2>
      <p>Designed for villages and small towns first—built to scale outward.</p>
    </div>
    <div class="grid grid-2">
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('pin', 'ico ico-lg') ?></div>
        <h3>Local by design</h3>
        <p class="hint">Search works the way rural address systems work: village, post office, block, town, district and 6-digit PIN code—supported by <strong><?= kb_e($pilotLocation) ?>, <?= kb_e($pilotDistrict) ?>, <?= kb_e($pilotState) ?></strong> as the current pilot focus.</p>
      </div>
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('phone', 'ico ico-lg') ?></div>
        <h3>Mobile-first access</h3>
        <p class="hint">Every screen is built for affordable smartphones on modest connections, with clear type, large touch targets and no dependence on desktop layouts.</p>
      </div>
    </div>
  </div>
</section>

<!-- 9. Future Vision -->
<section class="section">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">9. Future Vision</span>
      <h2>Where KaajBondhu Is Heading</h2>
      <p>Modest, honest ambitions grounded in what the platform already supports.</p>
    </div>
    <div class="grid grid-3">
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('compass', 'ico ico-lg') ?></div>
        <h3>More communities</h3>
        <p class="hint">Extend beyond the pilot to more blocks and districts as local adoption grows.</p>
      </div>
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('file', 'ico ico-lg') ?></div>
        <h3>More languages</h3>
        <p class="hint">Structure the interface for future Bengali and Hindi experiences while keeping content honest and consistent.</p>
      </div>
      <div class="card card-feature">
        <div class="feature-ico" aria-hidden="true"><?= kb_icon('trending', 'ico ico-lg') ?></div>
        <h3>Better matching</h3>
        <p class="hint">Improve how households and workers meet—smarter suggestions, richer availability signals, and safer trust tooling.</p>
      </div>
    </div>
  </div>
</section>

<!-- 10. Call to Action -->
<section class="section section-surface">
  <div class="container">
    <div class="section-title">
      <span class="eyebrow">10. Get Started</span>
      <h2>Ready to Try KaajBondhu?</h2>
      <p>Find help for today's problem, or put your skills in front of your neighbourhood.</p>
    </div>
    <div class="btn-group" style="justify-content:center">
      <a class="btn btn-primary btn-lg" href="<?= kb_e(kb_url('find-worker.php')) ?>">Find a Worker</a>
      <a class="btn btn-outline btn-lg" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">Ask AI for a Solution</a>
      <a class="btn btn-accent btn-lg" href="<?= kb_e(kb_url('become-worker.php')) ?>">Register as a Worker</a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
