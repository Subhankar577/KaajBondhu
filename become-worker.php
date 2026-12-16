<?php
/**
 * KaajBondhu - Become a Worker Registration Page (become-worker.php)
 * Never auto-verifies newly registered workers; sets verification_status = 'pending'.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if (kb_is_logged_in()) {
    kb_redirect(kb_dashboard_url_for_role(kb_user_role()));
}

$categories = kb_get_categories(true);
$errors = [];
$old = [
    'name' => '', 'mobile' => '', 'email' => '', 'category_id' => '', 'other_category' => '',
    'village' => '', 'post_office' => '', 'pin_code' => '', 'block' => kb_setting('pilot_location', 'Debra'),
    'town' => '', 'district' => kb_setting('pilot_district', KB_PILOT_DISTRICT),
    'state' => kb_setting('pilot_state', KB_PILOT_STATE),
    'experience' => '0', 'daily_wage' => '', 'skills' => '', 'description' => '',
    'contact_visibility' => 'request_only',
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    foreach ($old as $k => $_) {
        if (isset($_POST[$k])) $old[$k] = trim((string)$_POST[$k]);
    }
    $password = (string)($_POST['password'] ?? '');

    if (mb_strlen(kb_clean($old['name'], 120)) < 2) $errors[] = 'Please enter your full name.';
    if (!kb_valid_indian_mobile($old['mobile'])) $errors[] = 'Please enter a valid 10-digit Indian mobile number.';
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    $errors = array_merge($errors, kb_valid_password($password));

    $catId = ctype_digit($old['category_id']) ? (int)$old['category_id'] : 0;
    $catRow = $catId > 0 ? kb_category_by_id($catId) : null;
    if (!$catRow) $errors[] = 'Please select your professional category.';
    if ($catRow && $catRow['slug'] === 'other' && kb_clean($old['other_category'], 120) === '') {
        $errors[] = 'Please specify your work under Other Category.';
    }
    if ($old['village'] === '' && $old['town'] === '') $errors[] = 'Please enter your village or town.';
    if (!kb_valid_pin($old['pin_code'])) $errors[] = 'Please enter a valid 6-digit PIN code.';
    if ($old['district'] === '') $errors[] = 'District is required.';
    if ($old['state'] === '') $errors[] = 'State is required.';
    if (!is_numeric($old['daily_wage']) || (float)$old['daily_wage'] <= 0 || (float)$old['daily_wage'] > 100000) {
        $errors[] = 'Please enter a valid expected daily wage in INR.';
    }

    $mobileNorm = kb_normalize_mobile($old['mobile']);
    $emailNorm = $old['email'] !== '' ? strtolower($old['email']) : null;

    if (empty($errors)) {
        $pdo = kb_pdo();
        $chk = $pdo->prepare('SELECT id FROM users WHERE mobile = ? OR (email IS NOT NULL AND email = ?) LIMIT 1');
        $chk->execute([$mobileNorm, $emailNorm ?? '']);
        if ($chk->fetch()) {
            $errors[] = 'An account with this mobile number or email already exists. Please log in instead.';
        }
    }

    $photoFile = null;
    if (empty($errors) && !empty($_FILES['profile_photo']) && ($_FILES['profile_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        [$ok, $err, $safeName] = kb_validate_image_upload($_FILES['profile_photo'], __DIR__ . '/uploads/worker-photos');
        if (!$ok) {
            $errors[] = $err;
        } else {
            $photoFile = $safeName;
        }
    }

    if (empty($errors)) {
        $pdo = kb_pdo();
        try {
            $pdo->beginTransaction();
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insU = $pdo->prepare('INSERT INTO users (name, mobile, email, password_hash, role, status) VALUES (?, ?, ?, ?, \'worker\', \'active\')');
            $insU->execute([kb_clean($old['name'], 120), $mobileNorm, $emailNorm, $hash]);
            $userId = (int)$pdo->lastInsertId();

            $vis = in_array($old['contact_visibility'], ['public', 'request_only', 'hidden'], true) ? $old['contact_visibility'] : 'request_only';
            $exp = max(0, min(70, (int)$old['experience']));

            $insW = $pdo->prepare(
                'INSERT INTO workers
                 (user_id, category_id, other_category, profile_photo, village, post_office, pin_code, block, town, district, state, country,
                  experience, daily_wage, skills, description, verification_status, contact_visibility, is_demo)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'India\', ?, ?, ?, ?, \'pending\', ?, 0)'
            );
            $insW->execute([
                $userId, $catId,
                $old['other_category'] !== '' ? kb_clean($old['other_category'], 120) : null,
                $photoFile,
                $old['village'] !== '' ? kb_clean($old['village'], 120) : null,
                $old['post_office'] !== '' ? kb_clean($old['post_office'], 120) : null,
                $old['pin_code'],
                $old['block'] !== '' ? kb_clean($old['block'], 120) : null,
                $old['town'] !== '' ? kb_clean($old['town'], 120) : null,
                kb_clean($old['district'], 120),
                kb_clean($old['state'], 120),
                $exp,
                (float)$old['daily_wage'],
                $old['skills'] !== '' ? kb_clean($old['skills'], 1000) : null,
                $old['description'] !== '' ? kb_clean($old['description'], 2000) : null,
                $vis,
            ]);
            $pdo->commit();

            kb_login_user(['id' => $userId, 'role' => 'worker']);
            kb_flash('success', 'Welcome to KaajBondhu! Your worker profile is pending administrator verification. Update your daily availability below so local residents can find you.');
            kb_redirect('worker/dashboard.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('[KaajBondhu BecomeWorker] ' . $e->getMessage());
            $errors[] = 'Registration could not be saved due to a server error. Please try again.';
        }
    }
}

$pageTitle = 'Become a Worker';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-banner">
  <div class="container">
    <span class="eyebrow">Free Worker Listing</span>
    <h1>Register as a Local Worker</h1>
    <p class="hint page-subtitle">Showcase your trade, set your expected daily wage, control your phone privacy, and publish daily availability. New profiles remain <strong>Pending Verification</strong> until reviewed by an administrator.</p>
  </div>
</section>

<section class="section section-compact-top">
  <div class="container">
    <div class="onboard-layout">
      <div class="form-card onboard-form">
        <ol class="onboard-stepper" aria-label="Registration sections">
          <li><span>1</span>Account</li>
          <li><span>2</span>Trade</li>
          <li><span>3</span>Location</li>
          <li><span>4</span>Rates &amp; Privacy</li>
        </ol>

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

        <form method="post" action="<?= kb_e(kb_url('become-worker.php')) ?>" enctype="multipart/form-data" data-submit-once="true">
          <?= kb_csrf_field() ?>

          <fieldset class="form-section">
            <legend>1. Account Details</legend>
            <div class="form-grid-2">
              <div class="field">
                <label for="w_name">Full Name *</label>
                <input type="text" id="w_name" name="name" required maxlength="120" value="<?= kb_e($old['name']) ?>">
              </div>
              <div class="field">
                <label for="w_mobile">Mobile Number (10-digit Indian) *</label>
                <input type="tel" id="w_mobile" name="mobile" required maxlength="14" inputmode="numeric" placeholder="98XXXXXXXX" value="<?= kb_e($old['mobile']) ?>">
              </div>
              <div class="field">
                <label for="w_email">Email Address (Optional)</label>
                <input type="email" id="w_email" name="email" maxlength="190" value="<?= kb_e($old['email']) ?>">
              </div>
              <div class="field">
                <label for="w_pass">Password * (min 8 chars, letter + number)</label>
                <div class="pw-wrap">
                  <input type="password" id="w_pass" name="password" required minlength="8" autocomplete="new-password">
                  <button type="button" class="pw-toggle" data-pw-toggle="w_pass" aria-label="Show password" aria-pressed="false">
                    <?= kb_icon('eye', 'ico ico-sm') ?>
                  </button>
                </div>
              </div>
            </div>
          </fieldset>

          <fieldset class="form-section">
            <legend>2. Trade &amp; Experience</legend>
            <div class="form-grid-2">
              <div class="field">
                <label for="w_cat">Professional Category *</label>
                <select id="w_cat" name="category_id" required>
                  <option value="">Select category…</option>
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= (string)$cat['id'] === $old['category_id'] ? 'selected' : '' ?>>
                      <?= kb_e($cat['category_name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field">
                <label for="w_other">Other Category (if Other Services)</label>
                <input type="text" id="w_other" name="other_category" maxlength="120" value="<?= kb_e($old['other_category']) ?>" placeholder="e.g. Borewell Technician">
              </div>
              <div class="field">
                <label for="w_exp">Experience (Years) *</label>
                <input type="number" id="w_exp" name="experience" required min="0" max="70" value="<?= kb_e($old['experience']) ?>">
              </div>
              <div class="field">
                <label for="w_photo">Profile Photograph (JPG/PNG/WebP · max 2 MB)</label>
                <input type="file" id="w_photo" name="profile_photo" accept="image/jpeg,image/png,image/webp">
              </div>
              <div class="field full">
                <label for="w_skills">Skills (comma-separated)</label>
                <input type="text" id="w_skills" name="skills" maxlength="1000" placeholder="e.g. Tap repair, PVC pipe fitting, water motor fitting" value="<?= kb_e($old['skills']) ?>">
              </div>
              <div class="field full">
                <label for="w_desc">Short Description</label>
                <textarea id="w_desc" name="description" rows="3" maxlength="2000" placeholder="Tell local residents about your work experience and service area…"><?= kb_e($old['description']) ?></textarea>
              </div>
            </div>
          </fieldset>

          <fieldset class="form-section">
            <legend>3. Service Location</legend>
            <div class="form-grid-2">
              <div class="field">
                <label for="w_village">Village *</label>
                <input type="text" id="w_village" name="village" maxlength="120" value="<?= kb_e($old['village']) ?>" placeholder="Village name">
              </div>
              <div class="field">
                <label for="w_po">Post Office</label>
                <input type="text" id="w_po" name="post_office" maxlength="120" value="<?= kb_e($old['post_office']) ?>">
              </div>
              <div class="field">
                <label for="w_pin">PIN Code *</label>
                <input type="text" id="w_pin" name="pin_code" required maxlength="6" inputmode="numeric" placeholder="721126" value="<?= kb_e($old['pin_code']) ?>">
              </div>
              <div class="field">
                <label for="w_block">Block</label>
                <input type="text" id="w_block" name="block" maxlength="120" value="<?= kb_e($old['block']) ?>">
              </div>
              <div class="field">
                <label for="w_town">Nearest Town (Optional)</label>
                <input type="text" id="w_town" name="town" maxlength="120" value="<?= kb_e($old['town']) ?>">
              </div>
              <div class="field">
                <label for="w_dist">District *</label>
                <input type="text" id="w_dist" name="district" required maxlength="120" value="<?= kb_e($old['district']) ?>">
              </div>
              <div class="field full">
                <label for="w_state">State *</label>
                <input type="text" id="w_state" name="state" required maxlength="120" value="<?= kb_e($old['state']) ?>">
              </div>
            </div>
          </fieldset>

          <fieldset class="form-section">
            <legend>4. Wage &amp; Contact Privacy</legend>
            <div class="form-grid-2">
              <div class="field">
                <label for="w_wage">Expected Daily Wage (₹ INR) *</label>
                <input type="number" id="w_wage" name="daily_wage" required min="50" max="100000" step="10" placeholder="e.g. 550" value="<?= kb_e($old['daily_wage']) ?>">
              </div>
              <div class="field">
                <label for="w_vis">Contact Privacy Preference *</label>
                <select id="w_vis" name="contact_visibility">
                  <option value="request_only" <?= $old['contact_visibility'] === 'request_only' ? 'selected' : '' ?>>Contact Request Only (Recommended)</option>
                  <option value="public" <?= $old['contact_visibility'] === 'public' ? 'selected' : '' ?>>Show Direct Call &amp; WhatsApp</option>
                  <option value="hidden" <?= $old['contact_visibility'] === 'hidden' ? 'selected' : '' ?>>Hidden (Pause new requests)</option>
                </select>
              </div>
            </div>
          </fieldset>

          <button type="submit" class="btn btn-primary btn-block btn-lg">Create Worker Account</button>

          <p class="hint form-foot-note">
            Already have an account? <a href="<?= kb_e(kb_url('login.php')) ?>">Log in here</a> &middot; Looking to hire instead? <a href="<?= kb_e(kb_url('register.php')) ?>">Register as a Resident</a>
          </p>
        </form>
      </div>

      <aside class="onboard-aside" aria-label="Benefits of registering as a worker">
        <div class="onboard-art-card">
          <img src="<?= kb_e(kb_url('assets/images/worker-onboard.jpg')) ?>"
               width="720" height="894"
               loading="lazy"
               decoding="async"
               alt="Confident local tradesperson holding tools and a mobile phone">
          <div class="onboard-art-body">
            <h2>Grow your local work directly</h2>
            <ul class="onboard-perks">
              <li><?= kb_icon('check-circle', 'ico ico-sm') ?><span>100% free profile with zero commission</span></li>
              <li><?= kb_icon('calendar', 'ico ico-sm') ?><span>Update availability date by date in seconds</span></li>
              <li><?= kb_icon('lock', 'ico ico-sm') ?><span>You control whether your phone number is public</span></li>
              <li><?= kb_icon('shield', 'ico ico-sm') ?><span>Earn an Admin Verified badge after review</span></li>
            </ul>
          </div>
        </div>
      </aside>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
