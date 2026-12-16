<?php
/**
 * KaajBondhu - Admin Profile Reports Management (admin/reports.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['admin']);

$admin = kb_current_user();
$adminId = (int)$admin['id'];
$pdo = kb_pdo();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $repId = isset($_POST['report_id']) && ctype_digit((string)$_POST['report_id']) ? (int)$_POST['report_id'] : 0;
    $status = (string)($_POST['status'] ?? '');
    $suspendWorker = !empty($_POST['suspend_worker']);

    $rStmt = $pdo->prepare('SELECT r.*, w.user_id AS worker_user_id, u.name AS worker_name FROM reports r JOIN workers w ON w.id = r.worker_id JOIN users u ON u.id = w.user_id WHERE r.id = ? LIMIT 1');
    $rStmt->execute([$repId]);
    $rep = $rStmt->fetch();

    if ($rep && in_array($status, ['open', 'reviewed', 'resolved', 'dismissed'], true)) {
        $pdo->prepare('UPDATE reports SET status = ? WHERE id = ?')->execute([$status, $repId]);
        kb_admin_log($adminId, "Updated report #{$repId} on {$rep['worker_name']} to {$status}", 'report', $repId);

        if ($suspendWorker) {
            $pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = ? AND role != 'admin'")->execute([(int)$rep['worker_user_id']]);
            kb_admin_log($adminId, "Suspended reported worker user #{$rep['worker_user_id']} ({$rep['worker_name']})", 'user', (int)$rep['worker_user_id']);
        }
        kb_flash('success', 'Report updated successfully.');
    }
    kb_redirect('admin/reports.php');
}

$reports = $pdo->query(
    'SELECT r.*, w.id AS wid, wu.name AS worker_name, wu.status AS worker_account_status,
            ru.name AS reporter_name
     FROM reports r
     JOIN workers w ON w.id = r.worker_id
     JOIN users wu ON wu.id = w.user_id
     LEFT JOIN users ru ON ru.id = r.reporter_id
     ORDER BY FIELD(r.status, \'open\', \'reviewed\', \'resolved\', \'dismissed\'), r.created_at DESC'
)->fetchAll();

$pageTitle = 'Reported Profiles';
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
      <a class="active" href="<?= kb_e(kb_url('admin/reports.php')) ?>"><?= kb_icon('flag', 'ico ico-sm') ?><span>Reports</span></a>
      <a href="<?= kb_e(kb_url('admin/settings.php')) ?>"><?= kb_icon('settings', 'ico ico-sm') ?><span>Settings</span></a>
      <a href="<?= kb_e(kb_url('admin/admin-logs.php')) ?>"><?= kb_icon('history', 'ico ico-sm') ?><span>Admin Logs</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <div class="card">
        <h1 class="card-heading">User Reports on Worker Profiles</h1>
        <?php if (empty($reports)): ?>
          <div class="empty-state">
            <div class="empty-ico" aria-hidden="true"><?= kb_icon('shield', 'ico ico-xl') ?></div>
            <h3>No Reports Submitted</h3>
            <p class="hint empty-state-copy">All clear &mdash; no profile reports have been filed.</p>
          </div>
        <?php else: ?>
          <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable table">
            <table>
              <thead><tr><th>Date</th><th>Reported Worker</th><th>Reporter</th><th>Reason &amp; Details</th><th>Status</th><th>Review Action</th></tr></thead>
              <tbody>
                <?php foreach ($reports as $rp): ?>
                  <tr>
                    <td><?= kb_e(kb_format_datetime($rp['created_at'])) ?></td>
                    <td>
                      <a href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$rp['wid'])) ?>"><strong><?= kb_e($rp['worker_name']) ?></strong></a>
                      <div class="hint">Account: <?= kb_e($rp['worker_account_status']) ?></div>
                    </td>
                    <td><?= kb_e($rp['reporter_name'] ?? 'Guest Visitor') ?></td>
                    <td>
                      <strong><?= kb_e($rp['reason']) ?></strong>
                      <?php if (!empty($rp['description'])): ?><div class="hint"><?= kb_e($rp['description']) ?></div><?php endif; ?>
                    </td>
                    <td><span class="admin-badge <?= $rp['status'] === 'open' ? 'suspended' : 'verified' ?>"><?= kb_e(ucfirst($rp['status'])) ?></span></td>
                    <td>
                      <form method="post" action="<?= kb_e(kb_url('admin/reports.php')) ?>" class="report-action-form">
                        <?= kb_csrf_field() ?>
                        <input type="hidden" name="report_id" value="<?= (int)$rp['id'] ?>">
                        <select name="status" aria-label="Report status" class="select-compact">
                          <option value="open" <?= $rp['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                          <option value="reviewed" <?= $rp['status'] === 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                          <option value="resolved" <?= $rp['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                          <option value="dismissed" <?= $rp['status'] === 'dismissed' ? 'selected' : '' ?>>Dismissed</option>
                        </select>
                        <label class="checkbox-label checkbox-sm">
                          <input type="checkbox" name="suspend_worker" value="1">
                          <span>Suspend worker</span>
                        </label>
                        <button type="submit" class="btn btn-primary btn-sm">Update</button>
                      </form>
                    </td>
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
