<?php
/**
 * KaajBondhu - Navigation Bar (includes/navbar.php)
 */
declare(strict_types=1);

$kbUser = kb_current_user();
$kbActive = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');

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

    <button class="nav-toggle" id="navToggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="mainNav">
      <span class="nav-toggle-open" aria-hidden="true"><?= kb_icon('menu') ?></span>
      <span class="nav-toggle-close" aria-hidden="true"><?= kb_icon('x') ?></span>
    </button>

    <nav class="main-nav" id="mainNav" aria-label="Primary navigation">
      <div class="nav-links">
        <a href="<?= kb_e(kb_url('index.php')) ?>"<?= kb_nav_current('index.php', $kbActive) ?>>Home</a>
        <a href="<?= kb_e(kb_url('find-worker.php')) ?>"<?= kb_nav_current('find-worker.php', $kbActive) ?>>Find Workers</a>
        <a href="<?= kb_e(kb_url('ai-assistant.php')) ?>"<?= kb_nav_current('ai-assistant.php', $kbActive) ?>>AI Assistant</a>
        <a href="<?= kb_e(kb_url('about.php')) ?>"<?= kb_nav_current('about.php', $kbActive) ?>>About Us</a>
        <a href="<?= kb_e(kb_url('become-worker.php')) ?>"<?= kb_nav_current('become-worker.php', $kbActive) ?>>Become a Worker</a>
      </div>

      <div class="nav-actions">
        <?php if ($kbUser): ?>
          <a href="<?= kb_e(kb_url(kb_dashboard_url_for_role($kbUser['role']))) ?>" class="btn btn-primary btn-sm">
            <?= kb_icon('user', 'ico ico-sm') ?>
            <span>Dashboard</span>
          </a>
          <a href="<?= kb_e(kb_url('logout.php')) ?>" class="btn btn-outline btn-sm">Logout</a>
        <?php else: ?>
          <a href="<?= kb_e(kb_url('login.php')) ?>" class="btn btn-outline btn-sm"<?= $kbActive === 'login.php' ? ' aria-current="page"' : '' ?>>Log In</a>
          <a href="<?= kb_e(kb_url('register.php')) ?>" class="btn btn-primary btn-sm"<?= $kbActive === 'register.php' ? ' aria-current="page"' : '' ?>>Register</a>
        <?php endif; ?>
      </div>
    </nav>
  </div>
</header>

<!-- MOBILE BOTTOM TAB BAR (app-style quick navigation) -->
<nav class="bottom-tabs" aria-label="Quick navigation">
  <a class="bottom-tab" href="<?= kb_e(kb_url('index.php')) ?>"<?= $kbActive === 'index.php' ? ' aria-current="page"' : '' ?>>
    <span class="bottom-tab-ico" aria-hidden="true"><?= kb_icon('home') ?></span>
    <span class="bottom-tab-label">Home</span>
  </a>
  <a class="bottom-tab" href="<?= kb_e(kb_url('find-worker.php')) ?>"<?= $kbActive === 'find-worker.php' ? ' aria-current="page"' : '' ?>>
    <span class="bottom-tab-ico" aria-hidden="true"><?= kb_icon('search') ?></span>
    <span class="bottom-tab-label">Find Workers</span>
  </a>
  <a class="bottom-tab" href="<?= kb_e(kb_url('ai-assistant.php')) ?>"<?= $kbActive === 'ai-assistant.php' ? ' aria-current="page"' : '' ?>>
    <span class="bottom-tab-ico" aria-hidden="true"><?= kb_icon('sparkles') ?></span>
    <span class="bottom-tab-label">AI Assistant</span>
  </a>
  <a class="bottom-tab" href="<?= kb_e(kb_url('about.php')) ?>"<?= $kbActive === 'about.php' ? ' aria-current="page"' : '' ?>>
    <span class="bottom-tab-ico" aria-hidden="true"><?= kb_icon('info') ?></span>
    <span class="bottom-tab-label">About Us</span>
  </a>
  <button type="button" class="bottom-tab" id="bottomMore" data-nav-open aria-controls="mainNav" aria-expanded="false">
    <span class="bottom-tab-ico" aria-hidden="true"><?= kb_icon('user') ?></span>
    <span class="bottom-tab-label">More</span>
  </button>
</nav>
