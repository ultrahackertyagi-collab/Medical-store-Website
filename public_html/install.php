<?php
/* =====================================================================
   One-click installer — run this once after uploading the site.
   Creates the database tables and loads the sample data (if empty).
   IMPORTANT: delete this file after installation.
   ===================================================================== */
require dirname(__DIR__) . '/private_files/config.php';
require __DIR__ . '/lib/functions.php';

$phpOk = version_compare(PHP_VERSION, '7.4.0', '>=');
$pdoOk = extension_loaded('pdo') && (MS_DB_DRIVER === 'sqlite' ? extension_loaded('pdo_sqlite') : extension_loaded('pdo_mysql'));
$done = false;
$seeded = false;
$error = '';

try {
    $pdo = ms_db();
    ms_install($pdo);
    $seeded = ms_seed($pdo);
    $done = true;
} catch (Throwable $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Install — Agra Medical Store</title>
  <link rel="stylesheet" href="assets/css/styles.css?v=1">
</head>
<body class="admin-body">
  <div class="login-wrap">
    <div class="card login-card" style="max-width:520px">
      <h1>Installer</h1>

      <?php if (!$phpOk): ?>
        <p class="login-error" style="display:block">PHP 7.4 or newer is required (your version: <?php echo ms_e(PHP_VERSION); ?>).</p>
      <?php elseif (!$pdoOk): ?>
        <p class="login-error" style="display:block">PDO with pdo_mysql (or pdo_sqlite) is required. Enable it in cPanel -> Select PHP Version -> Extensions.</p>
      <?php elseif ($error): ?>
        <p class="login-error" style="display:block">Database error: <?php echo ms_e($error); ?></p>
        <p class="muted">Check config.php (DB name / user / password). In cPanel, use the full database name and user name shown in MySQL Databases.</p>
      <?php elseif ($done): ?>
        <p style="color:var(--ok);font-weight:650">✔ Installation complete<?php echo $seeded ? ' — sample data loaded' : ' — sample data was already present'; ?>.</p>
        <p class="muted">Next steps:</p>
        <ul style="text-align:left;color:var(--muted)">
          <li>Open <a href="admin.php"><strong>admin.php</strong></a> — login with PIN <strong>1234</strong></li>
          <li>Change the PIN in the Admin tab</li>
          <li><strong>Delete install.php</strong> from the server</li>
        </ul>
        <a class="btn btn-block" href="index.php">Go to the website</a>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
