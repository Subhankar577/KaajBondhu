<?php
/**
 * KaajBondhu - My Job Requests (user/requests.php) — Phase 5.5 resident list.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['user']);

$user = kb_current_user();
$userId = (int)$user['id'];

require_once __DIR__ . '/../includes/job-requests.php';
kb_jr_lazy_transitions($userId, null); // honest expired / auto-complete for my requests

$statusFilter = (string)($_GET['status'] ?? '');
$openOnly = $statusFilter === 'open';

try {
    $sql = 'SELECT jr.*, w.is_demo AS worker_is_demo, wu.name AS worker_name, c.category_name
            FROM job_requests jr
            JOIN workers w ON w.id = jr.worker_id
            JOIN users wu ON wu.id = w.user_id
            LEFT JOIN categories c ON c.id = jr.category_id
            WHERE jr.requester_user_id = ? AND jr.requester_hidden = 0';
    $params = [$userId];
    if ($openOnly) {
        $sql .= " AND jr.status IN ('draft','submitted','accepted','in_progress')";
    } elseif ($statusFilter !== '' && in_array($statusFilter, KB_JR_STATUSES, true)) {
        $sql .= ' AND jr.status = ?';
        $params[] = $statusFilter;
    }
    $sql .= ' ORDER BY jr.updated_at DESC, jr.id DESC LIMIT 100';
    $stmt = kb_pdo()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $cStmt = kb_pdo()->prepare(
        "SELECT status, COUNT(*) AS n FROM job_requests WHERE requester_user_id = ? AND requester_hidden = 0 GROUP BY status"
    );
    $cStmt->execute([$userId]);
    $counts = [];
    foreach ($cStmt->fetchAll() as $c) $counts[(string)$c['status']] = (int)$c['n'];
} catch (Throwable $e) {
    error_log('[KaajBondhu MyRequests] ' . $e->getMessage());
    $rows = [];
    $counts = [];
}

$pageTitle = __('dash.my_requests_page');
$pageCss = 'assets/css/dashboard.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section dash-section">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="User dashboard navigation">
      <div class="dash-side-brand">
        <span class="dash-role-pill"><?= kb_e(__('dash.role_resident')) ?></span>
        <strong><?= kb_e($user['name']) ?></strong>
      </div>
      <a href="<?= kb_e(kb_url('user/dashboard.php')) ?>"><?= kb_icon('home', 'ico ico-sm') ?><span><?= kb_e(__('dash.overview')) ?></span></a>
      <a href="<?= kb_e(kb_url('user/saved-workers.php')) ?>"><?= kb_icon('heart', 'ico ico-sm') ?><span><?= kb_e(__('dash.saved_workers')) ?></span></a>
      <a href="<?= kb_e(kb_url('user/history.php')) ?>"><?= kb_icon('history', 'ico ico-sm') ?><span><?= kb_e(__('dash.history')) ?></span></a>
      <a href="<?= kb_e(kb_url('user/contact-history.php')) ?>"><?= kb_icon('message', 'ico ico-sm') ?><span><?= kb_e(__('dash.contact_history')) ?></span></a>
      <a class="active" href="<?= kb_e(kb_url('user/requests.php')) ?>"><?= kb_icon('briefcase', 'ico ico-sm') ?><span><?= kb_e(__('dash.my_requests')) ?></span></a>
      <a href="<?= kb_e(kb_url('user/profile.php')) ?>"><?= kb_icon('settings', 'ico ico-sm') ?><span><?= kb_e(__('dash.account_settings')) ?></span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span><?= kb_e(__('nav.logout')) ?></span></a>
    </aside>

    <div class="dash-main">
      <div class="card">
        <h1 class="card-heading"><?= kb_e(__('dash.my_job_requests')) ?></h1>
        <p class="hint"><?= kb_e(__('dash.requests_intro', [
            'open' => (int)(($counts['draft'] ?? 0) + ($counts['submitted'] ?? 0) + ($counts['accepted'] ?? 0) + ($counts['in_progress'] ?? 0)),
            'done' => (int)($counts['completed'] ?? 0),
            'cancelled' => (int)($counts['cancelled'] ?? 0),
        ])) ?></p>

        <div class="filter-chips" role="group" aria-label="<?= kb_e(__('dash.filter_requests')) ?>">
          <a class="quick-chip<?= $statusFilter === '' ? ' is-active' : '' ?>" href="<?= kb_e(kb_url('user/requests.php')) ?>"><?= kb_e(__('dash.filter_all')) ?> (<?= (int)array_sum($counts) ?>)</a>
          <a class="quick-chip<?= $openOnly ? ' is-active' : '' ?>" href="<?= kb_e(kb_url('user/requests.php?status=open')) ?>"><?= kb_e(__('dash.filter_open')) ?> (<?= (int)(($counts['draft'] ?? 0) + ($counts['submitted'] ?? 0) + ($counts['accepted'] ?? 0) + ($counts['in_progress'] ?? 0)) ?>)</a>
          <?php foreach (['submitted' => __('dash.st_submitted'), 'accepted' => __('dash.st_accepted'), 'in_progress' => __('dash.st_in_progress'), 'completed' => __('dash.st_completed'), 'declined' => __('dash.st_declined'), 'expired' => __('dash.st_expired'), 'cancelled' => __('dash.st_cancelled')] as $st => $lbl): ?>
            <?php if (!empty($counts[$st])): ?>
              <a class="quick-chip<?= $statusFilter === $st ? ' is-active' : '' ?>" href="<?= kb_e(kb_url('user/requests.php?status=' . $st)) ?>"><?= kb_e($lbl) ?> (<?= (int)$counts[$st] ?>)</a>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>

        <?php if (empty($rows)): ?>
          <div class="empty-inline">
            <h3><?= kb_e(__('dash.no_requests')) ?></h3>
            <p class="hint"><?= kb_e(__('dash.no_requests_body')) ?></p>
            <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('find-worker.php')) ?>"><?= kb_e(__('nav.find_workers')) ?></a>
          </div>
        <?php else: ?>
          <div class="req-list">
            <?php foreach ($rows as $r): ?>
              <a class="req-row" href="<?= kb_e(kb_url('user/request-detail.php?id=' . (int)$r['id'])) ?>">
                <div class="req-row-main">
                  <strong><?= kb_e($r['worker_name']) ?></strong>
                  <?php if (!empty($r['worker_is_demo'])): ?><span class="badge badge-demo"><?= kb_e(__('card.demo')) ?></span><?php endif; ?>
                  <span class="hint"><?= kb_e($r['category_name'] ?? __('dash.general')) ?></span>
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
