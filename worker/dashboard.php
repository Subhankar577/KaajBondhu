<?php
/**
 * KaajBondhu - Worker Dashboard (worker/dashboard.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['worker']);

$user = kb_current_user();
$worker = kb_get_worker_by_user_id((int)$user['id']);
if (!$worker) {
    http_response_code(500);
    exit('Worker profile record missing. Please contact support.');
}

$workerId = (int)$worker['id'];
$todayAvail = kb_availability_on($workerId, kb_today());
$completion = kb_profile_completion($user, $worker);

$reqStmt = kb_pdo()->prepare(
    'SELECT cr.*, u.name AS requester_name, u.mobile AS requester_mobile
     FROM contact_requests cr
     JOIN users u ON u.id = cr.user_id
     WHERE cr.worker_id = ?
     ORDER BY cr.created_at DESC LIMIT 5'
);
$reqStmt->execute([$workerId]);
$recentRequests = $reqStmt->fetchAll();

$newReqCountStmt = kb_pdo()->prepare("SELECT COUNT(*) FROM contact_requests WHERE worker_id = ? AND status = 'new'");
$newReqCountStmt->execute([$workerId]);
$newReqCount = (int)$newReqCountStmt->fetchColumn();

$isDemo = kb_is_demo_worker($worker);
$hasRealPhoto = !empty($worker['profile_photo']);
$catSlug = (string)($worker['category_slug'] ?? 'other');
$catTheme = kb_cat_theme_class($catSlug);
$catLabel = $worker['category_name'] ?? 'General Services';
if ($catSlug === 'other' && !empty($worker['other_category'])) {
    $catLabel .= ' (' . $worker['other_category'] . ')';
}

$todayClass = 'none';
$todayStatusText = 'Not Updated for Today (Unconfirmed)';
if ($todayAvail) {
    if ($todayAvail['status'] === 'available') {
        $todayClass = '';
        $todayStatusText = 'Available Today';
    } elseif ($todayAvail['status'] === 'partial') {
        $todayClass = 'partial';
        $todayStatusText = 'Partially Available Today';
    } else {
        $todayClass = 'none';
        $todayStatusText = 'Not Available Today';
    }
}

$pageTitle = 'Worker Dashboard';
$pageCss = 'assets/css/dashboard.css';
$pageJs = 'assets/js/dashboard.js';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section dash-section">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="Worker navigation">
      <div class="dash-side-brand">
        <span class="dash-role-pill">Worker</span>
        <strong><?= kb_e($user['name']) ?></strong>
      </div>
      <a class="active" href="<?= kb_e(kb_url('worker/dashboard.php')) ?>"><?= kb_icon('home', 'ico ico-sm') ?><span>Overview</span></a>
      <a href="<?= kb_e(kb_url('worker/availability.php')) ?>"><?= kb_icon('calendar', 'ico ico-sm') ?><span>Daily Availability</span></a>
      <a href="<?= kb_e(kb_url('worker/profile.php')) ?>"><?= kb_icon('user', 'ico ico-sm') ?><span>Edit Profile</span></a>
      <a href="<?= kb_e(kb_url('worker/my-services.php')) ?>"><?= kb_icon('wrench', 'ico ico-sm') ?><span>Manage Services</span></a>
      <a href="<?= kb_e(kb_url('worker/contact-requests.php')) ?>"><?= kb_icon('message', 'ico ico-sm') ?><span>Requests<?= $newReqCount > 0 ? ' (' . $newReqCount . ')' : '' ?></span></a>
      <a href="<?= kb_e(kb_url('worker-details.php?id=' . $workerId)) ?>"><?= kb_icon('external', 'ico ico-sm') ?><span>Public Profile</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <?php if ($isDemo): ?>
        <div class="demo-label demo-label-lg" role="note">
          <?= kb_icon('info', 'ico ico-sm') ?>
          <span>Fictional Demo Profile &ndash; Not a Real Service Provider</span>
        </div>
      <?php endif; ?>

      <?php if ($worker['verification_status'] === 'pending'): ?>
        <div class="card" role="status">
          <div class="panel-head"><h2>Pending Verification</h2></div>
          <p class="hint no-margin">Your profile is being reviewed by an administrator (contact details, category and location checks). You can keep editing your profile and updating your availability while you wait — verification does not happen automatically.</p>
        </div>
      <?php elseif ($worker['verification_status'] === 'rejected'): ?>
        <div class="card" role="status">
          <div class="panel-head"><h2>Application Not Approved</h2></div>
          <p class="hint no-margin">An administrator reviewed your application and it was not approved. You can update your profile details, or contact platform support through the <a href="<?= kb_e(kb_url('contact.php')) ?>">Contact page</a> to ask what to change.</p>
        </div>
      <?php endif; ?>

      <div class="dash-welcome">
        <?php if ($hasRealPhoto): ?>
          <img src="<?= kb_e(kb_worker_photo_url($worker['profile_photo'])) ?>" alt="Profile photo of <?= kb_e($user['name']) ?>" class="dash-avatar">
        <?php else: ?>
          <div class="dash-avatar-initials <?= kb_e($catTheme) ?>" aria-hidden="true"><?= kb_e(kb_initials((string)$user['name'])) ?></div>
        <?php endif; ?>
        <div class="dash-welcome-copy">
          <h1>Welcome, <?= kb_e($user['name']) ?>!</h1>
          <p>
            <?= kb_e($catLabel) ?> &middot; <?= kb_e(kb_location_label($worker)) ?>
            &middot; Status: <strong><?= kb_e(ucfirst($worker['verification_status'])) ?></strong>
          </p>
        </div>
        <a class="btn btn-accent btn-sm" href="<?= kb_e(kb_url('worker/availability.php')) ?>">Update Availability</a>
      </div>

      <!-- Today's Availability Prominent Card -->
      <div class="card today-avail <?= kb_e($todayClass) ?> card-spaced">
        <div class="panel-head-wrap">
          <div>
            <span class="eyebrow">Today's Availability &middot; <?= kb_e(kb_format_date(kb_today())) ?></span>
            <h2><?= kb_e($todayStatusText) ?></h2>
            <?php if ($todayAvail && ($todayAvail['status'] === 'available' || $todayAvail['status'] === 'partial')): ?>
              <p class="hint no-margin">
                Hours: <?= kb_e($todayAvail['start_time'] ? substr($todayAvail['start_time'], 0, 5) : 'Flexible') ?>
                &ndash; <?= kb_e($todayAvail['end_time'] ? substr($todayAvail['end_time'], 0, 5) : 'Flexible') ?>
                &middot; Expected Wage: <?= kb_e(kb_format_wage($todayAvail['daily_wage'] ?? $worker['daily_wage'])) ?>
                &middot; Updated: <?= kb_e(kb_format_datetime($todayAvail['updated_at'])) ?>
              </p>
            <?php else: ?>
              <p class="hint no-margin">Residents searching for available workers today see only confirmed profiles. Update your schedule in seconds.</p>
            <?php endif; ?>
          </div>
          <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('worker/availability.php')) ?>">Manage Schedule</a>
        </div>
      </div>

      <!-- Stats & Completion -->
      <div class="stat-grid">
        <div class="stat">
          <div class="stat-ico" aria-hidden="true"><?= kb_icon('check-circle', 'ico') ?></div>
          <div class="num"><?= (int)$completion ?>%</div>
          <div class="lbl">Profile Completion</div>
          <progress class="kb-progress" max="100" value="<?= (int)$completion ?>" aria-label="Profile completion"><?= (int)$completion ?>%</progress>
        </div>
        <div class="stat">
          <div class="stat-ico" aria-hidden="true"><?= kb_icon('tag', 'ico') ?></div>
          <div class="num num-md"><?= kb_e(kb_format_wage($worker['daily_wage'])) ?></div>
          <div class="lbl">Expected Daily Wage</div>
        </div>
        <div class="stat">
          <div class="stat-ico" aria-hidden="true"><?= kb_icon('briefcase', 'ico') ?></div>
          <div class="num num-md"><?= kb_e($catLabel) ?></div>
          <div class="lbl">Work Category</div>
        </div>
        <div class="stat">
          <div class="stat-ico" aria-hidden="true"><?= kb_icon('message', 'ico') ?></div>
          <div class="num"><?= $newReqCount ?></div>
          <div class="lbl">New Requests</div>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="card card-spaced">
        <h2 class="card-heading">Quick Actions</h2>
        <div class="quick-actions">
          <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('worker/profile.php')) ?>">Edit Profile</a>
          <a class="btn btn-accent btn-sm" href="<?= kb_e(kb_url('worker/availability.php')) ?>">Update Availability</a>
          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker-details.php?id=' . $workerId)) ?>">Public Profile</a>
          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker/my-services.php')) ?>">Manage Services</a>
          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker/contact-requests.php')) ?>">Contact Requests</a>
        </div>
      </div>

      <!-- Recent Contact Requests -->
      <div class="card">
        <div class="panel-head">
          <h2>Recent Contact Requests</h2>
          <a href="<?= kb_e(kb_url('worker/contact-requests.php')) ?>">View All</a>
        </div>
        <?php if (empty($recentRequests)): ?>
          <p class="hint no-margin">No contact requests yet. Keep your daily availability updated to appear prominently in local searches.</p>
        <?php else: ?>
          <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable table">
            <table>
              <thead>
                <tr><th>Date</th><th>Resident</th><th>Mobile</th><th>Message</th><th>Status</th></tr>
              </thead>
              <tbody>
                <?php foreach ($recentRequests as $rq): ?>
                  <tr>
                    <td><?= kb_e(kb_format_datetime($rq['created_at'])) ?></td>
                    <td><strong><?= kb_e($rq['requester_name']) ?></strong></td>
                    <td><a href="<?= kb_e('tel:+91' . kb_normalize_mobile((string)$rq['requester_mobile'])) ?>">+91 <?= kb_e($rq['requester_mobile']) ?></a></td>
                    <td><?= kb_e((string)$rq['message']) ?></td>
                    <td><span class="badge badge-pending"><?= kb_e(ucfirst($rq['status'])) ?></span></td>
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
