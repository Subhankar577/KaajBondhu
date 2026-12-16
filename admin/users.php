<?php
/**
 * KaajBondhu - Admin Users Management (admin/users.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['admin']);

$admin = kb_current_user();
$adminId = (int)$admin['id'];
$pdo = kb_pdo();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $targetId = isset($_POST['user_id']) && ctype_digit((string)$_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    $op = (string)($_POST['op'] ?? '');

    if ($targetId === $adminId) {
        kb_flash('error', 'You cannot suspend or modify your own administrator status.');
        kb_redirect('admin/users.php');
    }

    $stmt = $pdo->prepare('SELECT id, name, role, status FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$targetId]);
    $uRow = $stmt->fetch();

    if ($uRow && $uRow['role'] !== 'admin') {
        if ($op === 'suspend') {
            $pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = ?")->execute([$targetId]);
            kb_admin_log($adminId, "Suspended user #{$targetId} ({$uRow['name']})", 'user', $targetId);
            kb_flash('info', "Suspended {$uRow['name']}.");
        } elseif ($op === 'activate') {
            $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([$targetId]);
            kb_admin_log($adminId, "Activated user #{$targetId} ({$uRow['name']})", 'user', $targetId);
            kb_flash('success', "Reactivated {$uRow['name']}.");
        }
    }
    kb_redirect('admin/users.php');
}

$roleFilter = trim((string)($_GET['role'] ?? ''));
$where = ['1=1'];
$params = [];
if (in_array($roleFilter, ['user', 'worker', 'admin'], true)) {
    $where[] = 'role = ?';
    $params[] = $roleFilter;
}

$stmt = $pdo->prepare('SELECT id, name, mobile, email, role, status, created_at FROM users WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC');
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'Manage Users';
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
      <a class="active" href="<?= kb_e(kb_url('admin/users.php')) ?>"><?= kb_icon('users', 'ico ico-sm') ?><span>Users</span></a>
      <a href="<?= kb_e(kb_url('admin/categories.php')) ?>"><?= kb_icon('grid', 'ico ico-sm') ?><span>Categories</span></a>
      <a href="<?= kb_e(kb_url('admin/reports.php')) ?>"><?= kb_icon('flag', 'ico ico-sm') ?><span>Reports</span></a>
      <a href="<?= kb_e(kb_url('admin/requests.php')) ?>"><?= kb_icon('briefcase', 'ico ico-sm') ?><span>Requests</span></a>
      <a href="<?= kb_e(kb_url('admin/settings.php')) ?>"><?= kb_icon('settings', 'ico ico-sm') ?><span>Settings</span></a>
      <a href="<?= kb_e(kb_url('admin/admin-logs.php')) ?>"><?= kb_icon('history', 'ico ico-sm') ?><span>Admin Logs</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <div class="panel-head-wrap admin-page-head">
        <h1 class="no-margin">User Accounts</h1>
        <div class="btn-group">
          <a class="btn <?= $roleFilter === '' ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= kb_e(kb_url('admin/users.php')) ?>">All</a>
          <a class="btn <?= $roleFilter === 'user' ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= kb_e(kb_url('admin/users.php?role=user')) ?>">Users</a>
          <a class="btn <?= $roleFilter === 'worker' ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= kb_e(kb_url('admin/users.php?role=worker')) ?>">Workers</a>
          <a class="btn <?= $roleFilter === 'admin' ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= kb_e(kb_url('admin/users.php?role=admin')) ?>">Admins</a>
        </div>
      </div>

      <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable table">
        <table>
          <thead><tr><th>ID</th><th>Name</th><th>Mobile</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th><th>Action</th></tr></thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td>#<?= (int)$u['id'] ?></td>
                <td><strong><?= kb_e($u['name']) ?></strong></td>
                <td><?= kb_e($u['mobile']) ?></td>
                <td><?= kb_e((string)($u['email'] ?? '—')) ?></td>
                <td><span class="admin-badge"><?= kb_e(ucfirst($u['role'])) ?></span></td>
                <td><span class="admin-badge <?= $u['status'] === 'suspended' ? 'suspended' : 'verified' ?>"><?= kb_e(ucfirst($u['status'])) ?></span></td>
                <td><?= kb_e(kb_format_date($u['created_at'])) ?></td>
                <td>
                  <?php if ($u['role'] !== 'admin'): ?>
                    <?php if ($u['status'] === 'active'): ?>
                      <form method="post" class="inline-form">
                        <?= kb_csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                        <input type="hidden" name="op" value="suspend">
                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Suspend <?= kb_e($u['name']) ?>?">Suspend</button>
                      </form>
                    <?php else: ?>
                      <form method="post" class="inline-form">
                        <?= kb_csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                        <input type="hidden" name="op" value="activate">
                        <button type="submit" class="btn btn-outline btn-sm">Activate</button>
                      </form>
                    <?php endif; ?>
                  <?php else: ?>
                    <span class="hint">Protected</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
