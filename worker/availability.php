<?php
/**
 * KaajBondhu - Daily Availability Management (worker/availability.php)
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
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $action = (string)($_POST['action'] ?? 'upsert');

    if ($action === 'delete') {
        $availId = isset($_POST['availability_id']) && ctype_digit((string)$_POST['availability_id']) ? (int)$_POST['availability_id'] : 0;
        if ($availId > 0) {
            $pdo->prepare('DELETE FROM availability WHERE id = ? AND worker_id = ?')->execute([$availId, $workerId]);
            kb_flash('info', 'Availability entry deleted.');
            kb_redirect('worker/availability.php');
        }
    } else {
        $date = trim((string)($_POST['available_date'] ?? ''));
        $status = trim((string)($_POST['status'] ?? 'available'));
        $startTime = trim((string)($_POST['start_time'] ?? ''));
        $endTime = trim((string)($_POST['end_time'] ?? ''));
        $wageRaw = $_POST['daily_wage'] ?? '';
        $note = kb_clean((string)($_POST['note'] ?? ''), 250);

        $dt = DateTime::createFromFormat('Y-m-d', $date);
        if (!$dt || $dt->format('Y-m-d') !== $date) {
            $errors[] = 'Please select a valid calendar date.';
        } elseif ($date < kb_today()) {
            $errors[] = 'Cannot schedule availability for a past date.';
        } elseif ($date > date('Y-m-d', strtotime('+180 days'))) {
            $errors[] = 'Availability can be scheduled up to 180 days ahead.';
        }

        if (!in_array($status, ['available', 'partial', 'not_available'], true)) {
            $errors[] = 'Please select a valid status.';
        }

        $startDb = null;
        $endDb = null;
        if ($status !== 'not_available') {
            if ($startTime !== '') {
                if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $startTime)) $errors[] = 'Invalid start time.';
                else $startDb = substr($startTime, 0, 5) . ':00';
            }
            if ($endTime !== '') {
                if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $endTime)) $errors[] = 'Invalid end time.';
                else $endDb = substr($endTime, 0, 5) . ':00';
            }
            if ($startDb && $endDb && $startDb >= $endDb) {
                $errors[] = 'End time must be after start time.';
            }
        }

        $wage = ($wageRaw !== '' && is_numeric($wageRaw)) ? (float)$wageRaw : (float)($worker['daily_wage'] ?? 0);
        if ($wage < 0 || $wage > 100000) $errors[] = 'Invalid daily wage.';

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                'INSERT INTO availability (worker_id, available_date, status, start_time, end_time, daily_wage, note)
                 VALUES (?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                   status = VALUES(status),
                   start_time = VALUES(start_time),
                   end_time = VALUES(end_time),
                   daily_wage = VALUES(daily_wage),
                   note = VALUES(note),
                   updated_at = CURRENT_TIMESTAMP'
            );
            $stmt->execute([$workerId, $date, $status, $startDb, $endDb, $wage > 0 ? $wage : null, $note !== '' ? $note : null]);
            kb_flash('success', 'Availability saved for ' . kb_format_date($date) . '.');
            kb_redirect('worker/availability.php');
        }
    }
}

$selectedDate = isset($_GET['edit_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$_GET['edit_date']) && $_GET['edit_date'] >= kb_today()
    ? (string)$_GET['edit_date']
    : kb_today();
$editingRec = kb_availability_on($workerId, $selectedDate);

$upcomingStmt = $pdo->prepare(
    'SELECT * FROM availability WHERE worker_id = ? AND available_date >= CURDATE() ORDER BY available_date ASC LIMIT 60'
);
$upcomingStmt->execute([$workerId]);
$upcomingRows = $upcomingStmt->fetchAll();
$byDate = [];
foreach ($upcomingRows as $r) {
    $byDate[$r['available_date']] = $r;
}

$pageTitle = 'Daily Availability Management';
$pageCss = 'assets/css/dashboard.css';
$pageJs = 'assets/js/availability.js';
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
      <a class="active" href="<?= kb_e(kb_url('worker/availability.php')) ?>"><?= kb_icon('calendar', 'ico ico-sm') ?><span>Daily Availability</span></a>
      <a href="<?= kb_e(kb_url('worker/profile.php')) ?>"><?= kb_icon('user', 'ico ico-sm') ?><span>Edit Profile</span></a>
      <a href="<?= kb_e(kb_url('worker/my-services.php')) ?>"><?= kb_icon('wrench', 'ico ico-sm') ?><span>Manage Services</span></a>
      <a href="<?= kb_e(kb_url('worker/contact-requests.php')) ?>"><?= kb_icon('message', 'ico ico-sm') ?><span>Contact Requests</span></a>
      <a href="<?= kb_e(kb_url('worker/requests.php')) ?>"><?= kb_icon('briefcase', 'ico ico-sm') ?><span>Job Requests</span></a>
      <a href="<?= kb_e(kb_url('worker-details.php?id=' . $workerId)) ?>"><?= kb_icon('external', 'ico ico-sm') ?><span>Public Profile</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <div class="card card-spaced">
        <h1 class="card-heading">Set or Edit Daily Availability</h1>
        <p class="hint">Select today or any future date to update your working status, hours, and wage. The wage entered for a date is your <strong>confirmed expectation for that day</strong>; your standard expected wage lives on the Manage Services page. Updating an existing date automatically replaces the previous entry.</p>

        <?php if (!empty($errors)): ?>
          <div class="alert alert-error" role="alert">
            <span class="alert-ico" aria-hidden="true"><?= kb_icon('alert', 'ico') ?></span>
            <div class="alert-body">
              <ul class="alert-list">
                <?php foreach ($errors as $er): ?><li><?= kb_e($er) ?></li><?php endforeach; ?>
              </ul>
            </div>
          </div>
        <?php endif; ?>

        <form id="availabilityForm" method="post" action="<?= kb_e(kb_url('worker/availability.php')) ?>">
          <?= kb_csrf_field() ?>
          <input type="hidden" name="action" value="upsert">
          <div class="form-grid-2">
            <div class="field">
              <label for="av_date">Date *</label>
              <input type="date" id="av_date" name="available_date" required min="<?= kb_e(kb_today()) ?>"
                     max="<?= kb_e(date('Y-m-d', strtotime('+180 days'))) ?>"
                     value="<?= kb_e($selectedDate) ?>">
            </div>
            <div class="field">
              <label for="av_status">Availability Status *</label>
              <?php $curSt = $editingRec['status'] ?? 'available'; ?>
              <select id="av_status" name="status" required>
                <option value="available" <?= $curSt === 'available' ? 'selected' : '' ?>>Available</option>
                <option value="partial" <?= $curSt === 'partial' ? 'selected' : '' ?>>Partially Available</option>
                <option value="not_available" <?= $curSt === 'not_available' ? 'selected' : '' ?>>Not Available</option>
              </select>
            </div>
            <div class="field">
              <label for="av_start">Start Time</label>
              <input type="time" id="av_start" name="start_time" value="<?= kb_e($editingRec && $editingRec['start_time'] ? substr($editingRec['start_time'], 0, 5) : '09:00') ?>">
            </div>
            <div class="field">
              <label for="av_end">End Time</label>
              <input type="time" id="av_end" name="end_time" value="<?= kb_e($editingRec && $editingRec['end_time'] ? substr($editingRec['end_time'], 0, 5) : '17:00') ?>">
            </div>
            <div class="field">
              <label for="av_wage">Wage expected for this date (₹)</label>
              <input type="number" id="av_wage" name="daily_wage" min="50" max="100000" step="10"
                     value="<?= kb_e((string)($editingRec['daily_wage'] ?? $worker['daily_wage'] ?? '')) ?>">
            </div>
            <div class="field">
              <label for="av_note">Optional Note</label>
              <input type="text" id="av_note" name="note" maxlength="250" placeholder="e.g. Available in Debra block"
                     value="<?= kb_e((string)($editingRec['note'] ?? '')) ?>">
            </div>
          </div>

          <div class="form-actions-top">
            <button type="submit" class="btn btn-primary">Save Availability</button>
            <?php if ($editingRec): ?>
              <span class="hint">Last updated for <?= kb_e(kb_format_date($selectedDate)) ?>: <?= kb_e(kb_format_datetime($editingRec['updated_at'])) ?></span>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <!-- 14-day quick calendar -->
      <div class="card card-spaced">
        <h2 class="card-heading">Next 14 Days Quick Calendar (Click Any Day to Edit)</h2>
        <div class="avail-calendar">
          <?php for ($d = 0; $d < 14; $d++):
              $iso = date('Y-m-d', strtotime("+{$d} days"));
              $r = $byDate[$iso] ?? null;
              $st = $r['status'] ?? 'unconfirmed';
              $cls = in_array($st, ['available', 'partial', 'not_available'], true) ? $st : '';
              $lbl = match ($st) {
                  'available' => 'Available',
                  'partial' => 'Partial',
                  'not_available' => 'Unavailable',
                  default => 'Unconfirmed',
              };
          ?>
            <a class="avail-day avail-day-link <?= kb_e($cls) ?>"
               href="<?= kb_e(kb_url('worker/availability.php?edit_date=' . $iso)) ?>">
              <strong><?= kb_e(date('D, d M', strtotime($iso))) ?></strong>
              <div class="avail-day-status"><?= kb_e($lbl) ?></div>
              <?php if ($r && $r['start_time'] && $r['end_time'] && $st !== 'not_available'): ?>
                <div class="hint"><?= kb_e(substr($r['start_time'], 0, 5)) ?>–<?= kb_e(substr($r['end_time'], 0, 5)) ?></div>
              <?php endif; ?>
            </a>
          <?php endfor; ?>
        </div>
      </div>

      <!-- Upcoming Scheduled Dates Table -->
      <div class="card">
        <h2 class="card-heading">Scheduled Availability Entries</h2>
        <?php if (empty($upcomingRows)): ?>
          <p class="hint no-margin">You have no scheduled availability entries from today onwards. Dates without an entry default to unconfirmed.</p>
        <?php else: ?>
          <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable table">
            <table>
              <thead>
                <tr><th>Date</th><th>Status</th><th>Hours</th><th>Daily Wage</th><th>Note</th><th>Last Updated</th><th>Actions</th></tr>
              </thead>
              <tbody>
                <?php foreach ($upcomingRows as $row): ?>
                  <tr>
                    <td><strong><?= kb_e(kb_format_date($row['available_date'])) ?></strong></td>
                    <td>
                      <?php if ($row['status'] === 'available'): ?><span class="avail-ok">Available</span>
                      <?php elseif ($row['status'] === 'partial'): ?><span class="avail-warn">Partial</span>
                      <?php else: ?><span class="avail-muted">Not Available</span><?php endif; ?>
                    </td>
                    <td>
                      <?= ($row['status'] !== 'not_available' && $row['start_time'] && $row['end_time'])
                          ? kb_e(substr($row['start_time'], 0, 5) . ' – ' . substr($row['end_time'], 0, 5))
                          : '&mdash;' ?>
                    </td>
                    <td><?= kb_e(kb_format_wage($row['daily_wage'])) ?></td>
                    <td><?= kb_e((string)($row['note'] ?? '—')) ?></td>
                    <td><?= kb_e(kb_format_datetime($row['updated_at'])) ?></td>
                    <td class="cell-nowrap">
                      <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker/availability.php?edit_date=' . $row['available_date'])) ?>">Edit</a>
                      <form method="post" action="<?= kb_e(kb_url('worker/availability.php')) ?>" class="inline-form">
                        <?= kb_csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="availability_id" value="<?= (int)$row['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete availability for <?= kb_e(kb_format_date($row['available_date'])) ?>?">Delete</button>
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
