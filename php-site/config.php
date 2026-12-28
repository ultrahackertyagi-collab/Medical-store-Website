<?php
/* =====================================================================
   DATABASE SETTINGS — edit these for your cPanel hosting
   ---------------------------------------------------------------------
   In cPanel: "MySQL Databases" -> create a database and a user, then
   "Add User to Database". cPanel prefixes names with your account name,
   e.g. account_dbname / account_dbuser — enter the FULL names here.
   ===================================================================== */

/* Optional local override (used for testing) — create this file to
   override any setting below without editing this one. */
if (file_exists(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

function ms_define($name, $default) {
    if (!defined($name)) define($name, $default);
}

/* 'mysql' for cPanel hosting, 'sqlite' for local testing */
ms_define('MS_DB_DRIVER', 'mysql');
ms_define('MS_DB_HOST', 'localhost');
ms_define('MS_DB_PORT', '3306');
ms_define('MS_DB_NAME', '');
ms_define('MS_DB_USER', '');
ms_define('MS_DB_PASS', '');
ms_define('MS_DB_CHARSET', 'utf8mb4');
ms_define('MS_SQLITE_PATH', __DIR__ . '/data/site.sqlite');
ms_define('MS_TIMEZONE', 'Asia/Kolkata');   /* store hours use this timezone */
ms_define('MS_INSTALLED', false);           /* set automatically by install.php */

date_default_timezone_set(MS_TIMEZONE);

/* ---------- database connection ---------- */
function ms_db() {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    if (MS_DB_DRIVER === 'sqlite') {
        $dir = dirname(MS_SQLITE_PATH);
        if (!is_dir($dir)) { @mkdir($dir, 0777, true); }
        $pdo = new PDO('sqlite:' . MS_SQLITE_PATH);
    } else {
        $dsn = 'mysql:host=' . MS_DB_HOST . ';port=' . MS_DB_PORT . ';dbname=' . MS_DB_NAME . ';charset=' . MS_DB_CHARSET;
        $pdo = new PDO($dsn, MS_DB_USER, MS_DB_PASS);
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}
