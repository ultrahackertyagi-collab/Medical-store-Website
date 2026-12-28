<?php
/* =====================================================================
   Agra Medical Store — public homepage (data comes from MySQL)
   ===================================================================== */
require dirname(__DIR__) . '/private_files/config.php';
require __DIR__ . '/lib/functions.php';

$pdo = ms_db();

if (!ms_is_installed($pdo)) {
    ?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Setup required</title>
  <link rel="stylesheet" href="assets/css/styles.css?v=1">
</head>
<body class="admin-body">
  <div class="login-wrap">
    <div class="card login-card">
      <h1>Website not installed yet</h1>
      <p class="muted">Open <a href="install.php"><strong>install.php</strong></a> in your browser to create the database tables and load the sample data.</p>
    </div>
  </div>
</body>
</html>
<?php
    exit;
}

$S = ms_settings_all($pdo);
$hours = ms_hours_all($pdo);
$medicines = ms_medicines_all($pdo);
$categories = [];
foreach ($medicines as $m) {
    if ($m['category'] !== '' && !in_array($m['category'], $categories, true)) $categories[] = $m['category'];
}
sort($categories);

list($isOpen, $openText) = ms_open_status($hours);

$tel = 'tel:' . preg_replace('/[^+\d]/', '', (string) $S['phone']);
$grievanceTel = 'tel:' . preg_replace('/[^+\d]/', '', (string) $S['grievance_phone']);
$wa  = 'https://wa.me/' . preg_replace('/\D/', '', (string) $S['whatsapp']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo ms_e($S['store_name']); ?> — Medicines, Stock, Prices &amp; Contact</title>
  <meta name="description" content="<?php echo ms_e($S['store_name']); ?> — list of available medicines, prices, drug license details, registered pharmacist, store hours and contact.">
  <meta name="theme-color" content="#0b6e4f">
  <link rel="icon" href="<?php echo ms_e($S['site_logo']); ?>" type="image/svg+xml">
  <link rel="stylesheet" href="assets/css/styles.css?v=1">
  <script src="assets/js/vendor/qrcode.js?v=1"></script>
  <script src="assets/js/site.js?v=1" defer></script>
</head>
<body id="top">
  <a class="skip-link" href="#main">Skip to main content</a>

  <div class="notice-bar">
    <div class="container"><?php echo ms_e($S['notice_bar']); ?></div>
  </div>

  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="#top">
        <img src="<?php echo ms_e($S['site_logo']); ?>" alt="" class="brand-logo" width="44" height="44">
        <span class="brand-text">
          <strong><?php echo ms_e($S['store_name']); ?></strong>
          <small><?php echo ms_e($S['store_subtitle']); ?></small>
        </span>
      </a>
      <nav class="main-nav" aria-label="Main menu">
        <a href="#stock">Stock</a>
        <a href="#pharmacist">Pharmacist</a>
        <a href="#license">License</a>
        <a href="#contact">Contact</a>
        <a href="#qr">QR</a>
        <a href="#legal">Legal</a>
      </nav>
      <a class="btn btn-call" href="<?php echo ms_e($tel); ?>">Call now</a>
    </div>
  </header>

  <main id="main">

    <!-- ============ HERO ============ -->
    <section class="hero">
      <div class="container hero-inner">
        <span class="open-badge<?php echo $isOpen ? '' : ' closed'; ?>">
          <span class="dot"></span><?php echo ms_e($openText); ?>
        </span>
        <h1><?php echo ms_e($S['store_name']); ?></h1>
        <p class="tagline"><?php echo ms_e($S['tagline']); ?></p>
        <p class="hero-line">📍 <span><?php echo ms_e($S['address']); ?></span></p>
        <p class="hero-line hero-hours">🕒 <span><?php
          $parts = [];
          foreach ($hours as $h) {
            $parts[] = ms_day_label($h['days']) . ' ' . $h['open'] . '–' . $h['close'];
          }
          echo ms_e(implode(' · ', $parts));
        ?></span></p>
        <div class="hero-actions">
          <a class="btn btn-light" href="<?php echo ms_e($tel); ?>">☎ Call now</a>
          <a class="btn btn-wa" href="<?php echo ms_e($wa); ?>" target="_blank" rel="noopener">WhatsApp</a>
          <a class="btn btn-ghost" href="<?php echo ms_e($S['maps_url']); ?>" target="_blank" rel="noopener">Directions</a>
        </div>
        <ul class="trust-chips">
          <li>🛡️ <span>Registered Pharmacist on duty — <?php echo ms_e($S['ph_name']); ?></span></li>
          <li>📄 <span>Drug License: <?php echo ms_e($S['license_retail_no']); ?></span></li>
        </ul>
      </div>
    </section>

    <!-- ============ STOCK ============ -->
    <section class="section" id="stock">
      <div class="container">
        <div class="section-head">
          <p class="eyebrow">Stock &amp; Prices</p>
          <h2>Available Medicines</h2>
          <p class="section-sub" id="stock-meta">Showing: <?php echo count($medicines); ?> / <?php echo count($medicines); ?></p>
        </div>

        <div class="stock-tools">
          <label class="search-box">
            <span class="sr-only">Search medicine</span>
            <input type="search" id="stock-search" placeholder="Search medicine… e.g. Crocin, Paracetamol" autocomplete="off">
          </label>
          <label class="switch">
            <input type="checkbox" id="instock-only">
            Show in-stock only
          </label>
        </div>

        <div class="chips" id="cat-chips">
          <button type="button" class="chip" data-cat="__all__" aria-pressed="true">All</button>
          <?php foreach ($categories as $c): ?>
            <button type="button" class="chip" data-cat="<?php echo ms_e($c); ?>" aria-pressed="false"><?php echo ms_e($c); ?></button>
          <?php endforeach; ?>
        </div>

        <div class="med-grid" id="med-grid">
          <?php foreach ($medicines as $m):
            $badges = '';
            if ($m['rx']) $badges .= '<span class="badge badge-rx">Rx</span>';
            if ($m['schedule'] !== '') $badges .= '<span class="badge badge-sched">' . ms_e($m['schedule']) . '</span>';
            if ($m['category'] !== '') $badges .= '<span class="badge badge-cat">' . ms_e($m['category']) . '</span>';

            $priceHtml = '';
            $sell = (float) $m['sell']; $mrp = (float) $m['mrp'];
            if ($sell > 0) {
              $priceHtml = '<span class="price">' . ms_money($sell) . '</span>';
              if ($mrp > $sell) $priceHtml .= '<span class="mrp">' . ms_money($mrp) . '</span><span class="save">Save ' . ms_money($mrp - $sell) . '</span>';
            } elseif ($mrp > 0) {
              $priceHtml = '<span class="price">' . ms_money($mrp) . '</span>';
            }
            $qty = ((string) $m['qty'] !== '') ? '<span class="qty">Left: ' . ms_e($m['qty']) . '</span>' : '';
          ?>
          <article class="med-card<?php echo $m['stock'] === 'out' ? ' out' : ''; ?>"
                   data-name="<?php echo ms_e($m['name']); ?>"
                   data-salt="<?php echo ms_e($m['salt']); ?>"
                   data-brand="<?php echo ms_e($m['brand']); ?>"
                   data-cat="<?php echo ms_e($m['category']); ?>"
                   data-stock="<?php echo ms_e($m['stock']); ?>">
            <div class="med-top"><h3><?php echo ms_e($m['name']); ?></h3><?php echo $badges; ?></div>
            <?php if ($m['salt'] !== ''): ?><p class="med-salt"><?php echo ms_e($m['salt']); ?></p><?php endif; ?>
            <p class="med-pack"><?php echo ms_e(trim($m['pack'] . ($m['company'] !== '' && $m['pack'] !== '' ? ' · ' : '') . $m['company'])); ?></p>
            <div class="price-row"><?php echo $priceHtml; ?></div>
            <div class="stock-row">
              <?php if ($m['stock'] === 'in'): ?>
                <span class="stock-badge stock-in">In stock</span>
              <?php elseif ($m['stock'] === 'low'): ?>
                <span class="stock-badge stock-low">Low stock</span>
              <?php else: ?>
                <span class="stock-badge stock-out">Out of stock</span>
              <?php endif; ?>
              <?php echo $qty; ?>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
        <p class="empty-msg" id="stock-empty" hidden>No medicines found for this search/filter. Try another category or clear the search.</p>

        <p class="fine-print">
          Prices shown are selling prices (with MRP). Stock is indicative —
          <a href="#legal">read the full disclaimer</a>.
        </p>
      </div>
    </section>

    <!-- ============ PRICE TRANSPARENCY ============ -->
    <?php if ((string) $S['show_transparency'] === '1'): ?>
    <section class="section section-alt" id="transparency">
      <div class="container">
        <div class="section-head">
          <p class="eyebrow">Price Transparency</p>
          <h2>Purchase Price vs Selling Price</h2>
          <p class="section-sub">In the hospital pharmacy, the purchase price (buy price) and selling price are shown openly. Purchase price is an average based on purchase bills.</p>
        </div>
        <div class="table-wrap">
          <table class="price-table">
            <thead>
              <tr><th>Medicine / Pack</th><th class="num">Purchase Price</th><th class="num">Selling Price</th><th class="num">Difference</th></tr>
            </thead>
            <tbody>
              <?php
                $rows = array_filter($medicines, function ($m) { return (float) $m['trade'] > 0; });
                usort($rows, function ($a, $b) { return strcasecmp($a['name'], $b['name']); });
                $tt = 0; $ts = 0;
                foreach ($rows as $m):
                  $tt += (float) $m['trade']; $ts += (float) $m['sell'];
              ?>
              <tr>
                <td><?php echo ms_e($m['name']); ?><?php if ($m['pack'] !== ''): ?><br><small><?php echo ms_e($m['pack']); ?></small><?php endif; ?></td>
                <td class="num"><?php echo ms_money($m['trade']); ?></td>
                <td class="num"><?php echo ms_money($m['sell']); ?></td>
                <td class="num"><?php echo ms_money((float) $m['sell'] - (float) $m['trade']); ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr><td>Total (shown)</td><td class="num"><?php echo ms_money($tt); ?></td><td class="num"><?php echo ms_money($ts); ?></td><td class="num"><?php echo ms_money($ts - $tt); ?></td></tr>
            </tfoot>
          </table>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- ============ PHARMACIST ============ -->
    <section class="section" id="pharmacist">
      <div class="container">
        <div class="section-head">
          <p class="eyebrow">Our Pharmacist</p>
          <h2>Registered Pharmacist</h2>
        </div>
        <div class="pharmacist-card">
          <img class="pharmacist-photo" src="<?php echo ms_e($S['ph_photo']); ?>" alt="<?php echo ms_e($S['ph_name']); ?> — registered pharmacist photo">
          <div class="pharmacist-info">
            <h3><?php echo ms_e($S['ph_name']); ?></h3>
            <div class="info-row">🏅 <span><span class="lbl">Registered Pharmacist</span><br>Reg. No. <?php echo ms_e($S['ph_reg']); ?> · <?php echo ms_e($S['ph_council']); ?></span></div>
            <div class="info-row">🕒 <span><span class="lbl">Duty hours:</span> <?php echo ms_e($S['ph_duty']); ?></span></div>
            <div class="info-row">🛡️ <span class="lbl">Checks every sale as required under the Pharmacy Act, 1948.</span></div>
          </div>
        </div>
        <p class="fine-print">As per pharmacy rules, a registered pharmacist is present at the store and verifies every sale.</p>
        <?php if ((string) $S['ph_certificate'] !== ''): ?>
        <figure class="card license-copy-card pharmacist-certificate">
          <img src="<?php echo ms_e($S['ph_certificate']); ?>" alt="Registered pharmacist certificate">
          <figcaption>Pharmacist registration certificate — original also available at the store</figcaption>
        </figure>
        <?php endif; ?>
      </div>
    </section>

    <!-- ============ STAFF PHOTOS ============ -->
    <?php $staffPhotos = ms_bullets($S['staff_photos']); ?>
    <?php if ($staffPhotos): ?>
    <section class="section section-alt" id="staff">
      <div class="container">
        <div class="section-head">
          <p class="eyebrow">Our Team</p>
          <h2>Store Staff</h2>
          <p class="section-sub">The team looking after you at the counter.</p>
        </div>
        <div class="staff-grid">
          <?php foreach ($staffPhotos as $photo): ?>
          <figure class="card staff-card">
            <img src="<?php echo ms_e($photo); ?>" alt="Medical store staff photo" loading="lazy">
          </figure>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- ============ LICENSE ============ -->
    <section class="section section-alt" id="license">
      <div class="container">
        <div class="section-head">
          <p class="eyebrow">Legal Details</p>
          <h2>Drug License &amp; Licensee</h2>
        </div>
        <div class="license-grid">
          <div class="card license-card">
            <h3>Drug License Details</h3>
            <dl class="kv">
              <?php if ((string) $S['license_retail_no'] !== ''): ?>
              <dt>Retail Drug License</dt><dd><?php echo ms_e($S['license_retail_no']); ?> · Valid till: <?php echo ms_date($S['license_retail_valid']); ?></dd>
              <?php endif; ?>
              <?php if ((string) $S['license_wholesale_no'] !== ''): ?>
              <dt>Wholesale Drug License</dt><dd><?php echo ms_e($S['license_wholesale_no']); ?> · Valid till: <?php echo ms_date($S['license_wholesale_valid']); ?></dd>
              <?php endif; ?>
              <dt>Licensee / Owner</dt><dd><?php echo ms_e($S['proprietor']); ?></dd>
              <dt>Issuing Authority</dt><dd><?php echo ms_e($S['license_issued_by']); ?></dd>
            </dl>
          </div>
          <figure class="card license-copy-card">
            <img src="<?php echo ms_e($S['license_copy']); ?>" alt="Copy of the drug license">
            <figcaption>Copy of the drug license — also available at the store</figcaption>
          </figure>
        </div>
      </div>
    </section>

    <!-- ============ CONTACT ============ -->
    <section class="section" id="contact">
      <div class="container">
        <div class="section-head">
          <p class="eyebrow">Contact</p>
          <h2>Contact &amp; Hours</h2>
        </div>
        <div class="contact-grid">
          <div class="contact-cards">
            <a class="contact-card" href="<?php echo ms_e($tel); ?>">
              <span class="ico">📞</span><span class="lbl">Phone</span>
              <span class="val"><?php echo ms_e($S['phone']); ?></span>
              <span class="sub">Call to check medicine availability</span>
            </a>
            <a class="contact-card" href="<?php echo ms_e($wa); ?>" target="_blank" rel="noopener">
              <span class="ico">💬</span><span class="lbl">WhatsApp</span>
              <span class="val"><?php echo ms_e($S['phone']); ?></span>
              <span class="sub">Easy stock &amp; price enquiries</span>
            </a>
            <a class="contact-card" href="mailto:<?php echo ms_e($S['email']); ?>">
              <span class="ico">✉️</span><span class="lbl">Email</span>
              <span class="val"><?php echo ms_e($S['email']); ?></span>
              <span class="sub">For prescriptions and enquiries</span>
            </a>
          </div>
          <div class="card hours-card">
            <h3>Store Hours</h3>
            <table class="hours-table">
              <?php
                $nowDay = (int) (new DateTime('now', new DateTimeZone(MS_TIMEZONE)))->format('w');
                foreach ($hours as $h):
                  $ds = ms_parse_days($h['days']);
                  $isToday = in_array($nowDay, $ds);
              ?>
              <tr<?php echo $isToday ? ' class="today"' : ''; ?>>
                <td><?php echo ms_e(ms_day_label($h['days'])); ?><?php echo $isToday ? ' (Today)' : ''; ?></td>
                <td><?php echo ms_e($h['open']); ?> – <?php echo ms_e($h['close']); ?></td>
              </tr>
              <?php endforeach; ?>
            </table>
            <p class="emergency"><?php echo ms_e($S['emergency_note']); ?></p>
          </div>
        </div>

        <div class="card grievance-card">
          <h3>Grievance / Feedback</h3>
          <p>Phone: <a href="<?php echo ms_e($grievanceTel); ?>"><?php echo ms_e($S['grievance_phone']); ?></a> ·
             Email: <a href="mailto:<?php echo ms_e($S['grievance_email']); ?>"><?php echo ms_e($S['grievance_email']); ?></a></p>
          <p class="fine-print"><?php echo ms_e($S['grievance_note']); ?></p>
        </div>
      </div>
    </section>

    <!-- ============ QR ============ -->
    <section class="section section-alt" id="qr" data-website-url="<?php echo ms_e($S['website_url']); ?>">
      <div class="container qr-wrap">
        <div class="qr-print-area" id="qr-print-area">
          <div class="qr-card">
            <h2>QR Code for the Counter</h2>
            <div class="qr-box" id="qr-box" role="img" aria-label="QR code of this website"></div>
            <p class="qr-url" id="qr-url"></p>
            <p class="qr-hint">Customers can scan this QR code to see the stock and prices on this website directly.</p>
          </div>
        </div>
        <div class="qr-side">
          <h2>QR Code — your website at the counter</h2>
          <p>This QR code is generated <strong>automatically</strong> for the current address of this website. When you host the site on your domain, the QR code will automatically become that domain too — nothing else to change.</p>
          <div class="qr-actions">
            <button type="button" class="btn" id="qr-print">Print</button>
            <button type="button" class="btn" id="qr-png">Download PNG</button>
            <button type="button" class="btn btn-ghost-dark" id="qr-svg">Download SVG</button>
          </div>
          <p class="fine-print">Print it and put it on the counter or shop window. PNG for mobile; SVG is better for large prints/boards.</p>
        </div>
      </div>
    </section>

    <!-- ============ LEGAL ============ -->
    <section class="section" id="legal">
      <div class="container">
        <div class="section-head">
          <p class="eyebrow">Legal</p>
          <h2>Disclaimer &amp; Privacy</h2>
        </div>
        <details class="legal">
          <summary>Disclaimer</summary>
          <div class="legal-body"><ul>
            <?php foreach (ms_bullets($S['disclaimer']) as $line): ?><li><?php echo ms_e($line); ?></li><?php endforeach; ?>
          </ul></div>
        </details>
        <details class="legal">
          <summary>Privacy Policy</summary>
          <div class="legal-body"><ul>
            <?php foreach (ms_bullets($S['privacy']) as $line): ?><li><?php echo ms_e($line); ?></li><?php endforeach; ?>
          </ul></div>
        </details>
      </div>
    </section>

  </main>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <h3><?php echo ms_e($S['store_name']); ?></h3>
          <p><?php echo ms_e($S['address']); ?></p>
          <p>Phone: <a href="<?php echo ms_e($tel); ?>"><?php echo ms_e($S['phone']); ?></a> · <a href="mailto:<?php echo ms_e($S['email']); ?>"><?php echo ms_e($S['email']); ?></a></p>
        </div>
        <div>
          <h3>License</h3>
          <p><?php if ((string) $S['license_retail_no'] !== ''): ?>Retail Drug License: <?php echo ms_e($S['license_retail_no']); ?><br><?php endif; ?>
             <?php if ((string) $S['license_wholesale_no'] !== ''): ?>Wholesale Drug License: <?php echo ms_e($S['license_wholesale_no']); ?><br><?php endif; ?>
             Licensee: <?php echo ms_e($S['proprietor']); ?></p>
        </div>
        <div>
          <h3>Pharmacist</h3>
          <p><?php echo ms_e($S['ph_name']); ?></p>
          <p>Reg. No. <?php echo ms_e($S['ph_reg']); ?></p>
        </div>
      </div>
      <div class="footer-bottom">© <?php echo date('Y'); ?> <?php echo ms_e($S['store_name']); ?> — <?php echo ms_e($S['footer_note']); ?></div>
    </div>
  </footer>

</body>
</html>
