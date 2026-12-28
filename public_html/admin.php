<?php
/* =====================================================================
   Agra Medical Store — ADMIN PANEL (PHP + MySQL)
   Manage every detail: medicines, store info, hours, legal texts, PIN.
   ===================================================================== */
require dirname(__DIR__) . '/private_files/config.php';
require __DIR__ . '/lib/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

$pdo = ms_db();
if (!ms_is_installed($pdo)) {
    header('Location: install.php');
    exit;
}

/* logout (GET) */
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

$isAdmin = !empty($_SESSION['ms_admin']);
$tab = isset($_GET['tab']) && is_string($_GET['tab']) ? $_GET['tab'] : 'medicines';
$action = isset($_GET['action']) && is_string($_GET['action']) ? $_GET['action'] : '';
if (!in_array($tab, ['medicines', 'hours', 'store', 'legal', 'admin'], true)) $tab = 'medicines';
$flash = '';
$error = '';
if (!empty($_SESSION['ms_flash'])) {
    $flash = (string) $_SESSION['ms_flash'];
    unset($_SESSION['ms_flash']);
}

/* ---------------- POST actions ---------------- */
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = isset($_POST['do']) ? $_POST['do'] : '';

    if ($do === 'login') {
        $pin = isset($_POST['pin']) ? (string) $_POST['pin'] : '';
        $hash = ms_setting($pdo, 'admin_pin_hash', '');
        if ($hash && password_verify($pin, $hash)) {
            $_SESSION['ms_admin'] = 1;
            header('Location: admin.php?tab=medicines&saved=1');
        } else {
            header('Location: admin.php?login=bad');
        }
        exit;
    }

    if (!$isAdmin) { die('Please login first.'); }
    ms_csrf_check();

    try {
    switch ($do) {
        case 'save_medicine':
            if (empty($_POST['name']) || trim((string) $_POST['name']) === '') {
                throw new Exception('Medicine name is required.');
            }
            $id = !empty($_POST['id']) ? (int) $_POST['id'] : 0;
            ms_save_medicine($pdo, $id, [
                'name' => isset($_POST['name']) ? trim((string) $_POST['name']) : '',
                'salt' => isset($_POST['salt']) ? trim((string) $_POST['salt']) : '',
                'brand' => isset($_POST['brand']) ? trim((string) $_POST['brand']) : '',
                'company' => isset($_POST['company']) ? trim((string) $_POST['company']) : '',
                'pack' => isset($_POST['pack']) ? trim((string) $_POST['pack']) : '',
                'category' => isset($_POST['category']) ? trim((string) $_POST['category']) : '',
                'mrp' => isset($_POST['mrp']) ? (float) $_POST['mrp'] : 0,
                'sell' => isset($_POST['sell']) ? (float) $_POST['sell'] : 0,
                'trade' => isset($_POST['trade']) ? (float) $_POST['trade'] : 0,
                'stock' => isset($_POST['stock']) && in_array($_POST['stock'], ['in', 'low', 'out'], true) ? $_POST['stock'] : 'in',
                'qty' => isset($_POST['qty']) ? (int) $_POST['qty'] : 0,
                'rx' => !empty($_POST['rx']) ? 1 : 0,
                'schedule' => isset($_POST['schedule']) ? trim((string) $_POST['schedule']) : '',
            ]);
            $flash = 'Medicine saved.';
            break;

        case 'delete_medicine':
            ms_delete_medicine($pdo, isset($_POST['id']) ? (int) $_POST['id'] : 0);
            $flash = 'Medicine deleted.';
            break;

        case 'save_hours':
            $days = isset($_POST['days']) ? trim((string) $_POST['days']) : '';
            $open = isset($_POST['open']) ? trim((string) $_POST['open']) : '09:00';
            $close = isset($_POST['close']) ? trim((string) $_POST['close']) : '21:00';
            if (!preg_match('/^[0-6](,[0-6])*$/', $days)) {
                throw new Exception('Use comma-separated day numbers from 0 (Sunday) to 6 (Saturday).');
            }
            if (!preg_match('/^([01]\\d|2[0-3]):[0-5]\\d$/', $open) || !preg_match('/^([01]\\d|2[0-3]):[0-5]\\d$/', $close)) {
                throw new Exception('Enter valid opening and closing times.');
            }
            if ($open >= $close) throw new Exception('Closing time must be after opening time.');
            $id = !empty($_POST['id']) ? (int) $_POST['id'] : 0;
            ms_save_hours($pdo, $id, $days, $open, $close);
            $flash = 'Hours saved.';
            break;

        case 'delete_hours':
            ms_delete_hours($pdo, isset($_POST['id']) ? (int) $_POST['id'] : 0);
            $flash = 'Hours row deleted.';
            break;

        case 'save_settings':
            $map = [
                'store_name' => 'name', 'store_subtitle' => 'subtitle', 'site_logo' => 'site_logo',
                'tagline' => 'tagline', 'phone' => 'phone', 'whatsapp' => 'whatsapp', 'email' => 'email',
                'address' => 'address', 'maps_url' => 'maps_url', 'website_url' => 'website_url',
                'proprietor' => 'proprietor', 'license_retail_no' => 'retail_no',
                'license_retail_valid' => 'retail_valid', 'license_wholesale_no' => 'wholesale_no',
                'license_wholesale_valid' => 'wholesale_valid', 'license_issued_by' => 'issued_by',
                'license_copy' => 'license_copy', 'ph_name' => 'ph_name', 'ph_reg' => 'ph_reg',
                'ph_council' => 'ph_council', 'ph_duty' => 'ph_duty', 'ph_photo' => 'ph_photo',
                'ph_certificate' => 'ph_certificate', 'staff_photos' => 'staff_photos',
                'emergency_note' => 'emergency_note', 'grievance_phone' => 'grievance_phone',
                'grievance_email' => 'grievance_email', 'grievance_note' => 'grievance_note',
                'footer_note' => 'footer_note',
            ];
            foreach ($map as $key => $postKey) {
                if (isset($_POST[$postKey])) ms_set_setting($pdo, $key, trim((string) $_POST[$postKey]));
            }
            /* A new upload wins; otherwise keep the path entered in the form. */
            $imageFields = [
                'site_logo' => 'upload_logo', 'license_copy' => 'upload_license',
                'ph_photo' => 'upload_photograph', 'ph_certificate' => 'upload_certificate',
            ];
            foreach ($imageFields as $key => $field) {
                $current = isset($_POST[$key]) ? trim((string) $_POST[$key]) : ms_setting($pdo, $key, '');
                ms_set_setting($pdo, $key, ms_upload_image($field, $current));
            }
            $staff = isset($_POST['staff_photos']) ? trim((string) $_POST['staff_photos']) : ms_setting($pdo, 'staff_photos', '');
            ms_set_setting($pdo, 'staff_photos', ms_upload_staff_photos($staff));
            ms_set_setting($pdo, 'show_transparency', !empty($_POST['show_transparency']) ? '1' : '0');
            $flash = 'Store details saved.';
            break;

        case 'save_legal':
            foreach (['notice_bar', 'disclaimer', 'privacy', 'footer_note'] as $key) {
                if (isset($_POST[$key])) ms_set_setting($pdo, $key, $_POST[$key]);
            }
            $flash = 'Legal texts saved.';
            break;

        case 'change_pin':
            $cur = isset($_POST['current_pin']) ? (string) $_POST['current_pin'] : '';
            $new = isset($_POST['new_pin']) ? (string) $_POST['new_pin'] : '';
            $hash = ms_setting($pdo, 'admin_pin_hash', '');
            if (!$hash || !password_verify($cur, $hash)) {
                $error = 'Current PIN is wrong.';
                break;
            }
            if (!preg_match('/^\d{4,8}$/', $new)) {
                $error = 'New PIN must be 4–8 digits.';
                break;
            }
            ms_set_setting($pdo, 'admin_pin_hash', password_hash($new, PASSWORD_DEFAULT));
            $flash = 'PIN changed successfully.';
            break;

        case 'export_medicines':
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="medical-store-stock-' . date('Y-m-d') . '.csv"');
            echo ms_medicines_csv($pdo);
            exit;

        case 'import_medicines':
            if (!isset($_FILES['csv_file']) || !is_array($_FILES['csv_file'])) {
                throw new Exception('Choose a CSV file to import.');
            }
            $file = $_FILES['csv_file'];
            if ((int) $file['error'] !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
                throw new Exception('CSV upload failed. Please choose the file again.');
            }
            $count = ms_import_medicines_csv($pdo, $file['tmp_name']);
            $flash = $count . ' medicine rows imported.';
            break;

        case 'backup':
            header('Content-Type: application/sql');
            header('Content-Disposition: attachment; filename="medical-store-backup-' . date('Y-m-d') . '.sql"');
            echo ms_backup_sql($pdo);
            exit;
    }
    } catch (Throwable $e) {
        $error = $e->getMessage();
        $flash = '';
    }

    if ($flash !== '') $_SESSION['ms_flash'] = $flash;
    header('Location: admin.php?tab=' . $tab . '&saved=1' . ($error ? '&err=' . urlencode($error) : ''));
    exit;
}

/* ---------------- backup helper ---------------- */
function ms_backup_sql($pdo) {
    $out = "-- Agra Medical Store backup " . date('Y-m-d H:i:s') . "\n\n";
    foreach (['settings', 'hours', 'medicines'] as $table) {
        $rows = $pdo->query('SELECT * FROM ' . $table)->fetchAll();
        foreach ($rows as $row) {
            $cols = array_keys($row);
            $vals = array_map(function ($v) use ($pdo) {
                return $v === null ? 'NULL' : $pdo->quote((string) $v);
            }, array_values($row));
            $out .= 'INSERT INTO ' . $table . ' (' . implode(', ', array_map(function ($c) { return '`' . $c . '`'; }, $cols)) . ') VALUES (' . implode(', ', $vals) . ");\n";
        }
        $out .= "\n";
    }
    return $out;
}

/* ---------------- login screen ---------------- */
if (!$isAdmin) {
    $bad = isset($_GET['login']) && $_GET['login'] === 'bad';
    $pinHash = ms_setting($pdo, 'admin_pin_hash', '');
    ?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Login — <?php echo ms_e(ms_setting($pdo, 'store_name', 'Medical Store')); ?></title>
  <meta name="robots" content="noindex">
  <link rel="icon" href="<?php echo ms_e(ms_setting($pdo, 'site_logo', 'assets/img/logo.svg')); ?>" type="image/svg+xml">
  <link rel="stylesheet" href="assets/css/styles.css?v=1">
  <link rel="stylesheet" href="assets/css/admin.css?v=1">
</head>
<body class="admin-body">
  <div class="login-wrap">
    <form class="card login-card" method="post" action="admin.php">
      <img src="<?php echo ms_e(ms_setting($pdo, 'site_logo', 'assets/img/logo.svg')); ?>" alt="" width="52" height="52">
      <h1>Store Admin</h1>
      <p class="muted"><?php echo ms_e(ms_setting($pdo, 'store_name', 'Medical Store')); ?> — manage everything</p>
      <input type="hidden" name="do" value="login">
      <label class="field">
        <span>PIN</span>
        <input type="password" name="pin" inputmode="numeric" autocomplete="current-password" placeholder="Enter PIN" required autofocus>
      </label>
      <?php if ($bad): ?><p class="login-error" style="display:block">Wrong PIN. Please try again.</p><?php endif; ?>
      <button type="submit" class="btn btn-block">Login</button>
      <?php if ($pinHash && password_verify('1234', $pinHash)): ?>
      <p class="fine-print">Default PIN: <strong>1234</strong> (change it after first login)</p>
      <?php else: ?>
      <p class="fine-print">Enter your current admin PIN.</p>
      <?php endif; ?>
    </form>
  </div>
</body>
</html>
<?php
    exit;
}

/* ---------------- admin screen ---------------- */
$S = ms_settings_all($pdo);
$medicines = ms_medicines_all($pdo);
$hours = ms_hours_all($pdo);
$csrf = ms_csrf_token();
$editMed = null;
if ($action === 'edit' && !empty($_GET['id'])) $editMed = ms_medicine($pdo, (int) $_GET['id']);
$editHours = null;
if ($action === 'edit_hours' && !empty($_GET['id'])) {
    foreach ($hours as $h) { if ((int) $h['id'] === (int) $_GET['id']) $editHours = $h; }
}
if (isset($_GET['saved'])) $flash = $flash ?: 'Saved successfully.';
if (isset($_GET['err'])) $error = isset($_GET['err']) ? (string) $_GET['err'] : $error;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin — <?php echo ms_e($S['store_name']); ?></title>
  <meta name="robots" content="noindex">
  <link rel="icon" href="<?php echo ms_e($S['site_logo']); ?>" type="image/svg+xml">
  <link rel="stylesheet" href="assets/css/styles.css?v=1">
  <link rel="stylesheet" href="assets/css/admin.css?v=1">
</head>
<body class="admin-body">

  <header class="admin-header">
    <div class="container admin-header-inner">
      <a class="brand" href="index.php">
        <img src="<?php echo ms_e($S['site_logo']); ?>" alt="" width="40" height="40">
        <span class="brand-text"><strong>Store Admin</strong><small><?php echo ms_e($S['store_name']); ?></small></span>
      </a>
      <div class="admin-header-actions">
        <a class="btn btn-ghost-dark" href="index.php" target="_blank" rel="noopener">View website ↗</a>
        <a class="btn" href="admin.php?logout=1" onclick="return confirm('Logout?')">Logout</a>
      </div>
    </div>
  </header>

  <main class="container admin-main">

    <?php if ($flash): ?><div class="flash-ok"><?php echo ms_e($flash); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="flash-err"><?php echo ms_e($error); ?></div><?php endif; ?>

    <nav class="admin-tabs">
      <a class="admin-tab<?php echo $tab === 'medicines' ? ' active' : ''; ?>" href="admin.php?tab=medicines">Medicines</a>
      <a class="admin-tab<?php echo $tab === 'hours' ? ' active' : ''; ?>" href="admin.php?tab=hours">Hours</a>
      <a class="admin-tab<?php echo $tab === 'store' ? ' active' : ''; ?>" href="admin.php?tab=store">Store Details</a>
      <a class="admin-tab<?php echo $tab === 'legal' ? ' active' : ''; ?>" href="admin.php?tab=legal">Legal Texts</a>
      <a class="admin-tab<?php echo $tab === 'admin' ? ' active' : ''; ?>" href="admin.php?tab=admin">Admin</a>
    </nav>

    <!-- ================= MEDICINES ================= -->
    <?php if ($tab === 'medicines'): ?>
      <section class="tab-panel">
        <div class="panel-head">
          <div>
            <h2>Medicines</h2>
            <p class="muted"><?php echo count($medicines); ?> medicines ·
              <?php echo count(array_filter($medicines, function ($m) { return $m['stock'] === 'in'; })); ?> in stock ·
              <?php echo count(array_filter($medicines, function ($m) { return $m['stock'] === 'low'; })); ?> low ·
              <?php echo count(array_filter($medicines, function ($m) { return $m['stock'] === 'out'; })); ?> out of stock</p>
          </div>
          <div class="panel-actions">
            <a class="btn" href="admin.php?tab=medicines&action=add">+ Add medicine</a>
          </div>
        </div>

        <div class="card form-card csv-card">
          <h3>Weekly stock update</h3>
          <p class="muted">Download the Excel-compatible CSV, edit quantities/prices in Excel or your billing software, then import it here. Existing IDs update rows; new names add rows.</p>
          <div class="panel-actions">
            <form method="post" action="admin.php?tab=medicines">
              <input type="hidden" name="csrf" value="<?php echo ms_e($csrf); ?>">
              <input type="hidden" name="do" value="export_medicines">
              <button type="submit" class="btn btn-ghost-dark">Download CSV</button>
            </form>
            <form method="post" action="admin.php?tab=medicines" enctype="multipart/form-data" class="csv-import-form">
              <input type="hidden" name="csrf" value="<?php echo ms_e($csrf); ?>">
              <input type="hidden" name="do" value="import_medicines">
              <input type="file" name="csv_file" accept=".csv,text/csv" required aria-label="CSV file">
              <button type="submit" class="btn">Import CSV</button>
            </form>
          </div>
        </div>

        <?php if ($action === 'add' || $action === 'edit'): ?>
          <?php
            $m = $editMed ?: ['id' => '', 'name' => '', 'salt' => '', 'brand' => '', 'company' => '', 'pack' => '', 'category' => '', 'mrp' => '', 'sell' => '', 'trade' => '', 'stock' => 'in', 'qty' => '', 'rx' => 0, 'schedule' => ''];
          ?>
          <div class="card form-card">
            <h3><?php echo $action === 'edit' ? 'Edit medicine' : 'Add medicine'; ?></h3>
            <form method="post" action="admin.php?tab=medicines" class="form-grid">
              <input type="hidden" name="csrf" value="<?php echo ms_e($csrf); ?>">
              <input type="hidden" name="do" value="save_medicine">
              <?php if ($action === 'edit'): ?><input type="hidden" name="id" value="<?php echo (int) $m['id']; ?>"><?php endif; ?>
              <label class="field"><span>Name *</span><input type="text" name="name" required value="<?php echo ms_e($m['name']); ?>"></label>
              <label class="field"><span>Salt / Composition</span><input type="text" name="salt" value="<?php echo ms_e($m['salt']); ?>"></label>
              <label class="field"><span>Brand</span><input type="text" name="brand" value="<?php echo ms_e($m['brand']); ?>"></label>
              <label class="field"><span>Company</span><input type="text" name="company" value="<?php echo ms_e($m['company']); ?>"></label>
              <label class="field"><span>Pack</span><input type="text" name="pack" value="<?php echo ms_e($m['pack']); ?>"></label>
              <label class="field"><span>Category</span><input type="text" name="category" value="<?php echo ms_e($m['category']); ?>"></label>
              <label class="field"><span>MRP ₹</span><input type="number" min="0" step="0.01" name="mrp" value="<?php echo ms_e($m['mrp']); ?>"></label>
              <label class="field"><span>Sell ₹</span><input type="number" min="0" step="0.01" name="sell" value="<?php echo ms_e($m['sell']); ?>"></label>
              <label class="field"><span>Trade ₹ (purchase)</span><input type="number" min="0" step="0.01" name="trade" value="<?php echo ms_e($m['trade']); ?>"></label>
              <label class="field"><span>Qty</span><input type="number" min="0" step="1" name="qty" value="<?php echo ms_e($m['qty']); ?>"></label>
              <label class="field"><span>Stock</span>
                <select name="stock">
                  <option value="in"<?php echo $m['stock'] === 'in' ? ' selected' : ''; ?>>In stock</option>
                  <option value="low"<?php echo $m['stock'] === 'low' ? ' selected' : ''; ?>>Low stock</option>
                  <option value="out"<?php echo $m['stock'] === 'out' ? ' selected' : ''; ?>>Out of stock</option>
                </select>
              </label>
              <label class="field"><span>Schedule</span><input type="text" name="schedule" value="<?php echo ms_e($m['schedule']); ?>" placeholder="H / H1 / Rx"></label>
              <label class="field"><span>Rx (prescription)</span><input type="checkbox" name="rx" value="1"<?php echo $m['rx'] ? ' checked' : ''; ?> style="width:auto"></label>
              <div class="form-actions">
                <button type="submit" class="btn">Save</button>
                <a class="btn btn-ghost-dark" href="admin.php?tab=medicines">Cancel</a>
              </div>
            </form>
          </div>
        <?php else: ?>
          <div class="table-wrap admin-table-wrap">
            <table class="admin-table">
              <thead>
                <tr><th>#</th><th>Name</th><th>Category</th><th>MRP</th><th>Sell</th><th>Trade</th><th>Qty</th><th>Stock</th><th>Rx</th><th>Schedule</th><th></th></tr>
              </thead>
              <tbody>
                <?php foreach ($medicines as $i => $m): ?>
                <tr>
                  <td class="row-num"><?php echo $i + 1; ?></td>
                  <td><strong><?php echo ms_e($m['name']); ?></strong><?php if ($m['salt'] !== ''): ?><br><small class="muted"><?php echo ms_e($m['salt']); ?></small><?php endif; ?></td>
                  <td><?php echo ms_e($m['category']); ?></td>
                  <td class="num"><?php echo ms_money($m['mrp']); ?></td>
                  <td class="num"><?php echo ms_money($m['sell']); ?></td>
                  <td class="num"><?php echo ms_money($m['trade']); ?></td>
                  <td class="num"><?php echo ms_e($m['qty']); ?></td>
                  <td><span class="stock-badge stock-<?php echo ms_e($m['stock']); ?>"><?php echo $m['stock'] === 'in' ? 'In stock' : ($m['stock'] === 'low' ? 'Low' : 'Out'); ?></span></td>
                  <td><?php echo $m['rx'] ? 'Rx' : ''; ?></td>
                  <td><?php echo ms_e($m['schedule']); ?></td>
                  <td class="actions-cell">
                    <a class="btn btn-ghost-dark btn-sm" href="admin.php?tab=medicines&action=edit&id=<?php echo (int) $m['id']; ?>">Edit</a>
                    <form method="post" action="admin.php?tab=medicines" onsubmit="return confirm('Delete this medicine?')">
                      <input type="hidden" name="csrf" value="<?php echo ms_e($csrf); ?>">
                      <input type="hidden" name="do" value="delete_medicine">
                      <input type="hidden" name="id" value="<?php echo (int) $m['id']; ?>">
                      <button type="submit" class="row-del" title="Delete">✕</button>
                    </form>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <!-- ================= HOURS ================= -->
    <?php if ($tab === 'hours'): ?>
      <section class="tab-panel">
        <div class="panel-head">
          <div><h2>Store Hours</h2><p class="muted">Days: 0 = Sunday … 6 = Saturday (comma separated)</p></div>
          <div class="panel-actions"><a class="btn" href="admin.php?tab=hours&action=add">+ Add hours row</a></div>
        </div>

        <?php if ($action === 'add' || $action === 'edit_hours'): ?>
          <?php $h = $editHours ?: ['id' => '', 'days' => '1', 'open' => '09:00', 'close' => '21:00']; ?>
          <div class="card form-card">
            <h3><?php echo $action === 'edit_hours' ? 'Edit hours' : 'Add hours'; ?></h3>
            <form method="post" action="admin.php?tab=hours" class="form-grid">
              <input type="hidden" name="csrf" value="<?php echo ms_e($csrf); ?>">
              <input type="hidden" name="do" value="save_hours">
              <?php if ($action === 'edit_hours'): ?><input type="hidden" name="id" value="<?php echo (int) $h['id']; ?>"><?php endif; ?>
              <label class="field"><span>Days (e.g. 1,2,3,4,5,6)</span><input type="text" name="days" value="<?php echo ms_e($h['days']); ?>" required></label>
              <label class="field"><span>Opens</span><input type="time" name="open" value="<?php echo ms_e($h['open']); ?>" required></label>
              <label class="field"><span>Closes</span><input type="time" name="close" value="<?php echo ms_e($h['close']); ?>" required></label>
              <div class="form-actions">
                <button type="submit" class="btn">Save</button>
                <a class="btn btn-ghost-dark" href="admin.php?tab=hours">Cancel</a>
              </div>
            </form>
          </div>
        <?php else: ?>
          <div class="table-wrap admin-table-wrap">
            <table class="admin-table">
              <thead><tr><th>Days</th><th>Label</th><th>Opens</th><th>Closes</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($hours as $h): ?>
                <tr>
                  <td><?php echo ms_e($h['days']); ?></td>
                  <td><?php echo ms_e(ms_day_label($h['days'])); ?></td>
                  <td><?php echo ms_e($h['open']); ?></td>
                  <td><?php echo ms_e($h['close']); ?></td>
                  <td class="actions-cell">
                    <a class="btn btn-ghost-dark btn-sm" href="admin.php?tab=hours&action=edit_hours&id=<?php echo (int) $h['id']; ?>">Edit</a>
                    <form method="post" action="admin.php?tab=hours" onsubmit="return confirm('Delete this hours row?')">
                      <input type="hidden" name="csrf" value="<?php echo ms_e($csrf); ?>">
                      <input type="hidden" name="do" value="delete_hours">
                      <input type="hidden" name="id" value="<?php echo (int) $h['id']; ?>">
                      <button type="submit" class="row-del" title="Delete">✕</button>
                    </form>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>
    <?php endif; ?>

    <!-- ================= STORE DETAILS ================= -->
    <?php if ($tab === 'store'): ?>
      <section class="tab-panel">
        <div class="panel-head">
          <div><h2>Store Details</h2><p class="muted">These values appear across the website</p></div>
        </div>
        <form method="post" action="admin.php?tab=store" class="card form-card" enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?php echo ms_e($csrf); ?>">
          <input type="hidden" name="do" value="save_settings">
          <div class="form-grid">
            <h3 class="form-section-title">Store</h3>
            <label class="field"><span>Store name</span><input type="text" name="name" value="<?php echo ms_e($S['store_name']); ?>"></label>
            <label class="field"><span>Subtitle</span><input type="text" name="subtitle" value="<?php echo ms_e($S['store_subtitle']); ?>"></label>
            <label class="field"><span>Tagline</span><input type="text" name="tagline" value="<?php echo ms_e($S['tagline']); ?>"></label>
            <label class="field"><span>Logo image path</span><input type="text" name="site_logo" value="<?php echo ms_e($S['site_logo']); ?>"></label>
            <label class="field"><span>Upload new logo (JPG/PNG/GIF/WebP)</span><input type="file" name="upload_logo" accept="image/jpeg,image/png,image/gif,image/webp"></label>

            <h3 class="form-section-title">Contact</h3>
            <label class="field"><span>Phone</span><input type="text" name="phone" value="<?php echo ms_e($S['phone']); ?>"></label>
            <label class="field"><span>WhatsApp number</span><input type="text" name="whatsapp" value="<?php echo ms_e($S['whatsapp']); ?>"></label>
            <label class="field"><span>Email</span><input type="text" name="email" value="<?php echo ms_e($S['email']); ?>"></label>
            <label class="field"><span>Address</span><textarea name="address"><?php echo ms_e($S['address']); ?></textarea></label>
            <label class="field"><span>Google Maps link</span><input type="text" name="maps_url" value="<?php echo ms_e($S['maps_url']); ?>"></label>
            <label class="field"><span>Website URL for QR (blank = current address)</span><input type="url" name="website_url" value="<?php echo ms_e($S['website_url']); ?>" placeholder="https://www.yourdomain.com/"></label>
            <label class="field"><span>Emergency note</span><textarea name="emergency_note"><?php echo ms_e($S['emergency_note']); ?></textarea></label>
            <label class="field"><span>Grievance phone</span><input type="text" name="grievance_phone" value="<?php echo ms_e($S['grievance_phone']); ?>"></label>
            <label class="field"><span>Grievance email</span><input type="email" name="grievance_email" value="<?php echo ms_e($S['grievance_email']); ?>"></label>
            <label class="field"><span>Grievance note</span><textarea name="grievance_note"><?php echo ms_e($S['grievance_note']); ?></textarea></label>

            <h3 class="form-section-title">License</h3>
            <label class="field"><span>Licensee / owner</span><input type="text" name="proprietor" value="<?php echo ms_e($S['proprietor']); ?>"></label>
            <label class="field"><span>Retail license no.</span><input type="text" name="retail_no" value="<?php echo ms_e($S['license_retail_no']); ?>"></label>
            <label class="field"><span>Retail valid till (YYYY-MM-DD)</span><input type="text" name="retail_valid" value="<?php echo ms_e($S['license_retail_valid']); ?>"></label>
            <label class="field"><span>Wholesale license no. (empty = none)</span><input type="text" name="wholesale_no" value="<?php echo ms_e($S['license_wholesale_no']); ?>"></label>
            <label class="field"><span>Wholesale valid till</span><input type="text" name="wholesale_valid" value="<?php echo ms_e($S['license_wholesale_valid']); ?>"></label>
            <label class="field"><span>Issuing authority</span><input type="text" name="issued_by" value="<?php echo ms_e($S['license_issued_by']); ?>"></label>
            <label class="field"><span>License copy image path</span><input type="text" name="license_copy" value="<?php echo ms_e($S['license_copy']); ?>"></label>
            <label class="field"><span>Upload license copy</span><input type="file" name="upload_license" accept="image/jpeg,image/png,image/gif,image/webp"></label>

            <h3 class="form-section-title">Pharmacist</h3>
            <label class="field"><span>Name</span><input type="text" name="ph_name" value="<?php echo ms_e($S['ph_name']); ?>"></label>
            <label class="field"><span>Registration no.</span><input type="text" name="ph_reg" value="<?php echo ms_e($S['ph_reg']); ?>"></label>
            <label class="field"><span>Council</span><input type="text" name="ph_council" value="<?php echo ms_e($S['ph_council']); ?>"></label>
            <label class="field"><span>Duty hours</span><input type="text" name="ph_duty" value="<?php echo ms_e($S['ph_duty']); ?>"></label>
            <label class="field"><span>Photo path</span><input type="text" name="ph_photo" value="<?php echo ms_e($S['ph_photo']); ?>"></label>
            <label class="field"><span>Upload pharmacist photo</span><input type="file" name="upload_photograph" accept="image/jpeg,image/png,image/gif,image/webp"></label>
            <label class="field"><span>Certificate image path</span><input type="text" name="ph_certificate" value="<?php echo ms_e($S['ph_certificate']); ?>"></label>
            <label class="field"><span>Upload pharmacist certificate</span><input type="file" name="upload_certificate" accept="image/jpeg,image/png,image/gif,image/webp"></label>
            <label class="field"><span>Staff photo paths (one per line)</span><textarea name="staff_photos" rows="4"><?php echo ms_e($S['staff_photos']); ?></textarea></label>
            <label class="field"><span>Upload staff photos (select multiple)</span><input type="file" name="upload_staff[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple></label>

            <h3 class="form-section-title">Other</h3>
            <label class="field"><span>Footer note</span><input type="text" name="footer_note" value="<?php echo ms_e($S['footer_note']); ?>"></label>
            <label class="field"><span>Show price transparency (hospital pharmacy)</span>
              <input type="checkbox" name="show_transparency" value="1"<?php echo (string) $S['show_transparency'] === '1' ? ' checked' : ''; ?> style="width:auto">
            </label>
            <div class="form-actions">
              <button type="submit" class="btn">Save store details</button>
            </div>
          </div>
        </form>
      </section>
    <?php endif; ?>

    <!-- ================= LEGAL TEXTS ================= -->
    <?php if ($tab === 'legal'): ?>
      <section class="tab-panel">
        <div class="panel-head">
          <div><h2>Legal Texts</h2><p class="muted">One bullet point per line</p></div>
        </div>
        <form method="post" action="admin.php?tab=legal" class="card form-card">
          <input type="hidden" name="csrf" value="<?php echo ms_e($csrf); ?>">
          <input type="hidden" name="do" value="save_legal">
          <div class="form-grid" style="grid-template-columns:1fr">
            <label class="field"><span>Notice bar (top of the page)</span><input type="text" name="notice_bar" value="<?php echo ms_e($S['notice_bar']); ?>"></label>
            <label class="field"><span>Disclaimer (one bullet per line)</span><textarea name="disclaimer" rows="8"><?php echo ms_e($S['disclaimer']); ?></textarea></label>
            <label class="field"><span>Privacy Policy (one bullet per line)</span><textarea name="privacy" rows="8"><?php echo ms_e($S['privacy']); ?></textarea></label>
            <label class="field"><span>Footer note</span><textarea name="footer_note" rows="3"><?php echo ms_e($S['footer_note']); ?></textarea></label>
            <div class="form-actions"><button type="submit" class="btn">Save legal texts</button></div>
          </div>
        </form>
      </section>
    <?php endif; ?>

    <!-- ================= ADMIN ================= -->
    <?php if ($tab === 'admin'): ?>
      <section class="tab-panel">
        <div class="panel-head">
          <div><h2>Admin</h2><p class="muted">PIN, backup and maintenance</p></div>
        </div>

        <div class="card form-card" style="margin-bottom:16px">
          <h3>Change PIN</h3>
          <form method="post" action="admin.php?tab=admin" class="form-grid">
            <input type="hidden" name="csrf" value="<?php echo ms_e($csrf); ?>">
            <input type="hidden" name="do" value="change_pin">
            <label class="field"><span>Current PIN</span><input type="password" name="current_pin" required></label>
            <label class="field"><span>New PIN (4–8 digits)</span><input type="password" name="new_pin" inputmode="numeric" required></label>
            <div class="form-actions"><button type="submit" class="btn">Change PIN</button></div>
          </form>
        </div>

        <div class="card form-card" style="margin-bottom:16px">
          <h3>Backup</h3>
          <p class="muted">Download all data as an SQL file — keep it safe, or import it in phpMyAdmin on another host.</p>
          <form method="post" action="admin.php?tab=admin">
            <input type="hidden" name="csrf" value="<?php echo ms_e($csrf); ?>">
            <input type="hidden" name="do" value="backup">
            <button type="submit" class="btn">Download SQL backup</button>
          </form>
        </div>

        <div class="card form-card">
          <h3>Maintenance</h3>
          <p class="muted">
            Total: <?php echo count($medicines); ?> medicines · <?php echo count($hours); ?> hours rows.<br>
            Admin URL: <code>admin.php</code> — keep it private. Delete <code>install.php</code> after installation.
          </p>
        </div>
      </section>
    <?php endif; ?>

  </main>

</body>
</html>
