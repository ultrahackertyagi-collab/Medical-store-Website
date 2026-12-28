/* ============================================================
   Agra Medical Store — public site client logic (PHP version)
   Search / filter / QR code (page content is rendered by PHP)
   ============================================================ */
(function () {
  'use strict';

  var grid = document.getElementById('med-grid');
  var meta = document.getElementById('stock-meta');
  var search = document.getElementById('stock-search');
  var instock = document.getElementById('instock-only');
  var chipsBox = document.getElementById('cat-chips');
  var empty = document.getElementById('stock-empty');
  var activeCat = '__all__';

  function cardText(card) {
    return [(card.getAttribute('data-name') || ''), (card.getAttribute('data-salt') || ''),
            (card.getAttribute('data-brand') || '')].join(' ').toLowerCase();
  }

  function apply() {
    if (!grid || !search || !instock || !meta || !empty) return;
    var q = search.value.trim().toLowerCase();
    var total = 0, shown = 0;
    Array.prototype.forEach.call(grid.querySelectorAll('.med-card'), function (card) {
      total++;
      var ok = true;
      if (activeCat !== '__all__' && card.getAttribute('data-cat') !== activeCat) ok = false;
      if (ok && instock.checked && card.getAttribute('data-stock') === 'out') ok = false;
      if (ok && q && cardText(card).indexOf(q) === -1) ok = false;
      card.style.display = ok ? '' : 'none';
      if (ok) shown++;
    });
    meta.textContent = 'Showing: ' + shown + ' / ' + total;
    empty.hidden = shown !== 0;
  }

  if (grid && search && instock && chipsBox) {
    search.addEventListener('input', apply);
    instock.addEventListener('change', apply);
    chipsBox.addEventListener('click', function (e) {
      var btn = e.target.closest('.chip');
      if (!btn) return;
      activeCat = btn.getAttribute('data-cat');
      Array.prototype.forEach.call(chipsBox.querySelectorAll('.chip'), function (c) {
        c.setAttribute('aria-pressed', c === btn ? 'true' : 'false');
      });
      apply();
    });
    apply();
  }

  /* ---------- QR code ---------- */
  var qrSection = document.getElementById('qr');
  var qrUrl = document.getElementById('qr-url');
  var qrBox = document.getElementById('qr-box');
  if (!qrSection || !qrUrl || !qrBox || typeof qrcode !== 'function') return;

  var configuredUrl = (qrSection.getAttribute('data-website-url') || '').trim();
  var url = configuredUrl || (location.origin && location.origin !== 'null'
    ? location.origin + location.pathname
    : location.href.split('#')[0]);
  qrUrl.textContent = url;

  function makeQr(value) {
    var qr = qrcode(0, 'M');
    qr.addData(value);
    qr.make();
    return qr;
  }

  qrBox.innerHTML = makeQr(url).createSvgTag({ cellSize: 6, margin: 2, scalable: true });

  var printButton = document.getElementById('qr-print');
  if (printButton) printButton.addEventListener('click', function () { window.print(); });

  var pngButton = document.getElementById('qr-png');
  if (pngButton) pngButton.addEventListener('click', function () {
    var qr = makeQr(url);
    var n = qr.getModuleCount(), cell = 10, margin = 8;
    var size = n * cell + margin * 2;
    var c = document.createElement('canvas');
    c.width = c.height = size;
    var ctx = c.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, size, size);
    ctx.fillStyle = '#063e2c';
    for (var r = 0; r < n; r++) {
      for (var col = 0; col < n; col++) {
        if (qr.isDark(r, col)) ctx.fillRect(margin + col * cell, margin + r * cell, cell, cell);
      }
    }
    var a = document.createElement('a');
    a.href = c.toDataURL('image/png');
    a.download = 'medical-store-qr.png';
    document.body.appendChild(a);
    a.click();
    a.remove();
  });

  var svgButton = document.getElementById('qr-svg');
  if (svgButton) svgButton.addEventListener('click', function () {
    var blob = new Blob([qrBox.innerHTML], { type: 'image/svg+xml' });
    var objectUrl = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = objectUrl;
    a.download = 'medical-store-qr.svg';
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(function () { URL.revokeObjectURL(objectUrl); }, 1000);
  });
})();
