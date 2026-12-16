<?php
/**
 * KaajBondhu - Shared Footer (includes/footer.php)
 */
declare(strict_types=1);

$kbFooterLocation = kb_setting('pilot_location', 'Debra');
$kbFooterDistrict = kb_setting('pilot_district', KB_PILOT_DISTRICT);
$kbFooterState = kb_setting('pilot_state', KB_PILOT_STATE);
?>
</main>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <a class="brand brand-footer" href="<?= kb_e(kb_url('index.php')) ?>">
          <span class="brand-mark brand-mark-light" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M3 10.5L12 3l9 7.5"/>
              <path d="M5 10v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V10"/>
              <path d="M9.5 16l2 2 3.5-4"/>
            </svg>
          </span>
          <span class="brand-wordmark">Kaaj<span class="brand-accent">Bondhu</span></span>
        </a>
        <p class="footer-tagline"><?= kb_e(KB_APP_TAGLINE) ?></p>
        <p class="footer-note"><?= kb_e(__('footer.disclaimer')) ?></p>
      </div>

      <div>
        <h2><?= kb_e(__('footer.explore')) ?></h2>
        <ul>
          <li><a href="<?= kb_e(kb_url('about.php')) ?>"><?= kb_e(__('footer.about')) ?></a></li>
          <li><a href="<?= kb_e(kb_url('find-worker.php')) ?>"><?= kb_e(__('footer.find_workers')) ?></a></li>
          <li><a href="<?= kb_e(kb_url('ai-assistant.php')) ?>"><?= kb_e(__('footer.ai_assistant')) ?></a></li>
          <li><a href="<?= kb_e(kb_url('become-worker.php')) ?>"><?= kb_e(__('footer.become_worker')) ?></a></li>
        </ul>
      </div>

      <div>
        <h2><?= kb_e(__('footer.legal_support')) ?></h2>
        <ul>
          <li><a href="<?= kb_e(kb_url('privacy-policy.php')) ?>"><?= kb_e(__('footer.privacy')) ?></a></li>
          <li><a href="<?= kb_e(kb_url('terms.php')) ?>"><?= kb_e(__('footer.terms')) ?></a></li>
          <li><a href="<?= kb_e(kb_url('contact.php')) ?>"><?= kb_e(__('footer.contact')) ?></a></li>
        </ul>
      </div>

      <div>
        <h2><?= kb_e(__('footer.pilot_region')) ?></h2>
        <p class="footer-loc"><?= kb_e($kbFooterLocation) ?> <?= kb_e(__('footer.nearby_villages')) ?><br><?= kb_e($kbFooterDistrict) ?>, <?= kb_e($kbFooterState) ?>, India</p>
        <p class="footer-meta"><?= kb_e(__('footer.currency_time', ['currency' => KB_CURRENCY . ' (' . KB_CURRENCY_SYMBOL . ')', 'tz' => date_default_timezone_get()])) ?></p>
      </div>
    </div>

    <div class="footer-bottom">
      <span>&copy; <?= kb_e(__('footer.copyright', ['year' => date('Y'), 'app' => kb_setting('app_name', KB_APP_NAME)])) ?></span>
      <span class="footer-pill"><?= kb_e(__('footer.pillars')) ?></span>
    </div>
  </div>
</footer>
<script src="<?= kb_e(kb_url('assets/js/main.js')) ?>"></script>
<?php if (!empty($pageJs)): ?>
  <script src="<?= kb_e(kb_url($pageJs)) ?>"></script>
<?php endif; ?>
</body>
</html>
