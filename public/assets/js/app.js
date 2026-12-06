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

// Home hero: cross-fade between destination photos every 7 s (paused when the tab is hidden or motion is reduced)
(function () {
  var slides = document.querySelectorAll('.nz-hero-slide');
  var caption = document.querySelector('[data-hero-caption]');
  if (slides.length < 2 || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) { return; }
  var current = 0;
  window.setInterval(function () {
    if (document.hidden) { return; }
    slides[current].classList.remove('is-active');
    current = (current + 1) % slides.length;
    slides[current].classList.add('is-active');
    if (caption) { caption.textContent = slides[current].getAttribute('data-caption'); }
  }, 7000);
})();

// Promo codes: click to copy
document.querySelectorAll('[data-copy]').forEach(function (el) {
  el.addEventListener('click', function () {
    if (!navigator.clipboard) { return; }
    navigator.clipboard.writeText(el.getAttribute('data-copy')).then(function () {
      el.classList.add('is-copied');
      window.setTimeout(function () { el.classList.remove('is-copied'); }, 1400);
    });
  });
});

// Checkout: live price from the server whenever extras, rooms, guests, the code or points change
(function () {
  var form = document.querySelector('[data-checkout]');
  if (!form || !window.fetch) { return; }
  var promoInput = form.querySelector('#promo_code');
  var promoError = form.querySelector('[data-promo-error]');
  var promoOk = form.querySelector('[data-promo-ok]');
  var button = form.querySelector('[data-book-button]');
  var applied = promoInput && promoInput.value.trim() !== '' ? promoInput.value.trim() : '';
  var timer = null;

  function set(key, value) {
    var node = form.querySelector('[data-q="' + key + '"]');
    if (node) { node.textContent = value || ''; }
  }
  function show(name, visible) {
    var node = form.querySelector('[data-q-' + name + '-wrap]');
    if (node) { node.hidden = !visible; }
  }

  function quote() {
    var params = new URLSearchParams(form.getAttribute('data-stay'));
    params.set('guests', form.querySelector('#guests').value);
    params.set('rooms', form.querySelector('#rooms').value);
    form.querySelectorAll('input[name="extras[]"]:checked').forEach(function (x) { params.append('extras[]', x.value); });
    var points = form.querySelector('#points');
    if (points && Number(points.value) > 0) { params.set('points', points.value); }
    if (applied) { params.set('promo_code', applied); }

    // Several rooms are paid at the hotel
    var many = Number(form.querySelector('#rooms').value) > 1;
    form.querySelectorAll('[data-online-option]').forEach(function (opt) {
      opt.hidden = many;
      if (many) { var r = opt.querySelector('input'); if (r.checked) { form.querySelector('input[value="pay_at_hotel"]').checked = true; } }
    });

    fetch(form.getAttribute('data-quote-url') + '?' + params.toString(), { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (body) { return { ok: r.ok, body: body }; }); })
      .then(function (res) {
        var q = res.body;
        if (!res.ok) {
          if (q.field === 'promo_code' && promoError) {
            promoError.textContent = q.error; promoError.hidden = false; promoOk.hidden = true; applied = '';
            quote();
          }
          return;
        }
        set('room', q.room);
        set('extras_total', q.extras.length ? q.extras.map(function (x) { return x.amount; }).join(' + ') : '');
        show('extras', q.extras.length > 0);
        set('promo', q.promo); set('discount', q.discount); show('discount', !!q.discount);
        set('points', q.points); show('points', !!q.points);
        set('total', q.total); show('rooms', q.rooms > 1);
        set('grand_total', q.grand_total);
        if (button) { button.textContent = q.button; }
        if (promoOk && q.promo) { promoOk.textContent = q.promo; promoOk.hidden = false; if (promoError) { promoError.hidden = true; } }
      })
      .catch(function () { /* the server checks everything again on submit */ });
  }

  function later() { window.clearTimeout(timer); timer = window.setTimeout(quote, 250); }
  form.querySelectorAll('[data-quote]').forEach(function (el) { el.addEventListener('change', later); el.addEventListener('input', later); });
  var apply = form.querySelector('[data-apply-promo]');
  if (apply) {
    apply.addEventListener('click', function () { applied = promoInput.value.trim(); if (promoError) { promoError.hidden = true; } quote(); });
    promoInput.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); apply.click(); } });
  }
  var usePoints = form.querySelector('[data-use-points]');
  if (usePoints) { usePoints.addEventListener('click', function () { form.querySelector('#points').value = usePoints.getAttribute('data-use-points'); quote(); }); }
  if (applied || form.querySelector('input[name="extras[]"]:checked')) { quote(); }
})();
