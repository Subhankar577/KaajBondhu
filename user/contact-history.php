<?php
/**
 * KaajBondhu - User Contact Request History (user/contact-history.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['user']);

$user = kb_current_user();
$userId = (int)$user['id'];

$stmt = kb_pdo()->prepare(
    'SELECT cr.*, w.id AS wid, w.is_demo, u.name AS worker_name, c.category_name
     FROM contact_requests cr
     JOIN workers w ON w.id = cr.worker_id
     JOIN users u ON u.id = w.user_id
     LEFT JOIN categories c ON c.id = w.category_id
     WHERE cr.user_id = ?
     ORDER BY cr.created_at DESC'
);
$stmt->execute([$userId]);
$rows = $stmt->fetchAll();

$pageTitle = 'Contact History';
$pageCss = 'assets/css/dashboard.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section dash-section">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="User dashboard navigation">
      <div class="dash-side-brand">
        <span class="dash-role-pill">Resident</span>
        <strong><?= kb_e($user['name']) ?></strong>
      </div>
      <a href="<?= kb_e(kb_url('user/dashboard.php')) ?>"><?= kb_icon('home', 'ico ico-sm') ?><span>Overview</span></a>
      <a href="<?= kb_e(kb_url('user/saved-workers.php')) ?>"><?= kb_icon('heart', 'ico ico-sm') ?><span>Saved Workers</span></a>
      <a href="<?= kb_e(kb_url('user/history.php')) ?>"><?= kb_icon('history', 'ico ico-sm') ?><span>AI &amp; Search History</span></a>
      <a class="active" href="<?= kb_e(kb_url('user/contact-history.php')) ?>"><?= kb_icon('message', 'ico ico-sm') ?><span>Contact History</span></a>
      <a href="<?= kb_e(kb_url('user/requests.php')) ?>"><?= kb_icon('briefcase', 'ico ico-sm') ?><span>My Requests</span></a>
      <a href="<?= kb_e(kb_url('user/profile.php')) ?>"><?= kb_icon('settings', 'ico ico-sm') ?><span>Account Settings</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <div class="card">
        <h1 class="card-heading">My Sent Contact Requests</h1>
        <?php if (empty($rows)): ?>
          <div class="empty-state">
            <div class="empty-ico" aria-hidden="true"><?= kb_icon('message', 'ico ico-xl') ?></div>
            <h3>No Contact Requests Sent</h3>
            <p class="hint empty-state-copy">When you contact a worker through KaajBondhu, your request and its status appear here.</p>
            <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('find-worker.php')) ?>">Find Workers</a>
          </div>
        <?php else: ?>
          <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable table">
            <table>
              <thead><tr><th>Sent On</th><th>Worker</th><th>Category</th><th>Message</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach ($rows as $r): ?>
                  <tr>
                    <td><?= kb_e(kb_format_datetime($r['created_at'])) ?></td>
                    <td>
                      <a href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$r['wid'])) ?>"><strong><?= kb_e($r['worker_name']) ?></strong></a>
                      <?php if (!empty($r['is_demo'])): ?><span class="badge badge-demo">Demo</span><?php endif; ?>
                    </td>
                    <td><?= kb_e($r['category_name'] ?? 'General') ?></td>
                    <td><?= kb_e((string)$r['message']) ?></td>
                    <td><span class="badge <?= $r['status'] === 'replied' ? 'badge-verified' : 'badge-pending' ?>"><?= kb_e(ucfirst($r['status'])) ?></span></td>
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
