/**
 * Hotel photo gallery: the mosaic opens a full-screen viewer.
 * Keys: Esc closes, arrows move (mirrored in RTL), swipe on touch screens.
 */
(function () {
  'use strict';

  var holder = document.querySelector('[data-gallery-items]');
  var box = document.querySelector('[data-lightbox]');
  if (!holder || !box) { return; }

  var items;
  try { items = JSON.parse(holder.textContent); } catch (e) { return; }
  if (!items.length) { return; }

  var rtl = document.documentElement.dir === 'rtl';
  var img = box.querySelector('[data-lightbox-img]');
  var count = box.querySelector('[data-lightbox-count]');
  var strip = box.querySelector('[data-lightbox-strip]');
  var index = 0;
  var opener = null;

  items.forEach(function (item, i) {
    var b = document.createElement('button');
    b.type = 'button';
    b.setAttribute('aria-label', String(i + 1));
    var t = document.createElement('img');
    t.src = item.src.replace(/w=\d+/, 'w=240');
    t.alt = '';
    t.loading = 'lazy';
    b.appendChild(t);
    b.addEventListener('click', function () { show(i); });
    strip.appendChild(b);
  });

  function show(i) {
    index = (i + items.length) % items.length;
    var item = items[index];
    img.classList.remove('is-in');
    img.onload = function () { img.classList.add('is-in'); };
    if (item.srcset) { img.srcset = item.srcset; img.sizes = '100vw'; } else { img.removeAttribute('srcset'); }
    img.src = item.src;
    count.textContent = (index + 1) + ' / ' + items.length;
    Array.prototype.forEach.call(strip.children, function (c, j) {
      c.setAttribute('aria-current', String(j === index));
      if (j === index && c.scrollIntoView) { c.scrollIntoView({ block: 'nearest', inline: 'center' }); }
    });
    // Warm the next photo so moving on feels instant.
    var next = new Image();
    next.src = items[(index + 1) % items.length].src;
  }

  function open(i, from) {
    opener = from || null;
    box.hidden = false;
    document.documentElement.classList.add('nz-noscroll');
    requestAnimationFrame(function () { box.classList.add('is-open'); });
    show(i);
    box.querySelector('[data-lightbox-close]').focus();
  }

  function close() {
    box.classList.remove('is-open');
    document.documentElement.classList.remove('nz-noscroll');
    setTimeout(function () { box.hidden = true; }, 200);
    if (opener) { opener.focus(); }
  }

  document.querySelectorAll('[data-gallery-open]').forEach(function (el) {
    el.addEventListener('click', function () { open(Number(el.getAttribute('data-gallery-open')) || 0, el); });
  });
  box.querySelector('[data-lightbox-close]').addEventListener('click', close);
  box.querySelector('[data-lightbox-prev]').addEventListener('click', function () { show(index + (rtl ? 1 : -1)); });
  box.querySelector('[data-lightbox-next]').addEventListener('click', function () { show(index + (rtl ? -1 : 1)); });
  box.addEventListener('click', function (e) { if (e.target === box) { close(); } });

  document.addEventListener('keydown', function (e) {
    if (box.hidden) { return; }
    if (e.key === 'Escape') { close(); }
    else if (e.key === 'ArrowRight') { show(index + (rtl ? -1 : 1)); }
    else if (e.key === 'ArrowLeft') { show(index + (rtl ? 1 : -1)); }
    else if (e.key === 'Tab') {
      // Keep focus inside the viewer.
      var focusable = box.querySelectorAll('button');
      var first = focusable[0];
      var last = focusable[focusable.length - 1];
      if (e.shiftKey && document.activeElement === first) { last.focus(); e.preventDefault(); }
      else if (!e.shiftKey && document.activeElement === last) { first.focus(); e.preventDefault(); }
    }
  });

  var startX = null;
  box.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
  box.addEventListener('touchend', function (e) {
    if (startX === null) { return; }
    var dx = e.changedTouches[0].clientX - startX;
    if (Math.abs(dx) > 40) { show(index + ((dx < 0) !== rtl ? 1 : -1)); }
    startX = null;
  });
})();
