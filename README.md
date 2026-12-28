# Agra Medical Store — Website

A ready-made, mobile-friendly static website for a medical store, with everything a
store needs to go online: medicine stock & prices, pharmacist details, drug license,
contact/grievance info, a counter QR code and legal disclaimers. **No build step** —
no Node/npm install needed; any static host (or a small local server) works.

---

## What's included

| Need | Where |
|---|---|
| Store name, address, phone, email | From `assets/js/config.js` everywhere automatically |
| Drug license (retail/wholesale), validity, licensee | "Drug License & Licensee" section |
| Registered pharmacist — name, reg. no., duty hours, photo | "Registered Pharmacist" section |
| Medicine stock + prices (weekly update) | `data/stock.json` (or CSV — see below) |
| Hospital pharmacy: purchase vs selling price | Set `showPriceTransparency: true` in `config.js` |
| Grievance/contact, emergency note, store hours | "Contact & Hours" section |
| Website QR code for the counter | "QR Code" section — auto-generated, print/PNG/SVG |
| Disclaimer + privacy policy | "Disclaimer & Privacy" section |
| Open/closed badge (Indian Standard Time) | In the hero — based on store hours |

---

## Run locally (1 minute)

```bash
cd Medical-store-Website
python3 -m http.server 8000
# then open in the browser: http://localhost:8000
```

(Any static server works, e.g. `npx serve`. Opening via `file://` won't load the stock
list, because browsers block JSON fetch — so run a small server.)

---

## 1) Fill in your details — `assets/js/config.js`

All site content comes from **this one file**. Open it and replace the sample values:

- Store name, tagline, phone, WhatsApp, email, address, Google Maps link
- License holder / owner name
- Retail & wholesale drug license — number and validity (set wholesale to `null` if you don't have one)
- Pharmacist — name, registration number, council, duty hours
- Store hours (`days`: Sunday = 0 … Saturday = 6)
- Grievance phone/email

## 2) Add photos/scans — `assets/img/`

| File | Replace with |
|---|---|
| `pharmacist-placeholder.svg` | Passport-size pharmacist photo (e.g. `pharmacist.jpg`) — then update `photo` in `config.js` |
| `license-placeholder.svg` | Clear scan/photo of the drug license — then update `licenseCopy` in `config.js` |
| `logo.svg` | Your own logo, if you want |

## 3) Weekly stock update — two ways

### (a) Easy: edit `data/stock.json` directly
Change medicine, prices (`mrp`, `sell`, `trade`), quantity (`qty`) and status
(`stock`: `in` / `low` / `out`). Also update the `updated` date — it shows as
"Last updated" on the site.

### (b) From billing software CSV (recommended, weekly)
Export the CSV/Excel from your billing software, then:

```bash
node tools/update-stock.mjs data/stock.csv
# → data/stock.json is regenerated, with today's date
```

CSV columns (headers can be in any case; English or Hindi):

```
Name, Salt, Brand, Company, Pack, Category, MRP, Sell, Trade, Qty, Stock, Rx, Schedule
```

- Only `Name`, `MRP`, `Qty` are enough — leave the rest empty
- `Stock`: `in` / `low` / `out` (or `उपलब्ध` / `कम` / `उपलब्ध नहीं`)
- No Stock column? It's derived from `Qty` automatically (>10 = in stock, 1–10 = low, 0 = out)
- `Rx`: `yes`/`no` (prescription required), `Schedule`: e.g. `H` / `H1`
- Sample CSV: `data/stock.sample.csv` — start from it

## Admin panel — update without touching code (`admin.html`)

Open `admin.html` (on your local server or live site) and log in with the PIN —
default **`1234`** (change it after first login):

- **Medicines tab** — add / edit / delete rows in a table, change price, quantity,
  stock status, category; filter & search; **Import CSV** from billing software;
  **Download stock.json** to publish, **Download CSV** for backup
- **Store Details tab** — edit store name, contact, license, pharmacist, hours,
  grievance text; **Download config.js** to publish
- **Change PIN** — set a new 4–8 digit PIN (stored only as a hash in config.js)

> The panel edits data **on your device only** — after changes, download the file
> and replace `data/stock.json` (or `config.js`) in the website folder/repository to
> publish. The PIN only keeps casual visitors out (it lives in the page source);
> it is not bank-grade security.

## 4) Hospital pharmacy — price transparency

Set `showPriceTransparency: true` in `config.js` — a separate
**"Purchase Price vs Selling Price"** section appears, showing each medicine's buy
price (`trade`), sell price (`sell`) and the difference openly. Keep `false` for a
normal retail store.

## 5) QR code — for the counter

The QR code in the QR section is **generated automatically** — it encodes whatever
URL the site is running on. When you host it on your domain, the QR becomes that
domain automatically; nothing else to change.

- **Print** — only the QR card prints (for the counter/shop window)
- **Download PNG** — for mobile/WhatsApp status
- **Download SVG** — for large prints/boards (always sharp)

---

## Deploy (go live) — SSL is free

These are plain static files, no server code — host anywhere:

**GitHub Pages (free):** this repo is on GitHub → Settings → Pages → select the branch →
live in a few minutes at `https://<user>.github.io/<repo>/` with free HTTPS.

**Netlify / Vercel / Cloudflare Pages (free):** connect the repo, leave the build
command empty, output folder `.` (root). SSL automatic.

**Your own domain (e.g. `agramedical.com`):** add the custom domain in the host's
settings and set the DNS records they give you. SSL is issued automatically.
Cost: about ₹600–900/year for the domain.

> The QR code is not pre-generated — it always builds from the current URL, so there's
> nothing to redo on preview/local; once live it automatically becomes your domain.

---

## Documents checklist (keep ready before going live)

- [ ] Clear scan/photo of the drug license (retail/wholesale) with validity date
- [ ] Pharmacist's registration certificate + passport-size photo
- [ ] Owner/licensee photo (optional)
- [ ] Billing software CSV/Excel stock sheet — for weekly updates
- [ ] Domain name + hosting (SSL/HTTPS is free on the host)
- [ ] Google Maps pin of the store set correctly (so customers can reach you)

---

## Technical notes

- **Zero build / zero dependencies** — plain HTML/CSS/JS; the QR generator is bundled
  (works even offline)
- **Data-driven** — most changes happen in `config.js` and `data/stock.json` without
  touching code
- **Mobile-first** — most customers will open it on a phone after scanning the QR
- **Privacy** — no forms/data collection on the site; contact is only call/WhatsApp/email links
- To keep stock fresh, regenerate `data/stock.json` from CSV every week and push
