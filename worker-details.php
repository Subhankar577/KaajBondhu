<?php
/**
 * KaajBondhu - Worker Details & Contact Page (worker-details.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$workerId = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
$worker = $workerId > 0 ? kb_get_worker_by_id($workerId) : null;

if (!$worker || ($worker['user_status'] ?? 'active') !== 'active' || ($worker['verification_status'] ?? '') === 'rejected' || !empty($worker['is_suspended'])) {
    http_response_code(404);
    $pageTitle = __('wd.not_found_title');
    require_once __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="container"><div class="empty-state"><div class="empty-ico" aria-hidden="true">' . kb_icon('hardhat', 'ico ico-xl') . '</div><h1>' . kb_e(__('wd.not_found_h1')) . '</h1><p class="hint empty-state-copy">' . kb_e(__('wd.not_found_body')) . '</p><div class="btn-group btn-group-center"><a class="btn btn-primary" href="' . kb_e(kb_url('find-worker.php')) . '">' . kb_e(__('wd.back_to_find')) . '</a></div></div></div></section>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$currentUser = kb_current_user();

// Handle POST actions (Save, Contact Request, Report) for full no-JS & progressive support
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $formAction = (string)($_POST['form_action'] ?? '');

    if ($formAction === 'save_worker') {
        if (!$currentUser) {
            kb_flash('error', __('wd.flash_login_save'));
            kb_redirect('login.php');
        }
        $uid = (int)$currentUser['id'];
        if (kb_is_worker_saved($uid, $workerId)) {
            kb_pdo()->prepare('DELETE FROM saved_workers WHERE user_id = ? AND worker_id = ?')->execute([$uid, $workerId]);
            kb_flash('info', __('wd.flash_unsaved'));
        } else {
            kb_pdo()->prepare('INSERT INTO saved_workers (user_id, worker_id) VALUES (?, ?)')->execute([$uid, $workerId]);
            kb_flash('success', __('wd.flash_saved'));
        }
        kb_redirect('worker-details.php?id=' . $workerId);
    }

    if ($formAction === 'contact_worker') {
        if (!$currentUser) {
            kb_flash('error', __('wd.flash_login_contact'));
            kb_redirect('login.php');
        }
        if ((int)$worker['user_id'] === (int)$currentUser['id']) {
            kb_flash('error', __('wd.flash_self_contact'));
            kb_redirect('worker-details.php?id=' . $workerId . '#contact');
        }
        if ($worker['contact_visibility'] === 'hidden') {
            kb_flash('error', __('wd.flash_paused'));
            kb_redirect('worker-details.php?id=' . $workerId . '#contact');
        }
        $consent = !empty($_POST['consent']);
        $msg = kb_clean((string)($_POST['message'] ?? ''), 1000);
        if (!$consent) {
            kb_flash('error', __('wd.flash_consent'));
        } elseif (mb_strlen($msg) < 5) {
            kb_flash('error', __('wd.flash_msg_len'));
        } else {
            kb_pdo()->prepare('INSERT INTO contact_requests (user_id, worker_id, message, status) VALUES (?, ?, ?, \'new\')')
                ->execute([(int)$currentUser['id'], $workerId, $msg]);
            kb_flash('success', __('wd.flash_contact_sent', ['name' => (string)$worker['user_name']]));
        }
        kb_redirect('worker-details.php?id=' . $workerId . '#contact');
    }

    if ($formAction === 'report_worker') {
        // Phase 6: login-gated (honest receipt + accountable limits), fixed enum, daily limit.
        if (!$currentUser) {
            kb_flash('error', __('wd.flash_login_report'));
            kb_redirect('login.php?next=' . rawurlencode('/worker-details.php?id=' . $workerId));
        }
        if ((int)$worker['user_id'] === (int)$currentUser['id']) {
            kb_flash('error', __('wd.flash_self_report'));
            kb_redirect('worker-details.php?id=' . $workerId . '#report');
        }
        $reasonEnum = (string)($_POST['reason_enum'] ?? '');
        $enumLabels = [
            'fake_profile' => __('reason.fake_profile'),
            'wrong_trade' => __('reason.wrong_trade'),
            'abusive_behaviour' => __('reason.abusive_behaviour'),
            'demo_confusion' => __('reason.demo_confusion'),
            'other' => __('reason.other'),
        ];
        $desc = kb_clean((string)($_POST['description'] ?? ''), 1500);
        if (!isset($enumLabels[$reasonEnum])) {
            kb_flash('error', __('wd.flash_pick_reason'));
            kb_redirect('worker-details.php?id=' . $workerId . '#report');
        }
        $reporterId = (int)$currentUser['id'];
        // Same clock as created_at (see api/report-worker.php): dialect-aware day
        // boundary — SQLite stores UTC (no 'localtime'), MySQL tz pinned +05:30.
        if ((string)kb_pdo()->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $todayStmt = kb_pdo()->prepare("SELECT COUNT(*) FROM reports WHERE reporter_id = ? AND created_at >= datetime('now','start of day')");
        } else {
            $todayStmt = kb_pdo()->prepare('SELECT COUNT(*) FROM reports WHERE reporter_id = ? AND created_at >= CURDATE()');
        }
        $todayStmt->execute([$reporterId]);
        if ((int)$todayStmt->fetchColumn() >= (int)KB_REPORT_DAILY_LIMIT) {
            kb_flash('error', __('wd.flash_report_limit', ['n' => (int)KB_REPORT_DAILY_LIMIT]));
            kb_redirect('worker-details.php?id=' . $workerId . '#report');
        }
        kb_pdo()->prepare('INSERT INTO reports (reporter_id, worker_id, reason, reason_enum, description, status) VALUES (?, ?, ?, ?, ?, \'open\')')
            ->execute([$reporterId, $workerId, $enumLabels[$reasonEnum], $reasonEnum, $desc !== '' ? $desc : null]);
        $newReportId = (int)kb_pdo()->lastInsertId();
        kb_flash('success', __('wd.flash_report_ok', ['ref' => $newReportId]));
        kb_redirect('worker-details.php?id=' . $workerId . '#report');
    }
}

$isDemo = kb_is_demo_worker($worker);
$verified = !$isDemo && ($worker['verification_status'] === 'verified');
$catSlug = (string)($worker['category_slug'] ?? 'other');
$catIcon = kb_cat_icon_name($catSlug);
$catTheme = kb_cat_theme_class($catSlug);
$categories = kb_get_categories(true); // used by the request form below (was undefined — fixed in phase 8)
$catLabel = kb_cat_label($catSlug, (string)($worker['category_name'] ?? __('wd.general_services')));
if ($catSlug === 'other' && !empty($worker['other_category'])) {
    $catLabel .= ' (' . $worker['other_category'] . ')';
}

$hasRealPhoto = !empty($worker['profile_photo']);
$photoUrl = kb_worker_photo_url($worker['profile_photo'] ?? null);

$todayAvail = kb_availability_on($workerId, kb_today());
$schedule = kb_worker_upcoming_availability($workerId, 14);
$scheduleByDate = [];
$latestAvailUpdate = null;
foreach ($schedule as $s) {
    $scheduleByDate[$s['available_date']] = $s;
    if ($latestAvailUpdate === null || $s['updated_at'] > $latestAvailUpdate) {
        $latestAvailUpdate = $s['updated_at'];
    }
}

$isSaved = $currentUser ? kb_is_worker_saved((int)$currentUser['id'], $workerId) : false;

// Phase 3: multi-services + service areas (dual-read: legacy fields first, new tables when present).
$serviceRows = kb_worker_services($workerId);
$additionalServices = [];
foreach ($serviceRows as $sRow) {
    if ((int)$sRow['is_primary'] !== 1) $additionalServices[] = $sRow;
}
$serviceAreas = kb_worker_service_areas($workerId);
$areaLabels = kb_service_area_labels($serviceAreas);
$staleDays = kb_avail_stale_days($latestAvailUpdate);
$isStale = $staleDays !== null && $staleDays > KB_AVAIL_STALE_DAYS;

// Phone/WhatsApp visibility rules: NEVER expose private phone without worker's 'public' consent, and NEVER expose fictional demo numbers as dialable real numbers
$canShowDirectPhone = ($worker['contact_visibility'] === 'public') && !$isDemo && !empty($worker['user_mobile']);
$phoneDigits = $canShowDirectPhone ? kb_normalize_mobile((string)$worker['user_mobile']) : '';
$waUrl = $canShowDirectPhone
    ? 'https://wa.me/91' . $phoneDigits . '?text=' . rawurlencode('Hello ' . $worker['user_name'] . ', I found your profile on KaajBondhu and would like to discuss local work.')
    : '';

$pageTitle = $worker['user_name'] . ' – ' . $catLabel;
require_once __DIR__ . '/includes/header.php';
?>

<section class="section section-compact-top">
  <div class="container">
    <p class="back-link">
      <a href="<?= kb_e(kb_url('find-worker.php')) ?>">
        <?= kb_icon('arrow-left', 'ico ico-xs') ?>
        <span><?= kb_e(__('wd.back_to_find')) ?></span>
      </a>
    </p>

    <?php if ($isDemo): ?>
      <div class="demo-label demo-label-lg" role="note">
        <?= kb_icon('info', 'ico ico-sm') ?>
        <span><?= kb_e(__('wd.demo_label')) ?></span>
      </div>
    <?php endif; ?>

    <!-- Profile Hero Card -->
    <div class="card profile-card card-spaced">
      <div class="profile-hero">
        <?php if ($hasRealPhoto): ?>
          <img src="<?= kb_e($photoUrl) ?>" width="112" height="112" class="profile-avatar" alt="<?= kb_e(__('wd.photo_alt', ['name' => (string)$worker['user_name']])) ?>">
        <?php else: ?>
          <div class="profile-initials <?= kb_e($catTheme) ?>" aria-hidden="true"><?= kb_e(kb_initials((string)$worker['user_name'])) ?></div>
        <?php endif; ?>

        <div class="profile-hero-body">
          <div class="profile-title-row">
            <h1 class="profile-name"><?= kb_e($worker['user_name']) ?></h1>
            <span class="badge <?= $verified ? 'badge-verified' : ($isDemo ? 'badge-demo' : 'badge-pending') ?>">
              <?= $verified ? kb_icon('check', 'ico ico-xs') . ' ' . kb_e(__('wd.verified_profile')) : ($isDemo ? kb_e(__('wd.demo_profile')) : kb_e(__('wd.pending_verification'))) ?>
            </span>
            <?php if ($verified): ?>
              <p class="hint" style="margin:4px 0 0"><?= kb_e(__('wd.verified_note')) ?></p>
            <?php endif; ?>
          </div>
          <p class="worker-cat profile-cat">
            <?= kb_icon($catIcon, 'ico ico-sm') ?>
            <span><?= kb_e($catLabel) ?></span>
          </p>
          <p class="worker-loc">
            <?= kb_icon('pin', 'ico ico-xs') ?>
            <span>
              <?= kb_e(kb_location_label($worker)) ?>
              <?= !empty($worker['post_office']) ? ' &middot; ' . kb_e(__('wd.po')) . ': ' . kb_e($worker['post_office']) : '' ?>
              <?= !empty($worker['pin_code']) ? ' &middot; PIN: ' . kb_e($worker['pin_code']) : '' ?>
            </span>
          </p>
        </div>

        <div class="btn-group">
          <form method="post" action="<?= kb_e(kb_url('worker-details.php?id=' . $workerId)) ?>" class="inline-form" data-submit-once="true">
            <?= kb_csrf_field() ?>
            <input type="hidden" name="form_action" value="save_worker">
            <button type="submit" class="btn <?= $isSaved ? 'btn-accent' : 'btn-outline' ?> btn-sm">
              <?= kb_icon('heart', 'ico ico-xs') ?>
              <span><?= kb_e($isSaved ? __('wd.saved') : __('wd.save_worker')) ?></span>
            </button>
          </form>
          <a class="btn btn-primary btn-sm" href="#request"><?= kb_e(__('wd.send_request')) ?></a>
          <a class="btn btn-outline btn-sm" href="#contact"><?= kb_e(__('wd.contact_worker', ['name' => (string)$worker['user_name']])) ?></a>
          <a class="btn btn-outline btn-sm" href="#report"><?= kb_e(__('wd.report_profile')) ?></a>
        </div>
      </div>

      <!-- Anchor Navigation Tabs -->
      <nav class="profile-tabs" aria-label="<?= kb_e(__('wd.tabs_aria')) ?>">
        <a href="#overview"><?= kb_e(__('wd.tab_overview')) ?></a>
        <a href="#availability"><?= kb_e(__('wd.tab_availability')) ?></a>
        <a href="#request"><?= kb_e(__('wd.tab_request')) ?></a>
        <a href="#contact"><?= kb_e(__('wd.tab_contact')) ?></a>
        <a href="#report"><?= kb_e(__('wd.report_profile')) ?></a>
      </nav>

      <!-- KPI Strip -->
      <div id="overview" class="profile-stats-grid">
        <div class="profile-stat-tile">
          <span class="profile-stat-label"><?= kb_icon('briefcase', 'ico ico-xs') ?> <?= kb_e(__('wd.experience')) ?></span>
          <strong class="profile-stat-val"><?= (int)$worker['experience'] ?> <?= kb_e((int)$worker['experience'] === 1 ? __('wd.year') : __('wd.years')) ?></strong>
        </div>
        <div class="profile-stat-tile">
          <span class="profile-stat-label"><?= kb_icon('tag', 'ico ico-xs') ?> <?= kb_e(__('wd.daily_wage')) ?></span>
          <strong class="profile-stat-val profile-stat-wage"><?= kb_e(kb_format_wage($worker['daily_wage'])) ?></strong>
        </div>
        <div class="profile-stat-tile">
          <span class="profile-stat-label"><?= kb_icon('calendar', 'ico ico-xs') ?> <?= kb_e(__('wd.today', ['date' => kb_format_date(kb_today())])) ?></span>
          <strong class="profile-stat-val">
            <?php if ($todayAvail && $todayAvail['status'] === 'available'): ?>
              <span class="avail-ok"><?= kb_e(__('card.avail_yes')) ?></span>
              <?php if ($todayAvail['start_time'] && $todayAvail['end_time']): ?>
                <span class="profile-stat-sub"><?= kb_e(substr($todayAvail['start_time'], 0, 5)) ?>–<?= kb_e(substr($todayAvail['end_time'], 0, 5)) ?></span>
              <?php endif; ?>
            <?php elseif ($todayAvail && $todayAvail['status'] === 'partial'): ?>
              <span class="avail-warn"><?= kb_e(__('wd.partially')) ?></span>
              <?php if ($todayAvail['start_time'] && $todayAvail['end_time']): ?>
                <span class="profile-stat-sub"><?= kb_e(substr($todayAvail['start_time'], 0, 5)) ?>–<?= kb_e(substr($todayAvail['end_time'], 0, 5)) ?></span>
              <?php endif; ?>
            <?php elseif ($todayAvail && $todayAvail['status'] === 'not_available'): ?>
              <span class="avail-muted"><?= kb_e(__('wd.not_avail_today')) ?></span>
            <?php else: ?>
              <span class="avail-muted"><?= kb_e(__('wd.not_confirmed_yet')) ?></span>
            <?php endif; ?>
          </strong>
        </div>
      </div>

      <div class="profile-details-grid">
        <div class="profile-block">
          <h2><?= kb_e(__('wd.skills_services')) ?></h2>
          <p style="margin-bottom:.5rem">
            <span class="chip"><strong><?= kb_e($catLabel) ?></strong></span>
            <?php foreach ($additionalServices as $svc): ?>
              <span class="chip"><?= kb_e(($svc['slug'] ?? '') === 'other' && !empty($svc['other_label']) ? (string)$svc['other_label'] : kb_cat_label((string)($svc['slug'] ?? ''), (string)($svc['category_name'] ?? __('wd.service')))) ?></span>
            <?php endforeach; ?>
          </p>
          <p><?= !empty($worker['skills']) ? nl2br(kb_e($worker['skills'])) : '<span class="hint">' . kb_e(__('wd.no_skills')) . '</span>' ?></p>
        </div>

        <div class="profile-block">
          <h2><?= kb_e(__('wd.about', ['name' => (string)$worker['user_name']])) ?></h2>
          <p><?= !empty($worker['description']) ? nl2br(kb_e($worker['description'])) : '<span class="hint">' . kb_e(__('wd.no_desc')) . '</span>' ?></p>
        </div>

        <div class="profile-block">
          <h2><?= kb_e(__('wd.service_areas')) ?></h2>
          <?php if ($areaLabels): ?>
            <p><?= kb_e(__('wd.serves')) ?>: <?php foreach ($areaLabels as $lbl): ?><span class="chip"><?= kb_e($lbl) ?></span><?php endforeach; ?></p>
            <p class="hint"><?= kb_e(__('wd.areas_only')) ?></p>
          <?php else: ?>
            <p class="hint"><?= kb_e(__('wd.no_areas', ['loc' => kb_location_label($worker)])) ?></p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Availability Schedule (Next 14 Days) -->
    <div id="availability" class="card card-spaced">
      <div class="section-row">
        <h2><?= kb_icon('calendar', 'ico ico-sm') ?> <?= kb_e(__('wd.schedule_title')) ?></h2>
        <span class="hint">
          <?= $latestAvailUpdate ? kb_e(__('wd.last_updated', ['dt' => kb_format_datetime($latestAvailUpdate)])) : kb_e(__('wd.no_updates')) ?>
          <?php if ($isStale): ?>
            &middot; <strong class="avail-warn"><?= kb_e(__('wd.stale', ['n' => (int)$staleDays])) ?></strong>
          <?php endif; ?>
        </span>
      </div>
      <p class="hint no-top-margin"><?= kb_e(__('wd.schedule_note')) ?></p>
      <?php if (!$schedule): ?>
        <p class="hint no-top-margin"><?= kb_e(__('wd.no_upcoming')) ?></p>
      <?php endif; ?>

      <div class="avail-calendar">
        <?php for ($d = 0; $d < 14; $d++):
            $iso = date('Y-m-d', strtotime("+{$d} days"));
            $rec = $scheduleByDate[$iso] ?? null;
            $st = $rec['status'] ?? 'unconfirmed';
            $cls = in_array($st, ['available', 'partial', 'not_available'], true) ? $st : '';
            $lbl = match ($st) {
                'available' => __('card.avail_yes'),
                'partial' => __('card.avail_partial'),
                'not_available' => __('card.avail_no'),
                default => __('card.avail_none'),
            };
        ?>
          <div class="avail-day <?= kb_e($cls) ?>">
            <strong><?= kb_e(date('D, d M', strtotime($iso))) ?></strong>
            <div class="avail-day-status"><?= kb_e($lbl) ?></div>
            <?php if ($rec && ($st === 'available' || $st === 'partial')): ?>
              <?php if ($rec['start_time'] && $rec['end_time']): ?>
                <div class="hint"><?= kb_e(substr($rec['start_time'], 0, 5)) ?>–<?= kb_e(substr($rec['end_time'], 0, 5)) ?></div>
              <?php endif; ?>
              <?php if ($rec['daily_wage']): ?>
                <div class="hint"><?= kb_e(kb_format_wage($rec['daily_wage'])) ?></div>
              <?php endif; ?>
              <?php if (!empty($rec['note'])): ?>
                <div class="hint"><?= kb_e($rec['note']) ?></div>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        <?php endfor; ?>
      </div>
    </div>

    <!-- Contact & Report Section -->
    <div id="contact" class="grid grid-2 card-spaced">
      <div class="card">
        <h2 class="card-heading"><?= kb_icon('message', 'ico ico-sm') ?> <?= kb_e(__('wd.contact_title', ['name' => (string)$worker['user_name']])) ?></h2>

        <?php if ($canShowDirectPhone): ?>
          <p class="hint"><?= kb_e(__('wd.public_consent')) ?></p>
          <div class="btn-group field-spaced">
            <a class="btn btn-primary" href="<?= kb_e('tel:+91' . $phoneDigits) ?>">
              <?= kb_icon('phone', 'ico ico-xs') ?>
              <span><?= kb_e(__('wd.call', ['num' => $phoneDigits])) ?></span>
            </a>
            <a class="btn btn-accent" href="<?= kb_e($waUrl) ?>" target="_blank" rel="noopener noreferrer">
              <?= kb_icon('message', 'ico ico-xs') ?>
              <span>WhatsApp</span>
            </a>
          </div>
        <?php elseif ($worker['contact_visibility'] === 'public' && $isDemo): ?>
          <div class="alert alert-info" role="status">
            <span class="alert-ico" aria-hidden="true"><?= kb_icon('info', 'ico') ?></span>
            <div class="alert-body"><?= kb_e(__('wd.demo_no_phone')) ?></div>
          </div>
        <?php elseif ($worker['contact_visibility'] === 'request_only'): ?>
          <div class="alert alert-info" role="status">
            <span class="alert-ico" aria-hidden="true"><?= kb_icon('lock', 'ico') ?></span>
            <div class="alert-body"><?= kb_e(__('wd.privacy_request_first', ['name' => (string)$worker['user_name']])) ?></div>
          </div>
        <?php else: ?>
          <div class="alert alert-info" role="status">
            <span class="alert-ico" aria-hidden="true"><?= kb_icon('lock', 'ico') ?></span>
            <div class="alert-body"><?= kb_e(__('wd.hidden_contact')) ?></div>
          </div>
        <?php endif; ?>

        <?php if ($worker['contact_visibility'] !== 'hidden'): ?>
          <?php if ($currentUser): ?>
            <form method="post" action="<?= kb_e(kb_url('worker-details.php?id=' . $workerId . '#contact')) ?>" data-submit-once="true">
              <?= kb_csrf_field() ?>
              <input type="hidden" name="form_action" value="contact_worker">
              <div class="field field-spaced">
                <label for="contact_msg"><?= kb_e(__('wd.send_contact_req')) ?></label>
                <textarea id="contact_msg" name="message" rows="3" required minlength="5" maxlength="1000"
                          aria-describedby="contact_msg_hint"
                          placeholder="<?= kb_e(__('wd.contact_ph', ['name' => (string)$worker['user_name']])) ?>"></textarea>
                <span id="contact_msg_hint" class="hint"><?= kb_e(__('wd.contact_hint')) ?></span>
              </div>
              <label class="checkbox-label checkbox-consent" for="contact_consent">
                <input type="checkbox" id="contact_consent" name="consent" value="1" required>
                <span><?= kb_e(__('wd.consent_text')) ?></span>
              </label>
              <button type="submit" class="btn btn-primary"><?= kb_e(__('wd.send_contact_btn')) ?></button>
            </form>
          <?php else: ?>
            <p class="auth-prompt"><?= kb_e(__('wd.login_prompt_pre')) ?> <a href="<?= kb_e(kb_url('login.php')) ?>"><?= kb_e(__('nav.login')) ?></a> <?= kb_e(__('wd.login_prompt_mid')) ?> <a href="<?= kb_e(kb_url('register.php')) ?>"><?= kb_e(__('wd.create_account')) ?></a> <?= kb_e(__('wd.login_prompt_contact')) ?></p>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <!-- Report Profile (Phase 6: fixed enum, login-gated, honest receipt) -->
      <div id="report" class="card">
        <h2 class="card-heading"><?= kb_icon('flag', 'ico ico-sm') ?> <?= kb_e(__('wd.report_heading')) ?></h2>
        <p class="hint"><?= kb_e(__('wd.report_intro')) ?></p>
        <?php if (!$currentUser): ?>
          <p class="auth-prompt"><?= kb_e(__('wd.report_login_pre')) ?> <a href="<?= kb_e(kb_url('login.php')) ?>?next=<?= rawurlencode('/worker-details.php?id=' . $workerId) ?>"><?= kb_e(__('wd.sign_in')) ?></a> <?= kb_e(__('wd.report_login_post')) ?></p>
        <?php elseif ((int)$worker['user_id'] === (int)$currentUser['id']): ?>
          <p class="hint"><?= kb_e(__('wd.own_profile_report')) ?></p>
        <?php else: ?>
          <form method="post" action="<?= kb_e(kb_url('worker-details.php?id=' . $workerId . '#report')) ?>" data-submit-once="true">
            <?= kb_csrf_field() ?>
            <input type="hidden" name="form_action" value="report_worker">
            <div class="field field-spaced">
              <label for="rep_reason"><?= kb_e(__('wd.reason')) ?></label>
              <select id="rep_reason" name="reason_enum" required>
                <option value=""><?= kb_e(__('wd.select_reason')) ?></option>
                <option value="fake_profile"><?= kb_e(__('reason.fake_profile')) ?></option>
                <option value="wrong_trade"><?= kb_e(__('reason.wrong_trade')) ?></option>
                <option value="abusive_behaviour"><?= kb_e(__('reason.abusive_behaviour')) ?></option>
                <option value="demo_confusion"><?= kb_e(__('reason.demo_confusion')) ?></option>
                <option value="other"><?= kb_e(__('reason.other')) ?></option>
              </select>
            </div>
            <div class="field field-spaced">
              <label for="rep_desc"><?= kb_e(__('wd.rep_desc_label')) ?></label>
              <textarea id="rep_desc" name="description" rows="3" maxlength="1500" aria-describedby="rep_desc_hint" placeholder="<?= kb_e(__('wd.rep_desc_ph')) ?>"></textarea>
              <span id="rep_desc_hint" class="hint"><?= kb_e(__('wd.rep_desc_hint', ['n' => (int)KB_REPORT_DAILY_LIMIT])) ?></span>
            </div>
            <button type="submit" class="btn btn-outline btn-sm"><?= kb_e(__('wd.submit_report')) ?></button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <!-- Structured Job Request (Phase 5) -->
    <div id="request" class="card card-spaced">
      <h2 class="card-heading"><?= kb_icon('briefcase', 'ico ico-sm') ?> <?= kb_e(__('wd.request_heading', ['name' => (string)$worker['user_name']])) ?></h2>
      <p class="hint"><?= kb_e(__('wd.request_intro_pre')) ?> <a href="#contact"><?= kb_e(__('wd.request_intro_link')) ?></a></p>

      <?php if ($isDemo): ?>
        <div class="alert alert-info" role="status">
          <span class="alert-ico" aria-hidden="true"><?= kb_icon('info', 'ico') ?></span>
          <div class="alert-body"><?= kb_e(__('wd.demo_request_note')) ?></div>
        </div>
      <?php endif; ?>

      <?php if ($worker['contact_visibility'] === 'hidden'): ?>
        <div class="alert alert-info" role="status">
          <span class="alert-ico" aria-hidden="true"><?= kb_icon('lock', 'ico') ?></span>
          <div class="alert-body"><?= kb_e(__('wd.no_requests_now')) ?></div>
        </div>
      <?php elseif ($currentUser && (int)$currentUser['id'] === (int)$worker['user_id']): ?>
        <p class="hint"><?= kb_e(__('wd.own_profile_request')) ?></p>
      <?php elseif (!$currentUser): ?>
        <p class="auth-prompt"><?= kb_e(__('wd.req_login_pre')) ?> <a href="<?= kb_e(kb_url('login.php')) ?>?next=<?= rawurlencode('/worker-details.php?id=' . $workerId) ?>"><?= kb_e(__('wd.sign_in')) ?></a> <?= kb_e(__('wd.req_login_post')) ?></p>
      <?php else: ?>
        <div class="alert alert-error" id="jr-error" role="alert" hidden>
          <span class="alert-ico" aria-hidden="true"><?= kb_icon('alert', 'ico') ?></span>
          <div class="alert-body"></div>
        </div>
        <div class="alert alert-success" id="jr-success" role="status" hidden>
          <span class="alert-ico" aria-hidden="true"><?= kb_icon('check', 'ico') ?></span>
          <div class="alert-body"></div>
        </div>
        <form id="jr-form" data-submit-once="true">
          <?= kb_csrf_field() ?>
          <input type="hidden" name="worker_id" value="<?= (int)$workerId ?>">
          <div class="form-grid-2">
            <div class="field">
              <label for="jr_cat"><?= kb_e(__('wd.jr_cat')) ?></label>
              <select id="jr_cat" name="category_id">
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int)$cat['id'] ?>" <?= (int)$cat['id'] === (int)($worker['category_id'] ?? 0) ? 'selected' : '' ?>>
                    <?= kb_e(kb_cat_label((string)$cat['slug'], (string)$cat['category_name'])) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="jr_pref"><?= kb_e(__('wd.jr_pref')) ?></label>
              <select id="jr_pref" name="contact_preference">
                <option value="either"><?= kb_e(__('wd.pref_either')) ?></option>
                <option value="phone"><?= kb_e(__('wd.pref_phone')) ?></option>
                <option value="whatsapp">WhatsApp</option>
              </select>
            </div>
            <div class="field full">
              <label for="jr_desc"><?= kb_e(__('wd.jr_desc')) ?> *</label>
              <textarea id="jr_desc" name="description" rows="3" required minlength="10" maxlength="1000"
                        aria-describedby="jr_desc_hint"
                        placeholder="<?= kb_e(__('wd.jr_desc_ph')) ?>"></textarea>
              <span id="jr_desc_hint" class="hint"><?= kb_e(__('wd.jr_desc_hint')) ?></span>
            </div>
            <div class="field">
              <label for="jr_start"><?= kb_e(__('wd.jr_start')) ?></label>
              <input type="date" id="jr_start" name="date_start" min="<?= kb_e(kb_today()) ?>">
            </div>
            <div class="field">
              <label for="jr_end"><?= kb_e(__('wd.jr_end')) ?></label>
              <input type="date" id="jr_end" name="date_end" min="<?= kb_e(kb_today()) ?>">
            </div>
            <div class="field full">
              <label for="jr_loc"><?= kb_e(__('wd.jr_loc')) ?></label>
              <input type="text" id="jr_loc" name="locality" maxlength="120" placeholder="<?= kb_e(__('wd.jr_loc_ph')) ?>" aria-describedby="jr_loc_hint">
              <span id="jr_loc_hint" class="hint"><?= kb_e(__('wd.jr_loc_hint')) ?></span>
            </div>
          </div>
          <div class="form-actions-top">
            <button type="submit" class="btn btn-primary" id="jr-send"><?= kb_e(__('wd.jr_send')) ?></button>
            <button type="button" class="btn btn-outline" id="jr-draft"><?= kb_e(__('wd.jr_draft')) ?></button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($currentUser && $worker['contact_visibility'] !== 'hidden' && (int)$currentUser['id'] !== (int)$worker['user_id']): ?>
<script>
(function () {
  'use strict';
  var form = document.getElementById('jr-form');
  if (!form) return;
  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
  var errBox = document.getElementById('jr-error');
  var okBox = document.getElementById('jr-success');
  var sendBtn = document.getElementById('jr-send');
  var draftBtn = document.getElementById('jr-draft');
  var busy = false;

  function show(box, msg) {
    if (!box) return;
    if (msg) { box.hidden = false; box.querySelector('.alert-body').textContent = msg; }
    else { box.hidden = true; box.querySelector('.alert-body').textContent = ''; }
  }
  function collect(mode) {
    var fd = new FormData(form);
    fd.set('mode', mode);
    fd.set('csrf_token', csrf);
    return fd;
  }
  function submit(mode) {
    if (busy) return;
    if (mode === 'submit' && !form.reportValidity()) return;
    busy = true;
    sendBtn.disabled = true;
    draftBtn.disabled = true;
    show(errBox, ''); show(okBox, '');
    fetch('<?= kb_e(kb_url('api/create-request.php')) ?>', {
      method: 'POST',
      headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrf },
      body: collect(mode)
    }).then(function (r) { return r.json(); }).then(function (res) {
      busy = false; sendBtn.disabled = false; draftBtn.disabled = false;
      if (res && res.success) {
        show(okBox, res.message + (res.data && res.data.availability_in_window === false ? ' ' + <?= json_encode(__('wd.jr_no_availability'), JSON_UNESCAPED_UNICODE) ?> : ''));
        form.reset();
        var link = document.createElement('a');
        link.href = res.data.redirect;
        link.textContent = ' ' + <?= json_encode(__('wd.jr_view'), JSON_UNESCAPED_UNICODE) ?>;
        okBox.querySelector('.alert-body').appendChild(link);
      } else {
        show(errBox, (res && res.message) || <?= json_encode(__('wd.jr_fail'), JSON_UNESCAPED_UNICODE) ?>);
      }
    }).catch(function () {
      busy = false; sendBtn.disabled = false; draftBtn.disabled = false;
      show(errBox, <?= json_encode(__('wd.jr_net'), JSON_UNESCAPED_UNICODE) ?>);
    });
  }
  form.addEventListener('submit', function (e) { e.preventDefault(); submit('submit'); });
  draftBtn.addEventListener('click', function () { submit('draft'); });
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
