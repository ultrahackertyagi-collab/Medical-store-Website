# Agra Medical Store — PHP + MySQL Website

A mobile-friendly medical store website for hosting on **cPanel** with **PHP pages and a MySQL database**.

The project is organized into two folders:

- **`public_html/`** — public website files: PHP pages, assets, and the admin page.
- **`private_files/`** — non-public files: database configuration, local overrides, schema, local database, and backups.

It includes store and drug-license details, registered pharmacist information, weekly medicine stock and prices, hospital-pharmacy price transparency, contact/grievance details, opening hours, legal text, and a printable counter QR code.

> The older static files and `admin.html` are only a preview/reference. Do **not** use the browser-only admin panel for the cPanel website. Use `public_html/admin.php`.

---

## 1) cPanel requirements

Your hosting account needs:

- PHP **7.4 or newer** with **PDO MySQL** enabled
- A MySQL database and a database user
- Permission to upload PHP files and images
- A domain with **SSL/HTTPS** (free SSL is commonly available in cPanel)

In cPanel, open **MySQL Databases**, create the database and user, then add the user to the database. Note the full names shown by cPanel; many hosts prefix them with the account name, for example `account_dbname` and `account_dbuser`.

---

## 2) Upload the PHP site

Keep the two folders as siblings on your hosting account:

```text
your-account/
├── public_html/       ← upload the contents of this folder here
└── private_files/     ← upload here, outside public_html
```

1. Upload the **contents** of `public_html/` to your website's document root (usually cPanel's `public_html/`).
2. Upload the **contents** of `private_files/` to a sibling folder named `private_files` outside `public_html`.
3. Open `private_files/config.php` and fill in:

   ```php
   ms_define('MS_DB_DRIVER', 'mysql');
   ms_define('MS_DB_HOST', 'localhost');
   ms_define('MS_DB_NAME', 'your_full_database_name');
   ms_define('MS_DB_USER', 'your_full_database_user');
   ms_define('MS_DB_PASS', 'your_database_password');
   ```

   Replace the database name, user and password with the full values from cPanel. Keep `MS_DB_DRIVER` as `mysql` on cPanel. For real credentials, prefer an ignored `private_files/config.local.php` or a server-only configuration rather than committing them.
4. Make sure `public_html/assets/uploads/` can be written by PHP if you want to upload photos/scans from the admin panel. Keep `private_files/` outside the document root so it is not publicly accessible.

### Install the database

Choose one method:

**Method A — browser installer (recommended)**

1. Open `https://your-domain/install.php`.
2. The installer creates the tables and loads the sample store data.
3. Open `admin.php`, log in with the initial PIN **1234**, and change the PIN.
4. **Delete `install.php`** from the server after installation.

**Method B — phpMyAdmin**

1. In cPanel open **phpMyAdmin** and select your database.
2. Import **`private_files/schema.sql`**.
3. Open `admin.php` and log in with PIN **1234**.
4. Delete `install.php` after confirming the site works.

The sample data is only a starting point. Replace it with your real store, license, pharmacist, staff and stock details in the admin panel.

---

## 3) Admin panel — change every website detail

Open:

```text
https://your-domain/admin.php
```

Initial PIN: **1234** (change it in the **Admin** tab after first login).

The panel provides:

- **Medicines** — add, edit and delete medicines; name, salt, brand, company, pack, category, MRP, selling price, purchase/trade price, quantity, stock status, Rx and schedule.
- **Hours** — add/edit/delete opening-hours rows. Days use `0 = Sunday` through `6 = Saturday`.
- **Store Details** — store name, subtitle, tagline, logo, phone, WhatsApp, email, address, Maps link, website URL, emergency note, grievance phone/email/note, proprietor, retail/wholesale license numbers and validity, issuing authority, license copy, pharmacist name/registration/council/duty hours/photo/certificate, staff photos, footer note, and the hospital-pharmacy transparency switch.
- **Legal Texts** — notice bar, disclaimer, privacy policy and footer note.
- **Admin** — change the PIN and download an SQL data backup.

Image fields accept a path or an uploaded **JPG, PNG, GIF or WebP** file. Staff photos can be uploaded multiple at once. Uploaded files are stored in `public_html/assets/uploads/`; keep sensitive documents in `private_files/` instead if they should not be publicly accessible.

> Keep the admin URL private and use a strong, unique PIN. The PIN is stored only as a password hash in the database.

---

## 4) Weekly stock update with CSV / Excel

The admin **Medicines** tab has two buttons/forms:

1. **Download CSV** — downloads the current stock list as an Excel-compatible CSV file.
2. Edit the file in Excel, Google Sheets, or your billing software. Change quantities, prices, stock status, or medicine details.
3. **Import CSV** — upload the edited `.csv` file back to the admin panel.

The CSV contains an `id` column. Existing IDs update existing rows; a new medicine name adds a new row. If you use your own CSV, the required column is `Name`; common columns are:

```text
Name, Salt, Brand, Company, Pack, Category, MRP, Sell, Trade, Stock, Qty, Rx, Schedule
```

Accepted values include:

- `Stock`: `in`, `low`, `out` (also `in stock`, `low stock`, `out of stock`)
- `Rx`: `yes` / `no`, `1` / `0`, or `rx`
- `Schedule`: for example `H` or `H1`

Native `.xlsx` files should first be saved/exported as **CSV** from Excel. Keep a backup of the downloaded CSV every week.

### Hospital pharmacy price transparency

In **Store Details**, enable **Show price transparency (hospital pharmacy)**. The public page then shows a separate **Purchase Price vs Selling Price** table using each medicine's purchase/trade price and selling price.

---

## 5) QR code for the counter

The QR code is generated in the browser from the website address:

- By default it uses the current page address.
- You can set a fixed domain in **Store Details → Website URL for QR**.
- Use **Print** to print only the QR card, or download **PNG** / **SVG**.

Print it for the counter or shop window. Customers scanning it on a phone will open the mobile-friendly website. Use the live HTTPS domain so the QR works after deployment.

---

## 6) Documents and launch checklist

- [ ] Clear scan/photo of the retail and wholesale drug license, including validity
- [ ] Pharmacist registration certificate and passport-size photo
- [ ] Staff photos and store logo
- [ ] Real store contact, address, grievance and emergency details
- [ ] Weekly stock CSV/Excel sheet from billing software
- [ ] Domain connected to cPanel and SSL/HTTPS enabled
- [ ] Admin PIN changed and `install.php` deleted
- [ ] Test the website and QR code on a mobile phone

---

## Local preview

The repository also contains a static preview of the design. From the repository root:

```bash
python3 -m http.server 8000 --bind 0.0.0.0
```

That preview is not the cPanel/PHP production version. For the production site, upload `public_html/` and `private_files/` as described above.
