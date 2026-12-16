<?php
/**
 * KaajBondhu - Request Detail (user/request-detail.php) — Phase 5.3/5.4
 * Resident view: timeline (real events only) + allowed actions.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['user']);

$user = kb_current_user();
$userId = (int)$user['id'];
$reqId = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;

require_once __DIR__ . '/../includes/job-requests.php';

$req = $reqId > 0 ? kb_jr_get($reqId) : null;
if (!$req || (int)$req['requester_user_id'] !== $userId) {
    http_response_code(404);
    $pageTitle = 'Request Not Found';
    require_once __DIR__ . '/../includes/header.php';
    echo '<section class="section"><div class="container"><div class="card"><h1 class="card-heading">Request not found</h1><p class="hint">This request does not exist or belongs to someone else.</p><a class="btn btn-outline btn-sm" href="' . kb_e(kb_url('user/requests.php')) . '">Back to My Requests</a></div></div></section>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

kb_jr_lazy_transitions($userId, null); // honest transitions may have just moved this row
$fresh = kb_jr_get($reqId) ?? $req;
$status = (string)$fresh['status'];
$events = kb_jr_events($reqId);
$workerPendingCompletion = $status === 'in_progress' && !empty($fresh['worker_completed_at']);

$pageTitle = 'Request Details';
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
      <a href="<?= kb_e(kb_url('user/contact-history.php')) ?>"><?= kb_icon('message', 'ico ico-sm') ?><span>Contact History</span></a>
      <a class="active" href="<?= kb_e(kb_url('user/requests.php')) ?>"><?= kb_icon('briefcase', 'ico ico-sm') ?><span>My Requests</span></a>
      <a href="<?= kb_e(kb_url('user/profile.php')) ?>"><?= kb_icon('settings', 'ico ico-sm') ?><span>Account Settings</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <div class="card">
        <div class="section-row">
          <h1 class="card-heading" style="margin:0">Request #<?= (int)$fresh['id'] ?></h1>
          <span class="<?= kb_e(kb_jr_status_class($status)) ?>"><?= kb_e(kb_jr_status_label($status)) ?></span>
        </div>
        <p class="hint">
          To <a href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$fresh['worker_id'])) ?>"><strong><?= kb_e($fresh['worker_name']) ?></strong></a>
          <?php if (!empty($fresh['worker_is_demo'])): ?><span class="badge badge-demo">Demo</span><?php endif; ?>
          &middot; <?= kb_e($fresh['category_name'] ?? 'General') ?>
          <?php if (!empty($fresh['agreed_date'])): ?> &middot; Agreed for <strong><?= kb_e(kb_format_date((string)$fresh['agreed_date'])) ?></strong><?php endif; ?>
        </p>

        <div class="profile-block">
          <h2>What you asked for</h2>
          <p><?= nl2br(kb_e((string)$fresh['description'])) ?></p>
          <p class="hint">
            <?php if (!empty($fresh['preferred_date_start'])): ?>
              Window: <?= kb_e(kb_format_date((string)$fresh['preferred_date_start'])) ?>
              – <?= kb_e(kb_format_date((string)($fresh['preferred_date_end'] ?: $fresh['preferred_date_start']))) ?><br>
            <?php endif; ?>
            <?php if (!empty($fresh['locality'])): ?>Area: <?= kb_e((string)$fresh['locality']) ?><br><?php endif; ?>
            Preferred contact: <?= kb_e(ucfirst((string)$fresh['contact_preference'])) ?>
            <?php if (!empty($fresh['agreed_note'])): ?><br>Worker note: <?= kb_e((string)$fresh['agreed_note']) ?><?php endif; ?>
          </p>
        </div>

        <?php if ($status === 'completed' && !empty($fresh['agreed_date'])): ?>
          <div class="alert alert-info" role="status">
            <span class="alert-ico" aria-hidden="true"><?= kb_icon('info', 'ico') ?></span>
            <div class="alert-body">Completed. Something wrong with the work? <a href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$fresh['worker_id'] . '#report')) ?>">Report a problem</a> — reports go to administrators (Phase 6 review flow).</div>
          </div>
        <?php endif; ?>

        <!-- Timeline: real events only -->
        <div class="profile-block">
          <h2>Timeline</h2>
          <ol class="jr-timeline">
            <?php foreach ($events as $ev): ?>
              <li class="jr-event">
                <span class="jr-event-dot" aria-hidden="true"></span>
                <div class="jr-event-body">
                  <strong><?= kb_e(kb_jr_event_label((string)$ev['event'])) ?></strong>
                  <span class="hint"><?= kb_e(kb_jr_actor_label((string)$ev['actor_role'], $ev['actor_name'] ?? null)) ?> &middot; <?= kb_e(kb_format_datetime((string)$ev['created_at'])) ?></span>
                  <?php if (!empty($ev['note'])): ?><p class="hint jr-event-note"><?= kb_e((string)$ev['note']) ?></p><?php endif; ?>
                </div>
              </li>
            <?php endforeach; ?>
          </ol>
        </div>

        <!-- Resident actions (server-gated states; API re-checks everything) -->
        <div class="form-actions-top" id="jr-actions">
          <div class="alert alert-error" id="jr-err" role="alert" hidden>
            <span class="alert-ico" aria-hidden="true"><?= kb_icon('alert', 'ico') ?></span>
            <div class="alert-body"></div>
          </div>

          <?php if ($status === 'draft'): ?>
            <button type="button" class="btn btn-primary" data-jr-action="submit">Send request</button>
            <button type="button" class="btn btn-danger" data-jr-action="delete_draft">Delete draft</button>
          <?php elseif (in_array($status, ['submitted', 'accepted', 'in_progress'], true)): ?>
            <?php if ($workerPendingCompletion): ?>
              <div class="alert alert-success" role="status" style="width:100%">
                <span class="alert-ico" aria-hidden="true"><?= kb_icon('check', 'ico') ?></span>
                <div class="alert-body">The worker confirmed the work is done on <?= kb_e(kb_format_datetime((string)$fresh['worker_completed_at'])) ?>. Confirm completion to close this request — if you do not respond within <?= (int)KB_REQUEST_COMPLETION_DAYS ?> days it will be closed automatically (logged as such).</div>
              </div>
              <button type="button" class="btn btn-primary" data-jr-action="confirm_complete">Confirm work completed</button>
            <?php else: ?>
              <?php if ($status !== 'submitted'): ?>
                <button type="button" class="btn btn-primary" data-jr-action="confirm_complete">Mark completed</button>
              <?php endif; ?>
            <?php endif; ?>
            <button type="button" class="btn btn-outline" id="jr-cancel-toggle">Cancel request</button>
            <div class="field" id="jr-cancel-box" hidden style="width:100%">
              <label for="jr_cancel_reason">Cancellation reason</label>
              <select id="jr_cancel_reason">
                <option value="no_longer_needed">I no longer need this</option>
                <option value="found_someone_else">I found someone else</option>
                <option value="other">Other</option>
              </select>
              <button type="button" class="btn btn-danger btn-sm" data-jr-action="cancel" style="margin-top:8px">Confirm cancellation</button>
            </div>
          <?php elseif ($status === 'completed'): ?>
            <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$fresh['worker_id'] . '#report')) ?>">Report a problem</a>
          <?php endif; ?>

          <button type="button" class="btn btn-ghost btn-sm" data-jr-action="hide">Hide from my list</button>
          <a class="btn btn-ghost btn-sm" href="<?= kb_e(kb_url('user/requests.php')) ?>">Back to list</a>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  'use strict';
  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
  var errBox = document.getElementById('jr-err');
  var reqId = <?= (int)$reqId ?>;
  function showErr(msg) {
    if (!errBox) return;
    if (msg) { errBox.hidden = false; errBox.querySelector('.alert-body').textContent = msg; }
    else { errBox.hidden = true; }
  }
  function call(action, extra) {
    showErr('');
    var fd = new FormData();
    fd.set('action', action);
    fd.set('request_id', String(reqId));
    fd.set('csrf_token', csrf);
    if (extra) Object.keys(extra).forEach(function (k) { fd.set(k, extra[k]); });
    fetch('<?= kb_e(kb_url('api/update-request-status.php')) ?>', {
      method: 'POST',
      headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrf },
      body: fd
    }).then(function (r) { return r.json(); }).then(function (res) {
      if (res && res.success) { window.location.reload(); }
      else { showErr((res && res.message) || 'Action failed — please try again.'); }
    }).catch(function () { showErr('Network error — please try again.'); });
  }
  document.getElementById('jr-actions').addEventListener('click', function (e) {
    var btn = e.target.closest('[data-jr-action]');
    if (!btn) return;
    var action = btn.getAttribute('data-jr-action');
    if (action === 'cancel') {
      var reason = document.getElementById('jr_cancel_reason').value;
      if (!reason) { showErr('Please choose a cancellation reason.'); return; }
      if (!window.confirm('Cancel this request? This cannot be undone.')) return;
      call('cancel', { cancel_reason: reason });
      return;
    }
    if (action === 'confirm_complete' && !window.confirm('Confirm the work is complete?')) return;
    if (action === 'delete_draft' && !window.confirm('Delete this draft permanently?')) return;
    if (action === 'hide' && !window.confirm('Hide this request from your list? It is kept for records.')) return;
    call(action);
  });
  var cancelToggle = document.getElementById('jr-cancel-toggle');
  if (cancelToggle) {
    cancelToggle.addEventListener('click', function () {
      var box = document.getElementById('jr-cancel-box');
      box.hidden = !box.hidden;
    });
  }
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
