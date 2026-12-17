<?php
/**
 * KaajBondhu - Admin Profile Reports Management (admin/reports.php)
 * Phase 6: fixed reason enum display, moderation actions with audit
 * (warn / reject profile / hide visibility / dismiss), first-actioned SLA
 * timestamp, demo targets never moderated as real reports.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['admin']);

$admin = kb_current_user();
$adminId = (int)$admin['id'];
$pdo = kb_pdo();

const KB_REPORT_REASON_LABELS = [
    'fake_profile' => 'Fake or misleading profile',
    'wrong_trade' => 'Wrong trade / not their work',
    'abusive_behaviour' => 'Abusive or unsafe behaviour',
    'demo_confusion' => 'Demo profile confusion',
    'other' => 'Other',
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $repId = isset($_POST['report_id']) && ctype_digit((string)$_POST['report_id']) ? (int)$_POST['report_id'] : 0;
    $modAction = (string)($_POST['mod_action'] ?? '');
    $modNote = kb_clean((string)($_POST['mod_note'] ?? ''), 300);

    $rStmt = $pdo->prepare(
        'SELECT r.*, w.user_id AS worker_user_id, w.is_demo AS worker_is_demo,
                w.verification_status, w.is_suspended, u.name AS worker_name
         FROM reports r
         JOIN workers w ON w.id = r.worker_id
         JOIN users u ON u.id = w.user_id
         WHERE r.id = ? LIMIT 1'
    );
    $rStmt->execute([$repId]);
    $rep = $rStmt->fetch();

    if (!$rep) {
        kb_flash('error', 'Report not found.');
        kb_redirect('admin/reports.php');
    }

    $isDemoTarget = !empty($rep['worker_is_demo']);
    $firstAction = 'first_actioned_at = COALESCE(first_actioned_at, CURRENT_TIMESTAMP)';

    if ($modAction !== '') {
        // ---- Phase 6 moderation actions (each audited with before/after) ----
        if (in_array($modAction, ['warn', 'reject_profile', 'suspend_visibility'], true) && $isDemoTarget) {
            kb_flash('error', 'Fictional demo profiles are never moderated as real reports — use Dismiss or a status change only.');
            kb_redirect('admin/reports.php');
        }

        if ($modAction === 'warn') {
            $before = ['status' => (string)$rep['status']];
            $pdo->prepare("UPDATE reports SET status = 'reviewed', {$firstAction} WHERE id = ?")->execute([$repId]);
            kb_admin_log(
                $adminId,
                "Warned worker #{$rep['worker_id']} ({$rep['worker_name']}) about report #{$repId} — internal note only",
                'report',
                $repId,
                $before,
                ['status' => 'reviewed', 'moderation_note' => $modNote !== '' ? $modNote : null, 'worker_id' => (int)$rep['worker_id']]
            );
            kb_flash('info', 'Warning recorded internally (not shown to the worker as a public action).');
        } elseif ($modAction === 'reject_profile') {
            $before = ['verification_status' => (string)$rep['verification_status'], 'report_status' => (string)$rep['status']];
            $pdo->prepare("UPDATE workers SET verification_status = 'rejected' WHERE id = ?")->execute([(int)$rep['worker_id']]);
            $pdo->prepare("UPDATE reports SET status = 'resolved', {$firstAction} WHERE id = ?")->execute([$repId]);
            kb_admin_log(
                $adminId,
                "Rejected profile #{$rep['worker_id']} ({$rep['worker_name']}) via report #{$repId}",
                'worker',
                (int)$rep['worker_id'],
                $before,
                ['verification_status' => 'rejected', 'report_status' => 'resolved', 'moderation_note' => $modNote !== '' ? $modNote : null]
            );
            kb_flash('info', 'Profile rejected — it is no longer publicly visible.');
        } elseif ($modAction === 'suspend_visibility') {
            $before = ['is_suspended' => (int)$rep['is_suspended'], 'report_status' => (string)$rep['status']];
            $pdo->prepare('UPDATE workers SET is_suspended = 1 WHERE id = ?')->execute([(int)$rep['worker_id']]);
            $pdo->prepare("UPDATE reports SET status = 'resolved', {$firstAction} WHERE id = ?")->execute([$repId]);
            kb_admin_log(
                $adminId,
                "Hid profile #{$rep['worker_id']} ({$rep['worker_name']}) from public view via report #{$repId}",
                'worker',
                (int)$rep['worker_id'],
                $before,
                ['is_suspended' => 1, 'report_status' => 'resolved', 'moderation_note' => $modNote !== '' ? $modNote : null]
            );
            kb_flash('info', 'Profile hidden from the public site and search.');
        } elseif ($modAction === 'dismiss') {
            $before = ['status' => (string)$rep['status']];
            $pdo->prepare("UPDATE reports SET status = 'dismissed', {$firstAction} WHERE id = ?")->execute([$repId]);
            kb_admin_log($adminId, "Dismissed report #{$repId} on {$rep['worker_name']}", 'report', $repId, $before, ['status' => 'dismissed']);
            kb_flash('success', 'Report dismissed.');
        } else {
            kb_flash('error', 'Unknown moderation action.');
        }
        kb_redirect('admin/reports.php');
    }

    // ---- Legacy status transition (kept backward-compatible) ----
    $status = (string)($_POST['status'] ?? '');
    $suspendWorker = !empty($_POST['suspend_worker']);
    if (in_array($status, ['open', 'reviewed', 'resolved', 'dismissed'], true)) {
        $before = ['status' => (string)$rep['status']];
        $pdo->prepare("UPDATE reports SET status = ?, {$firstAction} WHERE id = ?")->execute([$status, $repId]);
        $after = ['status' => $status];
        kb_admin_log($adminId, "Updated report #{$repId} on {$rep['worker_name']} to {$status}", 'report', $repId, $before, $after);

        if ($suspendWorker) {
            if ($isDemoTarget) {
                kb_flash('error', 'Report status updated, but fictional demo accounts are not suspended like real accounts.');
            } else {
                $beforeAcct = ['user_status' => 'active'];
                $pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = ? AND role != 'admin'")->execute([(int)$rep['worker_user_id']]);
                kb_admin_log($adminId, "Suspended reported worker user #{$rep['worker_user_id']} ({$rep['worker_name']})", 'user', (int)$rep['worker_user_id'], $beforeAcct, ['user_status' => 'suspended']);
                kb_flash('success', 'Report updated and reported account suspended.');
            }
        } else {
            kb_flash('success', 'Report updated successfully.');
        }
    }
    kb_redirect('admin/reports.php');
}

$reports = $pdo->query(
    'SELECT r.*, w.id AS wid, wu.name AS worker_name, wu.status AS worker_account_status,
            w.is_demo AS worker_is_demo, w.verification_status, w.is_suspended,
            ru.name AS reporter_name
     FROM reports r
     JOIN workers w ON w.id = r.worker_id
     JOIN users wu ON wu.id = w.user_id
     LEFT JOIN users ru ON ru.id = r.reporter_id
     ORDER BY FIELD(r.status, \'open\', \'reviewed\', \'resolved\', \'dismissed\'), r.created_at DESC'
)->fetchAll();

$pageTitle = 'Reports';
$pageCss = 'assets/css/admin.css';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section dash-section">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="Admin navigation">
      <a href="<?= kb_e(kb_url('admin/dashboard.php')) ?>"><?= kb_icon('home', 'ico ico-sm') ?><span>Dashboard</span></a>
      <a href="<?= kb_e(kb_url('admin/workers.php')) ?>"><?= kb_icon('hardhat', 'ico ico-sm') ?><span>Workers</span></a>
      <a href="<?= kb_e(kb_url('admin/users.php')) ?>"><?= kb_icon('users', 'ico ico-sm') ?><span>Users</span></a>
      <a href="<?= kb_e(kb_url('admin/categories.php')) ?>"><?= kb_icon('grid', 'ico ico-sm') ?><span>Categories</span></a>
      <a class="active" href="<?= kb_e(kb_url('admin/reports.php')) ?>"><?= kb_icon('flag', 'ico ico-sm') ?><span>Reports</span></a>
      <a href="<?= kb_e(kb_url('admin/requests.php')) ?>"><?= kb_icon('briefcase', 'ico ico-sm') ?><span>Requests</span></a>
      <a href="<?= kb_e(kb_url('admin/settings.php')) ?>"><?= kb_icon('settings', 'ico ico-sm') ?><span>Settings</span></a>
      <a href="<?= kb_e(kb_url('admin/admin-logs.php')) ?>"><?= kb_icon('history', 'ico ico-sm') ?><span>Admin Logs</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <div class="card">
        <h1 class="card-heading">User Reports on Worker Profiles</h1>
        <p class="hint">Fixed reason enum, optional note. Reporter identity is never shown to the worker. Every action below is audited with a before/after snapshot; demo profiles are never moderated as real reports.</p>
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
                    <td>
                      <?= kb_e(kb_format_datetime($rp['created_at'])) ?>
                      <?php if (!empty($rp['first_actioned_at'])): ?><div class="hint">First actioned: <?= kb_e(kb_format_datetime($rp['first_actioned_at'])) ?></div><?php endif; ?>
                    </td>
                    <td>
                      <a href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$rp['wid'])) ?>"><strong><?= kb_e($rp['worker_name']) ?></strong></a>
                      <div class="hint">Account: <?= kb_e($rp['worker_account_status']) ?> &middot; Profile: <?= kb_e($rp['verification_status']) ?><?= !empty($rp['is_suspended']) ? ' (hidden)' : '' ?></div>
                      <?php if (!empty($rp['worker_is_demo'])): ?><span class="admin-badge pending">Fictional Demo</span><?php endif; ?>
                    </td>
                    <td><?= kb_e($rp['reporter_name'] ?? 'Guest Visitor') ?><div class="hint">Never shown to the worker</div></td>
                    <td>
                      <?php $enumLabel = KB_REPORT_REASON_LABELS[(string)($rp['reason_enum'] ?? '')] ?? null; ?>
                      <?php if ($enumLabel !== null): ?>
                        <span class="admin-badge verified"><?= kb_e($enumLabel) ?></span>
                      <?php else: ?>
                        <span class="admin-badge pending">Legacy: <?= kb_e($rp['reason']) ?></span>
                      <?php endif; ?>
                      <?php if (!empty($rp['description'])): ?><div class="hint"><?= kb_e($rp['description']) ?></div><?php endif; ?>
                    </td>
                    <td><span class="admin-badge <?= $rp['status'] === 'open' ? 'suspended' : 'verified' ?>"><?= kb_e(ucfirst($rp['status'])) ?></span></td>
                    <td class="cell-nowrap">
                      <?php $demoTarget = !empty($rp['worker_is_demo']); ?>
                      <form method="post" action="<?= kb_e(kb_url('admin/reports.php')) ?>" class="report-action-form">
                        <?= kb_csrf_field() ?>
                        <input type="hidden" name="report_id" value="<?= (int)$rp['id'] ?>">
                        <select name="status" aria-label="Report status" class="select-compact">
                          <option value="open" <?= $rp['status'] === 'open' ? 'selected' : '' ?>>Open</option>
                          <option value="reviewed" <?= $rp['status'] === 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
                          <option value="resolved" <?= $rp['status'] === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                          <option value="dismissed" <?= $rp['status'] === 'dismissed' ? 'selected' : '' ?>>Dismissed</option>
                        </select>
                        <?php if (!$demoTarget): ?>
                          <label class="checkbox-label checkbox-sm">
                            <input type="checkbox" name="suspend_worker" value="1">
                            <span>Suspend account</span>
                          </label>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary btn-sm">Update</button>
                      </form>
                      <?php if (!$demoTarget): ?>
                        <form method="post" action="<?= kb_e(kb_url('admin/reports.php')) ?>" class="report-action-form" style="margin-top:6px">
                          <?= kb_csrf_field() ?>
                          <input type="hidden" name="report_id" value="<?= (int)$rp['id'] ?>">
                          <input type="text" name="mod_note" maxlength="300" placeholder="Internal note (for warn)" aria-label="Internal moderation note" class="input-compact">
                          <button type="submit" name="mod_action" value="warn" class="btn btn-outline btn-sm">Warn</button>
                          <button type="submit" name="mod_action" value="reject_profile" class="btn btn-outline btn-sm" data-confirm="Reject this profile? It will no longer be publicly visible.">Reject profile</button>
                          <button type="submit" name="mod_action" value="suspend_visibility" class="btn btn-outline btn-sm" data-confirm="Hide this profile from the public site?">Hide profile</button>
                          <button type="submit" name="mod_action" value="dismiss" class="btn btn-outline btn-sm">Dismiss</button>
                        </form>
                      <?php else: ?>
                        <form method="post" action="<?= kb_e(kb_url('admin/reports.php')) ?>" class="report-action-form" style="margin-top:6px">
                          <?= kb_csrf_field() ?>
                          <input type="hidden" name="report_id" value="<?= (int)$rp['id'] ?>">
                          <button type="submit" name="mod_action" value="dismiss" class="btn btn-outline btn-sm">Dismiss</button>
                        </form>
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
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
