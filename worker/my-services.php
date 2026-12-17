<?php
/**
 * KaajBondhu - Worker Services & Wage Settings (worker/my-services.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['worker']);

$user = kb_current_user();
$userId = (int)$user['id'];
$worker = kb_get_worker_by_user_id($userId);
if (!$worker) {
    http_response_code(500);
    exit('Worker profile missing.');
}

$categories = kb_get_categories(true);
$errors = [];
$workerId = (int)$worker['id'];
$services = kb_worker_services($workerId);
$primaryService = null;
$additionalServices = [];
foreach ($services as $s) {
    if ((int)$s['is_primary'] === 1) $primaryService = $s;
    else $additionalServices[] = $s;
}
if ($primaryService === null && (int)($worker['category_id'] ?? 0) > 0) {
    $primaryService = ['category_id' => (int)$worker['category_id'], 'category_name' => $worker['category_name'] ?? 'Primary', 'other_label' => $worker['other_category'] ?? null];
}
$serviceAreas = kb_worker_service_areas($workerId);
$serviceAreaLabels = kb_service_area_labels($serviceAreas);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    $catId = isset($_POST['category_id']) && ctype_digit((string)$_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    $otherCategory = kb_clean((string)($_POST['other_category'] ?? ''), 120);
    $dailyWage = isset($_POST['daily_wage']) && is_numeric($_POST['daily_wage']) ? (float)$_POST['daily_wage'] : 0;
    $experience = isset($_POST['experience']) && is_numeric($_POST['experience']) ? max(0, min(70, (int)$_POST['experience'])) : 0;
    $skills = kb_clean((string)($_POST['skills'] ?? ''), 1000);
    $description = kb_clean((string)($_POST['description'] ?? ''), 2000);
    $visibility = in_array(($_POST['contact_visibility'] ?? 'request_only'), ['public', 'request_only', 'hidden'], true)
        ? $_POST['contact_visibility']
        : 'request_only';

    $catRow = $catId > 0 ? kb_category_by_id($catId) : null;
    if (!$catRow) $errors[] = 'Please select a valid category.';
    if ($catRow && $catRow['slug'] === 'other' && $otherCategory === '') $errors[] = 'Please describe your service under Other Category.';
    if ($dailyWage <= 0 || $dailyWage > 100000) $errors[] = 'Please enter a valid expected daily wage.';

    if (empty($errors)) {
        $oldCatId = (int)($worker['category_id'] ?? 0);
        kb_pdo()->prepare(
            'UPDATE workers SET category_id = ?, other_category = ?, daily_wage = ?, experience = ?, skills = ?, description = ?, contact_visibility = ? WHERE user_id = ?'
        )->execute([
            $catId,
            $otherCategory !== '' ? $otherCategory : null,
            $dailyWage,
            $experience,
            $skills !== '' ? $skills : null,
            $description !== '' ? $description : null,
            $visibility,
            $userId,
        ]);
        kb_sync_worker_primary_service($workerId, $catId, ($catRow && $catRow['slug'] === 'other') ? $otherCategory : null);
        // Phase 6: primary-trade change after verification -> recheck queue flag,
        // same rule as worker/profile.php (review Minor #3). Status STAYS verified.
        if ((string)($worker['verification_status'] ?? '') === 'verified' && $oldCatId !== $catId) {
            kb_pdo()->prepare('UPDATE workers SET recheck_flag = 1 WHERE id = ? AND recheck_flag = 0')
                ->execute([$workerId]);
        }
        kb_flash('success', 'Services, wage, and privacy settings updated.');
        kb_redirect('worker/my-services.php');
    }
}

$pageTitle = 'Manage My Services';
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
      <a class="active" href="<?= kb_e(kb_url('worker/my-services.php')) ?>"><?= kb_icon('wrench', 'ico ico-sm') ?><span>Manage Services</span></a>
      <a href="<?= kb_e(kb_url('worker/contact-requests.php')) ?>"><?= kb_icon('message', 'ico ico-sm') ?><span>Contact Requests</span></a>
      <a href="<?= kb_e(kb_url('worker/requests.php')) ?>"><?= kb_icon('briefcase', 'ico ico-sm') ?><span>Job Requests</span></a>
      <a href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$worker['id'])) ?>"><?= kb_icon('external', 'ico ico-sm') ?><span>Public Profile</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <div class="card">
        <h1 class="card-heading">Manage Services &amp; Privacy</h1>
        <p class="hint">Keep your primary work category, skills list, expected daily wage, and contact privacy accurate so matching works reliably.</p>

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

        <form method="post" action="<?= kb_e(kb_url('worker/my-services.php')) ?>" data-submit-once="true">
          <?= kb_csrf_field() ?>
          <div class="form-grid-2">
            <div class="field">
              <label for="ms_cat">Primary Service Category *</label>
              <select id="ms_cat" name="category_id" required>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int)$cat['id'] ?>" <?= (int)$cat['id'] === (int)$worker['category_id'] ? 'selected' : '' ?>>
                    <?= kb_e($cat['category_name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="ms_other">Other Category Specification</label>
              <input type="text" id="ms_other" name="other_category" maxlength="120" value="<?= kb_e((string)($worker['other_category'] ?? '')) ?>">
            </div>
            <div class="field">
              <label for="ms_wage">Standard Expected Daily Wage (₹) *</label>
              <input type="number" id="ms_wage" name="daily_wage" required min="50" max="100000" step="10" value="<?= kb_e((string)$worker['daily_wage']) ?>">
            </div>
            <div class="field">
              <label for="ms_exp">Years of Experience *</label>
              <input type="number" id="ms_exp" name="experience" required min="0" max="70" value="<?= (int)$worker['experience'] ?>">
            </div>
            <div class="field full">
              <label for="ms_vis">Contact Visibility &amp; Privacy *</label>
              <select id="ms_vis" name="contact_visibility">
                <option value="request_only" <?= $worker['contact_visibility'] === 'request_only' ? 'selected' : '' ?>>Contact Request Only &mdash; Do not show my phone number publicly</option>
                <option value="public" <?= $worker['contact_visibility'] === 'public' ? 'selected' : '' ?>>Public &mdash; Allow visitors to Call or WhatsApp me directly</option>
                <option value="hidden" <?= $worker['contact_visibility'] === 'hidden' ? 'selected' : '' ?>>Hidden &mdash; Pause incoming contact requests temporarily</option>
              </select>
            </div>
            <div class="field full">
              <label for="ms_skills">Detailed Skills (comma-separated)</label>
              <input type="text" id="ms_skills" name="skills" maxlength="1000" value="<?= kb_e((string)($worker['skills'] ?? '')) ?>">
            </div>
            <div class="field full">
              <label for="ms_desc">Service Description &amp; Coverage Area</label>
              <textarea id="ms_desc" name="description" rows="4" maxlength="2000"><?= kb_e((string)($worker['description'] ?? '')) ?></textarea>
            </div>
          </div>
          <div class="form-actions-top">
            <button type="submit" class="btn btn-primary">Save Service Settings</button>
          </div>
        </form>
      </div>

      <!-- Phase 3.1: Additional services (multiple rows, validated against real categories) -->
      <div class="card card-spaced" id="services-card">
        <h2 class="card-heading">Additional Services</h2>
        <p class="hint">
          Your <strong>primary category</strong> above is what search uses.
          <?php if ($primaryService): ?>
            Currently: <strong><?= kb_e($primaryService['category_name'] ?? 'Primary') ?><?= !empty($primaryService['other_label']) ? ' (' . kb_e($primaryService['other_label']) . ')' : '' ?></strong>.
          <?php endif; ?>
          Add the other services you also offer — visitors see them as chips on your public profile.
        </p>
        <div class="alert alert-error" id="svc-error" role="alert" hidden>
          <span class="alert-ico" aria-hidden="true"><?= kb_icon('alert', 'ico') ?></span>
          <div class="alert-body"></div>
        </div>
        <div id="svc-rows">
          <?php foreach ($additionalServices as $s): ?>
            <div class="form-grid-2 svc-row" data-cat="<?= (int)$s['category_id'] ?>" data-other="<?= kb_e((string)($s['other_label'] ?? '')) ?>"></div>
          <?php endforeach; ?>
        </div>
        <div class="form-actions-top">
          <button type="button" class="btn btn-ghost" id="svc-add">+ Add service</button>
          <button type="button" class="btn btn-primary" id="svc-save">Save Services</button>
        </div>
        <template id="svc-row-tpl">
          <div class="form-grid-2 svc-row">
            <div class="field">
              <label>Service Category *</label>
              <select class="svc-cat" aria-label="Service category" required>
                <?php foreach ($categories as $cat): ?>
                  <?php if ((int)$cat['id'] === (int)($worker['category_id'] ?? 0)) continue; ?>
                  <option value="<?= (int)$cat['id'] ?>"><?= kb_e($cat['category_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label>Other Services label <span class="hint">(only when category is Other Services)</span></label>
              <input type="text" class="svc-other" aria-label="Other services label" maxlength="120" placeholder="e.g. Bathroom fittings installation">
            </div>
            <div class="field full">
              <button type="button" class="btn btn-danger btn-sm svc-remove">Remove</button>
            </div>
          </div>
        </template>
      </div>

      <!-- Phase 3.2: Service areas (aggregated public labels only — never home address) -->
      <div class="card card-spaced" id="areas-card">
        <h2 class="card-heading">Service Areas</h2>
        <p class="hint">
          List the areas you travel to for work. Your public profile shows only these
          aggregated labels (e.g. &ldquo;Debra block&rdquo;, &ldquo;PIN 721124 + 5 km&rdquo;) —
          your home address and exact location are never shown.
        </p>
        <div class="alert alert-error" id="area-error" role="alert" hidden>
          <span class="alert-ico" aria-hidden="true"><?= kb_icon('alert', 'ico') ?></span>
          <div class="alert-body"></div>
        </div>
        <div id="area-rows">
          <?php foreach ($serviceAreas as $a): ?>
            <div class="form-grid-2 area-row" data-type="<?= kb_e((string)$a['area_type']) ?>" data-value="<?= kb_e((string)$a['value']) ?>" data-radius="<?= $a['radius_km'] !== null ? (int)$a['radius_km'] : '' ?>"></div>
          <?php endforeach; ?>
        </div>
        <?php if ($serviceAreaLabels): ?>
          <p class="hint">Public preview: <strong><?= kb_e(implode(' · ', $serviceAreaLabels)) ?></strong></p>
        <?php endif; ?>
        <div class="form-actions-top">
          <button type="button" class="btn btn-ghost" id="area-add">+ Add area</button>
          <button type="button" class="btn btn-primary" id="area-save">Save Areas</button>
        </div>
        <template id="area-row-tpl">
          <div class="form-grid-2 area-row">
            <div class="field">
              <label>Area Type *</label>
              <select class="area-type" aria-label="Area type" required>
                <option value="village">Village</option>
                <option value="town">Town</option>
                <option value="block">Block</option>
                <option value="district">District</option>
                <option value="pin">PIN code</option>
              </select>
            </div>
            <div class="field">
              <label>Area name / PIN *</label>
              <input type="text" class="area-value" aria-label="Area name or PIN" maxlength="120" placeholder="e.g. Debra or 721124" required>
            </div>
            <div class="field">
              <label>Radius (km) <span class="hint">optional, 1–50</span></label>
              <input type="number" class="area-radius" aria-label="Radius in kilometres" min="1" max="50" step="1" placeholder="—">
            </div>
            <div class="field">
              <label>&nbsp;</label>
              <button type="button" class="btn btn-danger btn-sm area-remove">Remove</button>
            </div>
          </div>
        </template>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  'use strict';
  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';

  function showError(boxId, msg) {
    var box = document.getElementById(boxId);
    if (!box) return;
    if (msg) { box.hidden = false; box.querySelector('.alert-body').textContent = msg; }
    else { box.hidden = true; box.querySelector('.alert-body').textContent = ''; }
  }

  /* ---- Services rows ---- */
  var svcRows = document.getElementById('svc-rows');
  var svcTpl = document.getElementById('svc-row-tpl');

  function buildSvcRow(data) {
    var node = svcTpl.content.firstElementChild.cloneNode(true);
    if (data && data.cat) {
      var sel = node.querySelector('.svc-cat');
      var opt = sel ? Array.prototype.find.call(sel.options, function (o) { return o.value === String(data.cat); }) : null;
      if (opt) sel.value = data.cat;
      var other = node.querySelector('.svc-other');
      if (other && data.other) other.value = data.other;
    }
    node.dataset.hydrated = '1';
    return node;
  }
  function hydrateSvcRows() {
    Array.prototype.slice.call(svcRows.querySelectorAll('.svc-row')).forEach(function (row) {
      if (row.dataset.hydrated) return;
      svcRows.replaceChild(buildSvcRow({ cat: row.dataset.cat, other: row.dataset.other }), row);
    });
  }
  hydrateSvcRows();

  document.getElementById('svc-add').addEventListener('click', function () {
    if (svcRows.querySelectorAll('.svc-row').length >= 10) { showError('svc-error', 'You can list at most 10 services.'); return; }
    svcRows.appendChild(buildSvcRow());
    hydrateSvcRows();
  });
  svcRows.addEventListener('click', function (e) {
    if (e.target.classList.contains('svc-remove')) {
      var row = e.target.closest('.svc-row');
      if (row) row.parentNode.removeChild(row);
    }
  });
  document.getElementById('svc-save').addEventListener('click', function () {
    showError('svc-error', '');
    var payload = [];
    Array.prototype.forEach.call(svcRows.querySelectorAll('.svc-row'), function (row) {
      var cat = row.querySelector('.svc-cat');
      var other = row.querySelector('.svc-other');
      payload.push({ category_id: cat ? cat.value : '0', other_label: other ? other.value : '' });
    });
    fetch('<?= kb_e(kb_url('api/update-services.php')) ?>', {
      method: 'POST',
      headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrf, 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'services=' + encodeURIComponent(JSON.stringify(payload)) + '&csrf_token=' + encodeURIComponent(csrf)
    }).then(function (r) { return r.json(); }).then(function (res) {
      if (res && res.success) { location.reload(); }
      else { showError('svc-error', (res && res.message) || 'Could not save services.'); }
    }).catch(function () { showError('svc-error', 'Network error — please try again.'); });
  });

  /* ---- Service area rows ---- */
  var areaRows = document.getElementById('area-rows');
  var areaTpl = document.getElementById('area-row-tpl');

  function buildAreaRow(data) {
    var node = areaTpl.content.firstElementChild.cloneNode(true);
    if (data) {
      var t = node.querySelector('.area-type');
      var v = node.querySelector('.area-value');
      var r = node.querySelector('.area-radius');
      if (t && data.type) t.value = data.type;
      if (v && data.value) v.value = data.value;
      if (r && data.radius !== undefined && data.radius !== null && data.radius !== '') r.value = data.radius;
    }
    node.dataset.hydrated = '1';
    return node;
  }
  function hydrateAreaRows() {
    Array.prototype.slice.call(areaRows.querySelectorAll('.area-row')).forEach(function (row) {
      if (row.dataset.hydrated) return;
      areaRows.replaceChild(buildAreaRow({ type: row.dataset.type, value: row.dataset.value, radius: row.dataset.radius }), row);
    });
  }
  hydrateAreaRows();

  document.getElementById('area-add').addEventListener('click', function () {
    if (areaRows.querySelectorAll('.area-row').length >= 8) { showError('area-error', 'You can list at most 8 service areas.'); return; }
    areaRows.appendChild(buildAreaRow());
    hydrateAreaRows();
  });
  areaRows.addEventListener('click', function (e) {
    if (e.target.classList.contains('area-remove')) {
      var row = e.target.closest('.area-row');
      if (row) row.parentNode.removeChild(row);
    }
  });
  document.getElementById('area-save').addEventListener('click', function () {
    showError('area-error', '');
    var payload = [];
    Array.prototype.forEach.call(areaRows.querySelectorAll('.area-row'), function (row) {
      var t = row.querySelector('.area-type');
      var v = row.querySelector('.area-value');
      var r = row.querySelector('.area-radius');
      payload.push({ area_type: t ? t.value : '', value: v ? v.value : '', radius_km: r && r.value !== '' ? r.value : null });
    });
    if (payload.length === 0) { showError('area-error', 'Add at least one area, or keep at least one row before saving.'); return; }
    fetch('<?= kb_e(kb_url('api/update-service-areas.php')) ?>', {
      method: 'POST',
      headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrf, 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'areas=' + encodeURIComponent(JSON.stringify(payload)) + '&csrf_token=' + encodeURIComponent(csrf)
    }).then(function (r) { return r.json(); }).then(function (res) {
      if (res && res.success) { location.reload(); }
      else { showError('area-error', (res && res.message) || 'Could not save service areas.'); }
    }).catch(function () { showError('area-error', 'Network error — please try again.'); });
  });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
