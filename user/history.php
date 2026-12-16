<?php
/**
 * KaajBondhu - User AI Conversations & Recent Search History (user/history.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
kb_require_role(['user']);

$user = kb_current_user();
$userId = (int)$user['id'];
$pdo = kb_pdo();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    kb_require_csrf();
    if (($_POST['action'] ?? '') === 'clear_searches') {
        $pdo->prepare('DELETE FROM search_history WHERE user_id = ?')->execute([$userId]);
        kb_flash('info', 'Search history cleared.');
        kb_redirect('user/history.php');
    }
}

$convStmt = $pdo->prepare('SELECT * FROM ai_conversations WHERE user_id = ? ORDER BY created_at DESC LIMIT 30');
$convStmt->execute([$userId]);
$conversations = $convStmt->fetchAll();

$selectedConvId = isset($_GET['conv']) && ctype_digit((string)$_GET['conv']) ? (int)$_GET['conv'] : 0;
if ($selectedConvId === 0 && !empty($conversations)) {
    $selectedConvId = (int)$conversations[0]['id'];
}

$messages = [];
if ($selectedConvId > 0) {
    $ownChk = $pdo->prepare('SELECT id FROM ai_conversations WHERE id = ? AND user_id = ? LIMIT 1');
    $ownChk->execute([$selectedConvId, $userId]);
    if ($ownChk->fetch()) {
        $mStmt = $pdo->prepare('SELECT * FROM ai_messages WHERE conversation_id = ? ORDER BY id ASC');
        $mStmt->execute([$selectedConvId]);
        $messages = $mStmt->fetchAll();
    }
}

$searchStmt = $pdo->prepare('SELECT * FROM search_history WHERE user_id = ? ORDER BY created_at DESC LIMIT 20');
$searchStmt->execute([$userId]);
$searches = $searchStmt->fetchAll();

$pageTitle = 'AI & Search History';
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
      <a class="active" href="<?= kb_e(kb_url('user/history.php')) ?>"><?= kb_icon('history', 'ico ico-sm') ?><span>AI &amp; Search History</span></a>
      <a href="<?= kb_e(kb_url('user/contact-history.php')) ?>"><?= kb_icon('message', 'ico ico-sm') ?><span>Contact History</span></a>
      <a href="<?= kb_e(kb_url('user/requests.php')) ?>"><?= kb_icon('briefcase', 'ico ico-sm') ?><span>My Requests</span></a>
      <a href="<?= kb_e(kb_url('user/profile.php')) ?>"><?= kb_icon('settings', 'ico ico-sm') ?><span>Account Settings</span></a>
      <a class="dash-logout" href="<?= kb_e(kb_url('logout.php')) ?>"><?= kb_icon('logout', 'ico ico-sm') ?><span>Logout</span></a>
    </aside>

    <div class="dash-main">
      <div class="card card-spaced">
        <div class="panel-head">
          <h1>Previous AI Conversations</h1>
          <a class="btn btn-primary btn-sm" href="<?= kb_e(kb_url('ai-assistant.php')) ?>">Start New AI Chat</a>
        </div>

        <?php if (empty($conversations)): ?>
          <p class="hint no-margin">You have no recorded AI conversations yet.</p>
        <?php else: ?>
          <div class="grid grid-2">
            <ul class="conv-list">
              <?php foreach ($conversations as $cv): ?>
                <li>
                  <a class="conv-item<?= (int)$cv['id'] === $selectedConvId ? ' is-active' : '' ?>"
                     href="<?= kb_e(kb_url('user/history.php?conv=' . (int)$cv['id'])) ?>">
                    <strong><?= kb_e($cv['title'] ?: 'Conversation #' . (int)$cv['id']) ?></strong>
                    <div class="hint"><?= kb_e(kb_format_datetime($cv['created_at'])) ?></div>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>

            <div class="conv-thread">
              <?php if (empty($messages)): ?>
                <p class="hint no-margin">Select a conversation to view messages.</p>
              <?php else: ?>
                <div class="conv-messages">
                  <?php foreach ($messages as $m): ?>
                    <div class="msg <?= $m['sender'] === 'user' ? 'msg-user' : 'msg-ai' ?>">
                      <div><?= kb_e($m['message']) ?></div>
                      <?php if (!empty($m['category'])): ?>
                        <div class="conv-cta">
                          <a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('find-worker.php?category=' . urlencode((string)$m['category']))) ?>">Find <?= kb_e((string)$m['category']) ?></a>
                        </div>
                      <?php endif; ?>
                      <span class="msg-time"><?= kb_e(kb_format_datetime($m['created_at'])) ?></span>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="panel-head">
          <h2>Recent Worker Searches</h2>
          <?php if (!empty($searches)): ?>
            <form method="post" action="<?= kb_e(kb_url('user/history.php')) ?>">
              <?= kb_csrf_field() ?>
              <input type="hidden" name="action" value="clear_searches">
              <button type="submit" class="btn btn-outline btn-sm">Clear Search History</button>
            </form>
          <?php endif; ?>
        </div>

        <?php if (empty($searches)): ?>
          <p class="hint no-margin">No recent worker searches saved.</p>
        <?php else: ?>
          <div class="table-wrap" tabindex="0" role="region" aria-label="Scrollable table">
            <table>
              <thead><tr><th>Searched On</th><th>Filters Used</th><th>Action</th></tr></thead>
              <tbody>
                <?php foreach ($searches as $s): ?>
                  <tr>
                    <td><?= kb_e(kb_format_datetime($s['created_at'])) ?></td>
                    <td><?= kb_e($s['query_summary']) ?></td>
                    <td><a class="btn btn-outline btn-sm" href="<?= kb_e(kb_url('find-worker.php?' . $s['query_string'])) ?>">Repeat Search</a></td>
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
