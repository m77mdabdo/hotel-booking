// Nuzul — progressive enhancement only. Every page works without JavaScript.
(function () {
  'use strict';

  // Mobile navigation
  var toggle = document.querySelector('[data-nav-toggle]');
  var nav = document.getElementById('site-nav');
  if (toggle && nav) {
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Confirmation before destructive actions: <form data-confirm="Cancel this booking?">
  document.addEventListener('submit', function (event) {
    var form = event.target;
    var message = form.getAttribute('data-confirm');
    if (message && !window.confirm(message)) {
      event.preventDefault();
      return;
    }
    // Prevent double submits (the server is idempotent too)
    var button = form.querySelector('[type="submit"][data-once]');
    if (button) {
      window.setTimeout(function () { button.disabled = true; }, 0);
    }
  });

  // Keep check-out after check-in in any date pair
  function addDays(value, days) {
    // Work in UTC so the local timezone can never shift the date by one day
    var d = new Date(value + 'T00:00:00Z');
    d.setUTCDate(d.getUTCDate() + days);
    return d.toISOString().slice(0, 10);
  }
  document.querySelectorAll('[data-check-in]').forEach(function (checkIn) {
    var scope = checkIn.form || document;
    var checkOut = scope.querySelector('[data-check-out]');
    if (!checkOut) { return; }
    checkIn.addEventListener('change', function () {
      if (!checkIn.value) { return; }
      var min = addDays(checkIn.value, 1);
      checkOut.min = min;
      if (!checkOut.value || checkOut.value < min) { checkOut.value = min; }
    });
  });

  // Auto-submit filter selects: <select data-autosubmit>
  document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () { el.form && el.form.submit(); });
  });
})();
