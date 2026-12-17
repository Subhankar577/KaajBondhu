/* KaajBondhu — Live AJAX Worker Search & Mobile Filter Sheet
 * Features:
 * - Native <dialog> slide-up bottom sheet on mobile (<=980px), sticky rail on desktop.
 * - Single real <form> teleported between desktop rail & mobile sheet (zero duplicate IDs).
 * - 1-tap horizontal quick chips + removable active filter chips above results.
 * - Live count preview inside sheet footer ("Show N workers").
 * - Stale-response cancellation (AbortController), pagination, popstate, error retry.
 */
(function () {
  // Phase-8 i18n: strings come from the #kb-i18n JSON blob (single source of truth).
  var i18nEl = document.getElementById('kb-i18n');
  var I18N = {};
  try { I18N = i18nEl ? JSON.parse(i18nEl.textContent) : {}; } catch (e) { I18N = {}; }
  function t(k, fb) { return I18N[k] || fb || k; }
  function tf(k, vars, fb) {
    var s = t(k, fb);
    Object.keys(vars || {}).forEach(function (key) { s = s.split('{' + key + '}').join(String(vars[key])); });
    return s;
  }
  var form = document.getElementById('workerSearchForm');
  var results = document.getElementById('workerResults');
  var countEl = document.getElementById('workerCountBanner');
  if (!form || !results) return;

  var apiUrl = form.getAttribute('data-api') || 'api/search-workers.php';
  var detailsBase = form.getAttribute('data-details-url') || 'worker-details.php';
  var resetUrl = form.getAttribute('action') || window.location.pathname || 'find-worker.php';
  var catLabels = {};
  try { catLabels = JSON.parse(form.getAttribute('data-cats') || '{}') || {}; } catch (_) { catLabels = {}; }

  var railHost = document.getElementById('filterRailHost');
  var sheet = document.getElementById('filterSheet');
  var sheetBody = document.getElementById('filterSheetBody');
  var openSheetBtn = document.getElementById('openFilterSheetBtn');
  var closeSheetBtn = document.getElementById('closeFilterSheetBtn');
  var sheetClearBtn = document.getElementById('sheetClearBtn');
  var sheetApplyBtn = document.getElementById('sheetApplyBtn');
  var desktopApplyBtn = document.getElementById('applyFiltersBtn');
  var filterBadge = document.getElementById('filterCountBadge');
  var quickSearch = document.getElementById('quickSearchInput');
  var activeChipsWrap = document.getElementById('activeChips');
  var quickChipsWrap = document.querySelector('.quick-chips');
  var resetLink = document.getElementById('filterResetLink');

  var mobileMQ = window.matchMedia ? window.matchMedia('(max-width: 980px)') : null;
  var activeController = null;
  var previewController = null;
  var requestSeq = 0;
  var previewTimer = null;
  var lastTotal = null;

  /* Phase 4.2: consent-first proximity. Coordinates live ONLY in this variable and the
     POST body of the fetch — never in the URL, history, or server logs. */
  var geoState = null;   // {lat, lng, radius} after successful opt-in
  var geoMsg = null;     // honest client-side note (denied / timeout / unsupported)
  var nearMeBtn = document.getElementById('nearMeBtn');
  var clearGeoBtn = document.getElementById('clearGeoBtn');
  var geoRadiusSel = document.getElementById('geoRadius');
  var geoNote = document.getElementById('geoNote');
  var sortNote = document.getElementById('sortNote');

  function setGeoNote(msg) {
    if (!geoNote) return;
    if (msg) { geoNote.hidden = false; geoNote.textContent = msg; }
    else { geoNote.hidden = true; geoNote.textContent = ''; }
  }
  function chipLabelDisplay(k, v) {
    var label = k;
    var display = v;
    if (k === 'q') { label = t('find.keyword', 'Keyword'); }
    else if (k === 'category') { label = t('fchip.category', 'Category'); display = catLabels[v] || v; }
    else if (k === 'available_only') { label = t('fchip.status', 'Status'); display = t('fchip.available_today', 'Available today'); }
    else if (k === 'location') label = t('fchip.area', 'Area');
    else if (k === 'pin_code') label = 'PIN';
    else if (k === 'date') { label = t('fchip.date', 'Date'); display = formatIsoDate(v); }
    else if (k === 'time') label = t('fchip.time', 'Time');
    else if (k === 'min_wage') { label = t('fchip.min_wage', 'Min wage'); display = '₹' + v; }
    else if (k === 'max_wage') { label = t('fchip.max_wage', 'Max wage'); display = '₹' + v; }
    else if (k === 'min_experience') { label = t('fchip.min_exp', 'Min exp'); display = v + ' ' + t('fchip.yrs', 'yrs'); }
    else if (k === 'village') label = t('fchip.village', 'Village');
    else if (k === 'town') label = t('fchip.town', 'Town');
    else if (k === 'district') label = t('fchip.district', 'District');
    return [label, String(display)];
  }

  var ICONS = {
    pin: '<svg class="ico ico-xs" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
    check: '<svg class="ico ico-xs" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>',
    x: '<svg class="ico ico-xs" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>',
    alert: '<svg class="ico" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>'
  };

  var CHIP_KEYS = ['category', 'available_only', 'location', 'pin_code', 'date', 'time', 'min_wage', 'max_wage', 'min_experience', 'village', 'town', 'district'];

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }
  function catTheme(slug) {
    var map = { plumber: 'cat-blue', electrician: 'cat-amber', carpenter: 'cat-peach', painter: 'cat-lime', mason: 'cat-rose', cleaner: 'cat-teal', 'agricultural-worker': 'cat-green', 'construction-helper': 'cat-sand', mechanic: 'cat-slate' };
    return map[slug] || 'cat-violet';
  }
  function initials(name) {
    var clean = String(name || '').replace(/\(demo\)/gi, '').trim();
    var parts = clean.split(/\s+/).filter(Boolean);
    var out = '';
    for (var i = 0; i < parts.length && out.length < 2; i++) out += parts[i].charAt(0).toUpperCase();
    return out || 'KB';
  }
  function formatIsoDate(iso) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(iso || ''));
    if (!m) return String(iso || '');
    var months = I18N['months.short'] || ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return m[3] + ' ' + (months[parseInt(m[2], 10) - 1] || m[2]) + ' ' + m[1];
  }
  function isMobile() {
    return mobileMQ ? mobileMQ.matches : window.innerWidth <= 980;
  }
  function workersWord(n) {
    return tf(n === 1 ? 'search.worker_one' : 'search.worker_many', { n: n }, n + ' ' + (n === 1 ? 'worker' : 'workers'));
  }

  function updateApplyButtons(total, loading) {
    var txt = loading ? t('search.counting', 'Counting…')
      : (total === 0 ? t('search.no_match', 'No matching workers')
        : (total === 1 ? tf('search.show_one', { n: total }, 'Show ' + workersWord(total)) : tf('search.show_many', { n: total }, 'Show ' + workersWord(total))));
    if (sheetApplyBtn) {
      sheetApplyBtn.textContent = txt;
      sheetApplyBtn.disabled = false;
    }
    if (desktopApplyBtn) {
      var span = desktopApplyBtn.querySelector('span');
      if (span) span.textContent = total != null
        ? (total === 1 ? tf('search.show_one', { n: total }, 'Show ' + workersWord(total)) : tf('search.show_many', { n: total }, 'Show ' + workersWord(total)))
        : t('search.apply_filters', 'Apply filters');
      else desktopApplyBtn.textContent = txt;
    }
  }

  function collectParams(page) {
    var fd = new FormData(form);
    var params = new URLSearchParams();
    fd.forEach(function (v, k) {
      var val = String(v).trim();
      if (val !== '') params.set(k, val);
    });
    if (page && page > 1) params.set('page', String(page));
    else params.delete('page');
    return params;
  }

  function syncFormFromParams(searchStr) {
    var params = new URLSearchParams(searchStr);
    form.querySelectorAll('input, select').forEach(function (el) {
      if (!el.name) return;
      if (el.type === 'checkbox') el.checked = params.has(el.name);
      else el.value = params.get(el.name) || '';
    });
    if (quickSearch) {
      quickSearch.value = params.get('q') || params.get('location') || params.get('pin_code') || '';
    }
    syncChipsAndBadge();
  }

  function syncChipsAndBadge() {
    var params = collectParams(1);
    var activeCount = 0;
    CHIP_KEYS.forEach(function (k) { if (params.get(k)) activeCount++; });

    if (filterBadge) {
      filterBadge.textContent = String(activeCount);
      filterBadge.classList.toggle('is-empty', activeCount === 0);
    }

    if (quickChipsWrap) {
      var curCat = params.get('category') || '';
      var curAvail = params.get('available_only') === '1';
      quickChipsWrap.querySelectorAll('[data-quick-avail]').forEach(function (chip) {
        chip.classList.toggle('is-active', curAvail);
        if (curAvail) chip.setAttribute('aria-current', 'true');
        else chip.removeAttribute('aria-current');
      });
      quickChipsWrap.querySelectorAll('[data-quick-cat]').forEach(function (chip) {
        chip.classList.toggle('is-active', chip.getAttribute('data-quick-cat') === curCat);
      });
    }

    if (quickSearch && document.activeElement !== quickSearch) {
      var qv = params.get('q') || '';
      var lv = params.get('location') || '';
      var pv = params.get('pin_code') || '';
      if (qv !== '' || lv !== '' || pv !== '') quickSearch.value = qv || lv || pv;
    }

    if (activeChipsWrap) {
      var html = '';
      CHIP_KEYS.forEach(function (k) {
        var v = params.get(k);
        if (!v) return;
        var parts = chipLabelDisplay(k, v);
        var label = parts[0];
        var display = parts[1];

        var nextP = new URLSearchParams(params.toString());
        nextP.delete(k);
        var href = resetUrl + (nextP.toString() ? '?' + nextP.toString() : '');
        html +=
          '<a class="active-chip" data-remove-filter="' + esc(k) + '" href="' + esc(href) + '" aria-label="' + esc(tf('find.remove_filter', { label: label, value: display }, 'Remove filter ' + label + ': ' + display)) + '">' +
            '<span class="active-chip-text">' + esc(label) + ': <strong>' + esc(display) + '</strong></span>' +
            ICONS.x +
          '</a>';
      });
      if (activeCount > 0) {
        html += '<a class="active-chip-clear" data-clear-all="1" href="' + esc(resetUrl) + '">Clear all</a>';
        activeChipsWrap.classList.remove('is-hidden');
      } else {
        activeChipsWrap.classList.add('is-hidden');
      }
      activeChipsWrap.innerHTML = html;
    }
  }

  function clearAllFields() {
    form.querySelectorAll('input, select').forEach(function (el) {
      if (el.type === 'checkbox') el.checked = false;
      else el.value = '';
    });
    if (quickSearch) quickSearch.value = '';
    syncChipsAndBadge();
  }

  function renderCard(w) {
    var availCls = 'avail-muted', availTxt = t('card.avail_none', 'Not confirmed');
    if (w.avail_status === 'available') { availCls = 'avail-ok'; availTxt = t('card.avail_yes', 'Available'); }
    else if (w.avail_status === 'partial') { availCls = 'avail-warn'; availTxt = t('card.avail_partial', 'Partial'); }
    else if (w.avail_status === 'not_available') { availCls = 'avail-off'; availTxt = t('card.avail_no', 'Unavailable'); }

    var slug = String(w.category_slug || 'other');
    var theme = catTheme(slug);
    var badge = '';
    if (w.is_demo) badge = '<span class="badge badge-demo">' + esc(t('card.demo', 'Demo')) + '</span>';
    else if (w.verification_status === 'verified') badge = '<span class="badge badge-verified">' + ICONS.check + ' ' + esc(t('card.verified', 'Verified')) + '</span>';
    else if (w.verification_status === 'pending') badge = '<span class="badge badge-pending">' + esc(t('card.pending', 'Pending')) + '</span>';

    var hasRealPhoto = w.photo_url && String(w.photo_url).indexOf('default-worker.svg') === -1;
    var avatar = hasRealPhoto
      ? '<img src="' + esc(w.photo_url) + '" width="48" height="48" alt="' + esc(tf('card.photo_alt', { name: w.user_name }, 'Profile photo of ' + w.user_name)) + '" loading="lazy" class="worker-photo">'
      : '<div class="worker-initials ' + esc(theme) + '" aria-hidden="true">' + esc(initials(w.user_name)) + '</div>';

    var wageRaw = String(w.wage_formatted || '—');
    var wageMain = wageRaw.replace(/\s*\/\s*day$/i, '');
    var wageUnit = /\/\s*day$/i.test(wageRaw) ? '<span class="worker-price-unit">' + esc(t('card.per_day', '/day')) + '</span>' : '';

    var exp = parseInt(w.experience, 10) || 0;
    var expPart = exp > 0 ? '<span class="worker-sep" aria-hidden="true">&middot;</span><span>' + esc(exp === 1 ? tf('card.yr_exp', { exp: exp }, 'yr exp') : tf('card.yrs_exp', { exp: exp }, 'yrs exp')) + '</span>' : '';

    var timePart = '';
    if (w.start_time && w.end_time && w.avail_status !== 'not_available') {
      timePart = '<span class="worker-time">' + esc(String(w.start_time).slice(0, 5) + '–' + String(w.end_time).slice(0, 5)) + '</span>';
    } else if (w.avail_status) {
      timePart = '<span class="worker-time">' + esc(w.avail_date_formatted || formatIsoDate(w.avail_date) || '') + '</span>';
    }

    var noteLine = w.is_demo
      ? '<p class="demo-inline-note">' + esc(t('card.demo_note', 'Fictional demo profile – not a real service provider')) + '</p>'
      : (w.last_updated_formatted ? '<p class="worker-updated">' + esc(tf('card.updated', { dt: w.last_updated_formatted }, 'Updated ' + w.last_updated_formatted)) + '</p>' : '');

    var profileUrl = detailsBase + '?id=' + encodeURIComponent(w.id);

    return (
      '<article class="worker-card">' +
        '<div class="worker-card-top">' +
          avatar +
          '<div class="worker-head">' +
            '<h3><a href="' + esc(profileUrl) + '">' + esc(w.user_name) + '</a></h3>' +
            '<p class="worker-cat"><span>' + esc(w.category_label) + '</span>' + expPart + '</p>' +
          '</div>' +
          '<div class="worker-price" aria-label="' + esc(tf('card.wage_aria', { amount: wageMain }, 'Expected daily wage')) + '">' +
            '<span class="worker-price-val">' + esc(wageMain) + '</span>' + wageUnit +
          '</div>' +
        '</div>' +
        '<div class="worker-status-line">' +
          '<span class="avail-pill ' + availCls + '"><span class="avail-dot" aria-hidden="true"></span><span>' + availTxt + '</span></span>' +
          timePart + badge +
        '</div>' +
        renderReasonChips(w) +
        '<p class="worker-loc">' + ICONS.pin + '<span>' + esc(w.location_label) + (w.pin_code ? ' &middot; ' + esc(w.pin_code) : '') + '</span></p>' +
        noteLine +
        '<div class="card-actions">' +
          '<a class="btn btn-primary btn-sm" href="' + esc(profileUrl) + '">' + esc(t('card.view_profile', 'View profile')) + '</a>' +
          '<a class="btn btn-outline btn-sm" href="' + esc(profileUrl) + '#contact">' + esc(t('card.contact', 'Contact')) + '</a>' +
        '</div>' +
      '</article>'
    );
  }

  /* Phase 4.3/4.2: fixed-enum reason chips + coarse distance (server-computed; never coordinates). */
  function renderReasonChips(w) {
    var html = '';
    if (w.distance_label) html += '<span class="reason-chip reason-dist">' + esc(w.distance_label) + '</span>';
    var reasons = Array.isArray(w.reasons) ? w.reasons : [];
    var reasonKeys = { 'Exact category': 'reason.exact', 'Available on your date': 'reason.date', 'Near your PIN': 'reason.pin', 'Matches wage range': 'reason.wage', 'Verified': 'reason.verified' };
    for (var i = 0; i < reasons.length; i++) html += '<span class="reason-chip">' + esc(reasonKeys[reasons[i]] ? t(reasonKeys[reasons[i]], reasons[i]) : reasons[i]) + '</span>';
    return html ? '<div class="reason-chips">' + html + '</div>' : '';
  }

  function renderPagination(page, totalPages, params) {
    if (!totalPages || totalPages <= 1) return '';
    var html = '<nav class="pagination" aria-label="' + esc(t('search.pagination', 'Pagination')) + '">';
    for (var i = 1; i <= totalPages; i++) {
      var p = new URLSearchParams(params.toString());
      p.set('page', String(i));
      var active = i === page ? ' active' : '';
      var current = i === page ? ' aria-current="page"' : '';
      html += '<a class="page-link' + active + '" href="' + esc(resetUrl + '?' + p.toString()) + '" data-page="' + i + '"' + current + '>' + i + '</a>';
    }
    return html + '</nav>';
  }

  function renderError(message, params) {
    results.classList.remove('is-loading');
    results.setAttribute('aria-busy', 'false');
    if (countEl) countEl.textContent = t('search.unavailable', 'Search temporarily unavailable');
    var retryUrl = resetUrl + (params.toString() ? '?' + params.toString() : '');
    results.innerHTML =
      '<div class="alert alert-error" role="alert">' +
        '<span class="alert-ico" aria-hidden="true">' + ICONS.alert + '</span>' +
        '<div class="alert-body">' +
          '<strong>' + esc(t('search.load_fail', 'Could not load worker results.')) + '</strong> ' + esc(message || t('search.check_conn', 'Please check your connection and try again.')) +
          '<div class="alert-actions">' +
            '<button type="button" class="btn btn-outline btn-sm" id="retrySearchBtn">Retry search</button>' +
            '<a class="btn btn-outline btn-sm" href="' + esc(retryUrl) + '">Reload results</a>' +
          '</div>' +
        '</div>' +
      '</div>';
    var retryBtn = document.getElementById('retrySearchBtn');
    if (retryBtn) retryBtn.addEventListener('click', function () {
      var p = parseInt(params.get('page') || '1', 10) || 1;
      runSearch(p, false);
    });
  }

  function setLoading(loading) {
    results.classList.toggle('is-loading', loading);
    results.setAttribute('aria-busy', loading ? 'true' : 'false');
    if (loading && countEl) countEl.textContent = t('search.updating', 'Updating results…');
    var existing = document.getElementById('searchLoadingBar');
    if (loading && !existing) {
      var bar = document.createElement('div');
      bar.id = 'searchLoadingBar';
      bar.className = 'loading-bar';
      bar.setAttribute('role', 'status');
      bar.innerHTML = '<span class="loading-spinner" aria-hidden="true"></span><span>' + esc(t('search.searching', 'Searching available workers…')) + '</span>';
      results.insertBefore(bar, results.firstChild);
    } else if (!loading && existing && existing.parentNode) {
      existing.parentNode.removeChild(existing);
    }
  }

  function fetchPreviewCount() {
    if (!sheet || !sheet.open) return;
    if (previewTimer) clearTimeout(previewTimer);
    previewTimer = setTimeout(function () {
      var params = collectParams(1);
      if (previewController && typeof previewController.abort === 'function') previewController.abort();
      previewController = typeof AbortController === 'function' ? new AbortController() : null;
      updateApplyButtons(lastTotal, true);
      var opts = { headers: { 'Accept': 'application/json' } };
      if (previewController) opts.signal = previewController.signal;
      fetch(apiUrl + '?' + params.toString(), opts)
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (json) {
          if (json && json.success && json.data && typeof json.data.total === 'number') {
            lastTotal = json.data.total;
            updateApplyButtons(lastTotal, false);
          } else {
            updateApplyButtons(null, false);
          }
        })
        .catch(function (err) {
          if (err && err.name === 'AbortError') return;
          updateApplyButtons(null, false);
        });
    }, 180);
  }

  function runSearch(page, updateHistory) {
    var targetPage = page && page > 0 ? page : 1;
    var params = collectParams(targetPage);
    syncChipsAndBadge();

    if (activeController && typeof activeController.abort === 'function') activeController.abort();
    activeController = typeof AbortController === 'function' ? new AbortController() : null;
    var mySeq = ++requestSeq;
    setLoading(true);

    var fetchOpts = { headers: { 'Accept': 'application/json' } };
    if (activeController) fetchOpts.signal = activeController.signal;

    var fetchUrl;
    if (geoState) {
      // Phase 4.2: coordinates travel only in this POST body — never the URL (history/logs keep URLs).
      fetchOpts.method = 'POST';
      fetchOpts.headers['Content-Type'] = 'application/x-www-form-urlencoded';
      fetchUrl = apiUrl;
      fetchOpts.body = params.toString() +
        '&lat=' + encodeURIComponent(geoState.lat) +
        '&lng=' + encodeURIComponent(geoState.lng) +
        '&radius_km=' + encodeURIComponent(geoState.radius);
    } else {
      fetchUrl = apiUrl + '?' + params.toString();
    }

    fetch(fetchUrl, fetchOpts)
      .then(function (r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      })
      .then(function (json) {
        if (mySeq !== requestSeq) return;
        setLoading(false);
        if (!json || !json.success || !json.data) {
          renderError((json && json.message) || t('search.please_retry', 'Please try again.'), params);
          return;
        }
        var d = json.data;
        lastTotal = typeof d.total === 'number' ? d.total : 0;
        updateApplyButtons(lastTotal, false);
        if (countEl) {
          var suffix = (params.get('available_only') || params.get('date')) && d.target_date
            ? ' · ' + formatIsoDate(d.target_date) : '';
          countEl.textContent = tf(lastTotal === 1 ? 'search.found_one' : 'search.found_many', { n: lastTotal }, workersWord(lastTotal) + ' found') + suffix;
        }
        // Phase 4.1/4.2: list-level ordering reason + honest geo note (server truth, else client note).
        if (sortNote) {
          if (d.sort && d.sort !== 'relevance' && d.sort_label) {
            sortNote.hidden = false;
            sortNote.textContent = tf('search.sorted_by', { label: t('sortlbl.' + d.sort, d.sort_label || '') }, 'Sorted by ' + (d.sort_label || ''));
          } else {
            sortNote.hidden = true;
            sortNote.textContent = '';
          }
        }
        setGeoNote(d.geo_note || geoMsg || '');
        if (updateHistory !== false) {
          var nextUrl = resetUrl + (params.toString() ? '?' + params.toString() : '');
          window.history.pushState({ page: d.page || 1 }, '', nextUrl);
        }
        if (!d.workers || d.workers.length === 0) {
          // Phase 4.1: suggest removing ONE filter at a time (client-side links, URL stays shareable).
          var zeroHtml =
            '<div class="empty-inline">' +
              '<h3>' + esc(t('search.zero_title', 'No matching workers')) + '</h3>' +
              '<p class="hint">' + esc(t('search.zero_body', 'Try removing one filter at a time, checking another date, or searching a broader area or district.')) + '</p>';
          var hintItems = '';
          ['q'].concat(CHIP_KEYS).forEach(function (k) {
            var v = params.get(k);
            if (!v) return;
            var parts = chipLabelDisplay(k, v);
            var nextP = new URLSearchParams(params.toString());
            nextP.delete(k);
            var href = resetUrl + (nextP.toString() ? '?' + nextP.toString() : '');
            hintItems += '<li><a href="' + esc(href) + '">' + esc(t('find.remove', 'Remove')) + ' <strong>' + esc(parts[0] + ': ' + parts[1]) + '</strong></a></li>';
          });
          if (hintItems) {
            zeroHtml += '<div class="zero-hints"><p class="hint">' + esc(t('find.zero_hint', 'Remove one filter and keep the rest:')) + '</p><ul>' + hintItems + '</ul></div>';
          }
          zeroHtml += '<button type="button" class="btn btn-outline btn-sm" id="emptyClearBtn">' + esc(t('find.clear_all_filters', 'Clear all filters')) + '</button></div>';
          results.innerHTML = zeroHtml;
          var ec = document.getElementById('emptyClearBtn');
          if (ec) ec.addEventListener('click', function () { clearAllFields(); runSearch(1, true); });
          return;
        }
        results.innerHTML =
          '<div class="results-grid">' + d.workers.map(renderCard).join('') + '</div>' +
          renderPagination(d.page || targetPage, d.total_pages || 1, params);
      })
      .catch(function (err) {
        if (err && err.name === 'AbortError') return;
        if (mySeq !== requestSeq) return;
        renderError(t('search.net_error', 'Network error while contacting the search service.'), params);
      });
  }

  /* Mount single real form into mobile sheet vs desktop rail */
  function placeForm(forMobile) {
    if (!sheetBody || !railHost) return;
    if (forMobile && form.parentNode !== sheetBody) {
      var details = form.querySelector('.more-filters');
      if (details) details.open = true;
      sheetBody.appendChild(form);
    } else if (!forMobile && form.parentNode !== railHost) {
      if (sheet && sheet.open) sheet.close();
      railHost.appendChild(form);
      document.body.classList.remove('sheet-open');
    }
  }

  function openSheet() {
    if (!sheet || typeof sheet.showModal !== 'function') return;
    placeForm(true);
    sheet.showModal();
    document.body.classList.add('sheet-open');
    fetchPreviewCount();
  }
  function closeSheet() {
    if (sheet && sheet.open) sheet.close();
  }

  if (sheet) {
    sheet.addEventListener('close', function () {
      document.body.classList.remove('sheet-open');
      if (openSheetBtn) openSheetBtn.focus();
    });
    sheet.addEventListener('click', function (e) {
      if (e.target === sheet) closeSheet();
    });
  }
  if (openSheetBtn) openSheetBtn.addEventListener('click', openSheet);
  if (closeSheetBtn) closeSheetBtn.addEventListener('click', closeSheet);
  if (sheetClearBtn) sheetClearBtn.addEventListener('click', function () {
    clearAllFields();
    fetchPreviewCount();
  });
  if (sheetApplyBtn) sheetApplyBtn.addEventListener('click', function () {
    closeSheet();
    runSearch(1, true);
  });

  if (mobileMQ) {
    var onMQ = function (e) { placeForm(e.matches); };
    if (typeof mobileMQ.addEventListener === 'function') mobileMQ.addEventListener('change', onMQ);
    placeForm(mobileMQ.matches);
  }

  /* Form submit + live desktop updates / mobile preview */
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (sheet && sheet.open) closeSheet();
    runSearch(1, true);
  });
  form.querySelectorAll('select, input[type="date"], input[type="time"], input[type="checkbox"]').forEach(function (el) {
    el.addEventListener('change', function () {
      syncChipsAndBadge();
      if (sheet && sheet.open) fetchPreviewCount();
      else runSearch(1, true);
    });
  });
  form.querySelectorAll('input[type="text"], input[type="number"]').forEach(function (el) {
    el.addEventListener('input', function () {
      if (sheet && sheet.open) fetchPreviewCount();
    });
  });
  if (resetLink) {
    resetLink.addEventListener('click', function (e) {
      e.preventDefault();
      clearAllFields();
      runSearch(1, true);
    });
  }

  /* ---------- Phase 4.2: consent-first "Search near me" (one-shot, ephemeral, manual always works) ---------- */
  if (nearMeBtn) {
    nearMeBtn.addEventListener('click', function () {
      var radius = parseInt(geoRadiusSel ? geoRadiusSel.value : '10', 10) || 10;
      if (!navigator.geolocation) {
        geoMsg = t('search.geo_unsupported', 'Location search is not supported by this browser — showing manual search. Use area or PIN filters instead.');
        setGeoNote(geoMsg);
        return;
      }
      nearMeBtn.disabled = true;
      navigator.geolocation.getCurrentPosition(
        function (pos) {
          nearMeBtn.disabled = false;
          geoState = { lat: pos.coords.latitude, lng: pos.coords.longitude, radius: radius };
          geoMsg = null;
          if (clearGeoBtn) clearGeoBtn.hidden = false;
          runSearch(1, true);
        },
        function (err) {
          nearMeBtn.disabled = false;
          if (err && err.code === 1) {
            geoMsg = t('search.geo_denied', 'Location permission denied — showing manual search. Use area or PIN filters instead.');
          } else {
            geoMsg = t('search.geo_timeout', 'Location could not be determined (timed out or unavailable) — showing manual search. Use area or PIN filters instead.');
          }
          setGeoNote(geoMsg);
        },
        { enableHighAccuracy: false, timeout: 8000, maximumAge: 0 }
      );
    });
  }
  if (clearGeoBtn) {
    clearGeoBtn.addEventListener('click', function () {
      geoState = null;
      geoMsg = null;
      clearGeoBtn.hidden = true;
      setGeoNote('');
      runSearch(1, true);
    });
  }
  if (geoRadiusSel) {
    geoRadiusSel.addEventListener('change', function () {
      if (!geoState) return;
      geoState.radius = parseInt(geoRadiusSel.value, 10) || 10;
      runSearch(1, true);
    });
  }

  /* Sticky compact mobile search input */
  if (quickSearch) {
    var qTimer = null;
    var applyQuick = function () {
      var val = quickSearch.value.trim();
      var qEl = document.getElementById('f_q');
      var pinEl = document.getElementById('f_pin');
      var locEl = document.getElementById('f_loc');
      if (/^[1-9][0-9]{5}$/.test(val)) {
        if (pinEl) pinEl.value = val;
        if (qEl) qEl.value = '';
        if (locEl) locEl.value = '';
      } else {
        if (qEl) qEl.value = val;
        if (pinEl && val === '') pinEl.value = '';
      }
      runSearch(1, true);
    };
    quickSearch.addEventListener('input', function () {
      if (qTimer) clearTimeout(qTimer);
      qTimer = setTimeout(applyQuick, 280);
    });
    quickSearch.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        if (qTimer) clearTimeout(qTimer);
        applyQuick();
      }
    });
  }

  /* 1-tap quick chips */
  if (quickChipsWrap) {
    quickChipsWrap.addEventListener('click', function (e) {
      var availChip = e.target.closest('[data-quick-avail]');
      if (availChip) {
        e.preventDefault();
        var cb = document.getElementById('f_avail');
        if (cb) cb.checked = !cb.checked;
        runSearch(1, true);
        return;
      }
      var catChip = e.target.closest('[data-quick-cat]');
      if (catChip) {
        e.preventDefault();
        var slug = catChip.getAttribute('data-quick-cat') || '';
        var sel = document.getElementById('f_cat');
        if (sel) sel.value = (sel.value === slug && slug !== '') ? '' : slug;
        runSearch(1, true);
      }
    });
  }

  /* Removable active filter chips above results */
  if (activeChipsWrap) {
    activeChipsWrap.addEventListener('click', function (e) {
      var clearBtn = e.target.closest('[data-clear-all]');
      if (clearBtn) {
        e.preventDefault();
        clearAllFields();
        runSearch(1, true);
        return;
      }
      var rem = e.target.closest('[data-remove-filter]');
      if (!rem) return;
      e.preventDefault();
      var k = rem.getAttribute('data-remove-filter');
      var el = form.querySelector('[name="' + k + '"]');
      if (el) {
        if (el.type === 'checkbox') el.checked = false;
        else el.value = '';
      }
      if (k === 'pin_code' && quickSearch && /^[1-9][0-9]{5}$/.test(quickSearch.value.trim())) quickSearch.value = '';
      runSearch(1, true);
    });
  }

  /* Pagination */
  results.addEventListener('click', function (e) {
    var link = e.target && e.target.closest ? e.target.closest('.pagination a.page-link') : null;
    if (!link) return;
    var p = parseInt(link.getAttribute('data-page') || '', 10);
    if (!p) {
      var href = link.getAttribute('href') || '';
      var qIdx = href.indexOf('?');
      if (qIdx !== -1) p = parseInt(new URLSearchParams(href.slice(qIdx + 1)).get('page') || '', 10);
    }
    if (!p || p < 1) return;
    e.preventDefault();
    runSearch(p, true);
    if (countEl && typeof countEl.scrollIntoView === 'function') {
      countEl.scrollIntoView({ block: 'start', behavior: 'auto' });
    }
  });

  window.addEventListener('popstate', function () {
    syncFormFromParams(window.location.search);
    var p = parseInt(new URLSearchParams(window.location.search).get('page') || '1', 10) || 1;
    runSearch(p, false);
  });
})();
