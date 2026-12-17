/* KaajBondhu — AI Assistant Frontend Logic (zero inline styles) */
(function () {
  var chatForm = document.getElementById('aiChatForm');
  var chatMessages = document.getElementById('chatMessages');
  var messageInput = document.getElementById('aiMessageInput');
  var locationInput = document.getElementById('aiLocationInput');
  var imageInput = document.getElementById('aiImageInput');
  var imagePreviewWrap = document.getElementById('imgPreviewWrap');
  var imagePreviewEl = document.getElementById('imgPreviewEl');
  var imagePreviewName = document.getElementById('imgPreviewName');
  var removeImgBtn = document.getElementById('removeImgBtn');
  var clearChatBtn = document.getElementById('clearChatBtn');
  var sendBtn = document.getElementById('aiSendBtn');
  if (!chatForm || !chatMessages) return;

  var apiUrl = chatForm.getAttribute('data-api') || 'api/ai-chat.php';
  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
  var conversationIdInput = document.getElementById('aiConversationId');

  // Phase-8 i18n: single source of truth = the #kb-i18n JSON blob emitted by header.php
  var i18nEl = document.getElementById('kb-i18n');
  var I18N = {};
  try { I18N = i18nEl ? JSON.parse(i18nEl.textContent) : {}; } catch (e) { I18N = {}; }
  function t(k, fb) { return I18N[k] || fb || k; }

  function nowTime() {
    var d = new Date();
    return d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  }

  function scrollBottom() {
    chatMessages.scrollTop = chatMessages.scrollHeight;
  }

  function resetPreview() {
    if (imageInput) imageInput.value = '';
    if (imagePreviewWrap) imagePreviewWrap.classList.remove('is-open');
    if (imagePreviewEl) imagePreviewEl.removeAttribute('src');
    if (imagePreviewName) imagePreviewName.textContent = '';
  }

  if (imageInput) {
    imageInput.addEventListener('change', function () {
      var f = imageInput.files && imageInput.files[0];
      if (!f) { resetPreview(); return; }
      var allowed = ['image/jpeg', 'image/png', 'image/webp'];
      if (allowed.indexOf(f.type) === -1) {
        alert(t('ai.invalid_image', 'Invalid image format. Please choose a JPG, PNG or WebP image.'));
        resetPreview();
        return;
      }
      if (f.size > 2 * 1024 * 1024) {
        alert(t('ai.too_large', 'Image is too large. Maximum allowed file size is 2 MB.'));
        resetPreview();
        return;
      }
      var reader = new FileReader();
      reader.onload = function (ev) {
        if (imagePreviewEl) imagePreviewEl.src = ev.target.result;
        if (imagePreviewName) imagePreviewName.textContent = f.name + ' (' + Math.round(f.size / 1024) + ' KB)';
        if (imagePreviewWrap) imagePreviewWrap.classList.add('is-open');
      };
      reader.readAsDataURL(f);
    });
  }

  if (removeImgBtn) removeImgBtn.addEventListener('click', resetPreview);

  document.querySelectorAll('[data-suggest]').forEach(function (chip) {
    chip.addEventListener('click', function () {
      if (!messageInput) return;
      messageInput.value = chip.getAttribute('data-suggest') || '';
      messageInput.focus();
    });
  });

  if (clearChatBtn) {
    clearChatBtn.addEventListener('click', function () {
      if (conversationIdInput) conversationIdInput.value = '';
      chatMessages.innerHTML = '';
      appendWelcomeMessage();
    });
  }

  function appendWelcomeMessage() {
    var box = document.createElement('div');
    box.className = 'msg msg-ai';
    var p = document.createElement('div');
    p.textContent = t('ai.greeting', "Namaskar! Describe your household or local repair problem and I'll help you understand possible solutions and find the right professional.");
    var ts = document.createElement('span');
    ts.className = 'msg-time';
    ts.textContent = nowTime();
    box.appendChild(p);
    box.appendChild(ts);
    chatMessages.appendChild(box);
    scrollBottom();
  }

  function appendUserBubble(text, imgDataUrl) {
    var box = document.createElement('div');
    box.className = 'msg msg-user';
    if (imgDataUrl) {
      var img = document.createElement('img');
      img.src = imgDataUrl;
      img.alt = t('ai.uploaded_image', 'Uploaded problem image');
      box.appendChild(img);
    }
    if (text) {
      var txt = document.createElement('div');
      txt.textContent = text;
      box.appendChild(txt);
    }
    var ts = document.createElement('span');
    ts.className = 'msg-time';
    ts.textContent = nowTime();
    box.appendChild(ts);
    chatMessages.appendChild(box);
    scrollBottom();
  }

  function appendTyping() {
    var wrap = document.createElement('div');
    wrap.className = 'typing';
    wrap.setAttribute('aria-label', t('ai.thinking', 'Assistant is processing'));
    wrap.innerHTML = '<i></i><i></i><i></i>';
    chatMessages.appendChild(wrap);
    scrollBottom();
    return wrap;
  }

  function appendAiBubble(payload) {
    var box = document.createElement('div');
    box.className = 'msg msg-ai';

    if (payload.configured === false) {
      var notice = document.createElement('div');
      notice.className = 'alert alert-info ai-notice';
      notice.textContent = payload.config_notice || t('ai.not_configured', 'AI API is not configured on this server. No live AI response was generated.');
      box.appendChild(notice);
    }

    if (payload.answer) {
      var ans = document.createElement('div');
      ans.textContent = payload.answer;
      box.appendChild(ans);
    }

    if (payload.safety_warning) {
      var warn = document.createElement('div');
      warn.className = 'safety-box';
      var strong = document.createElement('strong');
      strong.textContent = t('ai.safety_label', 'Safety Precaution: ');
      warn.appendChild(strong);
      warn.appendChild(document.createTextNode(payload.safety_warning));
      box.appendChild(warn);
    }

    if (payload.find_worker_url) {
      var cta = document.createElement('div');
      cta.className = 'ai-cta';
      var heading = document.createElement('div');
      heading.className = 'ai-cta-title';
      heading.textContent = payload.professional_help ? t('ai.need_pro_help', 'Need Professional Help?') : t('ai.browse_workers', 'Browse Local Workers:');
      var btn = document.createElement('a');
      btn.className = 'btn btn-primary btn-sm';
      btn.href = payload.find_worker_url;
      btn.textContent = payload.cta_label || t('ai.find_workers', 'Find Available Workers');
      cta.appendChild(heading);
      cta.appendChild(btn);
      box.appendChild(cta);
    }

    var ts = document.createElement('span');
    ts.className = 'msg-time';
    ts.textContent = nowTime();
    box.appendChild(ts);
    chatMessages.appendChild(box);
    scrollBottom();
  }

  chatForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var text = messageInput ? messageInput.value.trim() : '';
    var file = imageInput && imageInput.files ? imageInput.files[0] : null;
    if (!text && !file) {
      if (messageInput) messageInput.focus();
      return;
    }

    var previewSrc = (file && imagePreviewEl && imagePreviewEl.src) ? imagePreviewEl.src : null;
    appendUserBubble(text || t('ai.uploaded_photo', '(Uploaded problem photograph)'), previewSrc);

    var fd = new FormData();
    fd.append('message', text);
    fd.append('csrf_token', csrfToken);
    if (locationInput && locationInput.value.trim()) fd.append('location', locationInput.value.trim());
    if (conversationIdInput && conversationIdInput.value) fd.append('conversation_id', conversationIdInput.value);
    if (file) fd.append('problem_image', file);

    if (messageInput) messageInput.value = '';
    resetPreview();
    if (sendBtn) sendBtn.disabled = true;
    var typingEl = appendTyping();

    fetch(apiUrl, {
      method: 'POST',
      headers: { 'Accept': 'application/json', 'X-CSRF-Token': csrfToken },
      body: fd
    })
      .then(function (r) { return r.json().then(function (j) { return { status: r.status, body: j }; }); })
      .then(function (res) {
        typingEl.remove();
        if (sendBtn) sendBtn.disabled = false;
        var body = res.body || {};
        var data = body.data || body;
        if (data.conversation_id && conversationIdInput) {
          conversationIdInput.value = String(data.conversation_id);
        }
        if (!body.success && !data.configured && data.configured !== false) {
          appendAiBubble({
            answer: body.message || t('ai.unable_process', 'Unable to process your request right now. Please try again or search workers directly.'),
            find_worker_url: 'find-worker.php',
            professional_help: true,
            cta_label: t('ai.search_workers', 'Search Local Workers')
          });
          return;
        }
        appendAiBubble({
          configured: data.configured,
          config_notice: data.config_notice || body.message,
          answer: data.answer || body.answer || '',
          safety_warning: data.safety_warning || body.safety_warning || null,
          professional_help: !!(data.professional_help || body.professional_help),
          find_worker_url: data.find_worker_url || body.find_worker_url || null,
          cta_label: data.cta_label || body.cta_label || 'Find Available Workers'
        });
      })
      .catch(function () {
        typingEl.remove();
        if (sendBtn) sendBtn.disabled = false;
        appendAiBubble({
          answer: t('ai.network_error', 'Network error while contacting the server. Please check your connection or use Find Workers directly.'),
          find_worker_url: 'find-worker.php',
          professional_help: true,
          cta_label: t('ai.go_find_workers', 'Go to Find Workers')
        });
      });
  });
})();
