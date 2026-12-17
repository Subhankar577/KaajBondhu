<?php
/**
 * KaajBondhu - Terms & Conditions (terms.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
$pageTitle = __('terms.page_title');
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container prose-wrap">
    <span class="eyebrow"><?= kb_e(__('terms.eyebrow')) ?></span>
    <h1><?= kb_e(__('terms.title')) ?></h1>
    <p class="hint"><?= kb_e(__('terms.last_updated', ['date' => date('d F Y')])) ?></p>
  </div>
</section>

<section class="section section-compact-top">
  <div class="container prose-wrap">
    <nav class="prose-toc" aria-label="<?= kb_e(__('a11y.toc')) ?>" style="margin-bottom:20px">
      <strong><?= kb_e(__('terms.on_this_page')) ?></strong>
      <ol>
        <li><a href="#sec-1"><?= kb_e(__('terms.toc1')) ?></a></li>
        <li><a href="#sec-2"><?= kb_e(__('terms.toc2')) ?></a></li>
        <li><a href="#sec-3"><?= kb_e(__('terms.toc3')) ?></a></li>
        <li><a href="#sec-4"><?= kb_e(__('terms.toc4')) ?></a></li>
        <li><a href="#sec-5"><?= kb_e(__('terms.toc5')) ?></a></li>
      </ol>
    </nav>
    <article class="card prose-card">
      <h2 id="sec-1"><?= kb_e(__('terms.h1')) ?></h2>
      <p>KaajBondhu is an informational discovery platform connecting residents and independent local workers. KaajBondhu does not employ listed workers, guarantee work quality, or process wages/payments in this MVP.</p>

      <h2 id="sec-2"><?= kb_e(__('terms.h2')) ?></h2>
      <p>Responses from the KaajBondhu AI Assistant (text or image-based) are general informational suggestions only and <strong>do not constitute professional engineering, electrical, plumbing, structural, or safety diagnosis</strong>. Users must prioritize personal safety—never touch live wires, operate switches during suspected gas leaks, or enter unstable structures.</p>

      <h2 id="sec-3"><?= kb_e(__('terms.h3')) ?></h2>
      <p>Displayed availability schedules and expected daily wages depend on each worker's latest self-reported update. Residents and workers should mutually confirm scope, timing, safety requirements, and wages directly before starting any job.</p>

      <h2 id="sec-4"><?= kb_e(__('terms.h4')) ?></h2>
      <p>Users and workers agree to provide truthful identity, skill, and location details, respect personal privacy, and refrain from fraudulent listings, harassment, or misuse. Administrators may mark profiles unverified, reject applications, or suspend accounts that violate community trust.</p>

      <h2 id="sec-5"><?= kb_e(__('terms.h5')) ?></h2>
      <p>An “Admin Verified” badge indicates administrative review of profile details on KaajBondhu only; it does not represent formal trade licensing or criminal background clearance unless explicitly stated in future verified tiers.</p>
    </article>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
