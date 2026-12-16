<?php
/**
 * KaajBondhu - Privacy Policy (privacy-policy.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
$pageTitle = __('privacy.page_title');
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container prose-wrap">
    <span class="eyebrow"><?= kb_e(__('privacy.eyebrow')) ?></span>
    <h1><?= kb_e(__('privacy.title')) ?></h1>
    <p class="hint"><?= kb_e(__('terms.last_updated', ['date' => date('d F Y')])) ?></p>
  </div>
</section>

<section class="section section-compact-top">
  <div class="container prose-wrap">
    <nav class="prose-toc" aria-label="<?= kb_e(__('a11y.toc')) ?>" style="margin-bottom:20px">
      <strong><?= kb_e(__('terms.on_this_page')) ?></strong>
      <ol>
        <li><a href="#sec-1"><?= kb_e(__('privacy.toc1')) ?></a></li>
        <li><a href="#sec-2"><?= kb_e(__('privacy.toc2')) ?></a></li>
        <li><a href="#sec-3"><?= kb_e(__('privacy.toc3')) ?></a></li>
        <li><a href="#sec-4"><?= kb_e(__('privacy.toc4')) ?></a></li>
        <li><a href="#sec-5"><?= kb_e(__('privacy.toc5')) ?></a></li>
      </ol>
    </nav>
    <article class="card prose-card">
      <h2 id="sec-1"><?= kb_e(__('privacy.h1')) ?></h2>
      <p>KaajBondhu collects only the minimum information required to connect residents with local workers:</p>
      <ul>
        <li><strong>Account Details:</strong> Name, Indian mobile number, optional email address, and securely hashed password (never stored in plain text).</li>
        <li><strong>Worker Profile Details:</strong> Service category, village/town/block/district/PIN code, experience, expected daily wage, skills, optional profile photo, and date-wise availability updates.</li>
        <li><strong>Platform Activity:</strong> Saved workers, contact requests submitted with explicit user consent, profile reports, and AI assistant messages/problem photos.</li>
      </ul>

      <h2 id="sec-2"><?= kb_e(__('privacy.h2')) ?></h2>
      <p>Workers control how their phone number is handled through three visibility settings:</p>
      <ul>
        <li><strong>Contact Request Only (Default):</strong> Your mobile number is not displayed publicly on your profile; logged-in users submit a contact request instead.</li>
        <li><strong>Public Call &amp; WhatsApp:</strong> Direct Call and WhatsApp buttons are shown only when you explicitly choose public visibility.</li>
        <li><strong>Hidden:</strong> Pauses new contact requests and hides direct phone links.</li>
      </ul>
      <p>Residents sending a Contact Request must explicitly consent before their name and mobile number are shared with the selected worker.</p>

      <h2 id="sec-3"><?= kb_e(__('privacy.h3')) ?></h2>
      <p>When AI functionality is enabled on the server, problem descriptions and attached photos are transmitted over HTTPS to the configured AI provider solely to generate initial guidance and identify a service category. Do not upload photos containing sensitive personal documents or faces.</p>

      <h2 id="sec-4"><?= kb_e(__('privacy.h4')) ?></h2>
      <p>Admin verification checks basic profile completeness and community reports—it does not constitute a government police or background check. Any fictional profiles used during competition demonstrations are clearly marked <em>“Fictional Demo Profile &ndash; Not a Real Service Provider”</em>.</p>

      <h2 id="sec-5"><?= kb_e(__('privacy.h5')) ?></h2>
      <p>We protect accounts using password hashing, prepared SQL statements, CSRF tokens, upload MIME validation, and access controls. You may update your profile or visibility settings at any time from your dashboard, or contact us via <a href="<?= kb_e(kb_url('contact.php')) ?>">Contact Us</a> to request account removal.</p>
    </article>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
