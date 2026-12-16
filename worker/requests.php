<?php
/**
 * KaajBondhu - Incoming Job Requests (worker/requests.php) — Phase 5.5 pipeline view.
 * Counts are real row counts grouped by status. No vanity metrics.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['worker']);

$user = kb_current_user();
$worker = kb_get_worker_by_user_id((int)$user['id']);
if (!$worker) {
    http_response_code(500);
    exit('Worker profile missing.');
}
$workerId = (int)$worker['id'];

require_once __DIR__ . '/../includes/job-requests.php';
kb_jr_lazy_transitions(null, $workerId); // honest expired / auto-complete for my requests

$statusFilter = (string)($_GET['status'] ?? '');

try {
    $sql = 'SELECT jr.*, u.name AS requester_name, c.category_name
            FROM job_requests jr
            JOIN users u ON u.id = jr.requester_user_id
            LEFT JOIN categories c ON c.id = jr.category_id
            WHERE jr.worker_id = ? AND jr.status != ?'; // drafts are never visible to workers
    $params = [$workerId, 'draft'];
    if ($statusFilter !== '' && in_array($statusFilter, KB_JR_STATUSES, true) && $statusFilter !== 'draft') {
        $sql .= ' AND jr.status = ?';
        $params[] = $statusFilter;
    }
    $sql .= ' ORDER BY CASE jr.status WHEN \'submitted\' THEN 0 WHEN \'accepted\' THEN 1 WHEN \'in_progress\' THEN 2 ELSE 3 END, jr.updated_at DESC LIMIT 100';
    $stmt = kb_pdo()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $cStmt = kb_pdo()->prepare('SELECT status, COUNT(*) AS n FROM job_requests WHERE worker_id = ? AND status != ? GROUP BY status');
    $cStmt->execute([$workerId, 'draft']);
    $counts = ['draft' => 0, 'submitted' => 0, 'accepted' => 0, 'declined' => 0, 'expired' => 0, 'in_progress' => 0, 'completed' => 0, 'cancelled' => 0];
    foreach ($cStmt->fetchAll() as $c) $counts[(string)$c['status']] = (int)$c['n'];
} catch (Throwable $e) {
    error_log('[KaajBondhu WorkerRequests] ' . $e->getMessage());
    $rows = [];
    $counts = ['draft' => 0, 'submitted' => 0, 'accepted' => 0, 'declined' => 0, 'expired' => 0, 'in_progress' => 0, 'completed' => 0, 'cancelled' => 0];
}

$pageTitle = 'Job Requests';
$pageCss = 'assets/css/dashboard.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section dash-section">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="Worker navigation">
      <div class="dash-side-brand">
        <span class="dash-role-pill">Worker</span>
        <strong><?= kb_e($user['name']) ?></strong>
      </div>
      <a href="<?= kb_e(kb_url('worker/dashboard.php')) ?>"><?= kb_icon('home', 'ico ico-sm') ?><span>Overview</span></a>
      <a class="active" href="<?= kb_e(kb_url('worker/requests.php')) ?>"><?= kb_icon('briefcase', 'ico ico-sm') ?><span>Job Requests</span></a>
      <a href="<?= kb_e(kb_url('worker/availability.php')) ?>"><?= kb_icon('calendar', 'ico ico-sm') ?><span>Daily Availability</span></a>
      <a href="<?= kb_e(kb_url('worker/profile.php')) ?>"><?= kb_icon('user', 'ico ico-sm') ?><span>Edit Profile</span></a>
      <a href="<?= kb_e(kb_url('worker/my-services.php')) ?>"><?= kb_icon('wrench', 'ico ico-sm') ?><span>Manage Services</span></a>
      <a href="<?= kb_e(kb_url('worker/contact-requests.php')) ?>"><?= kb_icon('message', 'ico ico-sm') ?><span>Contact Requests</span></a>
      <a href="<?= kb_e(kb_url('worker-details.php?id=' . $workerId)) ?>"><?= kb_icon('external', 'ico ico-sm') ?><span>Public Profile</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <div class="card">
        <h1 class="card-heading">Incoming Job Requests</h1>
        <p class="hint">Residents ask; you respond. Counts below are real request rows — accept, decline (with a reason), ask one question, or cancel. Nothing is auto-marked on your behalf except honest expiry after the response window.</p>

        <div class="filter-chips" role="group" aria-label="Filter requests by status">
          <a class="quick-chip<?= $statusFilter === '' ? ' is-active' : '' ?>" href="<?= kb_e(kb_url('worker/requests.php')) ?>">All (<?= (int)array_sum($counts) ?>)</a>
          <a class="quick-chip<?= $statusFilter === 'submitted' ? ' is-active' : '' ?>" href="<?= kb_e(kb_url('worker/requests.php?status=submitted')) ?>">New (<?= (int)$counts['submitted'] ?>)</a>
          <a class="quick-chip<?= $statusFilter === 'accepted' ? ' is-active' : '' ?>" href="<?= kb_e(kb_url('worker/requests.php?status=accepted')) ?>">Accepted (<?= (int)$counts['accepted'] ?>)</a>
          <a class="quick-chip<?= $statusFilter === 'in_progress' ? ' is-active' : '' ?>" href="<?= kb_e(kb_url('worker/requests.php?status=in_progress')) ?>">In progress (<?= (int)$counts['in_progress'] ?>)</a>
          <a class="quick-chip<?= $statusFilter === 'completed' ? ' is-active' : '' ?>" href="<?= kb_e(kb_url('worker/requests.php?status=completed')) ?>">Completed (<?= (int)$counts['completed'] ?>)</a>
          <a class="quick-chip<?= $statusFilter === 'declined' ? ' is-active' : '' ?>" href="<?= kb_e(kb_url('worker/requests.php?status=declined')) ?>">Declined (<?= (int)$counts['declined'] ?>)</a>
          <a class="quick-chip<?= $statusFilter === 'expired' ? ' is-active' : '' ?>" href="<?= kb_e(kb_url('worker/requests.php?status=expired')) ?>">Expired (<?= (int)$counts['expired'] ?>)</a>
          <a class="quick-chip<?= $statusFilter === 'cancelled' ? ' is-active' : '' ?>" href="<?= kb_e(kb_url('worker/requests.php?status=cancelled')) ?>">Cancelled (<?= (int)$counts['cancelled'] ?>)</a>
        </div>

        <?php if (empty($rows)): ?>
          <div class="empty-inline">
            <h3>No requests here</h3>
            <p class="hint">When a resident sends you a structured request, it appears on this page with the full timeline.</p>
            <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker-details.php?id=' . $workerId)) ?>">View my public profile</a>
          </div>
        <?php else: ?>
          <div class="req-list">
            <?php foreach ($rows as $r): ?>
              <a class="req-row" href="<?= kb_e(kb_url('worker/request-detail.php?id=' . (int)$r['id'])) ?>">
                <div class="req-row-main">
                  <strong><?= kb_e($r['requester_name']) ?></strong>
                  <span class="hint"><?= kb_e($r['category_name'] ?? 'General') ?> &middot; <?= kb_e(mb_strimwidth((string)$r['description'], 0, 70, '…')) ?></span>
                </div>
                <span class="<?= kb_e(kb_jr_status_class((string)$r['status'])) ?>"><?= kb_e(kb_jr_status_label((string)$r['status'])) ?></span>
                <span class="hint req-row-date"><?= kb_e(kb_format_datetime((string)$r['updated_at'])) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
