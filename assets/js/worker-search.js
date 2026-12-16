/* KaajBondhu - Worker search: progressive enhancement with pagination, abort guard & accessible errors */
(function () {
  var form = document.getElementById('workerSearchForm');
  var results = document.getElementById('workerResults');
  var countBanner = document.getElementById('workerCountBanner');
  if (!form || !results) return;

  var apiUrl = form.getAttribute('data-api') || 'api/search-workers.php';
  var detailsBase = form.getAttribute('data-details-url') || 'worker-details.php';
  var resetUrl = form.getAttribute('action') || 'find-worker.php';
  var debounce;
  var activeController = null;
  var requestSeq = 0;

  function esc(str) {
    var d = document.createElement('div');
    d.textContent = str == null ? '' : String(str);
    return d.innerHTML;
  }

  function formatIsoDate(iso) {
    if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '';
    var parts = iso.split('-');
    var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    var mIdx = parseInt(parts[1], 10) - 1;
    if (mIdx < 0 || mIdx > 11) return iso;
    return parts[2] + ' ' + months[mIdx] + ' ' + parts[0];
  }

  function buildParams(pageNum) {
    var params = new URLSearchParams(new FormData(form));
    Array.from(params.keys()).forEach(function (k) {
      if (!params.get(k)) params.delete(k);
    });
    if (pageNum && pageNum > 1) {
      params.set('page', String(pageNum));
    } else {
      params.delete('page');
    }
    return params;
  }

  function renderCard(w) {
    var isDemo = Number(w.is_demo) === 1;
    var verified = !isDemo && w.verification_status === 'verified';
    var badgeClass = verified ? 'badge-verified' : 'badge-pending';
    var badgeLabel = verified ? '✓ Verified' : (isDemo ? 'Demo Profile' : 'Unverified');
    var availClass = w.avail_status === 'available' ? 'ok' : (w.avail_status === 'partial' ? 'warn' : 'muted');
    var availLabel = w.avail_status === 'available' ? 'Available'
      : (w.avail_status === 'partial' ? 'Partially Available'
      : (w.avail_status === 'not_available' ? 'Not Available' : 'Availability not confirmed'));
    var expNum = Number(w.experience || 0);
    var expUnit = expNum === 1 ? 'yr' : 'yrs';
    var timeHtml = ((w.avail_status === 'available' || w.avail_status === 'partial') && (w.start_time || w.end_time))
      ? '<li><strong>Hours:</strong> ' + esc((w.start_time || '').slice(0, 5)) + ' – ' + esc((w.end_time || '').slice(0, 5)) + '</li>'
      : '';
    var demoHtml = isDemo ? '<p class="demo-label">Fictional Demo Profile – Not a Real Service Provider</p>' : '';
    var updatedHtml = w.last_updated_formatted ? '<li class="hint">Updated: ' + esc(w.last_updated_formatted) + '</li>' : '';
    var pinPart = w.pin_code ? ' · PIN ' + esc(w.pin_code) : '';
    var profileUrl = detailsBase + '?id=' + encodeURIComponent(w.id);

    return '<article class="worker-card">' +
      '<div class="worker-card-top">' +
        '<img src="' + esc(w.photo_url) + '" width="56" height="56" alt="Profile photo of ' + esc(w.user_name) + '" loading="lazy" class="worker-photo">' +
        '<div class="worker-head">' +
          '<div class="worker-title-row">' +
            '<h3>' + esc(w.user_name) + '</h3>' +
            '<span class="badge ' + badgeClass + '">' + badgeLabel + '</span>' +
          '</div>' +
          '<p class="worker-cat">' + esc(w.category_label) + '</p>' +
        '</div>' +
      '</div>' +
      '<p class="worker-loc">' + esc(w.location_label) + pinPart + '</p>' +
      demoHtml +
      '<ul class="worker-meta">' +
        '<li><strong>Experience:</strong> ' + expNum + ' ' + expUnit + '</li>' +
        '<li><strong>Expected wage:</strong> ' + esc(w.wage_formatted) + '</li>' +
        '<li><strong>Availability:</strong> <span class="avail avail-' + availClass + '">' + esc(availLabel) + '</span>' +
          (w.avail_date_formatted ? ' (' + esc(w.avail_date_formatted) + ')' : '') + '</li>' +
        timeHtml +
        updatedHtml +
      '</ul>' +
      '<div class="card-actions">' +
        '<a class="btn btn-primary btn-sm" href="' + esc(profileUrl) + '">View Profile</a>' +
        '<a class="btn btn-outline btn-sm" href="' + esc(profileUrl + '#contact') + '">Contact Worker</a>' +
      '</div>' +
    '</article>';
  }

  function renderPagination(d, params) {
    var totalPages = Number(d.total_pages || 1);
    var curPage = Number(d.page || 1);
    if (totalPages <= 1) return '';
    var html = '<nav class="pagination" aria-label="Pagination">';
    for (var i = 1; i <= totalPages; i++) {
      var p = new URLSearchParams(params.toString());
      if (i > 1) p.set('page', String(i)); else p.delete('page');
      var qs = p.toString();
      var href = resetUrl + (qs ? '?' + qs : '');
      var active = i === curPage ? ' active' : '';
      var ariaCur = i === curPage ? ' aria-current="page"' : '';
      html += '<a class="page-link' + active + '" href="' + esc(href) + '" data-page="' + i + '"' + ariaCur + '>' + i + '</a>';
    }
    return html + '</nav>';
  }

  function syncFormFromUrl() {
    var urlParams = new URLSearchParams(window.location.search);
    Array.from(form.elements).forEach(function (el) {
      if (!el.name) return;
      if (el.type === 'checkbox') {
        el.checked = urlParams.get(el.name) === el.value;
      } else if (el.type !== 'submit' && el.type !== 'button') {
        el.value = urlParams.get(el.name) || '';
      }
    });
    var p = parseInt(urlParams.get('page') || '1', 10);
    return isNaN(p) || p < 1 ? 1 : p;
  }

  function renderError(message, params) {
    var qs = params.toString();
    var directUrl = resetUrl + (qs ? '?' + qs : '');
    results.innerHTML =
      '<div class="alert alert-error" role="alert">' +
        '<p class="no-top-margin">' + esc(message) + '</p>' +
        '<div class="btn-group">' +
          '<button type="button" class="btn btn-primary btn-sm" id="retrySearchBtn">Retry Search</button>' +
          '<a class="btn btn-outline btn-sm" href="' + esc(directUrl) + '">Load Results Directly</a>' +
        '</div>' +
      '</div>';
    var retryBtn = document.getElementById('retrySearchBtn');
    if (retryBtn) {
      retryBtn.addEventListener('click', function () {
        var curPage = parseInt(params.get('page') || '1', 10) || 1;
        load(curPage, false);
      });
    }
  }

  function load(pageNum, historyMode) {
    var params = buildParams(pageNum || 1);
    var qs = params.toString();
    var nextUrl = window.location.pathname + (qs ? '?' + qs : '');
    if (historyMode === 'push' && window.history && window.history.pushState) {
      window.history.pushState(null, '', nextUrl);
    } else if (historyMode === 'replace' && window.history && window.history.replaceState) {
      window.history.replaceState(null, '', nextUrl);
    }

    if (activeController && typeof activeController.abort === 'function') {
      activeController.abort();
    }
    activeController = typeof AbortController === 'function' ? new AbortController() : null;
    var seq = ++requestSeq;

    results.setAttribute('aria-busy', 'true');
    results.innerHTML = '<div class="empty-state" role="status"><span class="spinner" aria-hidden="true"></span><p>Searching local workers…</p></div>';

    var fetchOpts = { headers: { 'Accept': 'application/json' } };
    if (activeController) fetchOpts.signal = activeController.signal;

    fetch(apiUrl + (qs ? '?' + qs : ''), fetchOpts)
      .then(function (r) {
        if (!r.ok) {
          return r.json().catch(function () { return { success: false, message: 'Search request failed (HTTP ' + r.status + ').' }; });
        }
        return r.json();
      })
      .then(function (json) {
        if (seq !== requestSeq) return;
        results.setAttribute('aria-busy', 'false');
        if (!json || !json.success) {
          renderError((json && json.message) || 'Search could not be completed. Please try again.', params);
          return;
        }
        var d = json.data || {};
        var workers = d.workers || [];
        if (countBanner) {
          var countText = Number(d.total || 0) + ' worker(s) matched your criteria';
          if ((params.get('date') || params.get('available_only')) && d.target_date) {
            countText += ' for ' + formatIsoDate(d.target_date);
          }
          countBanner.textContent = countText;
        }
        if (!workers.length) {
          results.innerHTML =
            '<div class="empty-state">' +
              '<div class="big" aria-hidden="true">🔍</div>' +
              '<h3>No Matching Workers Found</h3>' +
              '<p class="hint empty-state-copy">No workers matched your selected category, location or date/time criteria. Try broadening your filters or clearing the date filter.</p>' +
              '<div class="btn-group btn-group-center"><a class="btn btn-outline btn-sm" href="' + esc(resetUrl) + '">Clear All Filters</a></div>' +
            '</div>';
          return;
        }
        results.innerHTML = '<div class="grid grid-3">' + workers.map(renderCard).join('') + '</div>' + renderPagination(d, params);
      })
      .catch(function (err) {
        if (err && err.name === 'AbortError') return;
        if (seq !== requestSeq) return;
        results.setAttribute('aria-busy', 'false');
        renderError('Could not reach the search service. Check your connection and retry, or load results directly.', params);
      });
  }

  form.addEventListener('change', function () {
    clearTimeout(debounce);
    debounce = setTimeout(function () { load(1, 'push'); }, 150);
  });

  form.addEventListener('input', function (e) {
    var t = e.target;
    if (!t || (t.tagName !== 'INPUT' && t.tagName !== 'TEXTAREA')) return;
    if (t.type === 'checkbox' || t.type === 'radio' || t.type === 'date' || t.type === 'time') return;
    clearTimeout(debounce);
    debounce = setTimeout(function () { load(1, 'push'); }, 350);
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    clearTimeout(debounce);
    load(1, 'push');
  });

  results.addEventListener('click', function (e) {
    var link = e.target && e.target.closest ? e.target.closest('.page-link') : null;
    if (!link) return;
    var p = parseInt(link.getAttribute('data-page') || '', 10);
    if (isNaN(p) || p < 1) {
      try {
        var u = new URL(link.getAttribute('href') || '', window.location.href);
        p = parseInt(u.searchParams.get('page') || '', 10);
      } catch (err) {
        p = NaN;
      }
    }
    if (isNaN(p) || p < 1) return;
    e.preventDefault();
    load(p, 'push');
    if (countBanner && typeof countBanner.scrollIntoView === 'function') {
      countBanner.scrollIntoView({ behavior: 'auto', block: 'start' });
    }
  });

  window.addEventListener('popstate', function () {
    var page = syncFormFromUrl();
    load(page, 'none');
  });
})();
