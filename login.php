<?php
/**
 * KaajBondhu - Login Page (login.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$next = kb_safe_next($_GET['next'] ?? $_POST['next'] ?? null);

if (kb_is_logged_in()) {
    $role = kb_user_role();
    kb_redirect(($next !== null && kb_next_allowed_for_role($next, $role)) ? $next : kb_dashboard_url_for_role($role));
}

$error = '';
$identifier = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $identifier = trim((string)($_POST['identifier'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        $error = 'Please enter both your mobile number/email and password.';
    } else {
        $throttleKey = strtolower($identifier);
        if (kb_login_attempts_count($throttleKey) >= KB_LOGIN_MAX_ATTEMPTS) {
            $error = 'Too many failed login attempts. Please wait ' . KB_LOGIN_LOCKOUT_MINUTES . ' minutes and try again.';
        } else {
            $pdo = kb_pdo();
            if (strpos($identifier, '@') !== false) {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
                $stmt->execute([strtolower($identifier)]);
            } else {
                $stmt = $pdo->prepare('SELECT * FROM users WHERE mobile = ? LIMIT 1');
                $stmt->execute([kb_normalize_mobile($identifier)]);
            }
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, (string)$user['password_hash'])) {
                kb_login_record_failure($throttleKey);
                $error = 'Invalid mobile number/email or password.';
            } elseif ($user['status'] === 'suspended') {
                $error = 'This account has been suspended by an administrator.';
            } else {
                kb_login_clear_failures($throttleKey);
                kb_login_user($user);
                kb_flash('success', 'Welcome back, ' . $user['name'] . '!');
                $target = kb_safe_next($_POST['next'] ?? null);
                kb_redirect(($target !== null && kb_next_allowed_for_role($target, (string)$user['role']))
                    ? $target
                    : kb_dashboard_url_for_role($user['role']));
            }
        }
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section auth-section">
  <div class="container">
    <div class="auth-shell">
      <div class="auth-media">
        <img src="<?= kb_e(kb_url('assets/images/auth-home.jpg')) ?>"
             width="760" height="760"
             loading="eager"
             decoding="async"
             alt="Warm welcoming rural Indian cottage home surrounded by greenery">
        <div class="auth-media-caption">
          <span class="auth-eyebrow">Trusted Local Network</span>
          <h2>Welcome back to KaajBondhu</h2>
          <p>Manage your saved workers, availability updates, contact requests, and AI repair guidance in one safe place.</p>
        </div>
      </div>

      <div class="auth-card">
        <span class="eyebrow">Account Sign In</span>
        <h1>Log In to KaajBondhu</h1>
        <p class="hint">Access your resident, worker, or administrator dashboard.</p>

        <?php if ($error): ?>
          <div class="alert alert-error" role="alert">
            <span class="alert-ico" aria-hidden="true"><?= kb_icon('alert', 'ico') ?></span>
            <div class="alert-body"><?= kb_e($error) ?></div>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= kb_e(kb_url('login.php')) ?>" data-submit-once="true">
          <?= kb_csrf_field() ?>
          <?php if ($next !== null): ?><input type="hidden" name="next" value="<?= kb_e($next) ?>"><?php endif; ?>
          <div class="field field-spaced">
            <label for="login_id">Mobile Number or Email</label>
            <input type="text" id="login_id" name="identifier" required autocomplete="username" value="<?= kb_e($identifier) ?>" placeholder="10-digit mobile or email">
          </div>
          <div class="field field-spaced-lg">
            <label for="login_pw">Password</label>
            <div class="pw-wrap">
              <input type="password" id="login_pw" name="password" required autocomplete="current-password" placeholder="Enter your password">
              <button type="button" class="pw-toggle" data-pw-toggle="login_pw" aria-label="Show password" aria-pressed="false">
                <?= kb_icon('eye', 'ico ico-sm') ?>
              </button>
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-block btn-lg">
            <span>Log In</span>
            <?= kb_icon('arrow-right', 'ico ico-xs') ?>
          </button>
        </form>

        <?php if ($next !== null && $error === ''): ?>
          <p class="hint" style="text-align:center">Sign in to continue to the page you requested.</p>
        <?php endif; ?>
        <div class="auth-footer-links">
          <p class="hint">New to KaajBondhu?</p>
          <div class="btn-group btn-group-center">
            <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('register.php')) ?>">Register as Resident</a>
            <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('become-worker.php')) ?>">Register as Worker</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
