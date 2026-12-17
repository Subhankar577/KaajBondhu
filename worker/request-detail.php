<?php
/**
 * KaajBondhu - Request Detail (worker/request-detail.php) — Phase 5.2/5.3
 * Worker view: timeline + accept/decline/reply/start/confirm/cancel on OWN requests.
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
$reqId = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;

require_once __DIR__ . '/../includes/job-requests.php';

$req = $reqId > 0 ? kb_jr_get($reqId) : null;
if (!$req || (int)$req['worker_id'] !== $workerId) {
    http_response_code(404);
    $pageTitle = 'Request Not Found';
    require_once __DIR__ . '/../includes/header.php';
    echo '<section class="section"><div class="container"><div class="card"><h1 class="card-heading">Request not found</h1><p class="hint">This request does not exist or belongs to another worker.</p><a class="btn btn-outline btn-sm" href="' . kb_e(kb_url('worker/requests.php')) . '">Back to Job Requests</a></div></div></section>';
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

kb_jr_lazy_transitions(null, $workerId);
$fresh = kb_jr_get($reqId) ?? $req;
$status = (string)$fresh['status'];
$events = kb_jr_events($reqId);
$hasReply = false;
foreach ($events as $ev) {
    if ((string)$ev['event'] === 'reply') { $hasReply = true; break; }
}
$workerConfirmedDone = !empty($fresh['worker_completed_at']);

$pageTitle = 'Request Details';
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
        <div class="section-row">
          <h1 class="card-heading" style="margin:0">Request #<?= (int)$fresh['id'] ?></h1>
          <span class="<?= kb_e(kb_jr_status_class($status)) ?>"><?= kb_e(kb_jr_status_label($status)) ?></span>
        </div>
        <p class="hint">From <strong><?= kb_e($fresh['requester_name']) ?></strong> &middot; <?= kb_e($fresh['category_name'] ?? 'General') ?>
          <?php if (!empty($fresh['agreed_date'])): ?> &middot; Agreed <strong><?= kb_e(kb_format_date((string)$fresh['agreed_date'])) ?></strong><?php endif; ?>
        </p>
        <p class="hint">Preferred contact: <?= kb_e(ucfirst((string)$fresh['contact_preference'])) ?> &middot; their contact details are shared only through the existing contact channel after acceptance. Requests never include the resident's phone number in this view.</p>

        <div class="profile-block">
          <h2>What they need</h2>
          <p><?= nl2br(kb_e((string)$fresh['description'])) ?></p>
          <p class="hint">
            <?php if (!empty($fresh['preferred_date_start'])): ?>
              Window: <?= kb_e(kb_format_date((string)$fresh['preferred_date_start'])) ?>
              – <?= kb_e(kb_format_date((string)($fresh['preferred_date_end'] ?: $fresh['preferred_date_start']))) ?><br>
            <?php endif; ?>
            <?php if (!empty($fresh['locality'])): ?>Area: <?= kb_e((string)$fresh['locality']) ?><br><?php endif; ?>
            <?php if (!empty($fresh['agreed_note'])): ?>Your override note: <?= kb_e((string)$fresh['agreed_note']) ?><br><?php endif; ?>
            <?php if (!empty($fresh['decline_reason'])): ?>Your decline reason: <?= kb_e(str_replace('_', ' ', (string)$fresh['decline_reason'])) ?> (kept private — not shown publicly)<br><?php endif; ?>
            <?php if (!empty($fresh['cancel_reason'])): ?>Cancellation reason: <?= kb_e(str_replace('_', ' ', (string)$fresh['cancel_reason'])) ?> (<?= kb_e((string)$fresh['cancelled_by']) ?>)<br><?php endif; ?>
          </p>
        </div>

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

        <!-- Worker actions -->
        <div class="form-actions-top" id="wr-actions" style="flex-wrap:wrap">
          <div class="alert alert-error" id="wr-err" role="alert" hidden style="width:100%">
            <span class="alert-ico" aria-hidden="true"><?= kb_icon('alert', 'ico') ?></span>
            <div class="alert-body"></div>
          </div>

          <?php if ($status === 'submitted'): ?>
            <div class="field" style="width:100%">
              <label for="wr_accept_date">Accept for a date (optional)</label>
              <input type="date" id="wr_accept_date" min="<?= kb_e(kb_today()) ?>">
              <span class="hint">Must match your published availability — otherwise add an override note below (logged honestly).</span>
            </div>
            <div class="field" style="width:100%">
              <label for="wr_override_note">Override note (only if the date is outside your availability)</label>
              <input type="text" id="wr_override_note" maxlength="250" placeholder="e.g. I can still make that day">
            </div>
            <button type="button" class="btn btn-primary" data-wr-action="accept">Accept request</button>
            <button type="button" class="btn btn-outline" id="wr-decline-toggle">Decline</button>
            <div class="field" id="wr-decline-box" hidden style="width:100%">
              <label for="wr_decline_reason">Decline reason (private — aggregated for insight, never shown publicly)</label>
              <select id="wr_decline_reason">
                <option value="too_far">Too far for me</option>
                <option value="not_my_trade">Not my trade</option>
                <option value="unavailable">Unavailable</option>
                <option value="other">Other</option>
              </select>
              <button type="button" class="btn btn-danger btn-sm" data-wr-action="decline" style="margin-top:8px">Confirm decline</button>
            </div>
            <?php if (!$hasReply): ?>
              <div class="field" style="width:100%">
                <label for="wr_reply_body">Ask one clarifying question (one bounded reply — not a chat)</label>
                <textarea id="wr_reply_body" rows="2" minlength="10" maxlength="500" placeholder="e.g. Is the water line PVC or brass fitting?"></textarea>
              </div>
              <button type="button" class="btn btn-outline" data-wr-action="reply">Send reply</button>
            <?php else: ?>
              <p class="hint">You have used your one reply for this request.</p>
            <?php endif; ?>
          <?php elseif ($status === 'accepted'): ?>
            <button type="button" class="btn btn-primary" data-wr-action="start">Start work</button>
            <button type="button" class="btn btn-outline" id="wr-cancel-toggle">Cancel request</button>
          <?php elseif ($status === 'in_progress'): ?>
            <?php if (!$workerConfirmedDone): ?>
              <button type="button" class="btn btn-primary" data-wr-action="completion_confirm">Confirm work done</button>
              <p class="hint" style="width:100%">The resident then confirms completion; if they do not respond within <?= (int)KB_REQUEST_COMPLETION_DAYS ?> days it closes automatically with a system log entry — never silently.</p>
            <?php else: ?>
              <div class="alert alert-success" role="status" style="width:100%">
                <span class="alert-ico" aria-hidden="true"><?= kb_icon('check', 'ico') ?></span>
                <div class="alert-body">You confirmed completion on <?= kb_e(kb_format_datetime((string)$fresh['worker_completed_at'])) ?> — waiting for the resident to confirm (auto-closes after <?= (int)KB_REQUEST_COMPLETION_DAYS ?> days, logged).</div>
              </div>
            <?php endif; ?>
            <button type="button" class="btn btn-outline" id="wr-cancel-toggle">Cancel request</button>
          <?php endif; ?>

          <?php if (in_array($status, ['accepted', 'in_progress'], true)): ?>
            <div class="field" id="wr-cancel-box" hidden style="width:100%">
              <label for="wr_cancel_reason">Cancellation reason</label>
              <select id="wr_cancel_reason">
                <option value="schedule_conflict">Schedule conflict</option>
                <option value="other">Other</option>
              </select>
              <button type="button" class="btn btn-danger btn-sm" data-wr-action="cancel" style="margin-top:8px">Confirm cancellation</button>
            </div>
          <?php endif; ?>

          <a class="btn btn-ghost btn-sm" href="<?= kb_e(kb_url('worker/requests.php')) ?>">Back to list</a>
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
  var errBox = document.getElementById('wr-err');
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
    fetch('<?= kb_e(kb_url('api/respond-request.php')) ?>', {
      method: 'POST',
      headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrf },
      body: fd
    }).then(function (r) { return r.json(); }).then(function (res) {
      if (res && res.success) { window.location.reload(); }
      else { showErr((res && res.message) || 'Action failed — please refresh and try again.'); }
    }).catch(function () { showErr('Network error — please try again.'); });
  }
  document.getElementById('wr-actions').addEventListener('click', function (e) {
    var btn = e.target.closest('[data-wr-action]');
    if (!btn) return;
    var action = btn.getAttribute('data-wr-action');
    if (action === 'accept') {
      var date = document.getElementById('wr_accept_date').value;
      var note = document.getElementById('wr_override_note').value;
      call('accept', { agreed_date: date, override_note: note });
      return;
    }
    if (action === 'decline') {
      var reason = document.getElementById('wr_decline_reason').value;
      if (!reason) { showErr('Please choose a decline reason.'); return; }
      if (!window.confirm('Decline this request?')) return;
      call('decline', { decline_reason: reason });
      return;
    }
    if (action === 'reply') {
      var body = document.getElementById('wr_reply_body').value;
      if (body.trim().length < 10) { showErr('Please write at least 10 characters.'); return; }
      call('reply', { body: body });
      return;
    }
    if (action === 'cancel') {
      var creason = document.getElementById('wr_cancel_reason').value;
      if (!creason) { showErr('Please choose a cancellation reason.'); return; }
      if (!window.confirm('Cancel this request?')) return;
      call('cancel', { cancel_reason: creason });
      return;
    }
    if (action === 'start' && !window.confirm('Mark this work as started?')) return;
    if (action === 'completion_confirm' && !window.confirm('Confirm the work is done? The resident will be asked to confirm too.')) return;
    call(action);
  });
  ['wr-decline-toggle', 'wr-cancel-toggle'].forEach(function (id) {
    var t = document.getElementById(id);
    if (!t) return;
    t.addEventListener('click', function () {
      var box = document.getElementById(id === 'wr-decline-toggle' ? 'wr-decline-box' : 'wr-cancel-box');
      if (box) box.hidden = !box.hidden;
    });
  });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
