#!/usr/bin/env node
/* =====================================================================
   साप्ताहिक स्टॉक अपडेट टूल
   बिलिंग सॉफ़्टवेयर से निकली CSV फ़ाइल को data/stock.json में बदलता है

   इस्तेमाल:
     node tools/update-stock.mjs <csv-file> [--out data/stock.json]

   उदाहरण:
     node tools/update-stock.mjs data/stock.csv
     node tools/update-stock.mjs ~/Downloads/stock-export.csv --out data/stock.json

   CSV में ये कॉलम चाहिए (हेडर इनमें से किसी भी रूप में हो सकता है):
     Name | Salt | Brand | Company | Pack | Category | MRP | Sell | Trade | Qty | Stock | Rx | Schedule
   सभी कॉलम ज़रूरी नहीं — जो नहीं है वो खाली छोड़ दें।
   Stock: in / low / out  (या उपलब्ध / कम / उपलब्ध नहीं)
   अगर Stock कॉलम नहीं है, तो Qty से अपने-आप निकाला जाता है:
     qty > 10 → in, 1–10 → low, 0 → out
   ===================================================================== */
import { readFileSync, writeFileSync } from 'node:fs';
import { basename } from 'node:path';

function parseArgs(argv) {
  const args = { csv: null, out: 'data/stock.json' };
  for (let i = 0; i < argv.length; i++) {
    if (argv[i] === '--out') { args.out = argv[++i]; }
    else if (!argv[i].startsWith('--')) { args.csv = argv[i]; }
  }
  return args;
}

/* हेडर (अक्षर-शैली अनदेखी करके) → हमारा फ़ील्ड */
const HEADER_MAP = {
  name: 'name', medicine: 'name', 'medicine name': 'name', item: 'name', 'item name': 'name', 'दवा': 'name', 'दवा का नाम': 'name',
  salt: 'salt', composition: 'salt', 'यौगिक': 'salt',
  brand: 'brand', 'brand name': 'brand',
  company: 'company', manufacturer: 'company', 'कंपनी': 'company',
  pack: 'pack', 'pack size': 'pack', 'packing': 'pack', 'पैक': 'pack',
  category: 'category', 'श्रेणी': 'category', group: 'category',
  mrp: 'mrp', 'mrp ₹': 'mrp', 'mrp(rs)': 'mrp',
  sell: 'sell', 'sell price': 'sell', 'selling price': 'sell', 'sale price': 'sell', 'विक्रय मूल्य': 'sell',
  trade: 'trade', 'trade price': 'trade', 'purchase price': 'trade', 'buy price': 'trade', 'क्रय मूल्य': 'trade',
  qty: 'qty', 'stock qty': 'qty', quantity: 'qty', 'मात्रा': 'qty', 'स्टॉक': 'qty',
  stock: 'stock', 'stock status': 'stock', status: 'stock', 'स्टेटस': 'stock',
  rx: 'rx', prescription: 'rx', 'प्रिस्क्रिप्शन': 'rx',
  schedule: 'schedule', 'शेड्यूल': 'schedule'
};

function normHeader(h) {
  return String(h || '').trim().toLowerCase().replace(/\s+/g, ' ');
}

function toNumber(v) {
  if (v == null) return '';
  const n = Number(String(v).replace(/[₹,]/g, '').trim());
  return isNaN(n) ? '' : n;
}

function toStock(v, qty) {
  const s = String(v || '').trim().toLowerCase();
  if (['in', 'instock', 'in stock', 'available', 'yes', 'उपलब्ध', 'हाँ', 'available '].includes(s)) return 'in';
  if (['low', 'कम', 'कम स्टॉक'].includes(s)) return 'low';
  if (['out', 'outofstock', 'out of stock', 'unavailable', 'no', 'उपलब्ध नहीं', 'नहीं'].includes(s)) return 'out';
  const q = Number(qty);
  if (!isNaN(q)) {
    if (q <= 0) return 'out';
    if (q <= 10) return 'low';
    return 'in';
  }
  return 'in';
}

function toRx(v) {
  const s = String(v || '').trim().toLowerCase();
  return ['yes', 'y', 'true', '1', 'rx', 'हाँ'].includes(s);
}

function parseCsvLine(line) {
  const out = [];
  let cur = '', inQ = false;
  for (let i = 0; i < line.length; i++) {
    const c = line[i];
    if (inQ) {
      if (c === '"' && line[i + 1] === '"') { cur += '"'; i++; }
      else if (c === '"') inQ = false;
      else cur += c;
    } else if (c === '"') inQ = true;
    else if (c === ',' || c === '\t' || c === ';') { out.push(cur); cur = ''; }
    else cur += c;
  }
  out.push(cur);
  return out.map(s => s.trim());
}

function convert(csvPath) {
  const text = readFileSync(csvPath, 'utf8').replace(/^﻿/, '');
  const lines = text.split(/\r?\n/).filter(l => l.trim() !== '');
  if (!lines.length) throw new Error('CSV खाली है');

  const headers = parseCsvLine(lines[0]).map(normHeader);
  const fields = headers.map(h => HEADER_MAP[h] || null);
  const unknown = headers.filter((h, i) => !fields[i]);
  if (unknown.length) console.log('⚠️  अनजान कॉलम छोड़ दिए गए:', unknown.join(', '));

  /* कैनोनिकल कुंजी क्रम — ताकि JSON हमेशा एक जैसा दिखे */
  const ORDER = ['name', 'salt', 'brand', 'company', 'pack', 'category', 'mrp', 'sell', 'trade', 'stock', 'qty', 'rx', 'schedule'];

  const items = [];
  for (let i = 1; i < lines.length; i++) {
    const cells = parseCsvLine(lines[i]);
    const raw = {};
    let hasAny = false;
    headers.forEach((h, idx) => {
      const f = fields[idx];
      if (!f) return;
      const val = cells[idx];
      if (f === 'mrp' || f === 'sell' || f === 'trade' || f === 'qty') raw[f] = toNumber(val);
      else if (f === 'stock') raw.stockRaw = val;
      else if (f === 'rx') raw.rx = toRx(val);
      else raw[f] = String(val || '').trim();
      if (val != null && String(val).trim() !== '') hasAny = true;
    });
    if (!hasAny || !raw.name) continue;
    raw.stock = toStock(raw.stockRaw, raw.qty);
    delete raw.stockRaw;
    const it = {};
    for (const k of ORDER) if (raw[k] !== undefined) it[k] = raw[k];
    items.push(it);
  }
  return items;
}

function main() {
  const args = parseArgs(process.argv.slice(2));
  if (!args.csv) {
    console.error('लायक CSV फ़ाइल का नाम दें: node tools/update-stock.mjs <csv-file> [--out data/stock.json]');
    process.exit(1);
  }
  const items = convert(args.csv);
  const out = {
    updated: new Date().toISOString().slice(0, 10),
    note: `बिलिंग सॉफ़्टवेयर से अपडेट: ${basename(args.csv)}`,
    items
  };
  writeFileSync(args.out, JSON.stringify(out, null, 2) + '\n', 'utf8');
  console.log(`✅ ${items.length} दवाइयाँ लिखी गईं → ${args.out}`);
  console.log(`   अंतिम अपडेट तिथि: ${out.updated}`);
}

main();
