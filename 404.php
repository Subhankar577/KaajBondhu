<?php
/**
 * KaajBondhu - Custom 404 Not Found Page (404.php)
 */
declare(strict_types=1);

http_response_code(404);
$pageTitle = 'Page Not Found (404)';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="empty-state empty-state-lg">
      <div class="empty-ico" aria-hidden="true"><?= kb_icon('compass', 'ico ico-xl') ?></div>
      <span class="eyebrow">Error 404</span>
      <h1>Page Not Found</h1>
      <p class="hint empty-state-copy">
        The page you requested could not be found or may have moved. Use the links below to continue exploring KaajBondhu.
      </p>
      <div class="btn-group btn-group-center">
        <a class="btn btn-primary" href="<?= kb_e(kb_url('index.php')) ?>">Go to Homepage</a>
        <a class="btn btn-outline" href="<?= kb_e(kb_url('find-worker.php')) ?>">Find Local Workers</a>
        <a class="btn btn-outline" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">Ask AI Assistant</a>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
