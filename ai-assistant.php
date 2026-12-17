<?php
/**
 * KaajBondhu - AI Problem Solving Assistant (ai-assistant.php)
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
$pageTitle = __('ai.page_title');
$pageJs = 'assets/js/ai-assistant.js';
require_once __DIR__ . '/includes/header.php';

$aiCfgFile = __DIR__ . '/config/ai-config.php';
$aiCfg = file_exists($aiCfgFile) ? require $aiCfgFile : require __DIR__ . '/config/ai-config.example.php';
$aiConfigured = !empty($aiCfg['enabled'])
    && trim((string)($aiCfg['api_key'] ?? '')) !== ''
    && (string)($aiCfg['provider'] ?? 'gemini') !== 'off';
$prefillLocation = kb_clean((string)($_GET['location'] ?? ''), 120);

$suggestedQuestions = [
    __('ai.suggest1'),
    __('ai.suggest2'),
    __('ai.suggest3'),
    __('ai.suggest4'),
    __('ai.suggest5'),
    __('ai.suggest6'),
    __('ai.suggest7'),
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
           alt="<?= kb_e(__('ai.media_alt')) ?>">
      <div class="ai-header-copy">
        <span class="eyebrow"><?= kb_e(__('ai.eyebrow')) ?></span>
        <h1><?= kb_e(__('ai.title')) ?></h1>
        <p class="hint"><?= kb_e(__('ai.subtitle')) ?></p>
      </div>
    </div>

    <?php if (!$aiConfigured): ?>
      <div class="alert alert-info ai-config-banner" role="status">
        <span class="alert-ico" aria-hidden="true"><?= kb_icon('info', 'ico') ?></span>
        <div class="alert-body">
          <?= kb_e(__('ai.config_notice')) ?>
        </div>
      </div>
    <?php endif; ?>

    <div class="chat-shell">
      <div class="chat-topbar">
        <div class="chat-loc-field">
          <label for="aiLocationInput"><?= kb_icon('pin', 'ico ico-xs') ?> <?= kb_e(__('ai.location_label')) ?></label>
          <input type="text" id="aiLocationInput" value="<?= kb_e($prefillLocation) ?>" placeholder="<?= kb_e(__('ai.location_ph')) ?>">
        </div>
        <button type="button" id="clearChatBtn" class="btn btn-outline btn-sm"><?= kb_e(__('ai.clear_chat')) ?></button>
      </div>

      <div class="chat-messages" id="chatMessages" aria-live="polite">
        <div class="msg msg-ai">
          <div><?= kb_e(__('ai.welcome')) ?></div>
          <span class="msg-time"><?= date('h:i A') ?></span>
        </div>
      </div>

      <div class="suggestions" aria-label="<?= kb_e(__('ai.suggestions_aria')) ?>">
        <?php foreach ($suggestedQuestions as $sq): ?>
          <button type="button" class="chip" data-suggest="<?= kb_e($sq) ?>"><?= kb_e($sq) ?></button>
        <?php endforeach; ?>
      </div>

      <div class="img-preview" id="imgPreviewWrap">
        <img id="imgPreviewEl" alt="Selected problem preview">
        <span id="imgPreviewName" class="hint img-preview-name"></span>
        <button type="button" id="removeImgBtn" class="btn btn-outline btn-sm"><?= kb_e(__('ai.remove_photo')) ?></button>
      </div>

      <form id="aiChatForm" class="chat-input" method="post" action="<?= kb_e(kb_url('api/ai-chat.php')) ?>" enctype="multipart/form-data" data-api="<?= kb_e(kb_url('api/ai-chat.php')) ?>">
        <?= kb_csrf_field() ?>
        <input type="hidden" id="aiConversationId" name="conversation_id" value="">

        <label for="aiImageInput" class="btn btn-outline btn-sm chat-upload-btn" title="<?= kb_e(__('ai.photo_title')) ?>">
          <?= kb_icon('camera', 'ico ico-xs') ?>
          <span><?= kb_e(__('ai.photo_btn')) ?></span>
        </label>
        <input type="file" id="aiImageInput" name="problem_image" accept="image/jpeg,image/png,image/webp" class="sr-only">

        <label class="sr-only" for="aiMessageInput"><?= kb_e(__('ai.describe_label')) ?></label>
        <input type="text" id="aiMessageInput" name="message" maxlength="2000" placeholder="<?= kb_e(__('ai.input_ph')) ?>">

        <button type="submit" id="aiSendBtn" class="btn btn-primary btn-sm">
          <span><?= kb_e(__('ai.send_btn')) ?></span>
          <?= kb_icon('send', 'ico ico-xs') ?>
        </button>
      </form>
    </div>

    <p class="hint ai-disclaimer">
      <?= kb_icon('shield', 'ico ico-xs') ?>
      <span><strong><?= kb_e(__('ai.disclaimer_label')) ?></strong> <?= kb_e(__('ai.disclaimer_body')) ?></span>
    </p>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
