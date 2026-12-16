/* KaajBondhu — Live AJAX Worker Search (graceful fallback to normal GET form)
 * Handles stale-response cancellation, pagination, popstate restore, aria-busy, and persistent errors.
 */
(function () {
  var form = document.getElementById('workerSearchForm');
  var results = document.getElementById('workerResults');
  var countEl = document.getElementById('workerCountBanner');
  if (!form || !results) return;

  var apiUrl = form.getAttribute('data-api') || 'api/search-workers.php';
  var detailsBase = form.getAttribute('data-details-url') || 'worker-details.php';
  var resetUrl = form.getAttribute('action') || window.location.pathname || 'find-worker.php';
  var activeController = null;
  var requestSeq = 0;

  var ICONS = {
    pin: '<svg class="ico ico-xs" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
    clock: '<svg class="ico ico-xs" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
    check: '<svg class="ico ico-xs" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>',
    alert: '<svg class="ico" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
    search: '<svg class="ico ico-xl" width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>',
    droplet: '<svg class="ico ico-xs" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>',
    bolt: '<svg class="ico ico-xs" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>',
    hammer: '<svg class="ico ico-xs" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 12l-8.5 8.5a2.12 2.12 0 1 1-3-3L12 9"/><path d="M17.64 15L22 10.64"/></svg>',
    brush: '<svg class="ico ico-xs" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.06 11.9l8.07-8.06a2.85 2.85 0 1 1 4.03 4.03l-8.06 8.08"/></svg>',
    layers: '<svg class="ico ico-xs" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>',
    sparkles: '<svg class="ico ico-xs" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2L12 3z"/></svg>',
    sprout: '<svg class="ico ico-xs" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/></svg>',
    hardhat: '<svg class="ico ico-xs" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 18a1 1 0 0 0 1 1h18a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1H3a1 1 0 0 0-1 1v2z"/><path d="M4 15v-3a8 8 0 0 1 16 0v3"/></svg>',
    wrench: '<svg class="ico ico-xs" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>',
    grid: '<svg class="ico ico-xs" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>'
  };

  function catIcon(slug) {
    var map = { plumber: 'droplet', electrician: 'bolt', carpenter: 'hammer', painter: 'brush', mason: 'layers', cleaner: 'sparkles', 'agricultural-worker': 'sprout', 'construction-helper': 'hardhat', mechanic: 'wrench' };
    return ICONS[map[slug] || 'grid'];
  }
  function catTheme(slug) {
    var map = { plumber: 'cat-blue', electrician: 'cat-amber', carpenter: 'cat-peach', painter: 'cat-lime', mason: 'cat-rose', cleaner: 'cat-teal', 'agricultural-worker': 'cat-green', 'construction-helper': 'cat-sand', mechanic: 'cat-slate' };
    return map[slug] || 'cat-violet';
  }
  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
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
    var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return m[3] + ' ' + (months[parseInt(m[2], 10) - 1] || m[2]) + ' ' + m[1];
  }

  function renderCard(w) {
    var availCls = 'avail-muted', availTxt = 'Not Confirmed';
    if (w.avail_status === 'available') { availCls = 'avail-ok'; availTxt = 'Available'; }
    else if (w.avail_status === 'partial') { availCls = 'avail-warn'; availTxt = 'Partially Available'; }
    else if (w.avail_status === 'not_available') { availCls = 'avail-off'; availTxt = 'Not Available'; }

    var slug = String(w.category_slug || 'other');
    var theme = catTheme(slug);
    var badge = '';
    if (w.is_demo) badge = '<span class="badge badge-demo">Demo Profile</span>';
    else if (w.verification_status === 'verified') badge = '<span class="badge badge-verified">' + ICONS.check + ' Verified</span>';
    else if (w.verification_status === 'pending') badge = '<span class="badge badge-pending">Pending</span>';

    var hasRealPhoto = w.photo_url && String(w.photo_url).indexOf('default-worker.svg') === -1;
    var avatar = hasRealPhoto
      ? '<img src="' + esc(w.photo_url) + '" width="58" height="58" alt="Profile photo of ' + esc(w.user_name) + '" loading="lazy" class="worker-photo">'
      : '<div class="worker-initials ' + esc(theme) + '" aria-hidden="true">' + esc(initials(w.user_name)) + '</div>';

    var demo = w.is_demo ? '<p class="demo-label">Fictional Demo Profile &ndash; Not a Real Service Provider</p>' : '';
    var hours = (w.start_time && w.end_time && w.avail_status !== 'not_available')
      ? '<div class="worker-stat"><dt>Hours</dt><dd>' + esc(String(w.start_time).slice(0, 5) + '–' + String(w.end_time).slice(0, 5)) + '</dd></div>'
      : '';
    var updated = w.last_updated_formatted
      ? '<p class="worker-updated">' + ICONS.clock + ' Updated ' + esc(w.last_updated_formatted) + '</p>'
      : '';
    var exp = parseInt(w.experience, 10) || 0;
    var expLabel = exp + ' ' + (exp === 1 ? 'yr' : 'yrs');
    var profileUrl = detailsBase + '?id=' + encodeURIComponent(w.id);

    return (
      '<article class="worker-card">' +
        '<div class="worker-card-top">' +
          avatar +
          '<div class="worker-head">' +
            '<h3><a href="' + esc(profileUrl) + '">' + esc(w.user_name) + '</a></h3>' +
            '<p class="worker-cat">' + catIcon(slug) + '<span>' + esc(w.category_label) + '</span></p>' +
          '</div>' +
        '</div>' +
        '<div class="worker-meta-row">' +
          '<span class="avail-pill ' + availCls + '"><span class="avail-dot" aria-hidden="true"></span><span>' + availTxt + '</span></span>' +
          badge +
        '</div>' +
        demo +
        '<p class="worker-loc">' + ICONS.pin + '<span>' + esc(w.location_label) + (w.pin_code ? ' &middot; PIN ' + esc(w.pin_code) : '') + '</span></p>' +
        '<dl class="worker-stats">' +
          '<div class="worker-stat"><dt>Expected Wage</dt><dd class="worker-wage">' + esc(w.wage_formatted) + '</dd></div>' +
          '<div class="worker-stat"><dt>Experience</dt><dd>' + esc(expLabel) + '</dd></div>' +
          '<div class="worker-stat"><dt>Date</dt><dd>' + esc(w.avail_date_formatted || w.avail_date || '') + '</dd></div>' +
          hours +
        '</dl>' +
        updated +
        '<div class="card-actions">' +
          '<a class="btn btn-primary btn-sm" href="' + esc(profileUrl) + '">View Profile</a>' +
          '<a class="btn btn-outline btn-sm" href="' + esc(profileUrl) + '#contact">Contact Worker</a>' +
        '</div>' +
      '</article>'
    );
  }

  function renderPagination(page, totalPages, params) {
    if (!totalPages || totalPages <= 1) return '';
    var html = '<nav class="pagination" aria-label="Pagination">';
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
    if (countEl) countEl.textContent = 'Search temporarily unavailable';
    var retryUrl = resetUrl + (params.toString() ? '?' + params.toString() : '');
    results.innerHTML =
      '<div class="alert alert-error" role="alert">' +
        '<span class="alert-ico" aria-hidden="true">' + ICONS.alert + '</span>' +
        '<div class="alert-body">' +
          '<strong>Could not load worker results.</strong> ' + esc(message || 'Please check your connection and try again.') +
          '<div class="alert-actions">' +
            '<button type="button" class="btn btn-outline btn-sm" id="retrySearchBtn">Retry Search</button>' +
            '<a class="btn btn-outline btn-sm" href="' + esc(retryUrl) + '">Reload Results</a>' +
          '</div>' +
        '</div>' +
      '</div>';
    var retryBtn = document.getElementById('retrySearchBtn');
    if (retryBtn) retryBtn.addEventListener('click', function () {
      var p = parseInt(params.get('page') || '1', 10) || 1;
      runSearch(p, false);
    });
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
  }

  function setLoading(loading) {
    results.classList.toggle('is-loading', loading);
    results.setAttribute('aria-busy', loading ? 'true' : 'false');
    if (loading && countEl) countEl.textContent = 'Updating worker results…';
    var existing = document.getElementById('searchLoadingBar');
    if (loading && !existing) {
      var bar = document.createElement('div');
      bar.id = 'searchLoadingBar';
      bar.className = 'loading-bar';
      bar.setAttribute('role', 'status');
      bar.innerHTML = '<span class="loading-spinner" aria-hidden="true"></span><span>Searching available workers…</span>';
      results.insertBefore(bar, results.firstChild);
    } else if (!loading && existing && existing.parentNode) {
      existing.parentNode.removeChild(existing);
    }
  }

  function runSearch(page, updateHistory) {
    var targetPage = page && page > 0 ? page : 1;
    var params = collectParams(targetPage);
    if (activeController && typeof activeController.abort === 'function') activeController.abort();
    activeController = typeof AbortController === 'function' ? new AbortController() : null;
    var mySeq = ++requestSeq;
    setLoading(true);

    var fetchOpts = { headers: { 'Accept': 'application/json' } };
    if (activeController) fetchOpts.signal = activeController.signal;

    fetch(apiUrl + '?' + params.toString(), fetchOpts)
      .then(function (r) {
        if (!r.ok) throw new Error('Server returned status ' + r.status + '.');
        return r.json();
      })
      .then(function (json) {
        if (mySeq !== requestSeq) return;
        setLoading(false);
        if (!json || !json.success || !json.data) {
          renderError((json && json.message) || 'Please try again.', params);
          return;
        }
        var d = json.data;
        if (countEl) {
          var suffix = (params.get('available_only') || params.get('date')) && d.target_date
            ? ' for ' + formatIsoDate(d.target_date) : '';
          countEl.textContent = d.total + ' worker(s) matched your criteria' + suffix;
        }
        if (updateHistory !== false) {
          var nextUrl = resetUrl + (params.toString() ? '?' + params.toString() : '');
          window.history.pushState({ page: d.page || 1 }, '', nextUrl);
        }
        if (!d.workers || d.workers.length === 0) {
          results.innerHTML =
            '<div class="empty-state">' +
              '<div class="empty-ico" aria-hidden="true">' + ICONS.search + '</div>' +
              '<h3>No Matching Workers Found</h3>' +
              '<p class="hint">Try removing the date/time restriction, clearing the PIN filter, or searching a broader block or district.</p>' +
              '<a class="btn btn-outline btn-sm" href="' + esc(resetUrl) + '">Reset Filters</a>' +
            '</div>';
          return;
        }
        results.innerHTML =
          '<div class="results-grid">' + d.workers.map(renderCard).join('') + '</div>' +
          renderPagination(d.page || targetPage, d.total_pages || 1, params);
      })
      .catch(function (err) {
        if (err && err.name === 'AbortError') return;
        if (mySeq !== requestSeq) return;
        renderError('Network error while contacting the search service.', params);
      });
  }

  form.addEventListener('submit', function (e) { e.preventDefault(); runSearch(1, true); });
  form.querySelectorAll('select, input[type="date"], input[type="time"], input[type="checkbox"]').forEach(function (el) {
    el.addEventListener('change', function () { runSearch(1, true); });
  });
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
