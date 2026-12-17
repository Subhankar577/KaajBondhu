<?php
/**
 * KaajBondhu - Navigation Bar (includes/navbar.php)
 * Phase 8: all visible strings via __(); language switcher uses plain links (?set_lang=).
 */
declare(strict_types=1);

$kbUser = kb_current_user();
$kbActive = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$kbLocaleNow = kb_locale();

// Language-switch links keep the current path + query (minus set_lang) — local only.
$kbReqPath = explode('?', (string)($_SERVER['REQUEST_URI'] ?? '/'), 2)[0];
$kbReqQuery = [];
if (!empty($_SERVER['REQUEST_URI']) && str_contains((string)$_SERVER['REQUEST_URI'], '?')) {
    parse_str(explode('?', (string)$_SERVER['REQUEST_URI'], 2)[1], $kbReqQuery);
}
unset($kbReqQuery['set_lang']);
$kbLangHref = static function (string $lc) use ($kbReqPath, $kbReqQuery): string {
    $q = $kbReqQuery;
    $q['set_lang'] = $lc;
    return $kbReqPath . '?' . http_build_query($q);
};

if (!function_exists('kb_nav_current')) {
    function kb_nav_current(string $target, string $active): string {
        return $target === $active ? ' class="active" aria-current="page"' : '';
    }
}
?>
<header class="site-header">
  <div class="container nav-inner">
    <a class="brand" href="<?= kb_e(kb_url('index.php')) ?>">
      <span class="brand-mark" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M3 10.5L12 3l9 7.5"/>
          <path d="M5 10v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V10"/>
          <path d="M9.5 16l2 2 3.5-4"/>
        </svg>
      </span>
      <span class="brand-wordmark">Kaaj<span class="brand-accent">Bondhu</span></span>
    </a>

    <!-- Language switcher: header row, between brand and the rest of the navigation -->
    <div class="lang-switch" role="group" aria-label="<?= kb_e(__('lang.switcher')) ?>">
      <?php foreach (KB_LOCALES as $kbLc): ?>
        <a class="lang-switch-item<?= $kbLocaleNow === $kbLc ? ' is-active' : '' ?>"
           href="<?= kb_e($kbLangHref($kbLc)) ?>" hreflang="<?= kb_e($kbLc) ?>" lang="<?= kb_e($kbLc) ?>"
           <?= $kbLocaleNow === $kbLc ? 'aria-current="true"' : '' ?>><?= kb_e(__('lang.' . $kbLc)) ?></a>
      <?php endforeach; ?>
    </div>

    <button class="nav-toggle" id="navToggle" type="button" aria-label="<?= kb_e(__('a11y.open_menu')) ?>" aria-expanded="false" aria-controls="mainNav">
      <span class="nav-toggle-open" aria-hidden="true"><?= kb_icon('menu') ?></span>
      <span class="nav-toggle-close" aria-hidden="true"><?= kb_icon('x') ?></span>
    </button>

    <nav class="main-nav" id="mainNav" aria-label="<?= kb_e(__('a11y.primary_nav')) ?>">
      <div class="nav-links">
        <a href="<?= kb_e(kb_url('index.php')) ?>"<?= kb_nav_current('index.php', $kbActive) ?>><?= kb_e(__('nav.home')) ?></a>
        <a href="<?= kb_e(kb_url('find-worker.php')) ?>"<?= kb_nav_current('find-worker.php', $kbActive) ?>><?= kb_e(__('nav.find_workers')) ?></a>
        <a href="<?= kb_e(kb_url('ai-assistant.php')) ?>"<?= kb_nav_current('ai-assistant.php', $kbActive) ?>><?= kb_e(__('nav.ai_assistant')) ?></a>
        <a href="<?= kb_e(kb_url('about.php')) ?>"<?= kb_nav_current('about.php', $kbActive) ?>><?= kb_e(__('nav.about')) ?></a>
        <a href="<?= kb_e(kb_url('become-worker.php')) ?>"<?= kb_nav_current('become-worker.php', $kbActive) ?>><?= kb_e(__('nav.become_worker')) ?></a>
      </div>

      <div class="nav-actions">
        <?php if ($kbUser): ?>
          <a href="<?= kb_e(kb_url(kb_dashboard_url_for_role($kbUser['role']))) ?>" class="btn btn-primary btn-sm">
            <?= kb_icon('user', 'ico ico-sm') ?>
            <span><?= kb_e(__('nav.dashboard')) ?></span>
          </a>
          <a href="<?= kb_e(kb_url('logout.php')) ?>" class="btn btn-outline btn-sm"><?= kb_e(__('nav.logout')) ?></a>
        <?php else: ?>
          <a href="<?= kb_e(kb_url('login.php')) ?>" class="btn btn-outline btn-sm"<?= $kbActive === 'login.php' ? ' aria-current="page"' : '' ?>><?= kb_e(__('nav.login')) ?></a>
          <a href="<?= kb_e(kb_url('register.php')) ?>" class="btn btn-primary btn-sm"<?= $kbActive === 'register.php' ? ' aria-current="page"' : '' ?>><?= kb_e(__('nav.register')) ?></a>
        <?php endif; ?>
      </div>
    </nav>
  </div>
</header>

<!-- MOBILE BOTTOM TAB BAR (app-style quick navigation) -->
<nav class="bottom-tabs" aria-label="<?= kb_e(__('a11y.quick_nav')) ?>">
  <a class="bottom-tab" href="<?= kb_e(kb_url('index.php')) ?>"<?= $kbActive === 'index.php' ? ' aria-current="page"' : '' ?>>
    <span class="bottom-tab-ico" aria-hidden="true"><?= kb_icon('home') ?></span>
    <span class="bottom-tab-label"><?= kb_e(__('nav.home')) ?></span>
  </a>
  <a class="bottom-tab" href="<?= kb_e(kb_url('find-worker.php')) ?>"<?= $kbActive === 'find-worker.php' ? ' aria-current="page"' : '' ?>>
    <span class="bottom-tab-ico" aria-hidden="true"><?= kb_icon('search') ?></span>
    <span class="bottom-tab-label"><?= kb_e(__('nav.find_workers')) ?></span>
  </a>
  <a class="bottom-tab" href="<?= kb_e(kb_url('ai-assistant.php')) ?>"<?= $kbActive === 'ai-assistant.php' ? ' aria-current="page"' : '' ?>>
    <span class="bottom-tab-ico" aria-hidden="true"><?= kb_icon('sparkles') ?></span>
    <span class="bottom-tab-label"><?= kb_e(__('nav.ai_assistant')) ?></span>
  </a>
  <a class="bottom-tab" href="<?= kb_e(kb_url('about.php')) ?>"<?= $kbActive === 'about.php' ? ' aria-current="page"' : '' ?>>
    <span class="bottom-tab-ico" aria-hidden="true"><?= kb_icon('info') ?></span>
    <span class="bottom-tab-label"><?= kb_e(__('nav.about')) ?></span>
  </a>
  <button type="button" class="bottom-tab" id="bottomMore" data-nav-open aria-controls="mainNav" aria-expanded="false">
    <span class="bottom-tab-ico" aria-hidden="true"><?= kb_icon('user') ?></span>
    <span class="bottom-tab-label"><?= kb_e(__('tab.more')) ?></span>
  </button>
</nav>
