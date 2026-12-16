<?php
/**
 * KaajBondhu - Normal User Dashboard (user/dashboard.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['user']);

$user = kb_current_user();
$userId = (int)$user['id'];
$pdo = kb_pdo();

$savedStmt = $pdo->prepare(
    'SELECT sw.created_at AS saved_at, w.id AS worker_id, u.name AS worker_name, c.category_name, w.village, w.district, w.daily_wage, w.is_demo
     FROM saved_workers sw
     JOIN workers w ON w.id = sw.worker_id
     JOIN users u ON u.id = w.user_id
     LEFT JOIN categories c ON c.id = w.category_id
     WHERE sw.user_id = ?
     ORDER BY sw.created_at DESC LIMIT 4'
);
$savedStmt->execute([$userId]);
$savedWorkers = $savedStmt->fetchAll();

$searchStmt = $pdo->prepare('SELECT * FROM search_history WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
$searchStmt->execute([$userId]);
$recentSearches = $searchStmt->fetchAll();

$convStmt = $pdo->prepare('SELECT * FROM ai_conversations WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
$convStmt->execute([$userId]);
$aiConvs = $convStmt->fetchAll();

$contactStmt = $pdo->prepare(
    'SELECT cr.*, u.name AS worker_name, c.category_name
     FROM contact_requests cr
     JOIN workers w ON w.id = cr.worker_id
     JOIN users u ON u.id = w.user_id
     LEFT JOIN categories c ON c.id = w.category_id
     WHERE cr.user_id = ?
     ORDER BY cr.created_at DESC LIMIT 5'
);
$contactStmt->execute([$userId]);
$contacts = $contactStmt->fetchAll();

$savedTotalStmt = $pdo->prepare('SELECT COUNT(*) FROM saved_workers WHERE user_id = ?');
$savedTotalStmt->execute([$userId]);
$savedTotal = (int)$savedTotalStmt->fetchColumn();

$convTotalStmt = $pdo->prepare('SELECT COUNT(*) FROM ai_conversations WHERE user_id = ?');
$convTotalStmt->execute([$userId]);
$convTotal = (int)$convTotalStmt->fetchColumn();

$contactTotalStmt = $pdo->prepare('SELECT COUNT(*) FROM contact_requests WHERE user_id = ?');
$contactTotalStmt->execute([$userId]);
$contactTotal = (int)$contactTotalStmt->fetchColumn();

$isFirstRun = $savedTotal === 0 && count($recentSearches) === 0 && count($aiConvs) === 0 && $contactTotal === 0;
$profileFilled = 1 + 1 + (trim((string)($user['email'] ?? '')) !== '' ? 1 : 0); // name + mobile always present at signup; email optional
$profileTotal = 3;
$profileComplete = $profileFilled >= $profileTotal;

$pageTitle = 'My Dashboard';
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
      <a class="active" href="<?= kb_e(kb_url('user/dashboard.php')) ?>"><?= kb_icon('home', 'ico ico-sm') ?><span>Overview</span></a>
      <a href="<?= kb_e(kb_url('user/saved-workers.php')) ?>"><?= kb_icon('heart', 'ico ico-sm') ?><span>Saved Workers (<?= $savedTotal ?>)</span></a>
      <a href="<?= kb_e(kb_url('user/history.php')) ?>"><?= kb_icon('history', 'ico ico-sm') ?><span>AI &amp; Search History</span></a>
      <a href="<?= kb_e(kb_url('user/contact-history.php')) ?>"><?= kb_icon('message', 'ico ico-sm') ?><span>Contact History (<?= $contactTotal ?>)</span></a>
      <a href="<?= kb_e(kb_url('user/profile.php')) ?>"><?= kb_icon('settings', 'ico ico-sm') ?><span>Account Settings</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <div class="dash-welcome">
        <div class="dash-welcome-copy">
          <h1>Hello, <?= kb_e($user['name']) ?>!</h1>
          <p>Mobile: +91 <?= kb_e($user['mobile']) ?><?= !empty($user['email']) ? ' &middot; ' . kb_e($user['email']) : '' ?></p>
        </div>
        <div class="btn-group">
          <a class="btn btn-accent btn-sm" href="<?= kb_e(kb_url('ai-assistant.php')) ?>"><?= kb_icon('sparkles', 'ico ico-xs') ?><span>Ask AI</span></a>
          <a class="btn btn-hero-secondary btn-sm" href="<?= kb_e(kb_url('find-worker.php')) ?>"><?= kb_icon('search', 'ico ico-xs') ?><span>Find Workers</span></a>
        </div>
      </div>

      <?php if ($isFirstRun): ?>
        <div class="card">
          <div class="panel-head"><h2>Getting Started</h2></div>
          <ul class="dash-list">
            <li class="dash-list-row">
              <div><strong>1. Describe a household problem</strong><div class="hint">Get safe initial steps from the AI Assistant.</div></div>
              <a class="btn btn-accent btn-sm" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">Ask AI</a>
            </li>
            <li class="dash-list-row">
              <div><strong>2. Find a local skilled worker</strong><div class="hint">Search by trade, village, town or PIN code.</div></div>
              <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('find-worker.php')) ?>">Find Workers</a>
            </li>
            <li class="dash-list-row">
              <div><strong>3. Save workers you trust</strong><div class="hint">Saved profiles stay here for later.</div></div>
              <span class="hint">Use the Save button on any profile</span>
            </li>
          </ul>
        </div>
      <?php endif; ?>

      <?php if (!$profileComplete): ?>
        <div class="card">
          <div class="panel-head"><h2>Complete Your Profile</h2></div>
          <p class="hint">Profile details: <strong><?= (int)$profileFilled ?> of <?= (int)$profileTotal ?></strong> complete — add an email address so account recovery and notifications can reach you.</p>
          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('user/profile.php')) ?>">Account Settings</a>
        </div>
      <?php endif; ?>

      <div class="stat-grid">
        <div class="stat"><div class="stat-ico" aria-hidden="true"><?= kb_icon('heart', 'ico') ?></div><div class="num"><?= $savedTotal ?></div><div class="lbl">Saved Workers</div></div>
        <div class="stat"><div class="stat-ico" aria-hidden="true"><?= kb_icon('search', 'ico') ?></div><div class="num"><?= count($recentSearches) ?></div><div class="lbl">Recent Searches</div></div>
        <div class="stat"><div class="stat-ico" aria-hidden="true"><?= kb_icon('sparkles', 'ico') ?></div><div class="num"><?= $convTotal ?></div><div class="lbl">AI Conversations</div></div>
        <div class="stat"><div class="stat-ico" aria-hidden="true"><?= kb_icon('message', 'ico') ?></div><div class="num"><?= $contactTotal ?></div><div class="lbl">Requests Sent</div></div>
      </div>

      <div class="grid grid-2 dash-grid-gap">
        <!-- Saved Workers -->
        <div class="card">
          <div class="panel-head">
            <h2>Saved Workers</h2>
            <a href="<?= kb_e(kb_url('user/saved-workers.php')) ?>">View All</a>
          </div>
          <?php if (empty($savedWorkers)): ?>
            <p class="hint no-margin">You have not saved any worker profiles yet. <a href="<?= kb_e(kb_url('find-worker.php')) ?>">Find workers</a> and use Save on a profile you trust.</p>
          <?php else: ?>
            <ul class="dash-list">
              <?php foreach ($savedWorkers as $sw): ?>
                <li class="dash-list-row">
                  <div>
                    <strong><?= kb_e($sw['worker_name']) ?></strong>
                    <?php if (!empty($sw['is_demo'])): ?><span class="badge badge-demo">Demo</span><?php endif; ?>
                    <div class="hint"><?= kb_e($sw['category_name'] ?? 'Service') ?> &middot; <?= kb_e(kb_format_wage($sw['daily_wage'])) ?></div>
                  </div>
                  <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('worker-details.php?id=' . (int)$sw['worker_id'])) ?>">View</a>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>

        <!-- Recent Searches -->
        <div class="card">
          <div class="panel-head">
            <h2>Recent Worker Searches</h2>
            <a href="<?= kb_e(kb_url('user/history.php')) ?>">History</a>
          </div>
          <?php if (empty($recentSearches)): ?>
            <p class="hint no-margin">Your recent searches on Find Workers will appear here.</p>
          <?php else: ?>
            <ul class="dash-list">
              <?php foreach ($recentSearches as $rs): ?>
                <li class="dash-list-row">
                  <span class="dash-list-text"><?= kb_e($rs['query_summary']) ?></span>
                  <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('find-worker.php?' . $rs['query_string'])) ?>">Run</a>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>

      <div class="grid grid-2">
        <!-- Previous AI Conversations -->
        <div class="card">
          <div class="panel-head">
            <h2>Previous AI Conversations</h2>
            <a href="<?= kb_e(kb_url('user/history.php')) ?>">View All</a>
          </div>
          <?php if (empty($aiConvs)): ?>
            <p class="hint no-margin">No AI conversations yet. <a href="<?= kb_e(kb_url('ai-assistant.php')) ?>">Ask the AI Assistant</a> about a household issue.</p>
          <?php else: ?>
            <ul class="dash-list">
              <?php foreach ($aiConvs as $cv): ?>
                <li class="dash-list-item">
                  <a href="<?= kb_e(kb_url('user/history.php?conv=' . (int)$cv['id'])) ?>"><strong><?= kb_e($cv['title'] ?: 'Conversation #' . (int)$cv['id']) ?></strong></a>
                  <div class="hint"><?= kb_e(kb_format_datetime($cv['created_at'])) ?></div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>

        <!-- Contact History & Account Settings -->
        <div class="card">
          <div class="panel-head">
            <h2>Recent Contact Requests</h2>
            <a href="<?= kb_e(kb_url('user/contact-history.php')) ?>">View All</a>
          </div>
          <?php if (empty($contacts)): ?>
            <p class="hint">You have not sent any worker contact requests yet. <a href="<?= kb_e(kb_url('find-worker.php')) ?>">Browse workers</a> to get started.</p>
          <?php else: ?>
            <ul class="dash-list dash-list-spaced">
              <?php foreach ($contacts as $ct): ?>
                <li class="dash-list-row">
                  <div>
                    <strong><?= kb_e($ct['worker_name']) ?></strong> (<?= kb_e($ct['category_name'] ?? 'Worker') ?>)
                    <div class="hint"><?= kb_e(kb_format_datetime($ct['created_at'])) ?></div>
                  </div>
                  <span class="badge badge-pending"><?= kb_e(ucfirst($ct['status'])) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('user/profile.php')) ?>">Account Settings &amp; Password</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
