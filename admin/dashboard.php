<?php
/**
 * KaajBondhu - Admin Dashboard (admin/dashboard.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['admin']);

$pdo = kb_pdo();
$demoMode = kb_demo_mode_enabled();
$demoWhere = $demoMode ? '' : ' AND is_demo = 0';

$totalUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$totalWorkers = (int)$pdo->query("SELECT COUNT(*) FROM workers WHERE 1=1 {$demoWhere}")->fetchColumn();
$verifiedWorkers = (int)$pdo->query("SELECT COUNT(*) FROM workers WHERE verification_status = 'verified' AND is_demo = 0")->fetchColumn();
$pendingWorkers = (int)$pdo->query("SELECT COUNT(*) FROM workers WHERE verification_status = 'pending' {$demoWhere}")->fetchColumn();
$availToday = (int)$pdo->query(
    "SELECT COUNT(DISTINCT a.worker_id) FROM availability a JOIN workers w ON w.id = a.worker_id
     WHERE a.available_date = CURDATE() AND a.status IN ('available','partial') " . ($demoMode ? '' : 'AND w.is_demo = 0')
)->fetchColumn();
$reportedProfiles = (int)$pdo->query("SELECT COUNT(*) FROM reports WHERE status IN ('open','reviewed')")->fetchColumn();
$totalAiRequests = (int)$pdo->query("SELECT COUNT(*) FROM ai_messages WHERE sender = 'user'")->fetchColumn();

$pendingList = $pdo->query(
    "SELECT w.id, u.name, u.mobile, c.category_name, w.village, w.district, w.is_demo, w.created_at
     FROM workers w JOIN users u ON u.id = w.user_id LEFT JOIN categories c ON c.id = w.category_id
     WHERE w.verification_status = 'pending' " . ($demoMode ? '' : 'AND w.is_demo = 0') . "
     ORDER BY w.created_at DESC LIMIT 6"
)->fetchAll();

$recentLogs = $pdo->query(
    'SELECT al.*, u.name AS admin_name FROM admin_logs al JOIN users u ON u.id = al.admin_id ORDER BY al.id DESC LIMIT 6'
)->fetchAll();

$pageTitle = 'Admin Control Panel';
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
      <a class="active" href="<?= kb_e(kb_url('admin/dashboard.php')) ?>"><?= kb_icon('home', 'ico ico-sm') ?><span>Dashboard</span></a>
      <a href="<?= kb_e(kb_url('admin/workers.php')) ?>"><?= kb_icon('hardhat', 'ico ico-sm') ?><span>Workers</span></a>
      <a href="<?= kb_e(kb_url('admin/users.php')) ?>"><?= kb_icon('users', 'ico ico-sm') ?><span>Users</span></a>
      <a href="<?= kb_e(kb_url('admin/categories.php')) ?>"><?= kb_icon('grid', 'ico ico-sm') ?><span>Categories</span></a>
      <a href="<?= kb_e(kb_url('admin/reports.php')) ?>"><?= kb_icon('flag', 'ico ico-sm') ?><span>Reports<?= $reportedProfiles > 0 ? ' (' . $reportedProfiles . ')' : '' ?></span></a>
      <a href="<?= kb_e(kb_url('admin/requests.php')) ?>"><?= kb_icon('briefcase', 'ico ico-sm') ?><span>Requests</span></a>
      <a href="<?= kb_e(kb_url('admin/settings.php')) ?>"><?= kb_icon('settings', 'ico ico-sm') ?><span>Settings</span></a>
      <a href="<?= kb_e(kb_url('admin/admin-logs.php')) ?>"><?= kb_icon('history', 'ico ico-sm') ?><span>Admin Logs</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <div class="panel-head-wrap admin-page-head">
        <div>
          <span class="eyebrow">Operations Overview</span>
          <h1>Administrator Dashboard</h1>
          <p class="hint no-margin">Mode: <strong><?= $demoMode ? 'Competition Demo Mode' : 'Live Production Mode' ?></strong></p>
        </div>
        <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('admin/settings.php')) ?>">
          <?= kb_icon('settings', 'ico ico-xs') ?>
          <span>Platform Settings</span>
        </a>
      </div>

      <div class="stat-grid stat-grid-tight">
        <div class="stat"><div class="stat-ico" aria-hidden="true"><?= kb_icon('users', 'ico') ?></div><div class="num"><?= $totalUsers ?></div><div class="lbl">Total Users</div></div>
        <div class="stat"><div class="stat-ico" aria-hidden="true"><?= kb_icon('hardhat', 'ico') ?></div><div class="num"><?= $totalWorkers ?></div><div class="lbl">Total Workers</div></div>
        <div class="stat"><div class="stat-ico" aria-hidden="true"><?= kb_icon('check-circle', 'ico') ?></div><div class="num"><?= $verifiedWorkers ?></div><div class="lbl">Verified Workers</div></div>
        <div class="stat"><div class="stat-ico stat-ico-warn" aria-hidden="true"><?= kb_icon('clock', 'ico') ?></div><div class="num"><?= $pendingWorkers ?></div><div class="lbl">Pending Review</div></div>
      </div>

      <div class="stat-grid">
        <div class="stat"><div class="stat-ico" aria-hidden="true"><?= kb_icon('calendar', 'ico') ?></div><div class="num"><?= $availToday ?></div><div class="lbl">Available Today</div></div>
        <div class="stat"><div class="stat-ico stat-ico-danger" aria-hidden="true"><?= kb_icon('flag', 'ico') ?></div><div class="num"><?= $reportedProfiles ?></div><div class="lbl">Open Reports</div></div>
        <div class="stat"><div class="stat-ico" aria-hidden="true"><?= kb_icon('sparkles', 'ico') ?></div><div class="num"><?= $totalAiRequests ?></div><div class="lbl">Total AI Requests</div></div>
        <div class="stat"><div class="stat-ico" aria-hidden="true"><?= kb_icon('grid', 'ico') ?></div><div class="num"><?= count(kb_get_categories(true)) ?></div><div class="lbl">Active Categories</div></div>
      </div>

      <div class="grid grid-2">
        <div class="card">
          <div class="panel-head">
            <h2>Workers Awaiting Review</h2>
            <a href="<?= kb_e(kb_url('admin/workers.php?status=pending')) ?>">Manage All</a>
          </div>
          <?php if (empty($pendingList)): ?>
            <p class="hint no-margin">No pending worker applications right now.</p>
          <?php else: ?>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable table">
              <table class="table-compact">
                <thead><tr><th>Name</th><th>Category</th><th>Area</th><th>Action</th></tr></thead>
                <tbody>
                  <?php foreach ($pendingList as $pw): ?>
                    <tr>
                      <td>
                        <strong><?= kb_e($pw['name']) ?></strong>
                        <?php if (!empty($pw['is_demo'])): ?><span class="admin-badge pending">Demo</span><?php endif; ?>
                      </td>
                      <td><?= kb_e($pw['category_name'] ?? '—') ?></td>
                      <td><?= kb_e(($pw['village'] ?? '') . ', ' . ($pw['district'] ?? '')) ?></td>
                      <td><a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('admin/workers.php')) ?>">Review</a></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

        <div class="card">
          <div class="panel-head">
            <h2>Recent Admin Activity</h2>
            <a href="<?= kb_e(kb_url('admin/admin-logs.php')) ?>">Full Log</a>
          </div>
          <?php if (empty($recentLogs)): ?>
            <p class="hint no-margin">No administrative actions logged yet.</p>
          <?php else: ?>
            <ul class="log-list">
              <?php foreach ($recentLogs as $lg): ?>
                <li>
                  <strong><?= kb_e($lg['admin_name']) ?>:</strong> <?= kb_e($lg['action']) ?>
                  <span class="hint">&middot; <?= kb_e(kb_format_datetime($lg['created_at'])) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
