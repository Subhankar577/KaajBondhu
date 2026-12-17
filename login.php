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
        $error = __('login.error_required');
    } else {
        $throttleKey = strtolower($identifier);
        if (kb_login_attempts_count($throttleKey) >= KB_LOGIN_MAX_ATTEMPTS) {
            $error = __('login.error_throttle', ['min' => KB_LOGIN_LOCKOUT_MINUTES]);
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
                $error = __('login.error_invalid');
            } elseif ($user['status'] === 'suspended') {
                $error = __('login.error_suspended');
            } else {
                kb_login_clear_failures($throttleKey);
                kb_login_user($user);
                kb_flash('success', __('login.welcome_back', ['name' => (string)$user['name']]));
                $target = kb_safe_next($_POST['next'] ?? null);
                kb_redirect(($target !== null && kb_next_allowed_for_role($target, (string)$user['role']))
                    ? $target
                    : kb_dashboard_url_for_role($user['role']));
            }
        }
    }
}

$pageTitle = __('login.page_title');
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
             alt="<?= kb_e(__('login.media_alt')) ?>">
        <div class="auth-media-caption">
          <span class="auth-eyebrow"><?= kb_e(__('login.media_eyebrow')) ?></span>
          <h2><?= kb_e(__('login.media_title')) ?></h2>
          <p><?= kb_e(__('login.media_body')) ?></p>
        </div>
      </div>

      <div class="auth-card">
        <span class="eyebrow"><?= kb_e(__('login.eyebrow')) ?></span>
        <h1><?= kb_e(__('login.title')) ?></h1>
        <p class="hint"><?= kb_e(__('login.subtitle')) ?></p>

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
            <label for="login_id"><?= kb_e(__('auth.mobile_or_email')) ?></label>
            <input type="text" id="login_id" name="identifier" required autocomplete="username" value="<?= kb_e($identifier) ?>" placeholder="<?= kb_e(__('auth.mobile_or_email_ph')) ?>">
          </div>
          <div class="field field-spaced-lg">
            <label for="login_pw"><?= kb_e(__('auth.password')) ?></label>
            <div class="pw-wrap">
              <input type="password" id="login_pw" name="password" required autocomplete="current-password" placeholder="<?= kb_e(__('auth.password_ph')) ?>">
              <button type="button" class="pw-toggle" data-pw-toggle="login_pw" aria-label="<?= kb_e(__('auth.show_password')) ?>" aria-pressed="false">
                <?= kb_icon('eye', 'ico ico-sm') ?>
              </button>
            </div>
          </div>
          <button type="submit" class="btn btn-primary btn-block btn-lg">
            <span><?= kb_e(__('nav.login')) ?></span>
            <?= kb_icon('arrow-right', 'ico ico-xs') ?>
          </button>
        </form>

        <?php if ($next !== null && $error === ''): ?>
          <p class="hint" style="text-align:center"><?= kb_e(__('login.next_hint')) ?></p>
        <?php endif; ?>
        <div class="auth-footer-links">
          <p class="hint"><?= kb_e(__('login.new_here')) ?></p>
          <div class="btn-group btn-group-center">
            <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('register.php')) ?>"><?= kb_e(__('auth.register_resident')) ?></a>
            <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('become-worker.php')) ?>"><?= kb_e(__('auth.register_worker')) ?></a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
