/* KaajBondhu — Availability form helpers */
(function () {
  var form = document.getElementById('availabilityForm');
  if (!form) return;
  var status = form.querySelector('[name="status"]');
  var start = form.querySelector('[name="start_time"]');
  var end = form.querySelector('[name="end_time"]');
  function sync() {
    var disabled = status && status.value === 'not_available';
    [start, end].forEach(function (el) { if (el) el.disabled = !!disabled; });
  }
  if (status) { status.addEventListener('change', sync); sync(); }
  form.addEventListener('submit', function (e) {
    if (status && status.value !== 'not_available' && start && end && start.value && end.value && start.value >= end.value) {
      e.preventDefault();
      alert('End time must be after start time.');
      end.focus();
    }
  });
})();
