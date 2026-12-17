<?php
/**
 * KaajBondhu - User Account Settings (user/profile.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['user']);

$user = kb_current_user();
$userId = (int)$user['id'];
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $name = kb_clean((string)($_POST['name'] ?? ''), 120);
    $rawMobile = trim((string)($_POST['mobile'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $newPass = (string)($_POST['new_password'] ?? '');

    if (mb_strlen($name) < 2) $errors[] = 'Please enter your full name.';
    if (!kb_valid_indian_mobile($rawMobile)) $errors[] = 'Please enter a valid 10-digit Indian mobile number.';
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if ($newPass !== '') $errors = array_merge($errors, kb_valid_password($newPass));

    $mobileNorm = kb_normalize_mobile($rawMobile);
    $emailNorm = $email !== '' ? strtolower($email) : null;
    $pdo = kb_pdo();

    if (empty($errors)) {
        $dup = $pdo->prepare('SELECT id FROM users WHERE (mobile = ? OR (email IS NOT NULL AND email = ?)) AND id != ? LIMIT 1');
        $dup->execute([$mobileNorm, $emailNorm ?? '', $userId]);
        if ($dup->fetch()) $errors[] = 'Mobile number or email is already used by another account.';
    }

    if (empty($errors)) {
        if ($newPass !== '') {
            $pdo->prepare('UPDATE users SET name = ?, mobile = ?, email = ?, password_hash = ? WHERE id = ?')
                ->execute([$name, $mobileNorm, $emailNorm, password_hash($newPass, PASSWORD_DEFAULT), $userId]);
        } else {
            $pdo->prepare('UPDATE users SET name = ?, mobile = ?, email = ? WHERE id = ?')
                ->execute([$name, $mobileNorm, $emailNorm, $userId]);
        }
        kb_flash('success', 'Account settings saved.');
        kb_redirect('user/profile.php');
    }
}

$pageTitle = 'Account Settings';
$pageCss = 'assets/css/dashboard.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section dash-section">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="User dashboard navigation">
      <div class="dash-side-brand">
        <span class="dash-role-pill">Resident</span>
        <strong><?= kb_e($user['name']) ?></strong>
      </div>
      <a href="<?= kb_e(kb_url('user/dashboard.php')) ?>"><?= kb_icon('home', 'ico ico-sm') ?><span>Overview</span></a>
      <a href="<?= kb_e(kb_url('user/saved-workers.php')) ?>"><?= kb_icon('heart', 'ico ico-sm') ?><span>Saved Workers</span></a>
      <a href="<?= kb_e(kb_url('user/history.php')) ?>"><?= kb_icon('history', 'ico ico-sm') ?><span>AI &amp; Search History</span></a>
      <a href="<?= kb_e(kb_url('user/contact-history.php')) ?>"><?= kb_icon('message', 'ico ico-sm') ?><span>Contact History</span></a>
      <a href="<?= kb_e(kb_url('user/requests.php')) ?>"><?= kb_icon('briefcase', 'ico ico-sm') ?><span>My Requests</span></a>
      <a class="active" href="<?= kb_e(kb_url('user/profile.php')) ?>"><?= kb_icon('settings', 'ico ico-sm') ?><span>Account Settings</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <div class="card">
        <h1 class="card-heading">Account Settings</h1>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-error" role="alert">
            <span class="alert-ico" aria-hidden="true"><?= kb_icon('alert', 'ico') ?></span>
            <div class="alert-body">
              <ul class="alert-list">
                <?php foreach ($errors as $er): ?><li><?= kb_e($er) ?></li><?php endforeach; ?>
              </ul>
            </div>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= kb_e(kb_url('user/profile.php')) ?>" data-submit-once="true">
          <?= kb_csrf_field() ?>
          <div class="form-grid-2">
            <div class="field">
              <label for="up_name">Full Name *</label>
              <input type="text" id="up_name" name="name" required maxlength="120" value="<?= kb_e($user['name']) ?>">
            </div>
            <div class="field">
              <label for="up_mob">Mobile Number *</label>
              <input type="tel" id="up_mob" name="mobile" required maxlength="14" value="<?= kb_e($user['mobile']) ?>">
            </div>
            <div class="field">
              <label for="up_em">Email Address</label>
              <input type="email" id="up_em" name="email" maxlength="190" value="<?= kb_e((string)($user['email'] ?? '')) ?>">
            </div>
            <div class="field">
              <label for="up_pw">New Password (leave blank to keep current)</label>
              <input type="password" id="up_pw" name="new_password" minlength="8" autocomplete="new-password">
            </div>
          </div>
          <div class="form-actions-top">
            <button type="submit" class="btn btn-primary">Save Settings</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
