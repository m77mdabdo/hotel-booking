/*
 * Destination maps (Leaflet + OpenStreetMap tiles).
 *  [data-minimap]  home page preview: city pins, a tap opens the full map on that city.
 *  [data-map-app]  /map: city pins, a tap loads that city's hotels with a 1–7 star filter.
 *  [data-city-map] destination page: the city's hotels as pins.
 * Text from the server is always inserted with textContent.
 */
(function () {
  'use strict';
  if (!window.L) { return; }

  var rtl = document.documentElement.dir === 'rtl';
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var KSA = [[16.3, 34.4], [32.2, 55.7]];

  function tiles(map) {
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 18,
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);
  }

  function el(tag, cls, text) {
    var node = document.createElement(tag);
    if (cls) { node.className = cls; }
    if (text !== undefined && text !== null) { node.textContent = text; }
    return node;
  }

  function cityIcon(count, active) {
    return L.divIcon({
      className: 'nz-pin-wrap',
      html: '<span class="nz-pin' + (active ? ' is-active' : '') + '"><b>' + Number(count) + '</b></span>',
      iconSize: [38, 38], iconAnchor: [19, 19]
    });
  }

  function hotelIcon(stars) {
    return L.divIcon({
      className: 'nz-pin-wrap',
      html: '<span class="nz-hpin nz-hpin-' + Number(stars) + '">' + Number(stars) + '<i class="fa fa-star"></i></span>',
      iconSize: [44, 26], iconAnchor: [22, 26]
    });
  }

  function popup(h) {
    var box = el('div', 'nz-pop');
    if (h.image) { var img = el('img'); img.src = h.image; img.alt = ''; img.loading = 'lazy'; box.appendChild(img); }
    var a = el('a', 'nz-pop-name', h.name); a.href = h.url; box.appendChild(a);
    var meta = el('span', 'nz-pop-meta', h.stars + '★' + (h.rating ? '  ·  ' + h.rating.toFixed(1) : '') + (h.price ? '  ·  ' + h.price : ''));
    box.appendChild(meta);
    return box;
  }

  // Home preview -------------------------------------------------------------
  var mini = document.querySelector('[data-minimap]');
  if (mini) {
    var pts = JSON.parse(mini.getAttribute('data-points') || '[]');
    var m = L.map(mini, { scrollWheelZoom: false, zoomControl: false, attributionControl: true, dragging: !L.Browser.mobile });
    tiles(m);
    m.fitBounds(KSA);
    pts.forEach(function (p) {
      L.marker([p.lat, p.lng], { icon: cityIcon(p.hotels), title: p.name, keyboard: true })
        .addTo(m)
        .bindTooltip(p.name, { direction: 'top', offset: [0, -16] })
        .on('click', function () { window.location.href = mini.getAttribute('data-href') + '?city=' + encodeURIComponent(p.slug); });
    });
  }

  // City page ------------------------------------------------------------------
  var cityMap = document.querySelector('[data-city-map]');
  if (cityMap) {
    var hotels = JSON.parse(cityMap.getAttribute('data-hotels') || '[]');
    var center = JSON.parse(cityMap.getAttribute('data-center'));
    var cm = L.map(cityMap, { scrollWheelZoom: false });
    tiles(cm);
    cm.setView(center, 11);
    var bounds = [];
    hotels.forEach(function (h) {
      if (h.lat === null || h.lng === null) { return; }
      L.marker([h.lat, h.lng], { icon: hotelIcon(h.stars), title: h.name }).addTo(cm).bindPopup(popup(h));
      bounds.push([h.lat, h.lng]);
    });
    if (bounds.length > 1) { cm.fitBounds(bounds, { padding: [40, 40], maxZoom: 13 }); }
  }

  // Full map app ---------------------------------------------------------------
  var app = document.querySelector('[data-map-app]');
  if (!app) { return; }

  var cities = JSON.parse(app.getAttribute('data-cities') || '[]');
  var base = app.getAttribute('data-hotels-url');
  var canvas = app.querySelector('[data-map-canvas]');
  var panel = app.querySelector('[data-map-panel]');
  var list = app.querySelector('[data-map-list]');
  var title = app.querySelector('[data-map-title]');
  var tagline = app.querySelector('[data-map-tagline]');
  var link = app.querySelector('[data-map-link]');
  var chips = app.querySelectorAll('[data-star]');
  var state = { city: null, stars: null };
  var labels = { none: app.getAttribute('data-empty'), all: app.getAttribute('data-all'), loading: app.getAttribute('data-loading') };

  var map = L.map(canvas, { zoomControl: false, scrollWheelZoom: true });
  L.control.zoom({ position: rtl ? 'topleft' : 'topright' }).addTo(map);
  tiles(map);
  map.fitBounds(KSA);

  var cityLayer = L.layerGroup().addTo(map);
  var hotelLayer = L.layerGroup().addTo(map);
  var markers = {};

  function drawCities() {
    cityLayer.clearLayers();
    cities.forEach(function (c) {
      var mk = L.marker([c.lat, c.lng], { icon: cityIcon(c.hotels, state.city === c.slug), title: c.name, keyboard: true, riseOnHover: true })
        .bindTooltip(c.name, { direction: 'top', offset: [0, -16] })
        .on('click', function () { select(c.slug); });
      mk.addTo(cityLayer);
      markers[c.slug] = mk;
    });
    app.querySelectorAll('[data-city]').forEach(function (btn) {
      btn.setAttribute('aria-pressed', String(btn.getAttribute('data-city') === state.city));
    });
  }

  function renderHotels(data) {
    hotelLayer.clearLayers();
    list.textContent = '';
    title.textContent = data.destination.name;
    tagline.textContent = data.destination.tagline;
    link.href = data.destination.url;
    link.hidden = false;

    chips.forEach(function (chip) {
      var s = chip.getAttribute('data-star');
      var n = s === '' ? null : Number(s);
      var count = n === null ? Object.values(data.stars).reduce(function (a, b) { return a + b; }, 0) : (data.stars[n] || 0);
      chip.querySelector('[data-count]').textContent = String(count);
      chip.disabled = n !== null && count === 0;
      chip.setAttribute('aria-pressed', String(state.stars === n));
    });

    if (data.hotels.length === 0) {
      list.appendChild(el('p', 'nz-map-empty', labels.none));
      return;
    }
    var bounds = [];
    data.hotels.forEach(function (h) {
      var item = el('a', 'nz-map-item');
      item.href = h.url;
      if (h.image) { var img = el('img'); img.src = h.image; img.alt = ''; img.loading = 'lazy'; item.appendChild(img); }
      var body = el('span', 'nz-map-item-body');
      body.appendChild(el('strong', null, h.name));
      var stars = el('span', 'nz-stars');
      for (var i = 0; i < h.stars; i++) { stars.appendChild(el('i', 'fa fa-star')); }
      body.appendChild(stars);
      body.appendChild(el('span', 'nz-map-item-meta', [h.district, h.rating ? h.rating.toFixed(1) + ' (' + h.reviews + ')' : null].filter(Boolean).join('  ·  ')));
      if (h.price) { body.appendChild(el('span', 'nz-map-item-price', h.price)); }
      item.appendChild(body);
      list.appendChild(item);

      if (h.lat !== null && h.lng !== null) {
        var mk = L.marker([h.lat, h.lng], { icon: hotelIcon(h.stars), title: h.name }).bindPopup(popup(h)).addTo(hotelLayer);
        item.addEventListener('mouseenter', function () { mk.openPopup(); });
        bounds.push([h.lat, h.lng]);
      }
    });
    if (bounds.length) {
      map.flyToBounds(bounds, { padding: [60, 60], maxZoom: 12, duration: reduceMotion ? 0 : 0.9 });
    }
  }

  function load() {
    if (!state.city) { return; }
    list.textContent = '';
    list.appendChild(el('p', 'nz-map-empty', labels.loading));
    var url = base.replace('__slug__', encodeURIComponent(state.city)) + (state.stars ? '?stars=' + state.stars : '');
    fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : Promise.reject(r.status); })
      .then(renderHotels)
      .catch(function () { list.textContent = ''; list.appendChild(el('p', 'nz-map-empty', labels.none)); });
    var q = new URLSearchParams(window.location.search);
    q.set('city', state.city);
    if (state.stars) { q.set('stars', String(state.stars)); } else { q.delete('stars'); }
    window.history.replaceState(null, '', window.location.pathname + '?' + q.toString());
  }

  function select(slug) {
    state.city = slug;
    state.stars = null;
    app.classList.add('has-city');
    drawCities();
    load();
  }

  chips.forEach(function (chip) {
    chip.addEventListener('click', function () {
      var s = chip.getAttribute('data-star');
      state.stars = s === '' ? null : Number(s);
      load();
    });
  });

  app.querySelectorAll('[data-city]').forEach(function (btn) {
    btn.addEventListener('click', function () { select(btn.getAttribute('data-city')); });
  });

  drawCities();
  var initial = new URLSearchParams(window.location.search);
  if (initial.get('city')) {
    state.city = initial.get('city');
    var st = Number(initial.get('stars'));
    state.stars = st >= 1 && st <= 7 ? st : null;
    app.classList.add('has-city');
    drawCities();
    load();
  }
})();
