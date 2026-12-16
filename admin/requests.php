<?php
/**
 * KaajBondhu - Job Requests Overview (admin/requests.php) — Phase 5.5
 * READ-ONLY pilot measurement: counts by status + recent rows.
 * Moderation powers over requests arrive in Phase 6.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['admin']);

require_once __DIR__ . '/../includes/job-requests.php';
kb_jr_lazy_transitions(null, null, true); // global honest transitions so counts stay truthful

try {
    $countRows = kb_pdo()->query('SELECT status, COUNT(*) AS n FROM job_requests GROUP BY status')->fetchAll();
    $counts = ['draft' => 0, 'submitted' => 0, 'accepted' => 0, 'declined' => 0, 'expired' => 0, 'in_progress' => 0, 'completed' => 0, 'cancelled' => 0];
    foreach ($countRows as $c) $counts[(string)$c['status']] = (int)$c['n'];
    $recent = kb_pdo()->query(
        'SELECT jr.id, jr.status, jr.created_at, jr.updated_at, u.name AS requester_name,
                wu.name AS worker_name, w.is_demo AS worker_is_demo
         FROM job_requests jr
         JOIN users u ON u.id = jr.requester_user_id
         JOIN workers w ON w.id = jr.worker_id
         JOIN users wu ON wu.id = w.user_id
         ORDER BY jr.updated_at DESC LIMIT 20'
    )->fetchAll();
} catch (Throwable $e) {
    error_log('[KaajBondhu AdminRequests] ' . $e->getMessage());
    $counts = ['draft' => 0, 'submitted' => 0, 'accepted' => 0, 'declined' => 0, 'expired' => 0, 'in_progress' => 0, 'completed' => 0, 'cancelled' => 0];
    $recent = [];
}

$pageTitle = 'Requests Overview';
$pageCss = 'assets/css/dashboard.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section dash-section">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="Admin navigation">
      <a href="<?= kb_e(kb_url('admin/dashboard.php')) ?>"><?= kb_icon('home', 'ico ico-sm') ?><span>Dashboard</span></a>
      <a href="<?= kb_e(kb_url('admin/workers.php')) ?>"><?= kb_icon('hardhat', 'ico ico-sm') ?><span>Workers</span></a>
      <a href="<?= kb_e(kb_url('admin/users.php')) ?>"><?= kb_icon('users', 'ico ico-sm') ?><span>Users</span></a>
      <a href="<?= kb_e(kb_url('admin/categories.php')) ?>"><?= kb_icon('grid', 'ico ico-sm') ?><span>Categories</span></a>
      <a href="<?= kb_e(kb_url('admin/reports.php')) ?>"><?= kb_icon('flag', 'ico ico-sm') ?><span>Reports</span></a>
      <a class="active" href="<?= kb_e(kb_url('admin/requests.php')) ?>"><?= kb_icon('briefcase', 'ico ico-sm') ?><span>Requests</span></a>
      <a href="<?= kb_e(kb_url('admin/settings.php')) ?>"><?= kb_icon('settings', 'ico ico-sm') ?><span>Settings</span></a>
      <a href="<?= kb_e(kb_url('admin/admin-logs.php')) ?>"><?= kb_icon('history', 'ico ico-sm') ?><span>Admin Logs</span></a>
    </aside>

    <div class="dash-main">
      <div class="card">
        <h1 class="card-heading">Job Requests Overview</h1>
        <p class="hint">Read-only pilot measurement — real row counts by status. Admins take no actions on requests here (moderation arrives with Phase 6).</p>

        <div class="filter-chips">
          <?php foreach (['submitted' => 'Submitted', 'accepted' => 'Accepted', 'in_progress' => 'In progress', 'completed' => 'Completed', 'declined' => 'Declined', 'expired' => 'Expired', 'cancelled' => 'Cancelled', 'draft' => 'Drafts'] as $st => $lbl): ?>
            <span class="quick-chip is-active"><?= kb_e($lbl) ?>: <?= (int)$counts[$st] ?></span>
          <?php endforeach; ?>
        </div>

        <?php if (empty($recent)): ?>
          <div class="empty-inline">
            <h3>No requests yet</h3>
            <p class="hint">Structured resident requests will appear here once the flow is used.</p>
          </div>
        <?php else: ?>
          <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable table">
            <table>
              <thead>
                <tr><th>#</th><th>Resident</th><th>Worker</th><th>Status</th><th>Created</th><th>Updated</th></tr>
              </thead>
              <tbody>
                <?php foreach ($recent as $r): ?>
                  <tr>
                    <td><?= (int)$r['id'] ?></td>
                    <td><?= kb_e($r['requester_name']) ?></td>
                    <td><?= kb_e($r['worker_name']) ?><?php if (!empty($r['worker_is_demo'])): ?> <span class="badge badge-demo">Demo</span><?php endif; ?></td>
                    <td><span class="<?= kb_e(kb_jr_status_class((string)$r['status'])) ?>"><?= kb_e(kb_jr_status_label((string)$r['status'])) ?></span></td>
                    <td><?= kb_e(kb_format_datetime((string)$r['created_at'])) ?></td>
                    <td><?= kb_e(kb_format_datetime((string)$r['updated_at'])) ?></td>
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
