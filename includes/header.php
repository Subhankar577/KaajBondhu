<?php
/**
 * KaajBondhu - Shared HTML Header (includes/header.php)
 * Variables accepted: $pageTitle, $pageDescription, $pageCss, $pageJs, $bodyClass
 */
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
kb_send_security_headers();
kb_start_session();

$kbAppName = kb_setting('app_name', KB_APP_NAME);
$kbTitle = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' | ' . $kbAppName
    : $kbAppName . ' — ' . KB_APP_TAGLINE;
$kbDesc = $pageDescription ?? 'AI-assisted local problem guidance and real-time skilled worker discovery with date-wise availability.';
$kbFlash = kb_take_flash();
$kbDemo = kb_demo_mode_enabled();
$kbBodyClass = isset($bodyClass) && is_string($bodyClass) ? ' ' . trim($bodyClass) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= kb_e($kbTitle) ?></title>
  <meta name="description" content="<?= kb_e($kbDesc) ?>">
  <meta name="theme-color" content="#145C43">
  <meta name="csrf-token" content="<?= kb_e(kb_csrf_token()) ?>">
  <link rel="stylesheet" href="<?= kb_e(kb_url('assets/css/style.css')) ?>">
  <link rel="stylesheet" href="<?= kb_e(kb_url('assets/css/responsive.css')) ?>">
  <?php if (!empty($pageCss)): ?>
    <link rel="stylesheet" href="<?= kb_e(kb_url($pageCss)) ?>">
  <?php endif; ?>
</head>
<body class="kb-body<?= kb_e($kbBodyClass) ?>">
<a class="skip-link" href="#main-content">Skip to main content</a>
<?php if ($kbDemo): ?>
  <div class="demo-banner" role="note">
    <span class="demo-banner-dot" aria-hidden="true"></span>
    <span>Competition Demo Mode Active &mdash; Fictional demo profiles are shown for demonstration and clearly marked <strong>&ldquo;Fictional Demo Profile &ndash; Not a Real Service Provider&rdquo;</strong>.</span>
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
      <span><?= kb_e((string)$kbFlash['message']) ?></span>
    </div>
  </div>
<?php endif; ?>
