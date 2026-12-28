/* ============================================================
   Admin panel (admin.html) — browser-based, no server needed.
   Edits data on your device; use the Download buttons to save
   stock.json / config.js, then replace the file in the repo.
   ============================================================ */
(function () {
  'use strict';

  var CFG = window.STORE_CONFIG;
  var state = {
    items: [], cats: [], filter: '', filterCat: '__all__',
    loggedIn: false, appReady: false
  };

  /* ---------- helpers ---------- */
  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function byId(id) { return document.getElementById(id); }
  function todayIso() { return new Date().toISOString().slice(0, 10); }

  function num(v) {
    if (v === '' || v == null) return '';
    var n = Number(String(v).replace(/[₹,]/g, ''));
    return isNaN(n) ? '' : n;
  }

  function download(name, content, type) {
    var blob = new Blob([content], { type: type || 'application/octet-stream' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = name;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(function () { URL.revokeObjectURL(url); }, 2000);
  }

  function sha256(text) {
    if (!(window.crypto && crypto.subtle)) return Promise.reject(new Error('crypto'));
    return crypto.subtle.digest('SHA-256', new TextEncoder().encode(text)).then(function (buf) {
      return Array.from(new Uint8Array(buf)).map(function (b) {
        return b.toString(16).padStart(2, '0');
      }).join('');
    });
  }

  function sessionGet(k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } }
  function sessionSet(k, v) { try { sessionStorage.setItem(k, v); } catch (e) {} }
  function sessionDel(k) { try { sessionStorage.removeItem(k); } catch (e) {} }

  /* ============================================================
     LOGIN
     ============================================================ */
  function showLogin() {
    byId('login-view').hidden = false;
    byId('app-view').hidden = true;
  }

  function showApp() {
    byId('login-view').hidden = true;
    byId('app-view').hidden = false;
    if (!state.appReady) { state.appReady = true; initApp(); }
  }

  function handleLogin(e) {
    e.preventDefault();
    var pin = byId('pin-input').value.trim();
    sha256(pin).then(function (hash) {
      if (hash === CFG.adminPinHash) {
        state.loggedIn = true;
        sessionSet('ms_admin', '1');
        byId('login-error').hidden = true;
        byId('pin-input').value = '';
        showApp();
      } else {
        byId('login-error').hidden = false;
      }
    }).catch(function () {
      byId('login-error').textContent = 'This page needs a secure (HTTPS) context for login.';
      byId('login-error').hidden = false;
    });
  }

  /* ============================================================
     APP INIT
     ============================================================ */
  function initApp() {
    byId('login-form').addEventListener('submit', handleLogin);
    byId('logout-btn').addEventListener('click', function () {
      state.loggedIn = false;
      sessionDel('ms_admin');
      showLogin();
    });

    byId('tab-medicines').addEventListener('click', function () { switchTab('medicines'); });
    byId('tab-store').addEventListener('click', function () { switchTab('store'); });

    byId('med-filter').addEventListener('input', function (e) {
      state.filter = e.target.value.trim().toLowerCase();
      renderRows();
    });
    byId('med-filter-cat').addEventListener('change', function (e) {
      state.filterCat = e.target.value;
      renderRows();
    });
    byId('add-row').addEventListener('click', addRow);
    byId('export-json').addEventListener('click', exportJson);
    byId('copy-json').addEventListener('click', copyJson);
    byId('export-csv').addEventListener('click', exportCsv);
    byId('import-csv').addEventListener('click', function () { byId('csv-file').click(); });
    byId('csv-file').addEventListener('change', importCsv);
    byId('export-config').addEventListener('click', exportConfig);
    byId('change-pin').addEventListener('click', changePin);

    /* table events (delegation) */
    byId('med-tbody').addEventListener('input', function (e) {
      var tr = e.target.closest('tr');
      if (!tr) return;
      var idx = Number(tr.getAttribute('data-idx'));
      var it = state.items[idx];
      if (!it) return;
      var field = e.target.getAttribute('data-field');
      if (!field) return;
      if (e.target.classList.contains('rx-check')) { it.rx = e.target.checked; return; }
      it[field] = e.target.value;
      updateCounts();
    });
    byId('med-tbody').addEventListener('click', function (e) {
      var btn = e.target.closest('.row-del');
      if (!btn) return;
      var tr = btn.closest('tr');
      var idx = Number(tr.getAttribute('data-idx'));
      if (confirm('Delete "' + (state.items[idx] && state.items[idx].name || 'this medicine') + '"?')) {
        state.items.splice(idx, 1);
        renderRows();
      }
    });

    loadStock();
  }

  function switchTab(which) {
    var isMed = which === 'medicines';
    byId('tab-medicines').setAttribute('aria-selected', isMed);
    byId('tab-store').setAttribute('aria-selected', !isMed);
    byId('panel-medicines').hidden = !isMed;
    byId('panel-store').hidden = isMed;
  }

  function loadStock() {
    fetch(CFG.stockFile, { cache: 'no-store' })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (data) {
        state.items = (data.items || []).slice();
        collectCats();
        buildCatFilter();
        renderStoreForm();
        renderRows();
      })
      .catch(function () {
        byId('med-counts').textContent = 'Could not load data/stock.json — run from a server (e.g. python3 -m http.server).';
      });
  }

  function collectCats() {
    state.cats = [];
    state.items.forEach(function (it) {
      if (it.category && state.cats.indexOf(it.category) === -1) state.cats.push(it.category);
    });
    state.cats.sort();
  }

  function buildCatFilter() {
    var sel = byId('med-filter-cat');
    sel.innerHTML = '<option value="__all__">All categories</option>' + state.cats.map(function (c) {
      return '<option value="' + esc(c) + '">' + esc(c) + '</option>';
    }).join('');
    sel.value = '__all__';
    state.filterCat = '__all__';
  }

  /* ============================================================
     MEDICINES TABLE
     ============================================================ */
  function visibleItems() {
    return state.items.filter(function (it) {
      if (state.filterCat !== '__all__' && it.category !== state.filterCat) return false;
      if (!state.filter) return true;
      return [it.name, it.salt, it.brand].filter(Boolean).join(' ').toLowerCase().indexOf(state.filter) !== -1;
    });
  }

  function renderRows() {
    var tbody = byId('med-tbody');
    var list = visibleItems();
    if (!list.length) {
      tbody.innerHTML = '<tr><td colspan="15" style="text-align:center;color:var(--muted);padding:24px">No medicines match this filter.</td></tr>';
      updateCounts();
      return;
    }
    tbody.innerHTML = '';
    list.forEach(function (it) {
      var idx = state.items.indexOf(it);
      var tr = document.createElement('tr');
      tr.setAttribute('data-idx', idx);
      tr.innerHTML =
        '<td class="row-num">' + (idx + 1) + '</td>' +
        '<td><input class="cell-input w-name" data-field="name" value="' + esc(it.name) + '"></td>' +
        '<td><input class="cell-input w-salt" data-field="salt" value="' + esc(it.salt) + '"></td>' +
        '<td><input class="cell-input" data-field="brand" value="' + esc(it.brand) + '"></td>' +
        '<td><input class="cell-input" data-field="company" value="' + esc(it.company) + '"></td>' +
        '<td><input class="cell-input w-pack" data-field="pack" value="' + esc(it.pack) + '"></td>' +
        '<td><input class="cell-input w-cat" data-field="category" list="cat-options" value="' + esc(it.category) + '"></td>' +
        '<td><input class="cell-input w-num" type="number" min="0" step="0.01" data-field="mrp" value="' + esc(it.mrp) + '"></td>' +
        '<td><input class="cell-input w-num" type="number" min="0" step="0.01" data-field="sell" value="' + esc(it.sell) + '"></td>' +
        '<td><input class="cell-input w-num" type="number" min="0" step="0.01" data-field="trade" value="' + esc(it.trade) + '"></td>' +
        '<td><input class="cell-input w-num" type="number" min="0" step="1" data-field="qty" value="' + esc(it.qty) + '"></td>' +
        '<td><select class="cell-input" data-field="stock">' +
          '<option value="in"' + (it.stock === 'in' ? ' selected' : '') + '>In stock</option>' +
          '<option value="low"' + (it.stock === 'low' ? ' selected' : '') + '>Low stock</option>' +
          '<option value="out"' + (it.stock === 'out' ? ' selected' : '') + '>Out of stock</option>' +
        '</select></td>' +
        '<td style="text-align:center"><input type="checkbox" class="rx-check" data-field="rx"' + (it.rx ? ' checked' : '') + '></td>' +
        '<td><input class="cell-input" data-field="schedule" value="' + esc(it.schedule) + '" placeholder="H1"></td>' +
        '<td><button type="button" class="row-del" title="Delete">✕</button></td>';
      tbody.appendChild(tr);
    });
    updateCounts();
  }

  function updateCounts() {
    var items = state.items;
    var inC = items.filter(function (i) { return i.stock === 'in'; }).length;
    var lowC = items.filter(function (i) { return i.stock === 'low'; }).length;
    var outC = items.filter(function (i) { return i.stock === 'out'; }).length;
    byId('med-counts').textContent = items.length + ' medicines · ' + inC + ' in stock · ' +
      lowC + ' low · ' + outC + ' out of stock';
  }

  function addRow() {
    var cat = state.cats[0] || '';
    state.items.push({
      name: '', salt: '', brand: '', company: '', pack: '', category: cat,
      mrp: '', sell: '', trade: '', stock: 'in', qty: '', rx: false, schedule: ''
    });
    renderRows();
    var tbody = byId('med-tbody');
    var last = tbody.querySelector('tr:last-child input[data-field="name"]');
    if (last) last.focus();
  }

  /* ============================================================
     EXPORT / IMPORT
     ============================================================ */
  function cleanItems() {
    return state.items
      .filter(function (it) { return String(it.name || '').trim() !== ''; })
      .map(function (it) {
        return {
          name: String(it.name || '').trim(),
          salt: String(it.salt || '').trim(),
          brand: String(it.brand || '').trim(),
          company: String(it.company || '').trim(),
          pack: String(it.pack || '').trim(),
          category: String(it.category || '').trim(),
          mrp: num(it.mrp), sell: num(it.sell), trade: num(it.trade),
          stock: ['in', 'low', 'out'].indexOf(it.stock) !== -1 ? it.stock : 'in',
          qty: (it.qty === '' || it.qty == null) ? '' : Number(it.qty),
          rx: !!it.rx, schedule: String(it.schedule || '').trim()
        };
      });
  }

  function buildJson() {
    return JSON.stringify({
      updated: todayIso(),
      note: 'Updated via admin panel',
      items: cleanItems()
    }, null, 2) + '\n';
  }

  function exportJson() {
    download('stock.json', buildJson(), 'application/json');
  }

  function copyJson() {
    var text = buildJson();
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(function () { alert('JSON copied — paste it into data/stock.json'); });
    } else {
      var ta = document.createElement('textarea');
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      ta.remove();
      alert('JSON copied — paste it into data/stock.json');
    }
  }

  var CSV_HEAD = ['Name', 'Salt', 'Brand', 'Company', 'Pack', 'Category', 'MRP', 'Sell', 'Trade', 'Qty', 'Stock', 'Rx', 'Schedule'];

  function csvEscape(v) {
    v = String(v == null ? '' : v);
    return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v;
  }

  function exportCsv() {
    var lines = [CSV_HEAD.join(',')];
    cleanItems().forEach(function (it) {
      lines.push([it.name, it.salt, it.brand, it.company, it.pack, it.category, it.mrp, it.sell,
        it.trade, it.qty, it.stock, it.rx ? 'yes' : 'no', it.schedule].map(csvEscape).join(','));
    });
    download('stock.csv', lines.join('\n') + '\n', 'text/csv');
  }

  /* CSV parsing (same rules as tools/update-stock.mjs) */
  var HEADER_MAP = {
    name: 'name', medicine: 'name', 'medicine name': 'name', item: 'name', 'item name': 'name',
    salt: 'salt', composition: 'salt',
    brand: 'brand', 'brand name': 'brand',
    company: 'company', manufacturer: 'company',
    pack: 'pack', 'pack size': 'pack', packing: 'pack',
    category: 'category', group: 'category',
    mrp: 'mrp',
    sell: 'sell', 'sell price': 'sell', 'selling price': 'sell', 'sale price': 'sell',
    trade: 'trade', 'trade price': 'trade', 'purchase price': 'trade', 'buy price': 'trade',
    qty: 'qty', 'stock qty': 'qty', quantity: 'qty',
    stock: 'stock', 'stock status': 'stock', status: 'stock',
    rx: 'rx', prescription: 'rx',
    schedule: 'schedule'
  };

  function parseCsvLine(line) {
    var out = [], cur = '', inQ = false;
    for (var i = 0; i < line.length; i++) {
      var c = line[i];
      if (inQ) {
        if (c === '"' && line[i + 1] === '"') { cur += '"'; i++; }
        else if (c === '"') inQ = false;
        else cur += c;
      } else if (c === '"') inQ = true;
      else if (c === ',' || c === '\t' || c === ';') { out.push(cur); cur = ''; }
      else cur += c;
    }
    out.push(cur);
    return out.map(function (s) { return s.trim(); });
  }

  function toStock(v, qty) {
    var s = String(v || '').trim().toLowerCase();
    if (['in', 'instock', 'in stock', 'available', 'yes'].indexOf(s) !== -1) return 'in';
    if (s === 'low') return 'low';
    if (['out', 'outofstock', 'out of stock', 'unavailable', 'no'].indexOf(s) !== -1) return 'out';
    var q = Number(qty);
    if (!isNaN(q)) { if (q <= 0) return 'out'; if (q <= 10) return 'low'; return 'in'; }
    return 'in';
  }

  function toRx(v) {
    return ['yes', 'y', 'true', '1', 'rx'].indexOf(String(v || '').trim().toLowerCase()) !== -1;
  }

  function importCsv(e) {
    var file = e.target.files && e.target.files[0];
    if (!file) return;
    var reader = new FileReader();
    reader.onload = function () {
      try {
        var text = String(reader.result).replace(/^﻿/, '');
        var lines = text.split(/\r?\n/).filter(function (l) { return l.trim() !== ''; });
        var headers = parseCsvLine(lines[0]).map(function (h) { return h.toLowerCase().replace(/\s+/g, ' ').trim(); });
        var fields = headers.map(function (h) { return HEADER_MAP[h] || null; });
        var items = [];
        for (var i = 1; i < lines.length; i++) {
          var cells = parseCsvLine(lines[i]);
          var raw = {}, hasAny = false;
          headers.forEach(function (h, idx2) {
            var f = fields[idx2];
            if (!f) return;
            var val = cells[idx2];
            if (['mrp', 'sell', 'trade', 'qty'].indexOf(f) !== -1) raw[f] = num(val);
            else if (f === 'stock') raw.stockRaw = val;
            else if (f === 'rx') raw.rx = toRx(val);
            else raw[f] = String(val || '').trim();
            if (val != null && String(val).trim() !== '') hasAny = true;
          });
          if (!hasAny || !raw.name) continue;
          raw.stock = toStock(raw.stockRaw, raw.qty);
          delete raw.stockRaw;
          items.push(raw);
        }
        state.items = items;
        collectCats();
        buildCatFilter();
        renderRows();
        alert('Imported ' + items.length + ' medicines from CSV.');
      } catch (err) {
        alert('CSV import failed: ' + err.message);
      }
      e.target.value = '';
    };
    reader.readAsText(file);
  }

  /* ============================================================
     STORE DETAILS FORM
     ============================================================ */
  function fieldHtml(id, label, value, opts) {
    opts = opts || {};
    var type = opts.type || 'text';
    var input;
    if (type === 'textarea') {
      input = '<textarea id="' + id + '">' + esc(value) + '</textarea>';
    } else if (type === 'checkbox') {
      input = '<input type="checkbox" id="' + id + '"' + (value ? ' checked' : '') + ' style="width:auto">';
    } else {
      input = '<input type="' + type + '" id="' + id + '" value="' + esc(value) + '"' + (opts.placeholder ? ' placeholder="' + esc(opts.placeholder) + '"' : '') + '>';
    }
    return '<label class="field"><span>' + esc(label) + '</span>' + input + '</label>';
  }

  function renderStoreForm() {
    var box = byId('store-form');
    var html = '';

    html += '<h3 class="form-section-title">Store</h3>';
    html += fieldHtml('sf-name', 'Store name', CFG.name);
    html += fieldHtml('sf-subtitle', 'Subtitle', CFG.subtitle);
    html += fieldHtml('sf-tagline', 'Tagline', CFG.tagline);

    html += '<h3 class="form-section-title">Contact</h3>';
    html += fieldHtml('sf-phone', 'Phone', CFG.phone);
    html += fieldHtml('sf-whatsapp', 'WhatsApp number', CFG.whatsapp);
    html += fieldHtml('sf-email', 'Email', CFG.email);
    html += fieldHtml('sf-address', 'Address', CFG.address, { type: 'textarea' });
    html += fieldHtml('sf-maps', 'Google Maps link', CFG.mapsUrl);

    html += '<h3 class="form-section-title">License</h3>';
    html += fieldHtml('sf-proprietor', 'Licensee / owner', CFG.proprietor);
    html += fieldHtml('sf-retail-no', 'Retail license no.', CFG.licenses.retail ? CFG.licenses.retail.no : '');
    html += fieldHtml('sf-retail-valid', 'Retail valid till (YYYY-MM-DD)', CFG.licenses.retail ? CFG.licenses.retail.validTill : '');
    html += fieldHtml('sf-wholesale-no', 'Wholesale license no. (empty = none)', CFG.licenses.wholesale ? CFG.licenses.wholesale.no : '');
    html += fieldHtml('sf-wholesale-valid', 'Wholesale valid till', CFG.licenses.wholesale ? CFG.licenses.wholesale.validTill : '');
    html += fieldHtml('sf-issued-by', 'Issuing authority', CFG.licenseIssuedBy);
    html += fieldHtml('sf-license-copy', 'License copy image path', CFG.licenseCopy);

    html += '<h3 class="form-section-title">Pharmacist</h3>';
    html += fieldHtml('sf-ph-name', 'Name', CFG.pharmacist.name);
    html += fieldHtml('sf-ph-reg', 'Registration no.', CFG.pharmacist.regNo);
    html += fieldHtml('sf-ph-council', 'Council', CFG.pharmacist.council);
    html += fieldHtml('sf-ph-duty', 'Duty hours', CFG.pharmacist.duty);
    html += fieldHtml('sf-ph-photo', 'Photo path', CFG.pharmacist.photo);

    html += '<h3 class="form-section-title">Hours</h3>';
    html += '<div class="form-row-3" id="hours-rows">';
    CFG.hours.forEach(function (h, i) {
      html += '<div class="hours-row" data-hidx="' + i + '">' +
        '<label class="field"><span>Days (0=Sun … 6=Sat)</span><input type="text" class="h-days" value="' + esc(h.days.join(',')) + '" placeholder="1,2,3,4,5,6"></label>' +
        '<label class="field"><span>Opens</span><input type="time" class="h-open" value="' + esc(h.open) + '"></label>' +
        '<label class="field"><span>Closes</span><input type="time" class="h-close" value="' + esc(h.close) + '"></label>' +
        '<button type="button" class="row-del h-del" title="Remove">✕</button>' +
        '</div>';
    });
    html += '</div>';
    html += '<div><button type="button" class="btn btn-ghost-dark" id="add-hours">+ Add hours row</button></div>';

    html += '<h3 class="form-section-title">Other</h3>';
    html += fieldHtml('sf-emergency', 'Emergency note', CFG.emergencyNote, { type: 'textarea' });
    html += fieldHtml('sf-grievance-phone', 'Grievance phone', CFG.grievance.phone);
    html += fieldHtml('sf-grievance-email', 'Grievance email', CFG.grievance.email);
    html += fieldHtml('sf-grievance-note', 'Grievance note', CFG.grievance.note, { type: 'textarea' });
    html += fieldHtml('sf-transparency', 'Show price transparency (hospital pharmacy)', CFG.showPriceTransparency, { type: 'checkbox' });

    box.innerHTML = html;

    /* bindings */
    [
      ['sf-name', 'name'], ['sf-subtitle', 'subtitle'], ['sf-tagline', 'tagline'],
      ['sf-phone', 'phone'], ['sf-whatsapp', 'whatsapp'], ['sf-email', 'email'],
      ['sf-address', 'address'], ['sf-maps', 'mapsUrl'], ['sf-proprietor', 'proprietor'],
      ['sf-issued-by', 'licenseIssuedBy'], ['sf-license-copy', 'licenseCopy'],
      ['sf-emergency', 'emergencyNote'],
      ['sf-grievance-phone', 'grievance.phone'], ['sf-grievance-email', 'grievance.email'], ['sf-grievance-note', 'grievance.note']
    ].forEach(function (pair) {
      byId(pair[0]).addEventListener('input', function (e) { setPath(pair[1], e.target.value); });
    });

    byId('sf-retail-no').addEventListener('input', function (e) {
      if (!CFG.licenses.retail) CFG.licenses.retail = { no: '', validTill: '' };
      CFG.licenses.retail.no = e.target.value;
    });
    byId('sf-retail-valid').addEventListener('input', function (e) {
      if (!CFG.licenses.retail) CFG.licenses.retail = { no: '', validTill: '' };
      CFG.licenses.retail.validTill = e.target.value;
    });
    byId('sf-wholesale-no').addEventListener('input', function (e) {
      if (e.target.value.trim() === '') { CFG.licenses.wholesale = null; return; }
      if (!CFG.licenses.wholesale) CFG.licenses.wholesale = { no: '', validTill: '' };
      CFG.licenses.wholesale.no = e.target.value;
    });
    byId('sf-wholesale-valid').addEventListener('input', function (e) {
      if (!CFG.licenses.wholesale) CFG.licenses.wholesale = { no: '', validTill: '' };
      CFG.licenses.wholesale.validTill = e.target.value;
    });

    [['sf-ph-name', 'name'], ['sf-ph-reg', 'regNo'], ['sf-ph-council', 'council'], ['sf-ph-duty', 'duty'], ['sf-ph-photo', 'photo']]
      .forEach(function (pair) {
        byId(pair[0]).addEventListener('input', function (e) { CFG.pharmacist[pair[1]] = e.target.value; });
      });

    byId('sf-transparency').addEventListener('change', function (e) {
      CFG.showPriceTransparency = e.target.checked;
    });

    /* hours bindings */
    function bindHours() {
      Array.prototype.forEach.call(box.querySelectorAll('.hours-row'), function (row) {
        var i = Number(row.getAttribute('data-hidx'));
        row.querySelector('.h-days').addEventListener('input', function (e) {
          CFG.hours[i].days = e.target.value.split(',').map(function (s) { return parseInt(s, 10); })
            .filter(function (n) { return !isNaN(n) && n >= 0 && n <= 6; });
        });
        row.querySelector('.h-open').addEventListener('input', function (e) { CFG.hours[i].open = e.target.value; });
        row.querySelector('.h-close').addEventListener('input', function (e) { CFG.hours[i].close = e.target.value; });
        row.querySelector('.h-del').addEventListener('click', function () {
          if (CFG.hours.length <= 1) { alert('At least one hours row is needed.'); return; }
          CFG.hours.splice(i, 1);
          renderStoreForm();
        });
      });
    }
    bindHours();
    byId('add-hours').addEventListener('click', function () {
      CFG.hours.push({ days: [1], open: '09:00', close: '21:00' });
      renderStoreForm();
    });
  }

  function setPath(path, value) {
    var parts = path.split('.');
    var obj = CFG;
    for (var i = 0; i < parts.length - 1; i++) obj = obj[parts[i]];
    obj[parts[parts.length - 1]] = value;
  }

  function exportConfig() {
    var text = '/* Generated from the admin panel — replace assets/js/config.js with this file. */\n' +
      'window.STORE_CONFIG = ' + JSON.stringify(CFG, null, 2) + ';\n';
    download('config.js', text, 'application/javascript');
  }

  function changePin() {
    var pin = byId('new-pin').value.trim();
    var msg = byId('pin-msg');
    if (!/^\d{4,8}$/.test(pin)) {
      msg.textContent = 'PIN must be 4–8 digits.';
      msg.hidden = false;
      return;
    }
    sha256(pin).then(function (hash) {
      CFG.adminPinHash = hash;
      msg.textContent = 'New PIN saved in the form. Click "Download config.js" and replace the file to make it permanent. (Logging in still uses the old PIN until then.)';
      msg.hidden = false;
      byId('new-pin').value = '';
    }).catch(function () {
      msg.textContent = 'Could not hash the PIN (needs HTTPS).';
      msg.hidden = false;
    });
  }

  /* ============================================================
     START
     ============================================================ */
  if (sessionGet('ms_admin') === '1') {
    state.loggedIn = true;
    showApp();   // initApp binds the login form + everything else
  } else {
    byId('login-form').addEventListener('submit', handleLogin);
  }
})();
