/* KaajBondhu — Core UI Scripts (no frameworks, minimal footprint) */
(function () {
  var navToggle = document.getElementById('navToggle');
  var mainNav = document.getElementById('mainNav');

  function setNavOpen(open, returnFocus) {
    if (!navToggle || !mainNav) return;
    mainNav.classList.toggle('open', open);
    navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    navToggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    if (!open && returnFocus) navToggle.focus();
  }

  if (navToggle && mainNav) {
    navToggle.addEventListener('click', function () {
      setNavOpen(!mainNav.classList.contains('open'), false);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && mainNav.classList.contains('open')) {
        setNavOpen(false, true);
      }
    });
    document.addEventListener('click', function (e) {
      if (!mainNav.classList.contains('open')) return;
      if (!mainNav.contains(e.target) && !navToggle.contains(e.target) && !(e.target.closest && e.target.closest('[data-nav-open]'))) {
        setNavOpen(false, false);
      }
    });
    window.addEventListener('resize', function () {
      if (window.innerWidth > 980 && mainNav.classList.contains('open')) {
        setNavOpen(false, false);
      }
    });
  }

  // Bottom tab "More" opens the full navigation drawer.
  document.querySelectorAll('[data-nav-open]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (!navToggle || !mainNav) return;
      var willOpen = !mainNav.classList.contains('open');
      setNavOpen(willOpen, false);
      document.querySelectorAll('[data-nav-open]').forEach(function (b) {
        b.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      });
      if (willOpen) {
        var firstLink = mainNav.querySelector('a, button');
        if (firstLink) firstLink.focus();
      }
    });
  });

  // Auto-dismiss ONLY explicitly opted-in success flashes; errors/info always persist.
  document.querySelectorAll('.alert-success[data-auto-dismiss="true"]').forEach(function (el) {
    setTimeout(function () {
      el.style.transition = 'opacity .35s ease';
      el.style.opacity = '0';
      setTimeout(function () {
        if (el.parentNode) el.parentNode.removeChild(el);
      }, 380);
    }, 6000);
  });

  // Password visibility toggles (progressive enhancement on Login / Register)
  var eyeShow = '<svg class="ico ico-sm" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
  var eyeHide = '<svg class="ico ico-sm" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
  document.querySelectorAll('[data-pw-toggle]').forEach(function (btn) {
    var targetId = btn.getAttribute('data-pw-toggle');
    var input = targetId ? document.getElementById(targetId) : null;
    if (!input) return;
    btn.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      btn.innerHTML = show ? eyeHide : eyeShow;
    });
  });

  // Prevent accidental double submission on POST forms marked data-submit-once.
  document.querySelectorAll('form[data-submit-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var btn = form.querySelector('button[type="submit"]:not([disabled])');
      if (!btn) return;
      btn.setAttribute('aria-busy', 'true');
      btn.disabled = true;
    });
  });

  // Confirm destructive actions marked with data-confirm (e.g. Delete availability)
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      var msg = el.getAttribute('data-confirm');
      if (msg && !window.confirm(msg)) e.preventDefault();
    });
  });
})();
