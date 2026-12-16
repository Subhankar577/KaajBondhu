<?php
/**
 * KaajBondhu - Contact Page (contact.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$submitted = false;
$error = '';
$old = ['name' => '', 'contact' => '', 'subject' => '', 'message' => ''];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $old['name'] = kb_clean((string)($_POST['name'] ?? ''), 120);
    $old['contact'] = kb_clean((string)($_POST['contact'] ?? ''), 120);
    $old['subject'] = kb_clean((string)($_POST['subject'] ?? ''), 150);
    $old['message'] = kb_clean((string)($_POST['message'] ?? ''), 2000);

    if (mb_strlen($old['name']) < 2 || mb_strlen($old['contact']) < 5 || mb_strlen($old['message']) < 10) {
        $error = 'Please fill in your name, mobile/email, and a message of at least 10 characters.';
    } elseif (!kb_rate_limit_check('public_contact', 5, 3600)) {
        $error = 'Too many messages sent recently. Please try again later.';
    } else {
        $logLine = sprintf("[%s] Contact inquiry from %s (%s) | %s: %s\n", date('c'), $old['name'], $old['contact'], $old['subject'], str_replace(["\r", "\n"], ' ', $old['message']));
        @file_put_contents(__DIR__ . '/logs/contact-inquiries.log', $logLine, FILE_APPEND | LOCK_EX);
        $submitted = true;
        $old = ['name' => '', 'contact' => '', 'subject' => '', 'message' => ''];
    }
}

$pageTitle = 'Contact Us';
require_once __DIR__ . '/includes/header.php';
$supportEmail = kb_setting('contact_email', 'support@kaajbondhu.example');
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow">Get In Touch</span>
    <h1>Contact KaajBondhu</h1>
    <p class="hint page-subtitle">Questions about worker registration, community partnerships in Paschim Medinipur, or platform safety? Send us a message.</p>
  </div>
</section>

<section class="section section-compact-top">
  <div class="container">
    <div class="contact-layout">
      <div class="contact-info-stack">
        <div class="card contact-info-card">
          <div class="feature-ico" aria-hidden="true"><?= kb_icon('pin', 'ico') ?></div>
          <div>
            <h2>Pilot Coordination</h2>
            <p class="hint">Debra &amp; nearby villages<br>Paschim Medinipur, West Bengal, India</p>
          </div>
        </div>
        <div class="card contact-info-card">
          <div class="feature-ico" aria-hidden="true"><?= kb_icon('mail', 'ico') ?></div>
          <div>
            <h2>Support Email</h2>
            <p class="hint"><?= kb_e($supportEmail) ?></p>
          </div>
        </div>
        <div class="card contact-info-card">
          <div class="feature-ico" aria-hidden="true"><?= kb_icon('flag', 'ico') ?></div>
          <div>
            <h2>Reporting a Profile?</h2>
            <p class="hint">Open the worker's profile page and use the <strong>Report Profile</strong> form so administrators receive the exact profile reference.</p>
          </div>
        </div>
      </div>

      <div class="card">
        <h2 class="card-heading">Send Us a Message</h2>
        <?php if ($submitted): ?>
          <div class="alert alert-success" role="status">
            <span class="alert-ico" aria-hidden="true"><?= kb_icon('check-circle', 'ico') ?></span>
            <div class="alert-body">Thank you! Your message has been recorded and our team will review it shortly.</div>
          </div>
        <?php endif; ?>
        <?php if ($error): ?>
          <div class="alert alert-error" role="alert">
            <span class="alert-ico" aria-hidden="true"><?= kb_icon('alert', 'ico') ?></span>
            <div class="alert-body"><?= kb_e($error) ?></div>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= kb_e(kb_url('contact.php')) ?>" data-submit-once="true">
          <?= kb_csrf_field() ?>
          <div class="form-grid-2">
            <div class="field field-spaced">
              <label for="c_name">Your Name *</label>
              <input type="text" id="c_name" name="name" required maxlength="120" value="<?= kb_e($old['name']) ?>">
            </div>
            <div class="field field-spaced">
              <label for="c_contact">Mobile Number or Email *</label>
              <input type="text" id="c_contact" name="contact" required maxlength="120" value="<?= kb_e($old['contact']) ?>">
            </div>
          </div>
          <div class="field field-spaced">
            <label for="c_sub">Subject</label>
            <input type="text" id="c_sub" name="subject" maxlength="150" value="<?= kb_e($old['subject']) ?>">
          </div>
          <div class="field field-spaced">
            <label for="c_msg">Message *</label>
            <textarea id="c_msg" name="message" rows="5" required minlength="10" maxlength="2000"><?= kb_e($old['message']) ?></textarea>
          </div>
          <button type="submit" class="btn btn-primary">
            <span>Send Message</span>
            <?= kb_icon('send', 'ico ico-xs') ?>
          </button>
        </form>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
