<?php
/* =====================================================================
   Core functions — settings, database install/seed, helpers
   ===================================================================== */

function ms_e($s) {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/* ---------- settings ---------- */

function ms_defaults() {
    return [
        'store_name'          => 'Agra Medical Store',
        'store_subtitle'      => 'Retail & Wholesale Drug Store',
        'site_logo'           => 'assets/img/logo.svg',
        'tagline'             => 'Your health, our responsibility',
        'phone'               => '+91 98765 43210',
        'whatsapp'            => '919876543210',
        'email'               => 'care@agramedicalstore.example',
        'address'             => 'Main Road, Nazarbag, Agra, Uttar Pradesh — 282001',
        'maps_url'            => 'https://www.google.com/maps/search/?api=1&query=Agra+Medical+Store+Nazarbag+Agra',
        'website_url'         => '',
        'proprietor'          => 'Mohan Lal Agrawal',
        'license_retail_no'    => '20B/UP/AGRA/000123',
        'license_retail_valid' => '2029-03-31',
        'license_wholesale_no' => '21B/UP/AGRA/000123',
        'license_wholesale_valid' => '2029-03-31',
        'license_issued_by'   => 'Drug Control Organisation, Uttar Pradesh',
        'license_copy'        => 'assets/img/license-placeholder.svg',
        'ph_name'             => 'Rajesh Kumar Sharma',
        'ph_reg'             => '25341',
        'ph_council'          => 'Uttar Pradesh Pharmacy Council',
        'ph_duty'             => 'Monday – Saturday, 9:00 AM to 9:00 PM',
        'ph_photo'            => 'assets/img/pharmacist-placeholder.svg',
        'ph_certificate'      => 'assets/img/certificate-placeholder.svg',
        'staff_photos'        => 'assets/img/staff-placeholder.svg',
        'emergency_note'      => 'In an emergency, call 108 ambulance or go to the nearest hospital immediately.',
        'grievance_phone'     => '+91 98765 43210',
        'grievance_email'     => 'shikayat@agramedicalstore.example',
        'grievance_note'      => 'We aim to resolve complaints within 7 days. If you are not satisfied, you may also contact the District Drug Control Officer, Agra.',
        'show_transparency'   => '0',
        'notice_bar'          => 'Notice: Online stock is indicative only — please call to confirm availability. Rx medicines are not sold without a prescription.',
        'disclaimer'          => "All information on this website is for general information only; it is not a substitute for medical advice or diagnosis.\nOnline stock is indicative (tentative) and may differ from actual stock. Please call or WhatsApp to confirm availability before purchasing.\nAll medicines marked Rx are dispensed only against a valid prescription. Schedule H/H1 medicines are not sold without a prescription.\nPrices shown are indicative and may change from time to time; the final price is as per the bill.\nIn an emergency, call 108 ambulance or go to the nearest hospital immediately — do not rely only on online information.",
        'privacy'             => "This website does not automatically collect any personal data (such as name, phone number, or address); stock information is shown from the store's own database.\nWhen you contact us by call, WhatsApp, or email, your information is used only to serve you (medicine availability, orders, complaint resolution).\nWe do not sell or share your personal information with any third party, except as required by law.\nWe do not use cookies or tracking that personally identify you. (The hosting provider may keep standard server logs.)\nYou may request correction or deletion of your information at any time via the contact details above.",
        'footer_note'         => 'This website is for information only. Online stock is indicative; Rx medicines are not sold without a prescription.',
        'admin_pin_hash'      => '',
    ];
}

function ms_settings_all($pdo) {
    if (isset($GLOBALS['ms_settings_cache']) && is_array($GLOBALS['ms_settings_cache'])) {
        return $GLOBALS['ms_settings_cache'];
    }
    $cache = [];
    try {
        $stmt = $pdo->query('SELECT `key`, `value` FROM settings');
        foreach ($stmt as $row) $cache[$row['key']] = $row['value'];
    } catch (Exception $e) {
        /* tables missing (not installed yet) — fall back to defaults */
        $cache = ms_defaults();
        $GLOBALS['ms_settings_cache'] = $cache;
        return $cache;
    }
    foreach (ms_defaults() as $k => $v) {
        if (!array_key_exists($k, $cache)) $cache[$k] = $v;
    }
    $GLOBALS['ms_settings_cache'] = $cache;
    return $cache;
}

function ms_is_installed($pdo) {
    try {
        return (int) $pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn() > 0;
    } catch (Exception $e) {
        return false;
    }
}

function ms_setting($pdo, $key, $default = '') {
    $s = ms_settings_all($pdo);
    return isset($s[$key]) ? $s[$key] : $default;
}

function ms_set_setting($pdo, $key, $value) {
    if (MS_DB_DRIVER === 'sqlite') {
        $sql = 'INSERT OR REPLACE INTO settings (`key`, `value`) VALUES (?, ?)';
    } else {
        $sql = 'INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)';
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$key, (string) $value]);
    unset($GLOBALS['ms_settings_cache']);
}

function ms_csrf_token() {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if (empty($_SESSION['ms_csrf'])) {
        $_SESSION['ms_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['ms_csrf'];
}

function ms_csrf_check() {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    $token = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : '';
    $sessionToken = isset($_SESSION['ms_csrf']) && is_string($_SESSION['ms_csrf']) ? $_SESSION['ms_csrf'] : '';
    if ($token === '' || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        die('CSRF check failed — please go back and try again.');
    }
}

/* ---------- install / seed ---------- */

function ms_install($pdo) {
    if (MS_DB_DRIVER === 'sqlite') {
        $pdo->exec('CREATE TABLE IF NOT EXISTS settings (
            `key` TEXT PRIMARY KEY,
            `value` TEXT
        )');
        $pdo->exec('CREATE TABLE IF NOT EXISTS hours (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            days TEXT NOT NULL DEFAULT \'\',
            `open` TEXT NOT NULL DEFAULT \'09:00\',
            `close` TEXT NOT NULL DEFAULT \'21:00\',
            sort INTEGER NOT NULL DEFAULT 0
        )');
        $pdo->exec('CREATE TABLE IF NOT EXISTS medicines (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            salt TEXT DEFAULT \'\',
            brand TEXT DEFAULT \'\',
            company TEXT DEFAULT \'\',
            pack TEXT DEFAULT \'\',
            category TEXT DEFAULT \'\',
            mrp NUMERIC DEFAULT 0,
            sell NUMERIC DEFAULT 0,
            trade NUMERIC DEFAULT 0,
            stock TEXT DEFAULT \'in\',
            qty INTEGER DEFAULT 0,
            rx INTEGER DEFAULT 0,
            schedule TEXT DEFAULT \'\',
            sort INTEGER DEFAULT 0
        )');
    } else {
        $pdo->exec('CREATE TABLE IF NOT EXISTS settings (
            `key` VARCHAR(64) NOT NULL PRIMARY KEY,
            `value` TEXT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $pdo->exec('CREATE TABLE IF NOT EXISTS hours (
            id INT AUTO_INCREMENT PRIMARY KEY,
            days VARCHAR(32) NOT NULL DEFAULT \'\',
            `open` VARCHAR(5) NOT NULL DEFAULT \'09:00\',
            `close` VARCHAR(5) NOT NULL DEFAULT \'21:00\',
            sort INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $pdo->exec('CREATE TABLE IF NOT EXISTS medicines (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            salt VARCHAR(255) DEFAULT \'\',
            brand VARCHAR(128) DEFAULT \'\',
            company VARCHAR(128) DEFAULT \'\',
            pack VARCHAR(128) DEFAULT \'\',
            category VARCHAR(128) DEFAULT \'\',
            mrp DECIMAL(10,2) DEFAULT 0,
            sell DECIMAL(10,2) DEFAULT 0,
            trade DECIMAL(10,2) DEFAULT 0,
            stock VARCHAR(8) DEFAULT \'in\',
            qty INT DEFAULT 0,
            rx TINYINT(1) DEFAULT 0,
            schedule VARCHAR(8) DEFAULT \'\',
            sort INT DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }
}

function ms_seed($pdo) {
    $count = (int) $pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn();
    if ($count > 0) return false;   /* already seeded — never overwrite */

    $defaults = ms_defaults();
    $defaults['admin_pin_hash'] = password_hash('1234', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO settings (`key`, `value`) VALUES (?, ?)');
    foreach ($defaults as $k => $v) $stmt->execute([$k, (string) $v]);

    $h = $pdo->prepare('INSERT INTO hours (days, `open`, `close`, sort) VALUES (?, ?, ?, ?)');
    $h->execute(['1,2,3,4,5,6', '09:00', '21:30', 0]);
    $h->execute(['0', '10:00', '14:00', 1]);

    $m = $pdo->prepare('INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $i = 0;
    foreach (ms_seed_medicines() as $it) {
        $m->execute([$it['name'], $it['salt'], $it['brand'], $it['company'], $it['pack'], $it['category'],
            $it['mrp'], $it['sell'], $it['trade'], $it['stock'], $it['qty'], $it['rx'] ? 1 : 0, $it['schedule'], $i++]);
    }
    return true;
}

function ms_seed_medicines() {
    return [
        ['name' => 'Crocin Advance', 'salt' => 'Paracetamol 500 mg', 'brand' => 'Crocin', 'company' => 'GSK', 'pack' => 'Strip of 15 tablets', 'category' => 'Fever & Pain', 'mrp' => 34.5, 'sell' => 32, 'trade' => 25.6, 'stock' => 'in', 'qty' => 45, 'rx' => false, 'schedule' => ''],
        ['name' => 'Dolo 650', 'salt' => 'Paracetamol 650 mg', 'brand' => 'Dolo', 'company' => 'Micro Labs', 'pack' => 'Strip of 15 tablets', 'category' => 'Fever & Pain', 'mrp' => 38, 'sell' => 35, 'trade' => 27.8, 'stock' => 'in', 'qty' => 60, 'rx' => false, 'schedule' => ''],
        ['name' => 'Brufen 400', 'salt' => 'Ibuprofen 400 mg', 'brand' => 'Brufen', 'company' => 'Abbott', 'pack' => 'Strip of 15 tablets', 'category' => 'Fever & Pain', 'mrp' => 22.5, 'sell' => 21, 'trade' => 16.4, 'stock' => 'low', 'qty' => 8, 'rx' => false, 'schedule' => ''],
        ['name' => 'Volini Spray', 'salt' => 'Diclofenac spray', 'brand' => 'Volini', 'company' => 'Sun Pharma', 'pack' => '100 g spray', 'category' => 'Fever & Pain', 'mrp' => 295, 'sell' => 280, 'trade' => 225, 'stock' => 'in', 'qty' => 12, 'rx' => false, 'schedule' => ''],
        ['name' => 'Benadryl Cough Syrup', 'salt' => 'Diphenhydramine + Ammonium chloride', 'brand' => 'Benadryl', 'company' => 'Johnson & Johnson', 'pack' => '150 ml bottle', 'category' => 'Cold & Cough', 'mrp' => 115, 'sell' => 110, 'trade' => 88, 'stock' => 'in', 'qty' => 20, 'rx' => false, 'schedule' => ''],
        ['name' => 'Cetriz 10 mg', 'salt' => 'Cetirizine 10 mg', 'brand' => 'Cetriz', 'company' => 'Cipla', 'pack' => 'Strip of 10 tablets', 'category' => 'Cold & Cough', 'mrp' => 21, 'sell' => 19, 'trade' => 14.5, 'stock' => 'in', 'qty' => 30, 'rx' => false, 'schedule' => ''],
        ['name' => 'Vicks VapoRub', 'salt' => 'Menthol + Camphor + Tulsi', 'brand' => 'Vicks', 'company' => 'Procter & Gamble', 'pack' => '50 ml jar', 'category' => 'Cold & Cough', 'mrp' => 165, 'sell' => 158, 'trade' => 128, 'stock' => 'in', 'qty' => 18, 'rx' => false, 'schedule' => ''],
        ['name' => 'Ascoril LS Syrup', 'salt' => 'Ambroxol + Levosalbutamol + Guaifenesin', 'brand' => 'Ascoril', 'company' => 'Glenmark', 'pack' => '100 ml bottle', 'category' => 'Cold & Cough', 'mrp' => 130, 'sell' => 124, 'trade' => 98, 'stock' => 'low', 'qty' => 6, 'rx' => false, 'schedule' => ''],
        ['name' => 'Digene Gel (Mint)', 'salt' => 'Magaldrate + Simethicone', 'brand' => 'Digene', 'company' => 'Abbott', 'pack' => '200 ml bottle', 'category' => 'Stomach & Digestion', 'mrp' => 120, 'sell' => 115, 'trade' => 92, 'stock' => 'in', 'qty' => 15, 'rx' => false, 'schedule' => ''],
        ['name' => 'Gas-O-Fast', 'salt' => 'Simethicone 100 mg', 'brand' => 'Gas-O-Fast', 'company' => 'Emami', 'pack' => 'Pack of 10 sachets', 'category' => 'Stomach & Digestion', 'mrp' => 60, 'sell' => 57, 'trade' => 44, 'stock' => 'in', 'qty' => 25, 'rx' => false, 'schedule' => ''],
        ['name' => 'Electral ORS', 'salt' => 'Oral Rehydration Salts (WHO formula)', 'brand' => 'Electral', 'company' => 'FDC', 'pack' => '21.8 g sachet', 'category' => 'Stomach & Digestion', 'mrp' => 22.5, 'sell' => 21, 'trade' => 16.8, 'stock' => 'in', 'qty' => 50, 'rx' => false, 'schedule' => ''],
        ['name' => 'Pantop 40', 'salt' => 'Pantoprazole 40 mg', 'brand' => 'Pantop', 'company' => 'Aristo', 'pack' => 'Strip of 15 tablets', 'category' => 'Stomach & Digestion', 'mrp' => 145, 'sell' => 138, 'trade' => 109, 'stock' => 'in', 'qty' => 22, 'rx' => true, 'schedule' => 'Rx'],
        ['name' => 'Dettol Antiseptic Liquid', 'salt' => 'Chloroxylenol 4.8%', 'brand' => 'Dettol', 'company' => 'Reckitt', 'pack' => '125 ml bottle', 'category' => 'First Aid', 'mrp' => 72, 'sell' => 69, 'trade' => 54, 'stock' => 'in', 'qty' => 24, 'rx' => false, 'schedule' => ''],
        ['name' => 'Sterile Bandage', 'salt' => 'Sterile cotton bandage', 'brand' => '—', 'company' => 'Local', 'pack' => '10 cm × 4 m', 'category' => 'First Aid', 'mrp' => 45, 'sell' => 42, 'trade' => 31, 'stock' => 'in', 'qty' => 30, 'rx' => false, 'schedule' => ''],
        ['name' => 'Burnol Cream', 'salt' => 'Aminacrine + Cetrimide', 'brand' => 'Burnol', 'company' => 'ITC', 'pack' => '30 g tube', 'category' => 'First Aid', 'mrp' => 110, 'sell' => 105, 'trade' => 82, 'stock' => 'out', 'qty' => 0, 'rx' => false, 'schedule' => ''],
        ['name' => 'Betadine 10% Ointment', 'salt' => 'Povidone-Iodine 10%', 'brand' => 'Betadine', 'company' => 'Win-Medicare', 'pack' => '20 g tube', 'category' => 'First Aid', 'mrp' => 98, 'sell' => 93, 'trade' => 73, 'stock' => 'in', 'qty' => 14, 'rx' => false, 'schedule' => ''],
        ['name' => 'Absorbent Cotton', 'salt' => 'Absorbent cotton wool IP', 'brand' => '—', 'company' => 'Local', 'pack' => '200 g pack', 'category' => 'First Aid', 'mrp' => 55, 'sell' => 52, 'trade' => 39, 'stock' => 'in', 'qty' => 26, 'rx' => false, 'schedule' => ''],
        ['name' => 'Digital Thermometer', 'salt' => 'Digital thermometer', 'brand' => 'Dr. Morepen', 'company' => 'Dr. Morepen', 'pack' => '1 piece', 'category' => 'First Aid', 'mrp' => 199, 'sell' => 189, 'trade' => 145, 'stock' => 'in', 'qty' => 9, 'rx' => false, 'schedule' => ''],
        ['name' => 'Shelcal 500', 'salt' => 'Calcium + Vitamin D3', 'brand' => 'Shelcal', 'company' => 'Torrent', 'pack' => 'Strip of 15 tablets', 'category' => 'Vitamins & Supplements', 'mrp' => 120, 'sell' => 114, 'trade' => 90, 'stock' => 'in', 'qty' => 28, 'rx' => false, 'schedule' => ''],
        ['name' => 'Limcee Vitamin C', 'salt' => 'Ascorbic Acid 500 mg', 'brand' => 'Limcee', 'company' => 'Abbott', 'pack' => 'Pack of 20 chewable tablets', 'category' => 'Vitamins & Supplements', 'mrp' => 35, 'sell' => 33, 'trade' => 25, 'stock' => 'in', 'qty' => 40, 'rx' => false, 'schedule' => ''],
        ['name' => 'Zincovit', 'salt' => 'Multivitamin + Zinc', 'brand' => 'Zincovit', 'company' => 'Apex Labs', 'pack' => 'Strip of 15 tablets', 'category' => 'Vitamins & Supplements', 'mrp' => 135, 'sell' => 128, 'trade' => 101, 'stock' => 'low', 'qty' => 7, 'rx' => false, 'schedule' => ''],
        ['name' => 'Glycomet 500', 'salt' => 'Metformin 500 mg', 'brand' => 'Glycomet', 'company' => 'USV', 'pack' => 'Strip of 20 tablets', 'category' => 'Diabetes & Blood Pressure', 'mrp' => 42, 'sell' => 40, 'trade' => 31, 'stock' => 'in', 'qty' => 35, 'rx' => true, 'schedule' => 'Rx'],
        ['name' => 'Telma 40', 'salt' => 'Telmisartan 40 mg', 'brand' => 'Telma', 'company' => 'Glenmark', 'pack' => 'Strip of 15 tablets', 'category' => 'Diabetes & Blood Pressure', 'mrp' => 120, 'sell' => 115, 'trade' => 90, 'stock' => 'in', 'qty' => 18, 'rx' => true, 'schedule' => 'Rx'],
        ['name' => 'Ecosprin 75', 'salt' => 'Aspirin 75 mg', 'brand' => 'Ecosprin', 'company' => 'USV', 'pack' => 'Strip of 14 tablets', 'category' => 'Diabetes & Blood Pressure', 'mrp' => 12, 'sell' => 11, 'trade' => 8.5, 'stock' => 'in', 'qty' => 30, 'rx' => false, 'schedule' => ''],
        ['name' => 'Azithral 500', 'salt' => 'Azithromycin 500 mg', 'brand' => 'Azithral', 'company' => 'Alembic', 'pack' => 'Strip of 5 tablets', 'category' => 'Diabetes & Blood Pressure', 'mrp' => 95, 'sell' => 90, 'trade' => 70, 'stock' => 'low', 'qty' => 5, 'rx' => true, 'schedule' => 'H1'],
        ['name' => 'Himalaya Neem Face Wash', 'salt' => 'Neem + Turmeric', 'brand' => 'Himalaya', 'company' => 'Himalaya Wellness', 'pack' => '100 ml bottle', 'category' => 'Skin Care', 'mrp' => 95, 'sell' => 90, 'trade' => 70, 'stock' => 'in', 'qty' => 16, 'rx' => false, 'schedule' => ''],
    ];
}

/* ---------- hours ---------- */

function ms_hours_all($pdo) {
    return $pdo->query('SELECT * FROM hours ORDER BY sort, id')->fetchAll();
}

function ms_save_hours($pdo, $id, $days, $open, $close) {
    if ($id) {
        $stmt = $pdo->prepare('UPDATE hours SET days = ?, `open` = ?, `close` = ? WHERE id = ?');
        $stmt->execute([$days, $open, $close, (int) $id]);
    } else {
        $max = (int) $pdo->query('SELECT COALESCE(MAX(sort), -1) FROM hours')->fetchColumn();
        $stmt = $pdo->prepare('INSERT INTO hours (days, `open`, `close`, sort) VALUES (?, ?, ?, ?)');
        $stmt->execute([$days, $open, $close, $max + 1]);
    }
}

function ms_delete_hours($pdo, $id) {
    $stmt = $pdo->prepare('DELETE FROM hours WHERE id = ?');
    $stmt->execute([(int) $id]);
}

/* ---------- medicines ---------- */

function ms_medicines_all($pdo) {
    return $pdo->query('SELECT * FROM medicines ORDER BY sort, id')->fetchAll();
}

function ms_medicine($pdo, $id) {
    $stmt = $pdo->prepare('SELECT * FROM medicines WHERE id = ?');
    $stmt->execute([(int) $id]);
    return $stmt->fetch();
}

function ms_save_medicine($pdo, $id, $data) {
    $fields = ['name', 'salt', 'brand', 'company', 'pack', 'category', 'mrp', 'sell', 'trade', 'stock', 'qty', 'rx', 'schedule'];
    $vals = [];
    foreach ($fields as $f) $vals[] = isset($data[$f]) ? $data[$f] : '';
    if ($id) {
        $sql = 'UPDATE medicines SET name = ?, salt = ?, brand = ?, company = ?, pack = ?, category = ?, mrp = ?, sell = ?, trade = ?, stock = ?, qty = ?, rx = ?, schedule = ? WHERE id = ?';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge($vals, [(int) $id]));
    } else {
        $max = (int) $pdo->query('SELECT COALESCE(MAX(sort), -1) FROM medicines')->fetchColumn();
        $sql = 'INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge($vals, [$max + 1]));
    }
}

function ms_delete_medicine($pdo, $id) {
    $stmt = $pdo->prepare('DELETE FROM medicines WHERE id = ?');
    $stmt->execute([(int) $id]);
}

/* ---------- formatting ---------- */

function ms_money($n) {
    $n = (float) $n;
    if ($n == 0) return '₹0';
    $dec = ($n == floor($n)) ? 0 : 2;
    $s = number_format($n, $dec, '.', '');
    if ($dec > 0) { list($int, $frac) = explode('.', $s); } else { $int = $s; $frac = ''; }
    $int = (string) $int;
    if (strlen($int) > 3) {
        $last3 = substr($int, -3);
        $rest = substr($int, 0, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
        $int = $rest . ',' . $last3;
    }
    return '₹' . $int . ($frac !== '' ? '.' . $frac : '');
}

function ms_date($iso) {
    if (!$iso) return '';
    $d = DateTime::createFromFormat('Y-m-d', substr((string) $iso, 0, 10));
    if (!$d) return ms_e($iso);
    return $d->format('j F Y');
}

function ms_parse_days($daysStr) {
    $days = [];
    foreach (explode(',', (string) $daysStr) as $value) {
        $value = trim($value);
        if ($value === '' || !ctype_digit($value)) continue;
        $day = (int) $value;
        if ($day >= 0 && $day <= 6 && !in_array($day, $days, true)) $days[] = $day;
    }
    sort($days);
    return $days;
}

function ms_day_label($daysStr) {
    $days = ms_parse_days($daysStr);
    $names = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    $ranges = [];
    $start = null; $prev = null;
    foreach ($days as $d) {
        if ($start === null) { $start = $prev = $d; continue; }
        if ($d === $prev + 1) { $prev = $d; continue; }
        $ranges[] = ($start === $prev) ? $names[$start] : $names[$start] . ' – ' . $names[$prev];
        $start = $prev = $d;
    }
    if ($start !== null) {
        $ranges[] = ($start === $prev) ? $names[$start] : $names[$start] . ' – ' . $names[$prev];
    }
    return implode(', ', $ranges);
}

function ms_open_status($hours) {
    $now = new DateTime('now', new DateTimeZone(MS_TIMEZONE));
    $day = (int) $now->format('w');
    $minutes = ((int) $now->format('H')) * 60 + (int) $now->format('i');
    foreach ($hours as $h) {
        $ds = ms_parse_days($h['days']);
        $o = ((int) substr($h['open'], 0, 2)) * 60 + (int) substr($h['open'], 3, 2);
        $c = ((int) substr($h['close'], 0, 2)) * 60 + (int) substr($h['close'], 3, 2);
        if (in_array($day, $ds)) {
            if ($minutes >= $o && $minutes < $c) return [true, 'Open now · closes ' . $h['close']];
            if ($minutes < $o) return [false, 'Closed now · opens today at ' . $h['open']];
        }
    }
    for ($i = 1; $i <= 7; $i++) {
        $d = ($day + $i) % 7;
        foreach ($hours as $h) {
            $ds = ms_parse_days($h['days']);
            if (in_array($d, $ds)) {
                $names = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                return [false, 'Closed now · opens ' . $names[$d] . ' at ' . $h['open']];
            }
        }
    }
    return [false, 'Closed now'];
}

function ms_bullets($text) {
    $lines = preg_split('/\r?\n/', (string) $text);
    $out = [];
    foreach ($lines as $l) {
        $l = trim($l);
        if ($l !== '') $out[] = $l;
    }
    return $out;
}

/* ---------- image uploads ---------- */

function ms_upload_image_file($file) {
    if (!is_array($file) || !isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) return '';
    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Image upload failed. Please try again.');
    }
    if (empty($file['tmp_name']) || !is_readable($file['tmp_name'])) {
        throw new Exception('The uploaded image could not be read.');
    }
    $info = @getimagesize($file['tmp_name']);
    $mime = is_array($info) && isset($info['mime']) ? $info['mime'] : '';
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];
    if (!isset($extensions[$mime])) {
        throw new Exception('Please upload a JPG, PNG, GIF or WebP image.');
    }
    $dir = dirname(__DIR__) . '/assets/uploads';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new Exception('Could not create the uploads folder. Check folder permissions.');
    }
    $filename = date('YmdHis') . '-' . bin2hex(random_bytes(6)) . '.' . $extensions[$mime];
    $destination = $dir . '/' . $filename;
    if (!@move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception('Could not save the uploaded image. Check folder permissions.');
    }
    return 'assets/uploads/' . $filename;
}

function ms_upload_image($field, $fallback = '') {
    if (!isset($_FILES[$field]) || !is_array($_FILES[$field])) return $fallback;
    $path = ms_upload_image_file($_FILES[$field]);
    return $path !== '' ? $path : $fallback;
}

function ms_upload_staff_photos($fallback) {
    $paths = ms_bullets($fallback);
    if (!isset($_FILES['upload_staff'])) return implode("\n", $paths);
    $upload = $_FILES['upload_staff'];
    if (isset($upload['name']) && is_array($upload['name'])) {
        foreach ($upload['name'] as $i => $name) {
            $file = [
                'name' => $name,
                'type' => isset($upload['type'][$i]) ? $upload['type'][$i] : '',
                'tmp_name' => isset($upload['tmp_name'][$i]) ? $upload['tmp_name'][$i] : '',
                'error' => isset($upload['error'][$i]) ? $upload['error'][$i] : UPLOAD_ERR_NO_FILE,
                'size' => isset($upload['size'][$i]) ? $upload['size'][$i] : 0,
            ];
            $path = ms_upload_image_file($file);
            if ($path !== '') $paths[] = $path;
        }
    } else {
        $path = ms_upload_image_file($upload);
        if ($path !== '') $paths[] = $path;
    }
    return implode("\n", array_values(array_unique($paths)));
}

/* ---------- CSV export / import for weekly stock updates ---------- */

function ms_medicine_csv_fields() {
    return ['name', 'salt', 'brand', 'company', 'pack', 'category', 'mrp', 'sell', 'trade', 'stock', 'qty', 'rx', 'schedule'];
}

function ms_medicines_csv($pdo) {
    $fields = array_merge(['id'], ms_medicine_csv_fields());
    $stream = fopen('php://temp', 'r+');
    fputcsv($stream, $fields);
    foreach (ms_medicines_all($pdo) as $medicine) {
        $row = [];
        foreach ($fields as $field) {
            $row[] = isset($medicine[$field]) ? $medicine[$field] : '';
        }
        fputcsv($stream, $row);
    }
    rewind($stream);
    $csv = stream_get_contents($stream);
    fclose($stream);
    /* BOM makes the file open correctly in Excel. */
    return "\xEF\xBB\xBF" . $csv;
}

function ms_import_medicines_csv($pdo, $path) {
    $handle = @fopen($path, 'r');
    if (!$handle) throw new Exception('Could not read the CSV file.');
    $header = fgetcsv($handle);
    if ($header === false) {
        fclose($handle);
        throw new Exception('The CSV file is empty.');
    }
    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
    $aliases = [
        'id' => 'id', 'name' => 'name', 'medicine' => 'name', 'medicine_name' => 'name',
        'salt' => 'salt', 'composition' => 'salt', 'salt_composition' => 'salt',
        'brand' => 'brand', 'company' => 'company', 'manufacturer' => 'company',
        'pack' => 'pack', 'pack_size' => 'pack', 'category' => 'category',
        'mrp' => 'mrp', 'sell' => 'sell', 'selling_price' => 'sell', 'sale_price' => 'sell',
        'trade' => 'trade', 'purchase_price' => 'trade', 'buy_price' => 'trade',
        'stock' => 'stock', 'stock_status' => 'stock', 'qty' => 'qty', 'quantity' => 'qty',
        'rx' => 'rx', 'prescription' => 'rx', 'schedule' => 'schedule',
    ];
    $map = [];
    foreach ($header as $index => $label) {
        $key = strtolower(trim((string) $label));
        $key = trim(preg_replace('/[^a-z0-9]+/', '_', $key), '_');
        if (isset($aliases[$key]) && !isset($map[$aliases[$key]])) $map[$aliases[$key]] = $index;
    }
    if (!isset($map['name'])) {
        fclose($handle);
        throw new Exception('CSV must contain a Name column.');
    }

    $rows = [];
    $line = 1;
    while (($row = fgetcsv($handle)) !== false) {
        $line++;
        if (count($row) === 1 && trim((string) $row[0]) === '') continue;
        $data = array_fill_keys(array_merge(['id'], ms_medicine_csv_fields()), '');
        foreach ($map as $field => $index) {
            $data[$field] = isset($row[$index]) ? trim((string) $row[$index]) : '';
        }
        if ($data['name'] === '') {
            fclose($handle);
            throw new Exception('Row ' . $line . ': medicine name is required.');
        }
        $stock = strtolower($data['stock'] !== '' ? $data['stock'] : 'in');
        $stockMap = [
            'in' => 'in', 'in stock' => 'in', 'available' => 'in', 'yes' => 'in',
            'low' => 'low', 'low stock' => 'low',
            'out' => 'out', 'out of stock' => 'out', 'no' => 'out',
        ];
        if (!isset($stockMap[$stock])) {
            fclose($handle);
            throw new Exception('Row ' . $line . ': stock must be in, low or out.');
        }
        $data['stock'] = $stockMap[$stock];
        $data['rx'] = in_array(strtolower($data['rx']), ['1', 'yes', 'true', 'y', 'rx'], true) ? 1 : 0;
        foreach (['mrp', 'sell', 'trade'] as $field) {
            if ($data[$field] !== '' && !is_numeric($data[$field])) {
                fclose($handle);
                throw new Exception('Row ' . $line . ': ' . $field . ' must be a number.');
            }
            $data[$field] = (float) $data[$field];
        }
        if ($data['qty'] !== '' && !is_numeric($data['qty'])) {
            fclose($handle);
            throw new Exception('Row ' . $line . ': qty must be a number.');
        }
        $data['qty'] = (int) $data['qty'];
        $rows[] = $data;
    }
    fclose($handle);
    if (!$rows) throw new Exception('No medicine rows found in the CSV file.');

    $ownTransaction = !$pdo->inTransaction();
    if ($ownTransaction) $pdo->beginTransaction();
    try {
        foreach ($rows as $data) {
            $id = (int) $data['id'];
            $existing = $id ? ms_medicine($pdo, $id) : false;
            if (!$existing) {
                $stmt = $pdo->prepare('SELECT * FROM medicines WHERE name = ? LIMIT 1');
                $stmt->execute([$data['name']]);
                $existing = $stmt->fetch();
            }
            ms_save_medicine($pdo, $existing ? (int) $existing['id'] : 0, $data);
        }
        if ($ownTransaction) $pdo->commit();
    } catch (Throwable $e) {
        if ($ownTransaction && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    return count($rows);
}
