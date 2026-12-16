<?php
/**
 * KaajBondhu - Admin Application Settings (admin/settings.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['admin']);

$admin = kb_current_user();
$adminId = (int)$admin['id'];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();

    // Phase 6: re-authentication before saving settings (write-only password field, never stored/logged).
    $reauth = (string)($_POST['current_password'] ?? '');
    $hashStmt = kb_pdo()->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $hashStmt->execute([$adminId]);
    $adminHash = (string)($hashStmt->fetchColumn() ?: '');
    if ($reauth === '' || $adminHash === '' || !password_verify($reauth, $adminHash)) {
        kb_flash('error', 'Settings were NOT saved — please confirm your admin password and try again.');
        kb_redirect('admin/settings.php');
    }

    $allowedKeys = [
        'app_name' => kb_clean((string)($_POST['app_name'] ?? 'KaajBondhu'), 80),
        'pilot_location' => kb_clean((string)($_POST['pilot_location'] ?? 'Debra'), 100),
        'pilot_district' => kb_clean((string)($_POST['pilot_district'] ?? KB_PILOT_DISTRICT), 100),
        'pilot_state' => kb_clean((string)($_POST['pilot_state'] ?? KB_PILOT_STATE), 100),
        'contact_email' => kb_clean((string)($_POST['contact_email'] ?? ''), 150),
        'demo_mode' => !empty($_POST['demo_mode']) ? '1' : '0',
    ];

    $before = [];
    $after = [];
    foreach ($allowedKeys as $k => $v) {
        $old = kb_setting($k, '');
        if ((string)$old !== (string)$v) {
            $before[$k] = (string)$old;
            $after[$k] = (string)$v;
        }
        kb_set_setting($k, $v);
    }
    kb_admin_log(
        $adminId,
        'Updated application settings (demo_mode=' . $allowedKeys['demo_mode'] . ')',
        'settings',
        null,
        $before !== [] ? $before : null,
        $after !== [] ? $after : null
    );
    kb_flash('success', 'Application settings updated.');
    kb_redirect('admin/settings.php');
}

$pageTitle = 'Application Settings';
$pageCss = 'assets/css/admin.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section dash-section">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="Admin navigation">
      <div class="dash-side-brand">
        <span class="dash-role-pill">Administrator</span>
        <strong>Control Panel</strong>
      </div>
      <a href="<?= kb_e(kb_url('admin/dashboard.php')) ?>"><?= kb_icon('home', 'ico ico-sm') ?><span>Dashboard</span></a>
      <a href="<?= kb_e(kb_url('admin/workers.php')) ?>"><?= kb_icon('hardhat', 'ico ico-sm') ?><span>Workers</span></a>
      <a href="<?= kb_e(kb_url('admin/users.php')) ?>"><?= kb_icon('users', 'ico ico-sm') ?><span>Users</span></a>
      <a href="<?= kb_e(kb_url('admin/categories.php')) ?>"><?= kb_icon('grid', 'ico ico-sm') ?><span>Categories</span></a>
      <a href="<?= kb_e(kb_url('admin/reports.php')) ?>"><?= kb_icon('flag', 'ico ico-sm') ?><span>Reports</span></a>
      <a href="<?= kb_e(kb_url('admin/requests.php')) ?>"><?= kb_icon('briefcase', 'ico ico-sm') ?><span>Requests</span></a>
      <a class="active" href="<?= kb_e(kb_url('admin/settings.php')) ?>"><?= kb_icon('settings', 'ico ico-sm') ?><span>Settings</span></a>
      <a href="<?= kb_e(kb_url('admin/admin-logs.php')) ?>"><?= kb_icon('history', 'ico ico-sm') ?><span>Admin Logs</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <div class="card">
        <h1 class="card-heading">Platform Settings</h1>
        <p class="hint">Configure pilot region defaults and switch cleanly between Live Mode and Competition Demo Mode.</p>

        <form method="post" action="<?= kb_e(kb_url('admin/settings.php')) ?>">
          <?= kb_csrf_field() ?>
          <div class="form-grid-2">
            <div class="field">
              <label for="s_name">Application Name</label>
              <input type="text" id="s_name" name="app_name" required value="<?= kb_e(kb_setting('app_name', 'KaajBondhu')) ?>">
            </div>
            <div class="field">
              <label for="s_email">Support Contact Email</label>
              <input type="email" id="s_email" name="contact_email" value="<?= kb_e(kb_setting('contact_email', 'support@kaajbondhu.example')) ?>">
            </div>
            <div class="field">
              <label for="s_loc">Default Pilot Block / Town</label>
              <input type="text" id="s_loc" name="pilot_location" required value="<?= kb_e(kb_setting('pilot_location', 'Debra')) ?>">
            </div>
            <div class="field">
              <label for="s_dist">Default Pilot District</label>
              <input type="text" id="s_dist" name="pilot_district" required value="<?= kb_e(kb_setting('pilot_district', KB_PILOT_DISTRICT)) ?>">
            </div>
            <div class="field">
              <label for="s_state">Default Pilot State</label>
              <input type="text" id="s_state" name="pilot_state" required value="<?= kb_e(kb_setting('pilot_state', KB_PILOT_STATE)) ?>">
            </div>
            <div class="field full settings-highlight-box">
              <label class="checkbox-label checkbox-top">
                <input type="checkbox" name="demo_mode" value="1" <?= kb_demo_mode_enabled() ? 'checked' : '' ?>>
                <span>
                  <strong>Enable Competition Demo Mode</strong><br>
                  <span class="hint">When unchecked (Live Mode), fictional demo records (<code>is_demo = 1</code>) are completely hidden from public listings and searches. When checked, fictional demo profiles are shown with a prominent banner and labelled “Fictional Demo Profile &ndash; Not a Real Service Provider”.</span>
                </span>
              </label>
            </div>
          </div>
          <div class="field full">
            <label for="s_reauth">Confirm your admin password to save</label>
            <input type="password" id="s_reauth" name="current_password" autocomplete="current-password" required placeholder="Current password (never stored or logged)">
            <span class="hint">Settings changes require re-authentication. The value is write-only — it is verified and discarded.</span>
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
