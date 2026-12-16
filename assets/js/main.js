/* KaajBondhu - Main JS: accessible mobile nav, alert handling, submit guard */
(function () {
  var toggle = document.getElementById('navToggle');
  var nav = document.getElementById('mainNav');
  var header = toggle ? toggle.closest('.site-header') : null;

  function setMenuOpen(open, returnFocus) {
    if (!toggle || !nav) return;
    nav.classList.toggle('open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    if (!open && returnFocus) toggle.focus();
  }

  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      setMenuOpen(!nav.classList.contains('open'), false);
    });
    document.addEventListener('keydown', function (e) {
      if ((e.key === 'Escape' || e.key === 'Esc') && nav.classList.contains('open')) {
        setMenuOpen(false, true);
      }
    });
    document.addEventListener('click', function (e) {
      if (!nav.classList.contains('open')) return;
      if (header && !header.contains(e.target)) {
        setMenuOpen(false, false);
      }
    });
    window.addEventListener('resize', function () {
      if (window.innerWidth >= 768 && nav.classList.contains('open')) {
        setMenuOpen(false, false);
      }
    });
  }

  // Only auto-dismiss transient success flashes explicitly opted in; never auto-hide errors or info notices.
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  document.querySelectorAll('.alert-success[data-auto-dismiss="true"]').forEach(function (el) {
    setTimeout(function () {
      if (reduceMotion) {
        el.remove();
        return;
      }
      el.style.transition = 'opacity .16s';
      el.style.opacity = '0';
      setTimeout(function () { el.remove(); }, 180);
    }, 6000);
  });

  // Prevent accidental double submit on opted-in POST forms without blocking HTML5 validation.
  document.querySelectorAll('form[data-submit-once="true"]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var btn = form.querySelector('button[type="submit"]');
      if (btn) {
        btn.disabled = true;
        btn.setAttribute('aria-disabled', 'true');
      }
    });
  });
})();
