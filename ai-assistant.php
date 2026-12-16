<?php
/**
 * KaajBondhu - AI Problem Solving Assistant (ai-assistant.php)
 */
declare(strict_types=1);

$pageTitle = 'AI Problem-Solving Assistant';
$pageJs = 'assets/js/ai-assistant.js';
require_once __DIR__ . '/includes/header.php';

$aiCfgFile = __DIR__ . '/config/ai-config.php';
$aiCfg = file_exists($aiCfgFile) ? require $aiCfgFile : require __DIR__ . '/config/ai-config.example.php';
$aiConfigured = !empty($aiCfg['enabled']) && trim((string)($aiCfg['api_key'] ?? '')) !== '';
$prefillLocation = kb_clean((string)($_GET['location'] ?? ''), 120);

$suggestedQuestions = [
    'My bathroom tap is leaking.',
    'My ceiling fan has stopped.',
    'My electric switch is not working.',
    'I need a plumber.',
    'I need an electrician.',
    'My door is damaged.',
    'I need a painter.',
];
?>

<section class="section section-compact-top">
  <div class="container">
    <div class="ai-header-card">
      <img src="<?= kb_e(kb_url('assets/images/ai-mascot.jpg')) ?>"
           width="420" height="420"
           loading="eager"
           decoding="async"
           class="ai-mascot-img"
           alt="Friendly KaajBondhu AI helper illustration">
      <div class="ai-header-copy">
        <span class="eyebrow">Instant Guidance &amp; Safety Steps</span>
        <h1>KaajBondhu AI Assistant</h1>
        <p class="hint">Describe an everyday household or repair problem in English or Bengali—or attach a photo—to receive safe initial precautions and connect with the right local worker.</p>
      </div>
    </div>

    <?php if (!$aiConfigured): ?>
      <div class="alert alert-info ai-config-banner" role="status">
        <span class="alert-ico" aria-hidden="true"><?= kb_icon('info', 'ico') ?></span>
        <div class="alert-body">
          <strong>AI Configuration Notice:</strong> No OpenAI API key is currently set in <code>config/ai-config.php</code> (or <code>KB_AI_API_KEY</code>). Live AI generation and photo vision analysis are inactive until configured, though safety alerts and category worker matching remain available.
        </div>
      </div>
    <?php endif; ?>

    <div class="chat-shell">
      <div class="chat-topbar">
        <div class="chat-loc-field">
          <label for="aiLocationInput"><?= kb_icon('pin', 'ico ico-xs') ?> Your Village / PIN (optional)</label>
          <input type="text" id="aiLocationInput" value="<?= kb_e($prefillLocation) ?>" placeholder="e.g. Debra or 721126">
        </div>
        <button type="button" id="clearChatBtn" class="btn btn-outline btn-sm">Clear Conversation</button>
      </div>

      <div class="chat-messages" id="chatMessages" aria-live="polite">
        <div class="msg msg-ai">
          <div>Namaskar! Describe your household or local repair problem and I'll help you understand possible solutions and find the right professional.</div>
          <span class="msg-time"><?= date('h:i A') ?></span>
        </div>
      </div>

      <div class="suggestions" aria-label="Suggested example questions">
        <?php foreach ($suggestedQuestions as $sq): ?>
          <button type="button" class="chip" data-suggest="<?= kb_e($sq) ?>"><?= kb_e($sq) ?></button>
        <?php endforeach; ?>
      </div>

      <div class="img-preview" id="imgPreviewWrap">
        <img id="imgPreviewEl" alt="Selected problem preview">
        <span id="imgPreviewName" class="hint img-preview-name"></span>
        <button type="button" id="removeImgBtn" class="btn btn-outline btn-sm">Remove Photo</button>
      </div>

      <form id="aiChatForm" class="chat-input" method="post" action="<?= kb_e(kb_url('api/ai-chat.php')) ?>" enctype="multipart/form-data" data-api="<?= kb_e(kb_url('api/ai-chat.php')) ?>">
        <?= kb_csrf_field() ?>
        <input type="hidden" id="aiConversationId" name="conversation_id" value="">

        <label for="aiImageInput" class="btn btn-outline btn-sm chat-upload-btn" title="Attach problem photo (JPG, PNG, WebP up to 2 MB)">
          <?= kb_icon('camera', 'ico ico-xs') ?>
          <span>Photo</span>
        </label>
        <input type="file" id="aiImageInput" name="problem_image" accept="image/jpeg,image/png,image/webp" class="sr-only">

        <label class="sr-only" for="aiMessageInput">Describe your problem</label>
        <input type="text" id="aiMessageInput" name="message" maxlength="2000" placeholder="Type your problem here (e.g. My bathroom tap is leaking)…">

        <button type="submit" id="aiSendBtn" class="btn btn-primary btn-sm">
          <span>Send</span>
          <?= kb_icon('send', 'ico ico-xs') ?>
        </button>
      </form>
    </div>

    <p class="hint ai-disclaimer">
      <?= kb_icon('shield', 'ico ico-xs') ?>
      <span><strong>Safety Disclaimer:</strong> AI guidance is general information and is not a professional inspection or diagnosis. For electrical, gas, fire and structural hazards, prioritise safety: never touch live electrical wires, leave if you smell gas, and evacuate unsafe spaces — then contact an appropriate professional.</span>
    </p>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
