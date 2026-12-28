-- Agra Medical Store — MySQL schema + sample data
-- How to use: cPanel -> phpMyAdmin -> select your database -> Import -> choose this file.
-- Then open admin.php and login with PIN 1234 (change it after first login).

CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(64) NOT NULL PRIMARY KEY,
  `value` TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hours (
  id INT AUTO_INCREMENT PRIMARY KEY,
  days VARCHAR(32) NOT NULL DEFAULT '',
  `open` VARCHAR(5) NOT NULL DEFAULT '09:00',
  `close` VARCHAR(5) NOT NULL DEFAULT '21:00',
  sort INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS medicines (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  salt VARCHAR(255) DEFAULT '',
  brand VARCHAR(128) DEFAULT '',
  company VARCHAR(128) DEFAULT '',
  pack VARCHAR(128) DEFAULT '',
  category VARCHAR(128) DEFAULT '',
  mrp DECIMAL(10,2) DEFAULT 0,
  sell DECIMAL(10,2) DEFAULT 0,
  trade DECIMAL(10,2) DEFAULT 0,
  stock VARCHAR(8) DEFAULT 'in',
  qty INT DEFAULT 0,
  rx TINYINT(1) DEFAULT 0,
  schedule VARCHAR(8) DEFAULT '',
  sort INT DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO settings (`key`, `value`) VALUES ('store_name', 'Agra Medical Store')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('store_subtitle', 'Retail & Wholesale Drug Store')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('site_logo', 'assets/img/logo.svg')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('tagline', 'Your health, our responsibility')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('phone', '+91 98765 43210')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('whatsapp', '919876543210')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('email', 'care@agramedicalstore.example')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('address', 'Main Road, Nazarbag, Agra, Uttar Pradesh — 282001')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('maps_url', 'https://www.google.com/maps/search/?api=1&query=Agra+Medical+Store+Nazarbag+Agra')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('website_url', '')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('proprietor', 'Mohan Lal Agrawal')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('license_retail_no', '20B/UP/AGRA/000123')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('license_retail_valid', '2029-03-31')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('license_wholesale_no', '21B/UP/AGRA/000123')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('license_wholesale_valid', '2029-03-31')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('license_issued_by', 'Drug Control Organisation, Uttar Pradesh')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('license_copy', 'assets/img/license-placeholder.svg')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('ph_name', 'Rajesh Kumar Sharma')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('ph_reg', '25341')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('ph_council', 'Uttar Pradesh Pharmacy Council')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('ph_duty', 'Monday – Saturday, 9:00 AM to 9:00 PM')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('ph_photo', 'assets/img/pharmacist-placeholder.svg')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('ph_certificate', 'assets/img/certificate-placeholder.svg')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('staff_photos', 'assets/img/staff-placeholder.svg')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('emergency_note', 'In an emergency, call 108 ambulance or go to the nearest hospital immediately.')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('grievance_phone', '+91 98765 43210')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('grievance_email', 'shikayat@agramedicalstore.example')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('grievance_note', 'We aim to resolve complaints within 7 days. If you are not satisfied, you may also contact the District Drug Control Officer, Agra.')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('show_transparency', '0')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('notice_bar', 'Notice: Online stock is indicative only — please call to confirm availability. Rx medicines are not sold without a prescription.')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('disclaimer', 'All information on this website is for general information only; it is not a substitute for medical advice or diagnosis.
Online stock is indicative (tentative) and may differ from actual stock. Please call or WhatsApp to confirm availability before purchasing.
All medicines marked Rx are dispensed only against a valid prescription. Schedule H/H1 medicines are not sold without a prescription.
Prices shown are indicative and may change from time to time; the final price is as per the bill.
In an emergency, call 108 ambulance or go to the nearest hospital immediately — do not rely only on online information.')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('privacy', 'This website does not automatically collect any personal data (such as name, phone number, or address); stock information is shown from the store''s own database.
When you contact us by call, WhatsApp, or email, your information is used only to serve you (medicine availability, orders, complaint resolution).
We do not sell or share your personal information with any third party, except as required by law.
We do not use cookies or tracking that personally identify you. (The hosting provider may keep standard server logs.)
You may request correction or deletion of your information at any time via the contact details above.')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('footer_note', 'This website is for information only. Online stock is indicative; Rx medicines are not sold without a prescription.')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO settings (`key`, `value`) VALUES ('admin_pin_hash', '$2y$10$FTA6yrdJ.PTHqZs9ZcoUu.svFIXtiy/oZdZLcf7TkLbLxet6Mynwm')
  ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);

INSERT INTO hours (days, `open`, `close`, sort) VALUES ('1,2,3,4,5,6', '09:00', '21:30', 0), ('0', '10:00', '14:00', 1)
  ON DUPLICATE KEY UPDATE `open` = VALUES(`open`);

INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Crocin Advance', 'Paracetamol 500 mg', 'Crocin', 'GSK', 'Strip of 15 tablets', 'Fever & Pain', 34.5, 32, 25.6, 'in', 45, 0, '', 0);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Dolo 650', 'Paracetamol 650 mg', 'Dolo', 'Micro Labs', 'Strip of 15 tablets', 'Fever & Pain', 38, 35, 27.8, 'in', 60, 0, '', 1);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Brufen 400', 'Ibuprofen 400 mg', 'Brufen', 'Abbott', 'Strip of 15 tablets', 'Fever & Pain', 22.5, 21, 16.4, 'low', 8, 0, '', 2);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Volini Spray', 'Diclofenac spray', 'Volini', 'Sun Pharma', '100 g spray', 'Fever & Pain', 295, 280, 225, 'in', 12, 0, '', 3);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Benadryl Cough Syrup', 'Diphenhydramine + Ammonium chloride', 'Benadryl', 'Johnson & Johnson', '150 ml bottle', 'Cold & Cough', 115, 110, 88, 'in', 20, 0, '', 4);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Cetriz 10 mg', 'Cetirizine 10 mg', 'Cetriz', 'Cipla', 'Strip of 10 tablets', 'Cold & Cough', 21, 19, 14.5, 'in', 30, 0, '', 5);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Vicks VapoRub', 'Menthol + Camphor + Tulsi', 'Vicks', 'Procter & Gamble', '50 ml jar', 'Cold & Cough', 165, 158, 128, 'in', 18, 0, '', 6);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Ascoril LS Syrup', 'Ambroxol + Levosalbutamol + Guaifenesin', 'Ascoril', 'Glenmark', '100 ml bottle', 'Cold & Cough', 130, 124, 98, 'low', 6, 0, '', 7);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Digene Gel (Mint)', 'Magaldrate + Simethicone', 'Digene', 'Abbott', '200 ml bottle', 'Stomach & Digestion', 120, 115, 92, 'in', 15, 0, '', 8);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Gas-O-Fast', 'Simethicone 100 mg', 'Gas-O-Fast', 'Emami', 'Pack of 10 sachets', 'Stomach & Digestion', 60, 57, 44, 'in', 25, 0, '', 9);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Electral ORS', 'Oral Rehydration Salts (WHO formula)', 'Electral', 'FDC', '21.8 g sachet', 'Stomach & Digestion', 22.5, 21, 16.8, 'in', 50, 0, '', 10);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Pantop 40', 'Pantoprazole 40 mg', 'Pantop', 'Aristo', 'Strip of 15 tablets', 'Stomach & Digestion', 145, 138, 109, 'in', 22, 1, 'Rx', 11);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Dettol Antiseptic Liquid', 'Chloroxylenol 4.8%', 'Dettol', 'Reckitt', '125 ml bottle', 'First Aid', 72, 69, 54, 'in', 24, 0, '', 12);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Sterile Bandage', 'Sterile cotton bandage', '—', 'Local', '10 cm × 4 m', 'First Aid', 45, 42, 31, 'in', 30, 0, '', 13);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Burnol Cream', 'Aminacrine + Cetrimide', 'Burnol', 'ITC', '30 g tube', 'First Aid', 110, 105, 82, 'out', 0, 0, '', 14);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Betadine 10% Ointment', 'Povidone-Iodine 10%', 'Betadine', 'Win-Medicare', '20 g tube', 'First Aid', 98, 93, 73, 'in', 14, 0, '', 15);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Absorbent Cotton', 'Absorbent cotton wool IP', '—', 'Local', '200 g pack', 'First Aid', 55, 52, 39, 'in', 26, 0, '', 16);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Digital Thermometer', 'Digital thermometer', 'Dr. Morepen', 'Dr. Morepen', '1 piece', 'First Aid', 199, 189, 145, 'in', 9, 0, '', 17);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Shelcal 500', 'Calcium + Vitamin D3', 'Shelcal', 'Torrent', 'Strip of 15 tablets', 'Vitamins & Supplements', 120, 114, 90, 'in', 28, 0, '', 18);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Limcee Vitamin C', 'Ascorbic Acid 500 mg', 'Limcee', 'Abbott', 'Pack of 20 chewable tablets', 'Vitamins & Supplements', 35, 33, 25, 'in', 40, 0, '', 19);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Zincovit', 'Multivitamin + Zinc', 'Zincovit', 'Apex Labs', 'Strip of 15 tablets', 'Vitamins & Supplements', 135, 128, 101, 'low', 7, 0, '', 20);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Glycomet 500', 'Metformin 500 mg', 'Glycomet', 'USV', 'Strip of 20 tablets', 'Diabetes & Blood Pressure', 42, 40, 31, 'in', 35, 1, 'Rx', 21);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Telma 40', 'Telmisartan 40 mg', 'Telma', 'Glenmark', 'Strip of 15 tablets', 'Diabetes & Blood Pressure', 120, 115, 90, 'in', 18, 1, 'Rx', 22);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Ecosprin 75', 'Aspirin 75 mg', 'Ecosprin', 'USV', 'Strip of 14 tablets', 'Diabetes & Blood Pressure', 12, 11, 8.5, 'in', 30, 0, '', 23);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Azithral 500', 'Azithromycin 500 mg', 'Azithral', 'Alembic', 'Strip of 5 tablets', 'Diabetes & Blood Pressure', 95, 90, 70, 'low', 5, 1, 'H1', 24);
INSERT INTO medicines (name, salt, brand, company, pack, category, mrp, sell, trade, stock, qty, rx, schedule, sort) VALUES ('Himalaya Neem Face Wash', 'Neem + Turmeric', 'Himalaya', 'Himalaya Wellness', '100 ml bottle', 'Skin Care', 95, 90, 70, 'in', 16, 0, '', 25);
