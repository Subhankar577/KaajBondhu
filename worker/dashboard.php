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
    exit(kb_e(__('wd.profile_missing')));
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
$catLabel = kb_cat_label($catSlug, (string)($worker['category_name'] ?? __('wd.general_services')));
if ($catSlug === 'other' && !empty($worker['other_category'])) {
    $catLabel .= ' (' . $worker['other_category'] . ')';
}

$todayClass = 'none';
$todayStatusText = __('dash.today_none');
if ($todayAvail) {
    if ($todayAvail['status'] === 'available') {
        $todayClass = '';
        $todayStatusText = __('card.avail_yes');
    } elseif ($todayAvail['status'] === 'partial') {
        $todayClass = 'partial';
        $todayStatusText = __('dash.today_partial');
    } else {
        $todayClass = 'none';
        $todayStatusText = __('wd.not_avail_today');
    }
}

$pageTitle = __('dash.worker_page_title');
$pageCss = 'assets/css/dashboard.css';
$pageJs = 'assets/js/dashboard.js';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section dash-section">
  <div class="container dash-layout">
    <aside class="dash-side" aria-label="<?= kb_e(__('dash.worker_nav')) ?>">
      <div class="dash-side-brand">
        <span class="dash-role-pill"><?= kb_e(__('dash.role_worker')) ?></span>
        <strong><?= kb_e($user['name']) ?></strong>
      </div>
      <a class="active" href="<?= kb_e(kb_url('worker/dashboard.php')) ?>"><?= kb_icon('home', 'ico ico-sm') ?><span><?= kb_e(__('dash.overview')) ?></span></a>
      <a href="<?= kb_e(kb_url('worker/availability.php')) ?>"><?= kb_icon('calendar', 'ico ico-sm') ?><span><?= kb_e(__('dash.daily_availability')) ?></span></a>
      <a href="<?= kb_e(kb_url('worker/profile.php')) ?>"><?= kb_icon('user', 'ico ico-sm') ?><span><?= kb_e(__('dash.edit_profile')) ?></span></a>
      <a href="<?= kb_e(kb_url('worker/my-services.php')) ?>"><?= kb_icon('wrench', 'ico ico-sm') ?><span><?= kb_e(__('dash.manage_services')) ?></span></a>
      <a href="<?= kb_e(kb_url('worker/contact-requests.php')) ?>"><?= kb_icon('message', 'ico ico-sm') ?><span><?= kb_e(__('dash.requests')) ?><?= $newReqCount > 0 ? ' (' . $newReqCount . ')' : '' ?></span></a>
      <a href="<?= kb_e(kb_url('worker/requests.php')) ?>"><?= kb_icon('briefcase', 'ico ico-sm') ?><span><?= kb_e(__('dash.job_requests')) ?></span></a>
      <a href="<?= kb_e(kb_url('worker-details.php?id=' . $workerId)) ?>"><?= kb_icon('external', 'ico ico-sm') ?><span><?= kb_e(__('dash.public_profile')) ?></span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span><?= kb_e(__('nav.logout')) ?></span></a>
    </aside>

    <div class="dash-main">
      <?php if ($isDemo): ?>
        <div class="demo-label demo-label-lg" role="note">
          <?= kb_icon('info', 'ico ico-sm') ?>
          <span><?= kb_e(__('card.demo_note')) ?></span>
        </div>
      <?php endif; ?>

      <?php if ($worker['verification_status'] === 'pending'): ?>
        <div class="card" role="status">
          <div class="panel-head"><h2><?= kb_e(__('wd.pending_verification')) ?></h2></div>
          <p class="hint no-margin"><?= kb_e(__('dash.pending_body')) ?></p>
        </div>
      <?php elseif ($worker['verification_status'] === 'rejected'): ?>
        <div class="card" role="status">
          <div class="panel-head"><h2><?= kb_e(__('dash.rejected_title')) ?></h2></div>
          <p class="hint no-margin"><?= kb_e(__('dash.rejected_pre')) ?> <a href="<?= kb_e(kb_url('contact.php')) ?>"><?= kb_e(__('footer.contact')) ?></a> <?= kb_e(__('dash.rejected_post')) ?></p>
        </div>
      <?php endif; ?>

      <div class="dash-welcome">
        <?php if ($hasRealPhoto): ?>
          <img src="<?= kb_e(kb_worker_photo_url($worker['profile_photo'])) ?>" alt="<?= kb_e(__('card.photo_alt', ['name' => (string)$user['name']])) ?>" class="dash-avatar">
        <?php else: ?>
          <div class="dash-avatar-initials <?= kb_e($catTheme) ?>" aria-hidden="true"><?= kb_e(kb_initials((string)$user['name'])) ?></div>
        <?php endif; ?>
        <div class="dash-welcome-copy">
          <h1><?= kb_e(__('dash.welcome', ['name' => (string)$user['name']])) ?></h1>
          <p>
            <?= kb_e($catLabel) ?> &middot; <?= kb_e(kb_location_label($worker)) ?>
            &middot; <?= kb_e(__('dash.status_label')) ?>: <strong><?= kb_e(ucfirst($worker['verification_status'])) ?></strong>
          </p>
        </div>
        <a class="btn btn-accent btn-sm" href="<?= kb_e(kb_url('worker/availability.php')) ?>"><?= kb_e(__('dash.update_availability')) ?></a>
      </div>

      <!-- Today's Availability Prominent Card -->
      <div class="card today-avail <?= kb_e($todayClass) ?> card-spaced">
        <div class="panel-head-wrap">
          <div>
            <span class="eyebrow"><?= kb_e(__('dash.today_avail', ['date' => kb_format_date(kb_today())])) ?></span>
            <h2><?= kb_e($todayStatusText) ?></h2>
            <?php if ($todayAvail && ($todayAvail['status'] === 'available' || $todayAvail['status'] === 'partial')): ?>
              <p class="hint no-margin">
                <?= kb_e(__('dash.hours')) ?>: <?= kb_e($todayAvail['start_time'] ? substr($todayAvail['start_time'], 0, 5) : __('dash.flexible')) ?>
                &ndash; <?= kb_e($todayAvail['end_time'] ? substr($todayAvail['end_time'], 0, 5) : __('dash.flexible')) ?>
                &middot; <?= kb_e(__('dash.expected_wage')) ?>: <?= kb_e(kb_format_wage($todayAvail['daily_wage'] ?? $worker['daily_wage'])) ?>
                &middot; <?= kb_e(__('dash.updated')) ?>: <?= kb_e(kb_format_datetime($todayAvail['updated_at'])) ?>
              </p>
            <?php else: ?>
              <p class="hint no-margin"><?= kb_e(__('dash.today_empty_body')) ?></p>
            <?php endif; ?>
          </div>
          <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('worker/availability.php')) ?>"><?= kb_e(__('dash.manage_schedule')) ?></a>
        </div>
      </div>

      <!-- Stats & Completion -->
      <div class="stat-grid">
        <div class="stat">
          <div class="stat-ico" aria-hidden="true"><?= kb_icon('check-circle', 'ico') ?></div>
          <div class="num"><?= (int)$completion ?>%</div>
          <div class="lbl"><?= kb_e(__('dash.profile_completion')) ?></div>
          <progress class="kb-progress" max="100" value="<?= (int)$completion ?>" aria-label="<?= kb_e(__('dash.profile_completion')) ?>"><?= (int)$completion ?>%</progress>
        </div>
        <div class="stat">
          <div class="stat-ico" aria-hidden="true"><?= kb_icon('tag', 'ico') ?></div>
          <div class="num num-md"><?= kb_e(kb_format_wage($worker['daily_wage'])) ?></div>
          <div class="lbl"><?= kb_e(__('wd.daily_wage')) ?></div>
        </div>
        <div class="stat">
          <div class="stat-ico" aria-hidden="true"><?= kb_icon('briefcase', 'ico') ?></div>
          <div class="num num-md"><?= kb_e($catLabel) ?></div>
          <div class="lbl"><?= kb_e(__('dash.work_category')) ?></div>
        </div>
        <div class="stat">
          <div class="stat-ico" aria-hidden="true"><?= kb_icon('message', 'ico') ?></div>
          <div class="num"><?= $newReqCount ?></div>
          <div class="lbl"><?= kb_e(__('dash.new_requests')) ?></div>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="card card-spaced">
        <h2 class="card-heading"><?= kb_e(__('dash.quick_actions')) ?></h2>
        <div class="quick-actions">
          <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('worker/profile.php')) ?>"><?= kb_e(__('dash.edit_profile')) ?></a>
          <a class="btn btn-accent btn-sm" href="<?= kb_e(kb_url('worker/availability.php')) ?>"><?= kb_e(__('dash.update_availability')) ?></a>
          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker-details.php?id=' . $workerId)) ?>"><?= kb_e(__('dash.public_profile')) ?></a>
          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker/my-services.php')) ?>"><?= kb_e(__('dash.manage_services')) ?></a>
          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker/contact-requests.php')) ?>"><?= kb_e(__('dash.contact_requests')) ?></a>
        </div>
      </div>

      <!-- Recent Contact Requests -->
      <div class="card">
        <div class="panel-head">
          <h2><?= kb_e(__('dash.recent_contact')) ?></h2>
          <a href="<?= kb_e(kb_url('worker/contact-requests.php')) ?>"><?= kb_e(__('dash.view_all')) ?></a>
        </div>
        <?php if (empty($recentRequests)): ?>
          <p class="hint no-margin"><?= kb_e(__('dash.no_contact_yet')) ?></p>
        <?php else: ?>
          <div class="table-wrap" tabindex="0" role="region" aria-label="<?= kb_e(__('dash.scroll_table')) ?>">
            <table>
              <thead>
                <tr><th><?= kb_e(__('dash.th_date')) ?></th><th><?= kb_e(__('dash.th_resident')) ?></th><th><?= kb_e(__('dash.th_mobile')) ?></th><th><?= kb_e(__('dash.th_message')) ?></th><th><?= kb_e(__('dash.th_status')) ?></th></tr>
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
