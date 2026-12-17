<?php
/**
 * KaajBondhu - Admin Worker Verification & Management (admin/workers.php)
 * Never permits marking fictional demo profiles (is_demo=1) as verified real workers.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['admin']);

$admin = kb_current_user();
$adminId = (int)$admin['id'];
$pdo = kb_pdo();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $wid = isset($_POST['worker_id']) && ctype_digit((string)$_POST['worker_id']) ? (int)$_POST['worker_id'] : 0;
    $op = (string)($_POST['op'] ?? '');
    $wRow = $wid > 0 ? kb_get_worker_by_id($wid, true) : null;

    if (!$wRow) {
        kb_flash('error', 'Worker record not found.');
        kb_redirect('admin/workers.php');
    }

    if ($op === 'verify') {
        if (!empty($wRow['is_demo'])) {
            kb_flash('error', 'Fictional demo profiles cannot be marked as real verified workers.');
        } else {
            $note = kb_clean((string)($_POST['verify_note'] ?? ''), 250);
            $before = ['verification_status' => (string)$wRow['verification_status'], 'recheck_flag' => (int)($wRow['recheck_flag'] ?? 0)];
            $pdo->prepare(
                "UPDATE workers SET verification_status = 'verified', verified_by = ?, verified_at = CURRENT_TIMESTAMP,
                 verification_note = ?, recheck_flag = 0 WHERE id = ?"
            )->execute([$adminId, $note !== '' ? $note : null, $wid]);
            $after = ['verification_status' => 'verified', 'verified_by' => $adminId, 'recheck_flag' => 0, 'verification_note' => $note !== '' ? $note : null];
            kb_admin_log($adminId, "Verified worker #{$wid} ({$wRow['user_name']}) — checked basics (reachability, trade, locality)", 'worker', $wid, $before, $after);
            kb_flash('success', "Worker {$wRow['user_name']} marked as Verified (recorded: who/when).");
        }
    } elseif ($op === 'reject') {
        if (!empty($wRow['is_demo'])) {
            kb_flash('error', 'Fictional demo profiles are not moderated as real worker applications.');
        } else {
            $before = ['verification_status' => (string)$wRow['verification_status']];
            $pdo->prepare("UPDATE workers SET verification_status = 'rejected' WHERE id = ?")->execute([$wid]);
            kb_admin_log($adminId, "Rejected worker application #{$wid} ({$wRow['user_name']})", 'worker', $wid, $before, ['verification_status' => 'rejected']);
            kb_flash('info', "Worker application for {$wRow['user_name']} rejected.");
        }
    } elseif ($op === 'pending') {
        if (!empty($wRow['is_demo'])) {
            kb_flash('error', 'Fictional demo profiles are not moderated as real worker applications.');
        } else {
            $before = ['verification_status' => (string)$wRow['verification_status']];
            $pdo->prepare("UPDATE workers SET verification_status = 'pending' WHERE id = ?")->execute([$wid]);
            kb_admin_log($adminId, "Set worker #{$wid} ({$wRow['user_name']}) to pending", 'worker', $wid, $before, ['verification_status' => 'pending']);
            kb_flash('info', "Worker {$wRow['user_name']} set to Pending.");
        }
    } elseif ($op === 'suspend') {
        if (!empty($wRow['is_demo'])) {
            kb_flash('error', 'Fictional demo accounts are not suspended like real accounts.');
        } else {
            $before = ['user_status' => (string)$wRow['user_status']];
            $pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = ? AND role != 'admin'")->execute([(int)$wRow['user_id']]);
            kb_admin_log($adminId, "Suspended worker user account #{$wRow['user_id']} ({$wRow['user_name']})", 'user', (int)$wRow['user_id'], $before, ['user_status' => 'suspended']);
            kb_flash('info', "Suspended account for {$wRow['user_name']}.");
        }
    } elseif ($op === 'activate') {
        $before = ['user_status' => (string)$wRow['user_status']];
        $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([(int)$wRow['user_id']]);
        kb_admin_log($adminId, "Reactivated worker user account #{$wRow['user_id']} ({$wRow['user_name']})", 'user', (int)$wRow['user_id'], $before, ['user_status' => 'active']);
        kb_flash('success', "Reactivated account for {$wRow['user_name']}.");
    } elseif ($op === 'suspend_visibility') {
        if (!empty($wRow['is_demo'])) {
            kb_flash('error', 'Fictional demo profiles keep their demo label — visibility is not toggled.');
        } else {
            $before = ['is_suspended' => (int)($wRow['is_suspended'] ?? 0)];
            $pdo->prepare('UPDATE workers SET is_suspended = 1 WHERE id = ?')->execute([$wid]);
            kb_admin_log($adminId, "Hid worker profile #{$wid} ({$wRow['user_name']}) from public view", 'worker', $wid, $before, ['is_suspended' => 1]);
            kb_flash('info', "Profile for {$wRow['user_name']} hidden from public view and search.");
        }
    } elseif ($op === 'unsuspend_visibility') {
        if (!empty($wRow['is_demo'])) {
            kb_flash('error', 'Fictional demo profiles keep their demo label — visibility is not toggled.');
        } else {
            $before = ['is_suspended' => (int)($wRow['is_suspended'] ?? 0)];
            $pdo->prepare('UPDATE workers SET is_suspended = 0 WHERE id = ?')->execute([$wid]);
            kb_admin_log($adminId, "Restored public visibility of worker profile #{$wid} ({$wRow['user_name']})", 'worker', $wid, $before, ['is_suspended' => 0]);
            kb_flash('success', "Profile for {$wRow['user_name']} is public again.");
        }
    }
    kb_redirect('admin/workers.php');
}

$statusFilter = trim((string)($_GET['status'] ?? ''));
$showDemo = ($_GET['demo'] ?? '') === '1';          // Phase 6: demo hidden by default, explicit toggle to show
$recheckOnly = ($_GET['recheck'] ?? '') === '1';    // Phase 6: re-verification queue
$where = ['1=1'];
$params = [];
if (in_array($statusFilter, ['pending', 'verified', 'rejected'], true)) {
    $where[] = 'w.verification_status = ?';
    $params[] = $statusFilter;
}
if (!$showDemo) {
    $where[] = 'w.is_demo = 0';
}
if ($recheckOnly) {
    $where[] = 'w.recheck_flag = 1';
}

$stmt = $pdo->prepare(
    'SELECT w.*, u.name AS user_name, u.mobile AS user_mobile, u.status AS user_status, c.category_name
     FROM workers w
     JOIN users u ON u.id = w.user_id
     LEFT JOIN categories c ON c.id = w.category_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY w.is_demo ASC, w.created_at DESC'
);
$stmt->execute($params);
$workers = $stmt->fetchAll();

$pageTitle = 'Manage Workers';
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
      <a class="active" href="<?= kb_e(kb_url('admin/workers.php')) ?>"><?= kb_icon('hardhat', 'ico ico-sm') ?><span>Workers</span></a>
      <a href="<?= kb_e(kb_url('admin/users.php')) ?>"><?= kb_icon('users', 'ico ico-sm') ?><span>Users</span></a>
      <a href="<?= kb_e(kb_url('admin/categories.php')) ?>"><?= kb_icon('grid', 'ico ico-sm') ?><span>Categories</span></a>
      <a href="<?= kb_e(kb_url('admin/reports.php')) ?>"><?= kb_icon('flag', 'ico ico-sm') ?><span>Reports</span></a>
      <a href="<?= kb_e(kb_url('admin/requests.php')) ?>"><?= kb_icon('briefcase', 'ico ico-sm') ?><span>Requests</span></a>
      <a href="<?= kb_e(kb_url('admin/settings.php')) ?>"><?= kb_icon('settings', 'ico ico-sm') ?><span>Settings</span></a>
      <a href="<?= kb_e(kb_url('admin/admin-logs.php')) ?>"><?= kb_icon('history', 'ico ico-sm') ?><span>Admin Logs</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <div class="panel-head-wrap admin-page-head">
        <h1 class="no-margin">Worker Verification &amp; Moderation</h1>
        <div class="btn-group">
          <a class="btn <?= $statusFilter === '' && !$recheckOnly ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= kb_e(kb_url('admin/workers.php')) ?>">All</a>
          <a class="btn <?= $statusFilter === 'pending' ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= kb_e(kb_url('admin/workers.php?status=pending')) ?>">Pending</a>
          <a class="btn <?= $statusFilter === 'verified' ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= kb_e(kb_url('admin/workers.php?status=verified')) ?>">Verified</a>
          <a class="btn <?= $statusFilter === 'rejected' ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= kb_e(kb_url('admin/workers.php?status=rejected')) ?>">Rejected</a>
          <a class="btn <?= $recheckOnly ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= kb_e(kb_url('admin/workers.php?recheck=1')) ?>">Recheck queue</a>
          <a class="btn <?= $showDemo ? 'btn-primary' : 'btn-outline' ?> btn-sm" href="<?= kb_e(kb_url($showDemo ? 'admin/workers.php' : 'admin/workers.php?demo=1')) ?>"><?= $showDemo ? 'Hide demo' : 'Show demo' ?></a>
        </div>
      </div>

      <?php if (empty($workers)): ?>
        <div class="empty-state">
          <div class="empty-ico" aria-hidden="true"><?= kb_icon('hardhat', 'ico ico-xl') ?></div>
          <h3>No Worker Records Match</h3>
        </div>
      <?php else: ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable table">
          <table>
            <thead>
              <tr><th>ID</th><th>Worker</th><th>Category</th><th>Location</th><th>Wage</th><th>Verification</th><th>Account</th><th>Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($workers as $w): ?>
                <tr>
                  <td>#<?= (int)$w['id'] ?></td>
                  <td>
                    <a href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$w['id'])) ?>"><strong><?= kb_e($w['user_name']) ?></strong></a>
                    <div class="hint"><?= kb_e($w['user_mobile']) ?></div>
                    <?php if (!empty($w['is_demo'])): ?><span class="admin-badge pending">Fictional Demo</span><?php endif; ?>
                  </td>
                  <td><?= kb_e($w['category_name'] ?? '—') ?></td>
                  <td><?= kb_e(($w['village'] ?? '') . ', ' . ($w['district'] ?? '') . ' ' . ($w['pin_code'] ?? '')) ?></td>
                  <td><?= kb_e(kb_format_wage($w['daily_wage'])) ?></td>
                  <td>
                    <span class="admin-badge <?= kb_e($w['verification_status']) ?>"><?= kb_e(ucfirst($w['verification_status'])) ?></span>
                    <?php if (!empty($w['recheck_flag'])): ?><span class="admin-badge pending" title="Profile edited after verification — basics need a recheck">Recheck</span><?php endif; ?>
                    <?php if (!empty($w['is_suspended'])): ?><span class="admin-badge suspended" title="Hidden from public view and search">Hidden</span><?php endif; ?>
                  </td>
                  <td><span class="admin-badge <?= $w['user_status'] === 'suspended' ? 'suspended' : 'verified' ?>"><?= kb_e(ucfirst($w['user_status'])) ?></span></td>
                  <td class="cell-nowrap">
                    <?php if (empty($w['is_demo'])): ?>
                      <?php if ($w['verification_status'] !== 'verified' || !empty($w['recheck_flag'])): ?>
                        <form method="post" class="inline-form">
                          <?= kb_csrf_field() ?>
                          <input type="hidden" name="worker_id" value="<?= (int)$w['id'] ?>">
                          <input type="hidden" name="op" value="verify">
                          <input type="text" name="verify_note" maxlength="250" placeholder="Internal check note (optional)" aria-label="Internal verification note" class="input-compact">
                          <button type="submit" class="btn btn-primary btn-sm"><?= !empty($w['recheck_flag']) && $w['verification_status'] === 'verified' ? 'Re-verify' : 'Verify' ?></button>
                        </form>
                      <?php endif; ?>
                      <?php if ($w['verification_status'] !== 'rejected'): ?>
                        <form method="post" class="inline-form">
                          <?= kb_csrf_field() ?>
                          <input type="hidden" name="worker_id" value="<?= (int)$w['id'] ?>">
                          <input type="hidden" name="op" value="reject">
                          <button type="submit" class="btn btn-outline btn-sm" data-confirm="Reject this worker application?">Reject</button>
                        </form>
                      <?php else: ?>
                        <form method="post" class="inline-form">
                          <?= kb_csrf_field() ?>
                          <input type="hidden" name="worker_id" value="<?= (int)$w['id'] ?>">
                          <input type="hidden" name="op" value="pending">
                          <button type="submit" class="btn btn-outline btn-sm">Set Pending</button>
                        </form>
                      <?php endif; ?>

                      <?php if (empty($w['is_suspended'])): ?>
                        <form method="post" class="inline-form">
                          <?= kb_csrf_field() ?>
                          <input type="hidden" name="worker_id" value="<?= (int)$w['id'] ?>">
                          <input type="hidden" name="op" value="suspend_visibility">
                          <button type="submit" class="btn btn-outline btn-sm" data-confirm="Hide this profile from the public site?">Hide profile</button>
                        </form>
                      <?php else: ?>
                        <form method="post" class="inline-form">
                          <?= kb_csrf_field() ?>
                          <input type="hidden" name="worker_id" value="<?= (int)$w['id'] ?>">
                          <input type="hidden" name="op" value="unsuspend_visibility">
                          <button type="submit" class="btn btn-primary btn-sm">Show profile</button>
                        </form>
                      <?php endif; ?>
                    <?php endif; ?>

                    <?php if (empty($w['is_demo'])): ?>
                      <?php if ($w['user_status'] === 'active'): ?>
                        <form method="post" class="inline-form">
                          <?= kb_csrf_field() ?>
                          <input type="hidden" name="worker_id" value="<?= (int)$w['id'] ?>">
                          <input type="hidden" name="op" value="suspend">
                          <button type="submit" class="btn btn-danger btn-sm" data-confirm="Suspend this worker account?">Suspend</button>
                        </form>
                      <?php else: ?>
                        <form method="post" class="inline-form">
                          <?= kb_csrf_field() ?>
                          <input type="hidden" name="worker_id" value="<?= (int)$w['id'] ?>">
                          <input type="hidden" name="op" value="activate">
                          <button type="submit" class="btn btn-outline btn-sm">Activate</button>
                        </form>
                      <?php endif; ?>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
