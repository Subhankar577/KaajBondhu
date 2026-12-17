<?php
/**
 * KaajBondhu - Shared HTML Header (includes/header.php)
 * Variables accepted: $pageTitle, $pageDescription, $pageCss, $pageJs, $bodyClass
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/functions.php';
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
kb_start_session();
$kbLocale = kb_locale(); // resolves cookie/session; handles ?set_lang= switch before any output

$kbAppName = kb_setting('app_name', KB_APP_NAME);
$kbTitle = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' | ' . $kbAppName
    : $kbAppName . ' — ' . KB_APP_TAGLINE;
$kbDesc = $pageDescription ?? __('meta.default_description');
$kbFlash = kb_take_flash();
$kbDemo = kb_demo_mode_enabled();
$kbBodyClass = isset($bodyClass) && is_string($bodyClass) ? ' ' . trim($bodyClass) : '';
?>
<!DOCTYPE html>
<html lang="<?= kb_e(kb_lang_attr()) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= kb_e($kbTitle) ?></title>
  <meta name="description" content="<?= kb_e($kbDesc) ?>">
  <meta name="theme-color" content="#145C43">
  <meta name="csrf-token" content="<?= kb_e(kb_csrf_token()) ?>">
  <link rel="stylesheet" href="<?= kb_e(kb_url('assets/css/style.css')) ?>">
  <link rel="stylesheet" href="<?= kb_e(kb_url('assets/css/responsive.css')) ?>">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='22' fill='%23145C43'/><path d='M22 46L50 23l28 23' fill='none' stroke='white' stroke-width='7' stroke-linecap='round' stroke-linejoin='round'/><path d='M28 45v31h44V45' fill='none' stroke='white' stroke-width='7' stroke-linejoin='round'/><path d='M40 62l7 7 14-15' fill='none' stroke='%23FDE6B1' stroke-width='7' stroke-linecap='round' stroke-linejoin='round'/></svg>">
  <?php if (!empty($pageCss)): ?>
    <link rel="stylesheet" href="<?= kb_e(kb_url($pageCss)) ?>">
  <?php endif; ?>
</head>
<body class="kb-body<?= kb_e($kbBodyClass) ?>">
<a class="skip-link" href="#main-content"><?= kb_e(__('a11y.skip_to_content')) ?></a>
<script type="application/json" id="kb-i18n"><?= kb_i18n_json(KB_I18N_JS_KEYS) ?></script>
<?php if ($kbDemo): ?>
  <div class="demo-banner" role="region" aria-label="<?= kb_e(__('demo.aria')) ?>">
    <span class="demo-banner-ico" aria-hidden="true">
      <svg class="ico ico-sm" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg>
    </span>
    <span class="demo-banner-text"><strong><?= kb_e(__('demo.title')) ?></strong> &mdash; <?= kb_e(__('demo.body')) ?></span>
    <span class="demo-banner-info" title="<?= kb_e(__('demo.title_tooltip')) ?>">
      <?= kb_icon('info', 'ico ico-sm') ?>
    </span>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/navbar.php'; ?>
<main id="main-content" tabindex="-1">
<?php if ($kbFlash): ?>
  <?php
    $flashType = (string)($kbFlash['type'] ?? 'info');
    $flashClass = $flashType === 'error' ? 'alert-error' : ($flashType === 'success' ? 'alert-success' : 'alert-info');
    $flashRole = $flashType === 'error' ? 'alert' : 'status';
  ?>
  <div class="container flash-wrap">
    <div class="alert <?= kb_e($flashClass) ?>" role="<?= kb_e($flashRole) ?>"<?= $flashType === 'success' ? ' data-auto-dismiss="true"' : '' ?>>
      <span class="alert-ico" aria-hidden="true"><?= kb_icon($flashType === 'error' ? 'alert' : ($flashType === 'success' ? 'check-circle' : 'info')) ?></span>
      <span><?= kb_e(kb_maybe_translate_message((string)$kbFlash['message'])) ?></span>
    </div>
  </div>
<?php endif; ?>
