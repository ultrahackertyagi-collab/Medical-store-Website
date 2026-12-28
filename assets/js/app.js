/* ============================================================
   Agra Medical Store — main script
   All content comes from assets/js/config.js and data/stock.json
   ============================================================ */
(function () {
  'use strict';

  var CFG = window.STORE_CONFIG;

  /* ---------- small helpers ---------- */
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function fmt(n) {
    return '₹' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
  }

  function fmtDate(iso) {
    var d = new Date(iso);
    if (isNaN(d)) return esc(iso || '');
    return d.toLocaleDateString('en-IN', { day: 'numeric', month: 'long', year: 'numeric' });
  }

  function byId(id) { return document.getElementById(id); }

  var ICONS = {
    phone: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.14 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>',
    chat: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>',
    mail: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>',
    pin: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>',
    clock: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>',
    cert: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="9" r="6"/><path d="M15.5 14 17 22l-5-3-5 3 1.5-8"/></svg>',
    shield: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
    doc: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>'
  };

  var DAY_NAMES = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

  /* ---------- open / closed (Indian Standard Time) ---------- */
  function istNow() {
    var parts = new Intl.DateTimeFormat('en-GB', {
      timeZone: 'Asia/Kolkata', hourCycle: 'h23',
      weekday: 'short', hour: '2-digit', minute: '2-digit'
    }).formatToParts(new Date());
    var get = function (t) {
      for (var i = 0; i < parts.length; i++) if (parts[i].type === t) return parts[i].value;
      return '';
    };
    var wd = { Sun: 0, Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6 }[get('weekday')] || 0;
    return { day: wd, minutes: (Number(get('hour')) % 24) * 60 + Number(get('minute')) };
  }

  function toMin(s) {
    var p = String(s).split(':');
    return (Number(p[0]) || 0) * 60 + (Number(p[1]) || 0);
  }

  function openStatus() {
    var now = istNow();
    for (var i = 0; i < CFG.hours.length; i++) {
      var h = CFG.hours[i];
      if (h.days.indexOf(now.day) !== -1) {
        var o = toMin(h.open), c = toMin(h.close);
        if (now.minutes >= o && now.minutes < c) {
          return { open: true, text: 'Open now · closes ' + h.close };
        }
        if (now.minutes < o) {
          return { open: false, text: 'Closed now · opens today at ' + h.open };
        }
      }
    }
    for (var d = 1; d <= 7; d++) {
      var day = (now.day + d) % 7;
      for (var j = 0; j < CFG.hours.length; j++) {
        if (CFG.hours[j].days.indexOf(day) !== -1) {
          return { open: false, text: 'Closed now · opens ' + DAY_NAMES[day] + ' at ' + CFG.hours[j].open };
        }
      }
    }
    return { open: false, text: 'Closed now' };
  }

  /* compact label for a group of days: [1..6] → "Monday – Saturday" */
  function dayLabel(days) {
    var sorted = days.slice().sort(function (a, b) { return a - b; });
    var ranges = [], start = sorted[0], prev = sorted[0];
    for (var i = 1; i <= sorted.length; i++) {
      if (i === sorted.length || sorted[i] !== prev + 1) {
        ranges.push(start === prev ? DAY_NAMES[start] : DAY_NAMES[start] + ' – ' + DAY_NAMES[prev]);
        if (i < sorted.length) { start = sorted[i]; prev = sorted[i]; }
      } else {
        prev = sorted[i];
      }
    }
    return ranges.join(', ');
  }

  /* ---------- render store details ---------- */
  function renderStore() {
    byId('brand-name').textContent = CFG.name;
    byId('brand-sub').textContent = CFG.subtitle || CFG.name;
    byId('hero-name').textContent = CFG.name;
    byId('hero-tagline').textContent = CFG.tagline;
    byId('hero-address').innerHTML = ICONS.pin + ' <span>' + esc(CFG.address) + '</span>';

    var hoursText = CFG.hours.map(function (h) {
      return dayLabel(h.days) + ' ' + h.open + '–' + h.close;
    }).join(' · ');
    byId('hero-hours').innerHTML = ICONS.clock + ' <span>' + esc(hoursText) + '</span>';

    /* open/closed badge */
    var st = openStatus();
    var badge = byId('open-badge');
    badge.className = 'open-badge' + (st.open ? '' : ' closed');
    badge.innerHTML = '<span class="dot"></span>' + esc(st.text);

    /* link buttons */
    var tel = 'tel:' + CFG.phone.replace(/[^+\d]/g, '');
    var wa = 'https://wa.me/' + CFG.whatsapp.replace(/\D/g, '');
    byId('header-call').href = tel;
    byId('hero-call').href = tel;
    byId('hero-wa').href = wa;
    byId('hero-map').href = CFG.mapsUrl;

    /* trust chips */
    var chips = [
      { ico: 'shield', text: 'Registered Pharmacist on duty — ' + CFG.pharmacist.name },
      { ico: 'doc', text: 'Drug License: ' + (CFG.licenses.retail ? CFG.licenses.retail.no : '—') }
    ];
    byId('trust-chips').innerHTML = chips.map(function (c) {
      return '<li>' + ICONS[c.ico] + '<span>' + esc(c.text) + '</span></li>';
    }).join('');

    /* contact cards */
    byId('contact-cards').innerHTML = [
      { ico: 'phone', lbl: 'Phone', val: CFG.phone, sub: 'Call to check medicine availability', href: tel },
      { ico: 'chat', lbl: 'WhatsApp', val: CFG.phone, sub: 'Easy stock & price enquiries', href: wa },
      { ico: 'mail', lbl: 'Email', val: CFG.email, sub: 'For prescriptions and enquiries', href: 'mailto:' + CFG.email }
    ].map(function (c) {
      return '<a class="contact-card" href="' + esc(c.href) + '">' +
        '<span class="ico">' + ICONS[c.ico] + '</span>' +
        '<span class="lbl">' + esc(c.lbl) + '</span>' +
        '<span class="val">' + esc(c.val) + '</span>' +
        '<span class="sub">' + esc(c.sub) + '</span></a>';
    }).join('');

    /* hours table */
    var now = istNow();
    byId('hours-table').innerHTML = CFG.hours.map(function (h) {
      var isToday = h.days.indexOf(now.day) !== -1;
      return '<tr' + (isToday ? ' class="today"' : '') + '><td>' + esc(dayLabel(h.days)) + (isToday ? ' (Today)' : '') +
        '</td><td>' + esc(h.open) + ' – ' + esc(h.close) + '</td></tr>';
    }).join('');
    byId('emergency-note').textContent = CFG.emergencyNote;

    /* grievance */
    byId('grievance-card').innerHTML =
      '<h3>Grievance / Feedback</h3>' +
      '<p>Phone: <a href="tel:' + esc(CFG.grievance.phone.replace(/[^+\d]/g, '')) + '">' + esc(CFG.grievance.phone) + '</a> · ' +
      'Email: <a href="mailto:' + esc(CFG.grievance.email) + '">' + esc(CFG.grievance.email) + '</a></p>' +
      '<p class="fine-print">' + esc(CFG.grievance.note) + '</p>';

    /* pharmacist */
    byId('pharmacist-card').innerHTML =
      '<img class="pharmacist-photo" src="' + esc(CFG.pharmacist.photo) + '" alt="' + esc(CFG.pharmacist.name) + ' — registered pharmacist photo">' +
      '<div class="pharmacist-info">' +
      '<h3>' + esc(CFG.pharmacist.name) + '</h3>' +
      '<div class="info-row">' + ICONS.cert + '<span><span class="lbl">Registered Pharmacist</span><br>Reg. No. ' + esc(CFG.pharmacist.regNo) + ' · ' + esc(CFG.pharmacist.council) + '</span></div>' +
      '<div class="info-row">' + ICONS.clock + '<span><span class="lbl">Duty hours:</span> ' + esc(CFG.pharmacist.duty) + '</span></div>' +
      '<div class="info-row">' + ICONS.shield + '<span class="lbl">Checks every sale as required under the Pharmacy Act, 1948.</span></div>' +
      '</div>';

    /* license */
    var lic = CFG.licenses;
    var rows = [];
    if (lic.retail) {
      rows.push(['Retail Drug License', lic.retail.no + ' · Valid till: ' + fmtDate(lic.retail.validTill)]);
    }
    if (lic.wholesale) {
      rows.push(['Wholesale Drug License', lic.wholesale.no + ' · Valid till: ' + fmtDate(lic.wholesale.validTill)]);
    }
    rows.push(['Licensee / Owner', CFG.proprietor]);
    rows.push(['Issuing Authority', CFG.licenseIssuedBy]);
    byId('license-card').innerHTML =
      '<h3>Drug License Details</h3>' +
      '<dl class="kv">' + rows.map(function (r) {
        return '<dt>' + esc(r[0]) + '</dt><dd>' + esc(r[1]) + '</dd>';
      }).join('') + '</dl>';
    byId('license-img').src = CFG.licenseCopy;

    /* footer */
    var licLines = [];
    if (lic.retail) licLines.push('Retail Drug License: ' + lic.retail.no);
    if (lic.wholesale) licLines.push('Wholesale Drug License: ' + lic.wholesale.no);
    byId('footer').innerHTML =
      '<div class="container">' +
      '<div class="footer-grid">' +
      '<div><h3>' + esc(CFG.name) + '</h3><p>' + esc(CFG.address) + '</p>' +
      '<p>Phone: <a href="' + esc(tel) + '">' + esc(CFG.phone) + '</a> · <a href="mailto:' + esc(CFG.email) + '">' + esc(CFG.email) + '</a></p></div>' +
      '<div><h3>License</h3><p>' + licLines.map(esc).join('<br>') + '</p><p>Licensee: ' + esc(CFG.proprietor) + '</p></div>' +
      '<div><h3>Pharmacist</h3><p>' + esc(CFG.pharmacist.name) + '</p><p>Reg. No. ' + esc(CFG.pharmacist.regNo) + '</p></div>' +
      '</div>' +
      '<div class="footer-bottom">© ' + new Date().getFullYear() + ' ' + esc(CFG.name) + ' — This website is for information only. Online stock is indicative; Rx medicines are not sold without a prescription.</div>' +
      '</div>';
  }

  /* ---------- stock ---------- */
  var state = { items: [], cats: [], cat: '__all__', q: '', inStockOnly: false };

  function stockBadge(it) {
    if (it.stock === 'in') return '<span class="stock-badge stock-in">In stock</span>';
    if (it.stock === 'low') return '<span class="stock-badge stock-low">Low stock</span>';
    return '<span class="stock-badge stock-out">Out of stock</span>';
  }

  function renderStock() {
    var grid = byId('med-grid');
    var q = state.q.trim().toLowerCase();
    var list = state.items.filter(function (it) {
      if (state.cat !== '__all__' && it.category !== state.cat) return false;
      if (state.inStockOnly && it.stock === 'out') return false;
      if (!q) return true;
      return [it.name, it.salt, it.brand, it.company].filter(Boolean).join(' ').toLowerCase().indexOf(q) !== -1;
    });

    byId('stock-meta').textContent = state.updatedText
      ? state.updatedText + ' · Showing: ' + list.length + ' / ' + state.items.length
      : 'Showing: ' + list.length + ' / ' + state.items.length;

    if (!list.length) {
      grid.innerHTML = '';
      byId('stock-empty').hidden = false;
      return;
    }
    byId('stock-empty').hidden = true;

    grid.innerHTML = list.map(function (it) {
      var badges = '';
      if (it.rx) badges += '<span class="badge badge-rx">Rx</span>';
      if (it.schedule) badges += '<span class="badge badge-sched">' + esc(it.schedule) + '</span>';
      if (it.category) badges += '<span class="badge badge-cat">' + esc(it.category) + '</span>';

      var priceHtml = '';
      var sell = Number(it.sell), mrp = Number(it.mrp);
      if (sell > 0) {
        priceHtml = '<span class="price">' + fmt(sell) + '</span>';
        if (mrp > sell) {
          priceHtml += '<span class="mrp">' + fmt(mrp) + '</span>' +
            '<span class="save">Save ' + fmt(mrp - sell) + '</span>';
        }
      } else if (mrp > 0) {
        priceHtml = '<span class="price">' + fmt(mrp) + '</span>';
      }

      var qty = (it.qty != null && it.qty !== '') ? '<span class="qty">Left: ' + esc(it.qty) + '</span>' : '';

      return '<article class="med-card' + (it.stock === 'out' ? ' out' : '') + '">' +
        '<div class="med-top"><h3>' + esc(it.name) + '</h3>' + badges + '</div>' +
        (it.salt ? '<p class="med-salt">' + esc(it.salt) + '</p>' : '') +
        '<p class="med-pack">' + esc([it.pack, it.company].filter(Boolean).join(' · ')) + '</p>' +
        '<div class="price-row">' + priceHtml + '</div>' +
        '<div class="stock-row">' + stockBadge(it) + qty + '</div>' +
        '</article>';
    }).join('');
  }

  function buildChips() {
    state.cats = [];
    state.items.forEach(function (it) {
      if (it.category && state.cats.indexOf(it.category) === -1) state.cats.push(it.category);
    });
    var box = byId('cat-chips');
    var all = ['All'].concat(state.cats);
    box.innerHTML = all.map(function (c) {
      var on = (c === 'All' && state.cat === '__all__') || c === state.cat;
      return '<button type="button" class="chip" data-cat="' + esc(c === 'All' ? '__all__' : c) + '" aria-pressed="' + on + '">' + esc(c) + '</button>';
    }).join('');
    Array.prototype.forEach.call(box.querySelectorAll('.chip'), function (btn) {
      btn.addEventListener('click', function () {
        state.cat = btn.getAttribute('data-cat');
        buildChips();
        renderStock();
      });
    });
  }

  function renderTransparency() {
    var rows = state.items
      .filter(function (it) { return Number(it.trade) > 0; })
      .sort(function (a, b) { return a.name.localeCompare(b.name, 'en'); });

    var tbody = byId('price-tbody');
    var totalTrade = 0, totalSell = 0;
    tbody.innerHTML = rows.map(function (it) {
      var trade = Number(it.trade), sell = Number(it.sell);
      totalTrade += trade; totalSell += sell;
      return '<tr><td>' + esc(it.name) + (it.pack ? '<br><small>' + esc(it.pack) + '</small>' : '') + '</td>' +
        '<td class="num">' + fmt(trade) + '</td>' +
        '<td class="num">' + fmt(sell) + '</td>' +
        '<td class="num">' + fmt(sell - trade) + '</td></tr>';
    }).join('');
    byId('price-tfoot').innerHTML =
      '<tr><td>Total (shown)</td><td class="num">' + fmt(totalTrade) + '</td>' +
      '<td class="num">' + fmt(totalSell) + '</td><td class="num">' + fmt(totalSell - totalTrade) + '</td></tr>';
  }

  function loadStock() {
    var meta = byId('stock-meta');
    fetch(CFG.stockFile, { cache: 'no-store' })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (data) {
        state.items = (data.items || []).slice();
        state.updatedText = data.updated ? 'Last updated: ' + fmtDate(data.updated) : '';
        buildChips();
        renderStock();
        if (CFG.showPriceTransparency) {
          byId('transparency').hidden = false;
          renderTransparency();
        }
      })
      .catch(function () {
        meta.textContent = 'Could not load the stock list — check data/stock.json (run a local server).';
      });
  }

  /* ---------- QR code ---------- */
  function currentUrl() {
    return location.origin + location.pathname;
  }

  function makeQr(text) {
    var qr = qrcode(0, 'M');
    qr.addData(text);
    qr.make();
    return qr;
  }

  function qrCanvas(text, cell, margin) {
    var q = makeQr(text);
    var n = q.getModuleCount();
    var size = n * cell + margin * 2;
    var c = document.createElement('canvas');
    c.width = c.height = size;
    var ctx = c.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, size, size);
    ctx.fillStyle = '#063e2c';
    for (var r = 0; r < n; r++) {
      for (var col = 0; col < n; col++) {
        if (q.isDark(r, col)) ctx.fillRect(margin + col * cell, margin + r * cell, cell, cell);
      }
    }
    return c;
  }

  function download(name, href) {
    var a = document.createElement('a');
    a.href = href;
    a.download = name;
    document.body.appendChild(a);
    a.click();
    a.remove();
  }

  function setupQR() {
    var url = currentUrl();
    byId('qr-url').textContent = url;
    byId('qr-box').innerHTML = makeQr(url).createSvgTag({ cellSize: 6, margin: 2, scalable: true });

    byId('qr-print').addEventListener('click', function () { window.print(); });
    byId('qr-png').addEventListener('click', function () {
      download('medical-store-qr.png', qrCanvas(url, 10, 8).toDataURL('image/png'));
    });
    byId('qr-svg').addEventListener('click', function () {
      var svg = byId('qr-box').innerHTML;
      var blob = new Blob([svg], { type: 'image/svg+xml' });
      download('medical-store-qr.svg', URL.createObjectURL(blob));
    });
  }

  /* ---------- init ---------- */
  renderStore();
  loadStock();
  setupQR();

  byId('stock-search').addEventListener('input', function (e) {
    state.q = e.target.value;
    renderStock();
  });
  byId('instock-only').addEventListener('change', function (e) {
    state.inStockOnly = e.target.checked;
    renderStock();
  });
})();
