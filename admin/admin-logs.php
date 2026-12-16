<?php
/**
 * KaajBondhu - Admin Audit Logs (admin/admin-logs.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['admin']);

$logs = kb_pdo()->query(
    'SELECT al.*, u.name AS admin_name, u.mobile AS admin_mobile
     FROM admin_logs al
     JOIN users u ON u.id = al.admin_id
     ORDER BY al.id DESC LIMIT 200'
)->fetchAll();

$pageTitle = 'Admin Audit Logs';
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
      <a href="<?= kb_e(kb_url('admin/settings.php')) ?>"><?= kb_icon('settings', 'ico ico-sm') ?><span>Settings</span></a>
      <a class="active" href="<?= kb_e(kb_url('admin/admin-logs.php')) ?>"><?= kb_icon('history', 'ico ico-sm') ?><span>Admin Logs</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <div class="card">
        <h1 class="card-heading">Administrator Audit Logs</h1>
        <?php if (empty($logs)): ?>
          <p class="hint no-margin">No administrative actions have been recorded yet.</p>
        <?php else: ?>
          <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable table">
            <table>
              <thead><tr><th>Log ID</th><th>Timestamp</th><th>Administrator</th><th>Action</th><th>Target</th></tr></thead>
              <tbody>
                <?php foreach ($logs as $lg): ?>
                  <tr>
                    <td>#<?= (int)$lg['id'] ?></td>
                    <td><?= kb_e(kb_format_datetime($lg['created_at'])) ?></td>
                    <td><strong><?= kb_e($lg['admin_name']) ?></strong></td>
                    <td>
                      <?= kb_e($lg['action']) ?>
                      <?php if (!empty($lg['before_json']) || !empty($lg['after_json'])): ?>
                        <div class="hint" style="font-family:var(--mono,monospace);font-size:.72rem">
                          <?php if (!empty($lg['before_json'])): ?>before: <?= kb_e((string)$lg['before_json']) ?><br><?php endif; ?>
                          <?php if (!empty($lg['after_json'])): ?>after: <?= kb_e((string)$lg['after_json']) ?><?php endif; ?>
                        </div>
                      <?php endif; ?>
                      <?php if (!empty($lg['session_ref'])): ?><div class="hint" style="font-size:.72rem">session <?= kb_e(substr((string)$lg['session_ref'], 0, 12)) ?>…</div><?php endif; ?>
                    </td>
                    <td><?= kb_e(($lg['target_type'] ?? '—') . ($lg['target_id'] ? ' #' . (int)$lg['target_id'] : '')) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
