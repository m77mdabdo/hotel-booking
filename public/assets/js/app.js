// Nuzul — progressive enhancement on top of the template's jQuery/Bootstrap. Every page works without it.
(function () {
  'use strict';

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
    var d = new Date(value + 'T00:00:00Z'); // UTC so the local timezone never shifts the date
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
    el.addEventListener('change', function () { if (el.form) { el.form.submit(); } });
  });

  // Checkout: each online option carries its gateway code
  var gatewayField = document.querySelector('[data-gateway-field]');
  if (gatewayField) {
    document.querySelectorAll('input[name="payment_method"][data-gateway]').forEach(function (radio) {
      radio.addEventListener('change', function () { if (radio.checked) { gatewayField.value = radio.getAttribute('data-gateway'); } });
    });
  }

  // Notification bell: refresh count and list every 30 s while the tab is visible
  var bell = document.querySelector('[data-bell]');
  if (bell && window.fetch) {
    var countEl = bell.querySelector('[data-bell-count]');
    var listEl = bell.querySelector('[data-bell-list]');
    var openBase = bell.getAttribute('data-open-base');

    var render = function (data) {
      countEl.hidden = data.unread === 0;
      countEl.textContent = data.unread > 99 ? '99+' : String(data.unread);
      if (!listEl) { return; }
      listEl.textContent = '';
      if (data.items.length === 0) {
        var empty = document.createElement('div');
        empty.className = 'bell-empty';
        empty.textContent = bell.getAttribute('data-empty') || '';
        listEl.appendChild(empty);
        return;
      }
      data.items.forEach(function (n) {
        // Built with textContent only: notification text can never inject markup
        var a = document.createElement('a');
        a.className = 'bell-item' + (n.read ? '' : ' unread');
        a.href = openBase + '/' + encodeURIComponent(n.id) + '/open';
        var title = document.createElement('strong');
        title.textContent = n.title;
        var body = document.createElement('span');
        body.textContent = n.body;
        var time = document.createElement('time');
        time.textContent = n.time || n.created_at.slice(0, 16);
        a.appendChild(title); a.appendChild(body); a.appendChild(time);
        listEl.appendChild(a);
      });
    };

    var poll = function () {
      if (document.hidden) { return; }
      fetch(bell.getAttribute('data-feed'), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) { if (data) { render(data); } })
        .catch(function () { /* offline: try again next tick */ });
    };
    window.setInterval(poll, 30000);
    document.addEventListener('visibilitychange', poll);
  }
})();
