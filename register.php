<?php
/**
 * KaajBondhu - Normal User Registration Page (register.php)
 * Public registration creates role='user' only; never creates admin accounts.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (kb_is_logged_in()) {
    kb_redirect(kb_dashboard_url_for_role(kb_user_role()));
}

$errors = [];
$old = ['name' => '', 'mobile' => '', 'email' => ''];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $old['name'] = trim((string)($_POST['name'] ?? ''));
    $old['mobile'] = trim((string)($_POST['mobile'] ?? ''));
    $old['email'] = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');

    if (mb_strlen(kb_clean($old['name'], 120)) < 2) $errors[] = 'Please enter your full name.';
    if (!kb_valid_indian_mobile($old['mobile'])) $errors[] = 'Please enter a valid 10-digit Indian mobile number.';
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    $errors = array_merge($errors, kb_valid_password($password));
    if ($password !== $confirm) $errors[] = 'Password confirmation does not match.';

    $mobileNorm = kb_normalize_mobile($old['mobile']);
    $emailNorm = $old['email'] !== '' ? strtolower($old['email']) : null;

    if (empty($errors)) {
        $pdo = kb_pdo();
        $chk = $pdo->prepare('SELECT id FROM users WHERE mobile = ? OR (email IS NOT NULL AND email = ?) LIMIT 1');
        $chk->execute([$mobileNorm, $emailNorm ?? '']);
        if ($chk->fetch()) {
            $errors[] = 'An account with this mobile number or email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins = $pdo->prepare('INSERT INTO users (name, mobile, email, password_hash, role, status) VALUES (?, ?, ?, ?, \'user\', \'active\')');
            $ins->execute([kb_clean($old['name'], 120), $mobileNorm, $emailNorm, $hash]);
            $uid = (int)$pdo->lastInsertId();
            kb_login_user(['id' => $uid, 'role' => 'user']);
            kb_flash('success', 'Your KaajBondhu account is ready!');
            kb_redirect('user/dashboard.php');
        }
    }
}

$pageTitle = 'Create User Account';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section auth-section">
  <div class="container">
    <div class="auth-shell">
      <div class="auth-media">
        <img src="<?= kb_e(kb_url('assets/images/auth-community.jpg')) ?>"
             width="720" height="894"
             loading="eager"
             decoding="async"
             alt="Smiling local family outside their home in rural Bengal daylight">
        <div class="auth-media-caption">
          <span class="auth-eyebrow">Free Resident Account</span>
          <h2>Find trusted help with confidence</h2>
          <p>Save skilled workers near your village, send privacy-safe contact requests, and revisit past AI guidance whenever you need it.</p>
        </div>
      </div>

      <div class="auth-card">
        <span class="eyebrow">Join KaajBondhu</span>
        <h1>Create a Resident Account</h1>
        <p class="hint">Free forever for households, farmers, and small shops.</p>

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

        <form method="post" action="<?= kb_e(kb_url('register.php')) ?>" data-submit-once="true">
          <?= kb_csrf_field() ?>
          <div class="field field-spaced">
            <label for="u_name">Full Name *</label>
            <input type="text" id="u_name" name="name" required maxlength="120" value="<?= kb_e($old['name']) ?>" placeholder="Enter your full name">
          </div>
          <div class="field field-spaced">
            <label for="u_mobile">Mobile Number (10-digit Indian) *</label>
            <input type="tel" id="u_mobile" name="mobile" required maxlength="14" inputmode="numeric" placeholder="98XXXXXXXX" value="<?= kb_e($old['mobile']) ?>">
          </div>
          <div class="field field-spaced">
            <label for="u_email">Email Address (Optional)</label>
            <input type="email" id="u_email" name="email" maxlength="190" value="<?= kb_e($old['email']) ?>" placeholder="you@example.com">
          </div>
          <div class="form-grid-2 field-spaced-lg">
            <div class="field">
              <label for="u_pw">Password *</label>
              <div class="pw-wrap">
                <input type="password" id="u_pw" name="password" required minlength="8" autocomplete="new-password" placeholder="Min 8 chars">
                <button type="button" class="pw-toggle" data-pw-toggle="u_pw" aria-label="Show password" aria-pressed="false">
                  <?= kb_icon('eye', 'ico ico-sm') ?>
                </button>
              </div>
            </div>
            <div class="field">
              <label for="u_pw2">Confirm Password *</label>
              <div class="pw-wrap">
                <input type="password" id="u_pw2" name="password_confirm" required minlength="8" autocomplete="new-password" placeholder="Re-enter">
                <button type="button" class="pw-toggle" data-pw-toggle="u_pw2" aria-label="Show password" aria-pressed="false">
                  <?= kb_icon('eye', 'ico ico-sm') ?>
                </button>
              </div>
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-block btn-lg">Create Account</button>
        </form>

        <div class="auth-footer-links">
          <p class="hint">
            Want to offer skilled or daily-wage work? <a href="<?= kb_e(kb_url('become-worker.php')) ?>">Register as a Worker</a><br>
            Already registered? <a href="<?= kb_e(kb_url('login.php')) ?>">Log In</a>
          </p>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
