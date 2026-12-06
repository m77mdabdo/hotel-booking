// Invoice page: draw the ZATCA QR code and print.
(function () {
  'use strict';
  var box = document.querySelector('[data-qr]');
  if (box && window.qrcode) {
    var qr = window.qrcode(0, 'M');
    qr.addData(box.getAttribute('data-qr'));
    qr.make();
    box.innerHTML = qr.createSvgTag({ cellSize: 3, margin: 0, scalable: true });
  }
  var print = document.querySelector('[data-print]');
  if (print) { print.addEventListener('click', function () { window.print(); }); }
})();
