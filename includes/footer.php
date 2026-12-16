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
        <p class="footer-note">AI guidance is general information, not a professional diagnosis. Worker availability depends on each worker&rsquo;s latest update.</p>
      </div>

      <div>
        <h2>Explore</h2>
        <ul>
          <li><a href="<?= kb_e(kb_url('about.php')) ?>">About Us</a></li>
          <li><a href="<?= kb_e(kb_url('find-worker.php')) ?>">Find Workers</a></li>
          <li><a href="<?= kb_e(kb_url('ai-assistant.php')) ?>">AI Assistant</a></li>
          <li><a href="<?= kb_e(kb_url('become-worker.php')) ?>">Become a Worker</a></li>
        </ul>
      </div>

      <div>
        <h2>Legal &amp; Support</h2>
        <ul>
          <li><a href="<?= kb_e(kb_url('privacy-policy.php')) ?>">Privacy Policy</a></li>
          <li><a href="<?= kb_e(kb_url('terms.php')) ?>">Terms &amp; Conditions</a></li>
          <li><a href="<?= kb_e(kb_url('contact.php')) ?>">Contact Us</a></li>
        </ul>
      </div>

      <div>
        <h2>Pilot Region</h2>
        <p class="footer-loc"><?= kb_e($kbFooterLocation) ?> &amp; nearby villages<br><?= kb_e($kbFooterDistrict) ?>, <?= kb_e($kbFooterState) ?>, India</p>
        <p class="footer-meta">Currency: <?= kb_e(KB_CURRENCY) ?> (<?= kb_e(KB_CURRENCY_SYMBOL) ?>) &middot; Timezone: <?= kb_e(date_default_timezone_get()) ?></p>
      </div>
    </div>

    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= kb_e(kb_setting('app_name', KB_APP_NAME)) ?>. Built for local communities.</span>
      <span class="footer-pill">No ads &middot; No trackers &middot; Privacy-first</span>
    </div>
  </div>
</footer>
<script src="<?= kb_e(kb_url('assets/js/main.js')) ?>"></script>
<?php if (!empty($pageJs)): ?>
  <script src="<?= kb_e(kb_url($pageJs)) ?>"></script>
<?php endif; ?>
</body>
</html>
