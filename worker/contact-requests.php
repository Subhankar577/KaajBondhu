<?php
/**
 * KaajBondhu - Worker Contact Requests (worker/contact-requests.php)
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
$pdo = kb_pdo();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $reqId = isset($_POST['request_id']) && ctype_digit((string)$_POST['request_id']) ? (int)$_POST['request_id'] : 0;
    $newStatus = (string)($_POST['status'] ?? '');
    if ($reqId > 0 && in_array($newStatus, ['seen', 'replied', 'closed'], true)) {
        $pdo->prepare('UPDATE contact_requests SET status = ? WHERE id = ? AND worker_id = ?')
            ->execute([$newStatus, $reqId, $workerId]);
        kb_flash('success', 'Contact request marked as ' . $newStatus . '.');
        kb_redirect('worker/contact-requests.php');
    }
}

$stmt = $pdo->prepare(
    'SELECT cr.*, u.name AS requester_name, u.mobile AS requester_mobile
     FROM contact_requests cr
     JOIN users u ON u.id = cr.user_id
     WHERE cr.worker_id = ?
     ORDER BY cr.created_at DESC'
);
$stmt->execute([$workerId]);
$requests = $stmt->fetchAll();

$pageTitle = 'Incoming Contact Requests';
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
      <a href="<?= kb_e(kb_url('worker/availability.php')) ?>"><?= kb_icon('calendar', 'ico ico-sm') ?><span>Daily Availability</span></a>
      <a href="<?= kb_e(kb_url('worker/profile.php')) ?>"><?= kb_icon('user', 'ico ico-sm') ?><span>Edit Profile</span></a>
      <a href="<?= kb_e(kb_url('worker/my-services.php')) ?>"><?= kb_icon('wrench', 'ico ico-sm') ?><span>Manage Services</span></a>
      <a class="active" href="<?= kb_e(kb_url('worker/contact-requests.php')) ?>"><?= kb_icon('message', 'ico ico-sm') ?><span>Contact Requests</span></a>
      <a href="<?= kb_e(kb_url('worker/requests.php')) ?>"><?= kb_icon('briefcase', 'ico ico-sm') ?><span>Job Requests</span></a>
      <a href="<?= kb_e(kb_url('worker-details.php?id=' . $workerId)) ?>"><?= kb_icon('external', 'ico ico-sm') ?><span>Public Profile</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <div class="card">
        <h1 class="card-heading">Incoming Contact Requests</h1>
        <p class="hint">Residents listed below consented to share their name and mobile number so you can discuss their work requirement.</p>

        <?php if (empty($requests)): ?>
          <div class="empty-state">
            <div class="empty-ico" aria-hidden="true"><?= kb_icon('message', 'ico ico-xl') ?></div>
            <h3>No Contact Requests Yet</h3>
            <p class="hint empty-state-copy">When a local resident submits an inquiry on your profile, it will appear here.</p>
          </div>
        <?php else: ?>
          <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable table">
            <table>
              <thead>
                <tr><th>Date</th><th>Resident</th><th>Contact Options</th><th>Work Message</th><th>Status</th><th>Update</th></tr>
              </thead>
              <tbody>
                <?php foreach ($requests as $rq):
                    $digits = kb_normalize_mobile((string)$rq['requester_mobile']);
                    $waHref = 'https://wa.me/91' . $digits . '?text=' . rawurlencode('Hello ' . $rq['requester_name'] . ', responding to your KaajBondhu work request.');
                ?>
                  <tr>
                    <td><?= kb_e(kb_format_datetime($rq['created_at'])) ?></td>
                    <td><strong><?= kb_e($rq['requester_name']) ?></strong></td>
                    <td class="cell-nowrap">
                      <a class="btn btn-outline btn-sm" href="<?= kb_e('tel:+91' . $digits) ?>"><?= kb_icon('phone', 'ico ico-xs') ?><span>+91 <?= kb_e($digits) ?></span></a>
                      <a class="btn btn-outline btn-sm" href="<?= kb_e($waHref) ?>" target="_blank" rel="noopener noreferrer"><?= kb_icon('message', 'ico ico-xs') ?><span>WhatsApp</span></a>
                    </td>
                    <td><?= kb_e((string)$rq['message']) ?></td>
                    <td><span class="badge <?= $rq['status'] === 'replied' ? 'badge-verified' : 'badge-pending' ?>"><?= kb_e(ucfirst($rq['status'])) ?></span></td>
                    <td>
                      <form method="post" action="<?= kb_e(kb_url('worker/contact-requests.php')) ?>" class="table-inline-form">
                        <?= kb_csrf_field() ?>
                        <input type="hidden" name="request_id" value="<?= (int)$rq['id'] ?>">
                        <select name="status" aria-label="Request status" class="select-compact">
                          <option value="seen" <?= $rq['status'] === 'seen' ? 'selected' : '' ?>>Seen</option>
                          <option value="replied" <?= $rq['status'] === 'replied' ? 'selected' : '' ?>>Replied</option>
                          <option value="closed" <?= $rq['status'] === 'closed' ? 'selected' : '' ?>>Closed</option>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm">Save</button>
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
